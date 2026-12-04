<?php
/** One-time installer: creates the tables (database/schema.sql) and seeds sample data. DELETE THIS FILE AFTER USE. */
require __DIR__ . '/../backend/includes/bootstrap.php';
set_time_limit(300);
if (SETUP_KEY === 'change-this-key') { http_response_code(403); exit('Set a private SETUP_KEY in config.php first, then reload this page.'); }

function run_setup(): void {
    $pdo = db();
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if (preg_match('/^(CREATE\s+DATABASE|USE\s+)/i', $stmt)) continue;
        $pdo->exec($stmt);
    }

    mt_srand(2026);
    $year = date('Y'); $now = time();
    $fmt = fn($t) => date('Y-m-d H:i:s', $t);
    $id  = fn($p, $n) => $p . $year . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
    $first = ['Juan','Maria','Jose','Ana','Mark','Kristine','Paolo','Angela','Miguel','Bea','Carlo','Jasmine','Rafael','Trisha','Noel','Camille','Dennis','Joy','Leo','Faith'];
    $mid   = ['Cruz','Reyes','Santos','Lim','Tan','Bautista','Mercado','Dizon'];
    $last  = ['Dela Cruz','Santos','Reyes','Garcia','Mendoza','Ramos','Bautista','Villanueva','Aquino','Castillo','Navarro','Flores','Torres','Domingo','Lopez'];
    $streets = ['Rizal St.','Mabini St.','Bonifacio Ave.','Quezon Blvd.','Roxas Ave.','J.P. Laurel St.','Magsaysay Ave.','Aguinaldo St.'];
    $towns = ['Davao City','Tagum City','Digos City','Panabo City','Mati City','Samal'];

    $pdo->exec('START TRANSACTION');
    try {
        // ---- USERS (105): 3 admins + 102 riders -----------------------------------------------------
        $special = [['Christian','','Admin','christian@example.com','admin','Admin@2026'], ['Station','','Admin 2','admin2@example.com','admin','Admin@2026'],
                    ['Station','','Admin 3','admin3@example.com','admin','Admin@2026'], ['Kay','','Rider','kay@example.com','rider','Rider@2026']];
        $insU = $pdo->prepare('INSERT INTO users (user_id,first_name,middle_name,last_name,birth_date,email,mobile_no,password_hash,id_type,id_number,address,role,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $adminIds = []; $riderIds = [];
        for ($i = 1; $i <= 105; $i++) {
            if ($i <= 4) { [$fn, $mn, $ln, $email, $role, $pw] = $special[$i - 1]; }
            else {
                $fn = $first[mt_rand(0, count($first) - 1)]; $mn = mt_rand(0, 2) ? $mid[mt_rand(0, count($mid) - 1)] : ''; $ln = $last[mt_rand(0, count($last) - 1)];
                $email = strtolower(preg_replace('/[^a-z]/i', '', $fn . $ln)) . $i . '@example.com'; $role = 'rider'; $pw = 'Rider@2026';
            }
            $uid = $id('USR', $i);
            $insU->execute([$uid, $fn, $mn ?: null, $ln, date('Y-m-d', $now - mt_rand(18 * 365, 45 * 365) * 86400), $email, '09' . mt_rand(100000000, 999999999),
                            password_hash($pw, PASSWORD_DEFAULT), ID_TYPES[mt_rand(0, count(ID_TYPES) - 1)], 'PSN-' . mt_rand(1000, 9999) . '-' . mt_rand(100000, 999999),
                            mt_rand(1, 250) . ' ' . $streets[mt_rand(0, 7)] . ', ' . $towns[mt_rand(0, 5)], $role, 'active', $fmt($now - mt_rand(30, 300) * 86400)]);
            if ($role === 'admin') $adminIds[] = $uid; else $riderIds[] = $uid;
        }

        // ---- BICYCLES (105) from database/bike_catalog.php (each has its own picture in assets/img/bikes) ----
        $catalog = require __DIR__ . '/../database/bike_catalog.php';
        $bikeIds = []; foreach ($catalog as $k => $_) $bikeIds[] = $id('BIK', $k + 1);
        $order = $bikeIds; shuffle($order);
        $activeBikes = array_slice($order, 0, 6); $maintBikes = array_slice($order, 6, 3);
        $insB = $pdo->prepare('INSERT INTO bicycles (bike_id,brand,model_name,category,hourly_rate,late_fee_per_hour,color,photo,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $rate = []; $lateFee = [];
        foreach ($catalog as $k => $c) {
            $bid = $bikeIds[$k];
            $stt = in_array($bid, $activeBikes, true) ? 'rented' : (in_array($bid, $maintBikes, true) ? 'maintenance' : 'available');
            $rate[$bid] = $c[4]; $lateFee[$bid] = $c[5];
            $insB->execute([$bid, $c[0], $c[1], $c[2], $c[4], $c[5], $c[3], $c[6], $stt, $fmt($now - mt_rand(200, 400) * 86400)]);
        }

        // ---- RENTALS (230: 224 returned + 6 active) + PAYMENTS (224) ----------------------------------
        $rentals = []; $shuf = $riderIds; shuffle($shuf);
        $late = [3876, 11076, 18276, 25476, null, null]; $remain = [null, null, null, null, 1800, 5400];
        for ($k = 0; $k < 6; $k++) {      // 4 overdue, 2 on time
            $h = $late[$k] !== null ? mt_rand(1, 3) : mt_rand(2, 4); $bid = $activeBikes[$k];
            $due = $late[$k] !== null ? $now - $late[$k] : $now + $remain[$k];
            $rentals[] = ['uid' => $shuf[$k], 'bid' => $bid, 'start' => $due - $h * 3600, 'due' => $due, 'end' => null, 'h' => $h, 'status' => 'active', 'lateFee' => 0, 'dmg' => 0, 'cond' => null];
        }
        for ($k = 0; $k < 224; $k++) {
            $bid = $bikeIds[mt_rand(0, 104)]; $h = mt_rand(1, 6);
            $start = $now - mt_rand(2 * 86400, 150 * 86400); $due = $start + $h * 3600;
            $end = mt_rand(1, 100) <= 15 ? $due + mt_rand(600, 7200) : $due - mt_rand(0, 1800);
            $lf = $end > $due ? round(ceil(($end - $due) / 3600) * $lateFee[$bid], 2) : 0;
            $roll = mt_rand(1, 100); $cond = $roll <= 90 ? 'good' : ($roll <= 97 ? 'minor_damage' : 'major_damage');
            $dmg = $cond === 'minor_damage' ? mt_rand(5, 20) * 10 : ($cond === 'major_damage' ? mt_rand(20, 80) * 10 : 0);
            $rentals[] = ['uid' => $riderIds[mt_rand(0, count($riderIds) - 1)], 'bid' => $bid, 'start' => $start, 'due' => $due, 'end' => $end, 'h' => $h, 'status' => 'returned', 'lateFee' => $lf, 'dmg' => $dmg, 'cond' => $cond];
        }
        usort($rentals, fn($a, $b) => $a['start'] <=> $b['start']);
        $insR = $pdo->prepare('INSERT INTO rentals (rental_id,user_id,bike_id,start_time,due_time,end_time,hours_booked,rate_applied,late_fee,damage_fee,total_amount,return_condition,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $pays = []; $rentalIds = [];
        foreach ($rentals as $n => $r) {
            $rid = $id('RNT', $n + 1); $rentalIds[] = $rid;
            $total = $r['h'] * $rate[$r['bid']] + $r['lateFee'] + $r['dmg'];
            $insR->execute([$rid, $r['uid'], $r['bid'], $fmt($r['start']), $fmt($r['due']), $r['end'] ? $fmt($r['end']) : null, $r['h'], $rate[$r['bid']], $r['lateFee'], $r['dmg'], $total, $r['cond'], $r['status']]);
            if ($r['status'] === 'returned') {
                $gc = mt_rand(0, 1);
                $pays[] = ['rid' => $rid, 'total' => $total, 'type' => $gc ? 'gcash' : 'cash', 'ref' => $gc ? strtoupper(bin2hex(random_bytes(5))) : null, 'at' => $r['end'], 'by' => $adminIds[mt_rand(0, count($adminIds) - 1)]];
            }
        }
        usort($pays, fn($a, $b) => $a['at'] <=> $b['at']);
        $insP = $pdo->prepare("INSERT INTO payments (payment_id,rental_id,processed_by,payment_type,reference_no,amount,paid_at,status) VALUES (?,?,?,?,?,?,?, 'paid')");
        foreach ($pays as $n => $p) $insP->execute([$id('PAY', $n + 1), $p['rid'], $p['by'], $p['type'], $p['ref'], $p['total'], $fmt($p['at'])]);

        // ---- ISSUE REPORTS (110) ------------------------------------------------------------------------
        $types = ['brake' => 'Brake feels loose', 'tire' => 'Flat or worn tyre', 'chain' => 'Chain keeps slipping', 'gears' => 'Gears skip when shifting', 'frame' => 'Handlebar is wobbly', 'accessory' => 'Rear light not working', 'other' => 'Squeaking noise when pedalling'];
        $keys = array_keys($types); $sevs = ['low', 'medium', 'high'];
        $reps = [];
        for ($k = 0; $k < 12; $k++) $reps[] = [$k < 3 ? $maintBikes[$k] : $bikeIds[mt_rand(0, 104)], $now - mt_rand(3600, 10 * 86400), null, 'open'];
        for ($k = 0; $k < 98; $k++) { $c = $now - mt_rand(11 * 86400, 150 * 86400); $reps[] = [$bikeIds[mt_rand(0, 104)], $c, $c + mt_rand(3600, 5 * 86400), 'resolved']; }
        usort($reps, fn($a, $b) => $a[1] <=> $b[1]);
        $byBike = []; foreach ($rentals as $n => $r) $byBike[$r['bid']][] = $n;          // rentals of each bike
        $insI = $pdo->prepare('INSERT INTO issue_reports (report_id,user_id,bike_id,rental_id,issue_type,description,severity,reported_at,resolved_at,status) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach ($reps as $n => $r) {
            $t = $keys[mt_rand(0, count($keys) - 1)]; $uid = $riderIds[mt_rand(0, count($riderIds) - 1)]; $rid = null;
            if (!empty($byBike[$r[0]]) && mt_rand(0, 1)) { $ri = $byBike[$r[0]][mt_rand(0, count($byBike[$r[0]]) - 1)]; $rid = $rentalIds[$ri]; $uid = $rentals[$ri]['uid']; }   // report tied to a real rental
            $insI->execute([$id('ISS', $n + 1), $uid, $r[0], $rid, $t, $types[$t], $sevs[mt_rand(0, 2)], $fmt($r[1]), $r[2] ? $fmt($r[2]) : null, $r[3]]);
        }

        $pdo->exec('COMMIT');
    } catch (Throwable $e) { try { $pdo->exec('ROLLBACK'); } catch (Throwable $x) {} throw $e; }
}

$msg = ''; $done = false; $counts = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(SETUP_KEY, (string)($_POST['key'] ?? ''))) $msg = 'Wrong setup key.';
    elseif (empty($_POST['confirm'])) $msg = 'Tick the box to confirm that all existing data will be erased.';
    else {
        try { run_setup(); $done = true; foreach (['users', 'bicycles', 'rentals', 'payments', 'issue_reports'] as $t) $counts[$t] = (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn(); }
        catch (Throwable $e) { $msg = 'Setup failed: ' . $e->getMessage(); }
    }
}
page_open('Setup', 'auth'); ?>
<div class="acard" style="grid-template-columns:1fr;max-width:560px"><section class="aright">
<h2>BikeRent installer</h2>
<?php if ($done): ?>
  <p>Done! Records created:</p><ul><?php foreach ($counts as $t => $n): ?><li><b><?= h($t) ?></b>: <?= $n ?></li><?php endforeach; ?></ul>
  <p><b>Admin:</b> christian@example.com / Admin@2026<br><b>Rider:</b> kay@example.com / Rider@2026</p>
  <p class="err">Now DELETE setup.php from your server.</p><a class="btn amber" href="<?= BASE ?>/login.php">Go to sign in →</a>
<?php else: ?>
  <?php if ($msg): ?><div class="err"><?= h($msg) ?></div><?php endif; ?>
  <p class="mut">Creates all tables and loads 105 users, 105 bicycles (each with its own picture), 230 rentals, 224 payments and 110 issue reports. <b>Existing data is erased.</b></p>
  <form method="post"><label class="field"><span>Setup key (from config.php)</span><input type="password" name="key" required></label>
  <label class="row" style="margin-bottom:14px"><input type="checkbox" name="confirm" value="1" style="width:auto"> I understand this erases the database tables.</label>
  <button class="btn amber block">Install database</button></form>
<?php endif; ?></section></div>
<?php page_close();