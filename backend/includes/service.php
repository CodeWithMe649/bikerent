<?php
/**
- Business operations that need TRANSACTIONS + ROW LOCKS.
- Pattern: START TRANSACTION -> SELECT ... FOR UPDATE (lock rows) -> checks -> writes -> COMMIT (or ROLLBACK).
 */

/** Rent a bike immediately. Locks the rider row and the bike row so two people can never rent the same bike. */
function book_bike(string $userId, string $bikeId, int $hours): string {
    if ($hours < 1 || $hours > 12) throw new AppError('Choose between 1 and 12 hours.');
    return with_tx(db(), function (PDO $pdo) use ($userId, $bikeId, $hours) {
        $st = $pdo->prepare('SELECT user_id, role, status FROM users WHERE user_id = ? FOR UPDATE');
        $st->execute([$userId]);
        $u = $st->fetch();
        if (!$u || $u['role'] !== 'rider' || $u['status'] !== 'active') throw new AppError('Rider account not found or not active.');

        $st = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE user_id = ? AND status IN ('active','reserved')");
        $st->execute([$userId]);
        if ((int)$st->fetchColumn() >= MAX_BIKES_PER_RIDER) {
            throw new AppError('This rider has reached the maximum limit of ' . MAX_BIKES_PER_RIDER . ' active or reserved bikes.');
        }

        $st = $pdo->prepare('SELECT bike_id, status, hourly_rate FROM bicycles WHERE bike_id = ? FOR UPDATE');
        $st->execute([$bikeId]);
        $b = $st->fetch();
        if (!$b) throw new AppError('Bicycle not found.');
        if ($b['status'] !== 'available') throw new AppError('Sorry, that bike was just taken, reserved, or is under maintenance.');

        $rid = next_id($pdo, 'rentals', 'rental_id', 'RNT');
        $rate = (float)$b['hourly_rate'];
        $pdo->prepare("INSERT INTO rentals (rental_id,user_id,bike_id,start_time,due_time,hours_booked,rate_applied,total_amount,status)
                       VALUES (?,?,?,NOW(),DATE_ADD(NOW(), INTERVAL ? HOUR),?,?,?, 'active')")
            ->execute([$rid, $userId, $bikeId, $hours, $hours, $rate, $hours * $rate]);
        $pdo->prepare("UPDATE bicycles SET status = 'rented' WHERE bike_id = ?")->execute([$bikeId]);
        return $rid;
    });
}

/** Reserve a bike for a scheduled pickup time with at least 50% GCash downpayment (non-refundable). */
function reserve_bike(string $userId, string $bikeId, string $pickupTime, int $hours, string $gcashRef = '', float $deposit = 0.0): string {
    if ($hours < 1 || $hours > 12) throw new AppError('Choose between 1 and 12 hours.');
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $pickupTime) ?: DateTime::createFromFormat('Y-m-d H:i:s', $pickupTime);
    if (!$dt) throw new AppError('Choose a valid pickup date and time.');
    $now = new DateTime();
    if ($dt < (clone $now)->modify('-5 minutes')) throw new AppError('Pickup time cannot be in the past.');
    if ($dt > (clone $now)->modify('+14 days')) throw new AppError('Reservations can only be made up to 14 days in advance.');

    if (!preg_match('/^[A-Za-z0-9]{6,30}$/', $gcashRef)) {
        throw new AppError('Enter a valid GCash reference number (6–30 letters/numbers) after paying to ' . GCASH_NUMBER . '.');
    }

    $startSql = $dt->format('Y-m-d H:i:s');
    $dueSql   = (clone $dt)->modify("+{$hours} hours")->format('Y-m-d H:i:s');

    return with_tx(db(), function (PDO $pdo) use ($userId, $bikeId, $startSql, $dueSql, $hours, $gcashRef, $deposit) {
        $st = $pdo->prepare('SELECT user_id, role, status FROM users WHERE user_id = ? FOR UPDATE');
        $st->execute([$userId]);
        $u = $st->fetch();
        if (!$u || $u['role'] !== 'rider' || $u['status'] !== 'active') throw new AppError('Rider account not found or not active.');

        $st = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE user_id = ? AND status IN ('active','reserved')");
        $st->execute([$userId]);
        if ((int)$st->fetchColumn() >= MAX_BIKES_PER_RIDER) {
            throw new AppError('This rider has reached the maximum limit of ' . MAX_BIKES_PER_RIDER . ' active or reserved bikes.');
        }

        $st = $pdo->prepare('SELECT bike_id, status, hourly_rate FROM bicycles WHERE bike_id = ? FOR UPDATE');
        $st->execute([$bikeId]);
        $b = $st->fetch();
        if (!$b) throw new AppError('Bicycle not found.');
        if ($b['status'] !== 'available') throw new AppError('Sorry, that bike is already reserved, rented, or under maintenance.');

        $rate       = (float)$b['hourly_rate'];
        $total      = round($hours * $rate, 2);
        $minDeposit = round($total * MIN_RES_DOWNPAYMENT_RATE, 2); // 50% downpayment

        if ($deposit <= 0) $deposit = $minDeposit;
        if ($deposit < $minDeposit) {
            throw new AppError('Minimum reservation downpayment is 50%: ₱' . number_format($minDeposit, 2) . ' (out of ₱' . number_format($total, 2) . ').');
        }
        if ($deposit > $total) {
            throw new AppError('Reservation payment cannot exceed the estimated total of ₱' . number_format($total, 2) . '.');
        }

        $rid = next_id($pdo, 'rentals', 'rental_id', 'RNT');
        $pdo->prepare("INSERT INTO rentals (rental_id,user_id,bike_id,start_time,due_time,hours_booked,rate_applied,total_amount,status)
                       VALUES (?,?,?,?,?,?,?,?,'reserved')")
            ->execute([$rid, $userId, $bikeId, $startSql, $dueSql, $hours, $rate, $total]);
        $pdo->prepare("UPDATE bicycles SET status = 'reserved' WHERE bike_id = ?")->execute([$bikeId]);

        // Record the non-refundable GCash downpayment in payments table
        $pid = next_id($pdo, 'payments', 'payment_id', 'PAY');
        $pdo->prepare("INSERT INTO payments (payment_id,rental_id,processed_by,payment_type,reference_no,amount,paid_at,status)
                       VALUES (?,?,?,'gcash',?,?,NOW(),'pending')")
            ->execute([$pid, $rid, $userId, $gcashRef, $deposit]);

        return $rid;
    });
}

/** Admin converts a pending reservation into an active ride when the rider arrives. */
function start_reservation(string $rentalId): void {
    with_tx(db(), function (PDO $pdo) use ($rentalId) {
        $st = $pdo->prepare("SELECT rental_id, bike_id, hours_booked, status FROM rentals WHERE rental_id = ? FOR UPDATE");
        $st->execute([$rentalId]);
        $r = $st->fetch();
        if (!$r || $r['status'] !== 'reserved') throw new AppError('Reservation not found or already processed.');

        $pdo->prepare("UPDATE rentals SET status = 'active', start_time = NOW(), due_time = DATE_ADD(NOW(), INTERVAL ? HOUR) WHERE rental_id = ?")
            ->execute([(int)$r['hours_booked'], $rentalId]);
        $pdo->prepare("UPDATE bicycles SET status = 'rented' WHERE bike_id = ?")->execute([$r['bike_id']]);
    });
}

/** Cancel a pending reservation (reservation downpayment is NON-REFUNDABLE). */
function cancel_reservation(string $rentalId, ?string $riderId = null): void {
    with_tx(db(), function (PDO $pdo) use ($rentalId, $riderId) {
        $st = $pdo->prepare("SELECT rental_id, user_id, bike_id, status FROM rentals WHERE rental_id = ? FOR UPDATE");
        $st->execute([$rentalId]);
        $r = $st->fetch();
        if (!$r || $r['status'] !== 'reserved') throw new AppError('Reservation not found or cannot be cancelled.');
        if ($riderId !== null && $r['user_id'] !== $riderId) throw new AppError('You cannot cancel another rider\'s reservation.');

        $pdo->prepare("UPDATE rentals SET status = 'cancelled' WHERE rental_id = ?")->execute([$rentalId]);
        $pdo->prepare("UPDATE bicycles SET status = 'available' WHERE bike_id = ?")->execute([$r['bike_id']]);
        // Non-refundable: mark payment as paid (forfeited) instead of refunded
        $pdo->prepare("UPDATE payments SET status = 'paid' WHERE rental_id = ? AND status = 'pending'")->execute([$rentalId]);
    });
}

/**
- Settle & return: computes the late fee (bike's late_fee_per_hour x started hours late), adds any damage fee,
- updates the existing GCash reservation payment OR inserts a new payment, and frees the bike.
 */
function settle_return(string $rentalId, string $adminId, string $type, string $ref, string $condition, float $damage): string {
    if (!in_array($type, ['cash', 'gcash'], true)) throw new AppError('Choose a payment type.');
    if (!in_array($condition, ['good', 'minor_damage', 'major_damage'], true)) throw new AppError('Choose the return condition.');
    if ($damage < 0 || $damage > 50000) throw new AppError('Damage fee must be between ₱0 and ₱50,000.');
    if ($condition === 'good') $damage = 0;
    if ($type === 'gcash' && !preg_match('/^[A-Za-z0-9]{6,30}$/', $ref)) throw new AppError('Enter the GCash reference number (6–30 letters/numbers).');
    if ($type === 'cash') $ref = '';

    return with_tx(db(), function (PDO $pdo) use ($rentalId, $adminId, $type, $ref, $condition, $damage) {
        $st = $pdo->prepare("SELECT r.rental_id, r.bike_id, r.hours_booked, r.rate_applied, r.status,
                                    TIMESTAMPDIFF(SECOND, r.due_time, NOW()) AS late_secs, b.late_fee_per_hour
                             FROM rentals r JOIN bicycles b ON b.bike_id = r.bike_id
                             WHERE r.rental_id = ? FOR UPDATE");
        $st->execute([$rentalId]);
        $r = $st->fetch();
        if (!$r) throw new AppError('Rental not found.');
        if ($r['status'] !== 'active') throw new AppError('This rental was already settled.');

        $lateH = $r['late_secs'] > 0 ? (int)ceil($r['late_secs'] / 3600) : 0;
        $late  = round($lateH * (float)$r['late_fee_per_hour'], 2);
        $total = round($r['hours_booked'] * (float)$r['rate_applied'] + $late + $damage, 2);

        $pdo->prepare("UPDATE rentals SET status='returned', end_time=NOW(), late_fee=?, damage_fee=?, total_amount=?, return_condition=? WHERE rental_id=?")
            ->execute([$late, $damage, $total, $condition, $rentalId]);
        $pdo->prepare('UPDATE bicycles SET status = ? WHERE bike_id = ?')->execute([$condition === 'good' ? 'available' : 'maintenance', $r['bike_id']]);

        $existing = $pdo->prepare("SELECT payment_id FROM payments WHERE rental_id = ? FOR UPDATE");
        $existing->execute([$rentalId]);
        $pay = $existing->fetch();

        if ($pay) {
            $pid = $pay['payment_id'];
            $pdo->prepare("UPDATE payments SET processed_by=?, payment_type=?, reference_no=COALESCE(NULLIF(?,''), reference_no), amount=?, paid_at=NOW(), status='paid' WHERE payment_id=?")
                ->execute([$adminId, $type, $ref, $total, $pid]);
        } else {
            $pid = next_id($pdo, 'payments', 'payment_id', 'PAY');
            $pdo->prepare("INSERT INTO payments (payment_id,rental_id,processed_by,payment_type,reference_no,amount,paid_at,status) VALUES (?,?,?,?,?,?,NOW(),'paid')")
                ->execute([$pid, $rentalId, $adminId, $type, $ref === '' ? null : $ref, $total]);
        }
        return $pid;
    });
}