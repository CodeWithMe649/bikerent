<?php
/**
 * Business operations that need TRANSACTIONS + ROW LOCKS.
 * Pattern: START TRANSACTION -> SELECT ... FOR UPDATE (lock rows) -> checks -> writes -> COMMIT (or ROLLBACK).
 */

/** Rent a bike. Locks the rider row and the bike row so two people can never rent the same bike. */
function book_bike(string $userId, string $bikeId, int $hours): string {
    if ($hours < 1 || $hours > 12) throw new AppError('Choose between 1 and 12 hours.');
    return with_tx(db(), function (PDO $pdo) use ($userId, $bikeId, $hours) {
        $st = $pdo->prepare('SELECT user_id, role, status FROM users WHERE user_id = ? FOR UPDATE');      // row lock #1
        $st->execute([$userId]);
        $u = $st->fetch();
        if (!$u || $u['role'] !== 'rider' || $u['status'] !== 'active') throw new AppError('Rider account not found or not active.');

        $st = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE user_id = ? AND status = 'active'");
        $st->execute([$userId]);
        if ((int)$st->fetchColumn() > 0) throw new AppError('This rider already has an active ride.');

        $st = $pdo->prepare('SELECT bike_id, status, hourly_rate FROM bicycles WHERE bike_id = ? FOR UPDATE'); // row lock #2
        $st->execute([$bikeId]);
        $b = $st->fetch();
        if (!$b) throw new AppError('Bicycle not found.');
        if ($b['status'] !== 'available') throw new AppError('Sorry, that bike was just taken or is under maintenance.');

        $rid = next_id($pdo, 'rentals', 'rental_id', 'RNT');
        $rate = (float)$b['hourly_rate'];
        $pdo->prepare("INSERT INTO rentals (rental_id,user_id,bike_id,start_time,due_time,hours_booked,rate_applied,total_amount,status)
                       VALUES (?,?,?,NOW(),DATE_ADD(NOW(), INTERVAL ? HOUR),?,?,?, 'active')")
            ->execute([$rid, $userId, $bikeId, $hours, $hours, $rate, $hours * $rate]);
        $pdo->prepare("UPDATE bicycles SET status = 'rented' WHERE bike_id = ?")->execute([$bikeId]);
        return $rid;
    });
}

/**
 * Settle & return: computes the late fee (bike's late_fee_per_hour x started hours late), adds any damage fee,
 * records the payment and frees the bike (or sends it to maintenance if it came back damaged). All-or-nothing.
 */
function settle_return(string $rentalId, string $adminId, string $type, string $ref, string $condition, float $damage): string {
    if (!in_array($type, ['cash', 'gcash'], true)) throw new AppError('Choose a payment type.');
    if (!in_array($condition, ['good', 'minor_damage', 'major_damage'], true)) throw new AppError('Choose the return condition.');
    if ($damage < 0 || $damage > 50000) throw new AppError('Damage fee must be between ₱0 and ₱50,000.');
    if ($condition === 'good') $damage = 0;
    if ($type === 'gcash' && !preg_match('/^[A-Za-z0-9]{6,30}$/', $ref)) throw new AppError('Enter the GCash reference number (6–30 letters/numbers).');
    if ($type === 'cash') $ref = '';

    return with_tx(db(), function (PDO $pdo) use ($rentalId, $adminId, $type, $ref, $condition, $damage) {
        // SQL JOIN + row locks on BOTH the rental and the bike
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
        $pid = next_id($pdo, 'payments', 'payment_id', 'PAY');
        $pdo->prepare("INSERT INTO payments (payment_id,rental_id,processed_by,payment_type,reference_no,amount,paid_at,status) VALUES (?,?,?,?,?,?,NOW(),'paid')")
            ->execute([$pid, $rentalId, $adminId, $type, $ref === '' ? null : $ref, $total]);
        return $pid;
    });
}
