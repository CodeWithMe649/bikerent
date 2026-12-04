<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
require_role('admin'); $pdo = db();
$q = trim((string)($_GET['q'] ?? '')); $page = page_num(); $per = 20; $like = "%$q%";
$from = 'FROM payments p
         JOIN rentals r ON r.rental_id = p.rental_id
         JOIN users u   ON u.user_id   = r.user_id
         JOIN bicycles b ON b.bike_id  = r.bike_id
         JOIN users a   ON a.user_id   = p.processed_by';
$where = 'WHERE u.full_name LIKE ? OR b.bike_id LIKE ? OR p.payment_id LIKE ? OR p.rental_id LIKE ? OR p.reference_no LIKE ?'; $args = [$like, $like, $like, $like, $like];
$c = $pdo->prepare("SELECT COUNT(*) $from $where"); $c->execute($args); $total = (int)$c->fetchColumn();
$off = ($page - 1) * $per;
// 5-table JOIN
$st = $pdo->prepare("SELECT p.payment_id, p.rental_id, p.amount, p.payment_type, p.reference_no, p.status AS pay_status, p.paid_at, r.late_fee, r.damage_fee, u.full_name AS rider, b.bike_id, b.model, a.full_name AS cashier $from $where ORDER BY p.paid_at DESC LIMIT $per OFFSET $off");
$st->execute($args); $rows = $st->fetchAll();
// JOIN + GROUP BY aggregate
$sum = $pdo->query("SELECT b.category, COUNT(*) AS trips, SUM(p.amount) AS total, SUM(r.late_fee) AS late, SUM(r.damage_fee) AS damage
                    FROM payments p JOIN rentals r ON r.rental_id = p.rental_id JOIN bicycles b ON b.bike_id = r.bike_id
                    WHERE p.status = 'paid' GROUP BY b.category ORDER BY total DESC")->fetchAll();
admin_open('transactions.php', 'Transactions'); ?>
<h1 style="margin-bottom:16px">Transactions</h1>
<div class="stats" style="border:0;margin:0 0 18px;padding:0;gap:14px">
<?php foreach ($sum as $s): ?><div class="card" style="padding:16px"><span class="mono mut"><?= h($s['category']) ?></span><b style="display:block;font:700 22px var(--m)"><?= peso($s['total']) ?></b><span class="mut"><?= (int)$s['trips'] ?> trips · <?= peso($s['late']) ?> late · <?= peso($s['damage']) ?> damage</span></div><?php endforeach; ?></div>
<section class="card"><header><form class="toolbar" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Search rider, bike, payment, rental or reference…" type="search" style="min-width:300px"><button class="btn">Search</button></form><span class="mut"><?= $total ?> payments</span></header>
<div class="tw"><table><thead><tr><th>Payment</th><th>Rental</th><th>Rider</th><th>Bike</th><th>Total</th><th>Late</th><th>Damage</th><th>Type</th><th>Reference</th><th>Cashier</th><th>Paid at</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="mono"><?= h($r['payment_id']) ?></td><td><a class="mono" href="<?= BASE ?>/receipt.php?id=<?= h($r['rental_id']) ?>"><?= h($r['rental_id']) ?></a></td><td><?= h($r['rider']) ?></td><td><?= h($r['bike_id']) ?> <span class="mut"><?= h($r['model']) ?></span></td>
<td><b><?= peso($r['amount']) ?></b></td><td><?= $r['late_fee'] > 0 ? '<b style="color:var(--red)">' . peso($r['late_fee']) . '</b>' : '—' ?></td><td><?= $r['damage_fee'] > 0 ? peso($r['damage_fee']) : '—' ?></td><td><span class="tag <?= h($r['payment_type']) ?>"><?= h($r['payment_type']) ?></span></td><td class="mono"><?= h($r['reference_no'] ?? '—') ?></td><td><?= h($r['cashier']) ?></td><td><?= date('M j, Y g:i A', strtotime($r['paid_at'])) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="11" class="empty">No transactions match your search.</td></tr><?php endif; ?></tbody></table></div><?= pager($total, $per, $page, '&q=' . urlencode($q)) ?></section>
<?php admin_close();
