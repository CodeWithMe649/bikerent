<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('admin'); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action');
    try {
        if ($a === 'save') {                                   // CREATE or UPDATE
            $id = post('bike_id'); $brand = post('brand'); $mn = post('model_name'); $cat = post('category'); $color = post('color');
            $rate = (float)post('hourly_rate'); $late = (float)post('late_fee_per_hour'); $stt = post('status');
            if (strlen($brand) < 2 || strlen($brand) > 40) throw new AppError('Brand must be 2–40 characters.');
            if (strlen($mn) < 2 || strlen($mn) > 50) throw new AppError('Model name must be 2–50 characters.');
            if (!in_array($cat, ['Mountain', 'Hybrid', 'City'], true)) throw new AppError('Choose a valid category.');
            if (!preg_match('/^[A-Za-z ]{3,20}$/', $color)) throw new AppError('Color must be a word like Red or Navy Blue.');
            if ($rate < 20 || $rate > 2000) throw new AppError('Hourly rate must be between ₱20 and ₱2,000.');
            if ($late < 0 || $late > 2000) throw new AppError('Late fee per hour must be between ₱0 and ₱2,000.');
            $newPhoto = save_bike_upload();                    // optional picture upload (JPG/PNG/WebP, max 2 MB)
            if ($id === '') {
                with_tx($pdo, function (PDO $pdo) use ($brand, $mn, $cat, $color, $rate, $late, $newPhoto) {
                    $n = next_id($pdo, 'bicycles', 'bike_id', 'BIK');
                    $pdo->prepare("INSERT INTO bicycles (bike_id,brand,model_name,category,hourly_rate,late_fee_per_hour,color,photo,status) VALUES (?,?,?,?,?,?,?,?, 'available')")
                        ->execute([$n, $brand, $mn, $cat, $rate, $late, $color, $newPhoto]);
                });
                flash('Bicycle added.');
            } else {
                if (!in_array($stt, ['available', 'maintenance'], true)) $stt = 'available';
                $old = $pdo->prepare('SELECT photo FROM bicycles WHERE bike_id = ?'); $old->execute([$id]); $oldPhoto = $old->fetchColumn();
                $pdo->prepare("UPDATE bicycles SET brand=?, model_name=?, category=?, hourly_rate=?, late_fee_per_hour=?, color=?, photo=COALESCE(?, photo), status=IF(status='rented', status, ?) WHERE bike_id=?")
                    ->execute([$brand, $mn, $cat, $rate, $late, $color, $newPhoto, $stt, $id]);
                if ($newPhoto) delete_bike_upload($oldPhoto);
                flash('Bicycle updated.');
            }
        } elseif ($a === 'delete') {                           // DELETE
            $old = $pdo->prepare('SELECT photo FROM bicycles WHERE bike_id = ?'); $old->execute([post('bike_id')]); $oldPhoto = $old->fetchColumn();
            $st = $pdo->prepare("DELETE FROM bicycles WHERE bike_id = ? AND status <> 'rented'"); $st->execute([post('bike_id')]);
            if ($st->rowCount()) delete_bike_upload($oldPhoto);
            flash($st->rowCount() ? 'Bicycle deleted.' : 'A bike on the road cannot be deleted.', $st->rowCount() ? 'ok' : 'err');
        }
    } catch (AppError $e) { flash($e->getMessage(), 'err'); }
    catch (PDOException $e) { flash($e->getCode() === '23000' ? 'This bike has rental history, so it can’t be deleted. Set it to maintenance instead.' : 'Database error. Please retry.', 'err'); }
    redirect(BASE . '/admin/bicycles.php');
}
$q = trim((string)($_GET['q'] ?? '')); $cat = (string)($_GET['cat'] ?? ''); $view = ($_GET['view'] ?? 'grid') === 'table' ? 'table' : 'grid';
$page = page_num(); $per = $view === 'grid' ? 24 : 20; $like = "%$q%";
$where = '(bike_id LIKE ? OR brand LIKE ? OR model_name LIKE ? OR color LIKE ?)'; $args = [$like, $like, $like, $like];
if (in_array($cat, ['Mountain', 'Hybrid', 'City'], true)) { $where .= ' AND category = ?'; $args[] = $cat; }
$c = $pdo->prepare("SELECT COUNT(*) FROM bicycles WHERE $where"); $c->execute($args); $total = (int)$c->fetchColumn();
$off = ($page - 1) * $per;
$st = $pdo->prepare("SELECT * FROM bicycles WHERE $where ORDER BY bike_id LIMIT $per OFFSET $off"); $st->execute($args); $rows = $st->fetchAll();
$extra = '&q=' . urlencode($q) . '&cat=' . urlencode($cat) . '&view=' . $view;
function bike_json(array $b): string {
    return h(json_encode(['bike_id' => $b['bike_id'], 'brand' => $b['brand'], 'model_name' => $b['model_name'], 'category' => $b['category'], 'color' => $b['color'],
        'hourly_rate' => $b['hourly_rate'], 'late_fee_per_hour' => $b['late_fee_per_hour'], 'status' => $b['status'] === 'rented' ? 'available' : $b['status'], '_img' => bike_photo($b['photo'], $b['category'])]));
}
admin_open('bicycles.php', 'Bicycles'); ?>
<div class="row sb" style="margin-bottom:16px"><h1>Bicycles</h1><button class="btn amber" data-open="bikeDlg" data-title="Add bicycle">+ Add bicycle</button></div>
<section class="card"><header><form class="toolbar" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Search ID, brand, model or color…" type="search" style="min-width:240px">
  <select name="cat" aria-label="Category"><option value="">All categories</option><?php foreach (['Mountain', 'Hybrid', 'City'] as $c2): ?><option<?= $cat === $c2 ? ' selected' : '' ?>><?= $c2 ?></option><?php endforeach; ?></select>
  <select name="view" aria-label="View"><option value="grid"<?= $view === 'grid' ? ' selected' : '' ?>>Picture grid</option><option value="table"<?= $view === 'table' ? ' selected' : '' ?>>Table</option></select><button class="btn">Apply</button></form><span class="mut"><?= $total ?> bikes</span></header>
<?php if ($view === 'grid'): ?>
<div class="bikes gridpad">
<?php foreach ($rows as $b): ?><article class="bike">
  <img class="bphoto" src="<?= h(bike_photo($b['photo'], $b['category'])) ?>" alt="<?= h($b['model'] . ', ' . $b['color']) ?>" width="320" height="200" loading="lazy">
  <div class="top"><span class="bid"><?= h($b['bike_id']) ?></span><span class="tag <?= h($b['status']) ?>"><?= h($b['status']) ?></span></div>
  <div class="mono mut" style="margin-top:12px"><?= h($b['category']) ?> · <?= h($b['color']) ?></div><h3 style="margin-bottom:12px"><?= h($b['model']) ?></h3>
  <div class="cta"><b style="font:700 15px var(--m)"><?= peso($b['hourly_rate']) ?>/hr</b>
    <div class="row" style="flex-wrap:nowrap"><button class="btn light sm" data-open="bikeDlg" data-title="Edit bicycle" data-json="<?= bike_json($b) ?>">Edit</button>
    <form method="post" data-confirm="Delete <?= h($b['bike_id']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="bike_id" value="<?= h($b['bike_id']) ?>"><button class="btn light sm">Delete</button></form></div></div>
</article><?php endforeach; ?></div>
<?php else: ?>
<div class="tw"><table><thead><tr><th>Photo</th><th>Bike ID</th><th>Model</th><th>Category</th><th>Color</th><th>Rate</th><th>Late fee</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $b): ?><tr><td><img class="thumb" src="<?= h(bike_photo($b['photo'], $b['category'])) ?>" alt="<?= h($b['model']) ?>" width="72" height="45" loading="lazy"></td><td class="mono"><b><?= h($b['bike_id']) ?></b></td><td><?= h($b['model']) ?></td><td><?= h($b['category']) ?></td><td><?= h($b['color']) ?></td><td><?= peso($b['hourly_rate']) ?></td><td><?= peso($b['late_fee_per_hour']) ?></td><td><span class="tag <?= h($b['status']) ?>"><?= h($b['status']) ?></span></td>
<td class="row"><button class="btn light sm" data-open="bikeDlg" data-title="Edit bicycle" data-json="<?= bike_json($b) ?>">Edit</button>
<form method="post" data-confirm="Delete <?= h($b['bike_id']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="bike_id" value="<?= h($b['bike_id']) ?>"><button class="btn light sm">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php if (!$rows): ?><p class="empty">No bicycles match your search.</p><?php endif; ?>
<?= pager($total, $per, $page, $extra) ?></section>
<dialog id="bikeDlg"><h2>Add bicycle</h2><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="bike_id">
  <img data-prev class="bphoto" alt="Current bike picture" width="320" height="200" style="display:none">
  <div class="cols"><label class="field"><span>Brand</span><input name="brand" required maxlength="40"></label><label class="field"><span>Model name</span><input name="model_name" required maxlength="50"></label></div>
  <div class="cols"><label class="field"><span>Category</span><select name="category"><option>Mountain</option><option>Hybrid</option><option>City</option></select></label>
  <label class="field"><span>Color</span><input name="color" required maxlength="20" placeholder="e.g., Red"></label></div>
  <div class="cols"><label class="field"><span>Hourly rate (₱)</span><input name="hourly_rate" type="number" min="20" max="2000" step="0.01" value="120" required></label>
  <label class="field"><span>Late fee per hour (₱)</span><input name="late_fee_per_hour" type="number" min="0" max="2000" step="0.01" value="60" required></label></div>
  <label class="field"><span>Status (ignored while rented)</span><select name="status"><option value="available">Available</option><option value="maintenance">Maintenance</option></select></label>
  <label class="field"><span>Upload a real photo (optional · JPG/PNG/WebP · max 2 MB)</span><input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp"></label>
  <div class="row"><button class="btn amber">Save</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>
<?php admin_close();
