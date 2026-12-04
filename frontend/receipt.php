<?php
require __DIR__ . '/../backend/includes/bootstrap.php';
$me = current_user(); if (!$me) redirect(BASE . '/login.php');
$st = db()->prepare("SELECT r.*, u.full_name, u.user_id AS uid, b.model, b.color, p.payment_id, p.payment_type, p.reference_no, p.amount, p.paid_at, a.full_name AS cashier
                     FROM rentals r JOIN users u ON u.user_id = r.user_id JOIN bicycles b ON b.bike_id = r.bike_id
                     LEFT JOIN payments p ON p.rental_id = r.rental_id LEFT JOIN users a ON a.user_id = p.processed_by WHERE r.rental_id = ?");
$st->execute([strtoupper(trim((string)($_GET['id'] ?? '')))]); $r = $st->fetch();
// RBAC: admins can open any receipt, riders only their own
if (!$r || ($me['role'] !== 'admin' && $r['uid'] !== $me['user_id'])) { http_response_code(404); exit('Receipt not found.'); }
page_open('Receipt ' . $r['rental_id'], 'rider'); ?>
<div class="receipt"><div class="row sb"><?= brand('OFFICIAL RECEIPT') ?><span class="tag <?= h($r['status']) ?>"><?= h($r['status']) ?></span></div>
<dl><dt>Rental ID</dt><dd><?= h($r['rental_id']) ?></dd><dt>Rider</dt><dd><?= h($r['full_name']) ?> (<?= h($r['uid']) ?>)</dd><dt>Bicycle</dt><dd><?= h($r['bike_id']) ?> · <?= h($r['model']) ?> · <?= h($r['color']) ?></dd>
<dt>Started</dt><dd><?= h($r['start_time']) ?></dd><dt>Due</dt><dd><?= h($r['due_time']) ?></dd><dt>Returned</dt><dd><?= h($r['end_time'] ?? '—') ?></dd>
<dt>Rental (<?= (int)$r['hours_booked'] ?> h × <?= peso($r['rate_applied']) ?>)</dt><dd><?= peso($r['hours_booked'] * $r['rate_applied']) ?></dd>
<?php if ($r['payment_id']): ?><dt>Late fee</dt><dd><?= peso($r['late_fee']) ?></dd><dt>Damage fee</dt><dd><?= peso($r['damage_fee']) ?></dd><dt>Return condition</dt><dd><?= h(str_replace('_', ' ', (string)$r['return_condition'])) ?></dd>
<dt><b>Total paid</b></dt><dd><b><?= peso($r['total_amount']) ?></b></dd><dt>Payment / Cashier</dt><dd><?= h($r['payment_type']) ?><?= $r['reference_no'] ? ' · ' . h($r['reference_no']) : '' ?> · <?= h($r['cashier']) ?></dd><dt>Payment ID</dt><dd><?= h($r['payment_id']) ?></dd>
<?php else: ?><dt>Pass price</dt><dd><?= peso($r['total_amount']) ?></dd><dt>Payment</dt><dd>Due at return</dd><?php endif; ?></dl>
<div class="row noprint"><button class="btn" onclick="window.print()">Print</button><a class="btn light" href="<?= BASE ?>/">Back</a></div></div>
<?php page_close();
