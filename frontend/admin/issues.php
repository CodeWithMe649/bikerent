<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
require_role('admin'); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        with_tx($pdo, function (PDO $pdo) {
            $st = $pdo->prepare('SELECT bike_id, status FROM issue_reports WHERE report_id = ? FOR UPDATE'); $st->execute([post('report_id')]); $i = $st->fetch();
            if (!$i || $i['status'] !== 'open') throw new AppError('That report is already resolved.');
            $pdo->prepare("UPDATE issue_reports SET status='resolved', resolved_at=NOW() WHERE report_id=?")->execute([post('report_id')]);
            if (post('action') === 'resolve_fix') {   // bike inspected and OK → return to dock unless other reports are still open
                $o = $pdo->prepare("SELECT COUNT(*) FROM issue_reports WHERE bike_id=? AND status='open'"); $o->execute([$i['bike_id']]);
                if ((int)$o->fetchColumn() === 0) $pdo->prepare("UPDATE bicycles SET status='available' WHERE bike_id=? AND status='maintenance'")->execute([$i['bike_id']]);
            } else {                                   // 'send to repair'
                $pdo->prepare("UPDATE bicycles SET status='maintenance' WHERE bike_id=? AND status='available'")->execute([$i['bike_id']]);
            }
        });
        flash('Report updated.');
    } catch (AppError $e) { flash($e->getMessage(), 'err'); }
    redirect(BASE . '/admin/issues.php');
}
$page = page_num(); $per = 20; $off = ($page - 1) * $per;
$total = (int)$pdo->query('SELECT COUNT(*) FROM issue_reports')->fetchColumn();
$rows = $pdo->query("SELECT i.report_id, i.issue_type, i.severity, i.description, i.status, i.reported_at, i.rental_id, b.bike_id, b.model, b.category, b.photo, b.status AS bike_status, u.full_name
                     FROM issue_reports i JOIN bicycles b ON b.bike_id = i.bike_id JOIN users u ON u.user_id = i.user_id
                     ORDER BY i.status = 'open' DESC, i.reported_at DESC LIMIT $per OFFSET $off")->fetchAll();
admin_open('issues.php', 'Issues'); ?>
<h1 style="margin-bottom:16px">Issue reports</h1>
<section class="card"><div class="tw"><table><thead><tr><th>Report</th><th>Bike</th><th>Reported by</th><th>Type</th><th>Severity</th><th>Problem</th><th>Reported</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="mono"><?= h($r['report_id']) ?></td><td><img class="thumb" src="<?= h(bike_photo($r['photo'], $r['category'])) ?>" alt="" width="56" height="35" loading="lazy"> <b><?= h($r['bike_id']) ?></b> <span class="mut"><?= h($r['model']) ?></span> <span class="tag <?= h($r['bike_status']) ?>"><?= h($r['bike_status']) ?></span></td><td><?= h($r['full_name']) ?></td>
<td><?= h(ucfirst($r['issue_type'])) ?></td><td><span class="tag sev-<?= h($r['severity']) ?>"><?= h($r['severity']) ?></span></td>
<td style="white-space:normal;min-width:200px"><?= h($r['description']) ?></td><td><?= date('M j, g:i A', strtotime($r['reported_at'])) ?></td><td><span class="tag <?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
<td><?php if ($r['status'] === 'open'): ?><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="report_id" value="<?= h($r['report_id']) ?>"><button class="btn light sm" name="action" value="resolve_fix">Fixed</button><button class="btn light sm" name="action" value="to_repair">To repair</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="9" class="empty">No reports yet.</td></tr><?php endif; ?></tbody></table></div><?= pager($total, $per, $page) ?></section>
<?php admin_close();
