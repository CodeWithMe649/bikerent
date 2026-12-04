<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); $pdo = db();
$page = page_num(); $per = 15;
$c = $pdo->prepare('SELECT COUNT(*) FROM rentals WHERE user_id = ?'); $c->execute([$me['user_id']]); $total = (int)$c->fetchColumn();
$off = ($page - 1) * $per;
// LEFT JOIN: active rentals have no payment yet
$st = $pdo->prepare("SELECT r.rental_id, r.start_time, r.end_time, r.hours_booked, r.status, r.total_amount, r.late_fee, r.damage_fee, b.bike_id, b.model, b.category, b.photo, p.payment_type
                     FROM rentals r JOIN bicycles b ON b.bike_id = r.bike_id LEFT JOIN payments p ON p.rental_id = r.rental_id
                     WHERE r.user_id = ? ORDER BY r.start_time DESC LIMIT $per OFFSET $off");
$st->execute([$me['user_id']]); $rows = $st->fetchAll();
rider_open('log.php', 'Past Rides'); ?>
<h1 style="margin:10px 0 18px">Past Rides &amp; Receipts</h1>
<div class="card tw"><table><thead><tr><th>Booking Code</th><th>Bike</th><th>Started</th><th>Duration</th><th>Total Paid</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="mono"><?= h($r['rental_id']) ?></td><td><img class="thumb" src="<?= h(bike_photo($r['photo'], $r['category'])) ?>" alt="" width="56" height="35" loading="lazy"> <b><?= h($r['bike_id']) ?></b> <span class="mut"><?= h($r['model']) ?></span></td>
<td><?= date('M j, Y g:i A', strtotime($r['start_time'])) ?></td><td><?= (int)$r['hours_booked'] ?> hr<?= (int)$r['hours_booked'] > 1 ? 's' : '' ?></td>
<td><?= $r['status'] === 'returned' ? peso($r['total_amount']) . ($r['late_fee'] > 0 ? ' <span class="mut">(incl. ' . peso($r['late_fee']) . ' overtime)</span>' : '') : '—' ?></td><td><span class="tag <?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
<td><a href="<?= BASE ?>/receipt.php?id=<?= h($r['rental_id']) ?>">View Receipt</a></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No rides yet! Pick a bike from the catalog to take your first ride.</td></tr><?php endif; ?>
</tbody></table><?= pager($total, $per, $page) ?></div>
<?php rider_close();
