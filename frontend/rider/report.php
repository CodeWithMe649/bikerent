<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); csrf_check();
try {
    $bike = strtoupper(post('bike_id')); $desc = post('description'); $type = post('issue_type'); $sev = post('severity');
    if (!preg_match('/^BIK\d{8}$/', $bike)) throw new AppError('Enter a valid Bike ID like BIK20260012.');
    if (!in_array($type, ['brake', 'tire', 'chain', 'gears', 'frame', 'accessory', 'other'], true)) throw new AppError('Choose an issue type.');
    if (!in_array($sev, ['low', 'medium', 'high'], true)) throw new AppError('Choose a severity.');
    if (strlen($desc) < 5 || strlen($desc) > 255) throw new AppError('Describe the problem in 5–255 characters.');
    with_tx(db(), function (PDO $pdo) use ($me, $bike, $type, $sev, $desc) {
        $st = $pdo->prepare('SELECT 1 FROM bicycles WHERE bike_id = ?'); $st->execute([$bike]);
        if (!$st->fetchColumn()) throw new AppError('No bike with that ID exists.');
        // link the report to this rider's most recent rental of that bike (if any)
        $st = $pdo->prepare('SELECT rental_id FROM rentals WHERE user_id = ? AND bike_id = ? ORDER BY start_time DESC LIMIT 1'); $st->execute([$me['user_id'], $bike]);
        $rental = $st->fetchColumn() ?: null;
        $id = next_id($pdo, 'issue_reports', 'report_id', 'ISS');
        $pdo->prepare("INSERT INTO issue_reports (report_id,user_id,bike_id,rental_id,issue_type,description,severity,status) VALUES (?,?,?,?,?,?,?, 'open')")
            ->execute([$id, $me['user_id'], $bike, $rental, $type, $desc, $sev]);
    });
    flash('Report sent. Our team will inspect the bike.');
} catch (AppError $e) { flash($e->getMessage(), 'err'); }
redirect(BASE . '/rider/');
