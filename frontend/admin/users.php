<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('admin'); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action');
    try {
        if ($a === 'save') {
            $id = post('user_id'); $role = post('role'); $stt = post('status'); $pw = (string)($_POST['password'] ?? '');
            $c = validate_person($_POST);
            if (!in_array($role, ['admin', 'rider'], true) || !in_array($stt, ['active', 'suspended'], true)) throw new AppError('Invalid role or status.');
            if ($pw !== '' && (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw))) throw new AppError('Password needs 8+ characters with letters and numbers.');
            if ($id === '') {
                if ($pw === '') throw new AppError('Set a password for the new user.');
                with_tx($pdo, function (PDO $pdo) use ($c, $role, $stt, $pw) {
                    $d = $pdo->prepare('SELECT 1 FROM users WHERE email = ? FOR UPDATE'); $d->execute([$c['email']]);
                    if ($d->fetchColumn()) throw new AppError('That email is already registered.');
                    $n = next_id($pdo, 'users', 'user_id', 'USR');
                    $pdo->prepare('INSERT INTO users (user_id,first_name,middle_name,last_name,birth_date,email,mobile_no,password_hash,id_type,id_number,address,role,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                        ->execute([$n, $c['first_name'], $c['middle_name'] ?: null, $c['last_name'], $c['birth_date'], $c['email'], $c['mobile_no'], password_hash($pw, PASSWORD_DEFAULT), $c['id_type'], $c['id_number'], $c['address'], $role, $stt]);
                });
                flash('User created.');
            } else {
                if ($id === $me['user_id']) { $role = 'admin'; $stt = 'active'; }      // you can't lock yourself out
                $pdo->prepare('UPDATE users SET first_name=?, middle_name=?, last_name=?, birth_date=?, email=?, mobile_no=?, id_type=?, id_number=?, address=?, role=?, status=? WHERE user_id=?')
                    ->execute([$c['first_name'], $c['middle_name'] ?: null, $c['last_name'], $c['birth_date'], $c['email'], $c['mobile_no'], $c['id_type'], $c['id_number'], $c['address'], $role, $stt, $id]);
                if ($pw !== '') $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                flash('User updated.');
            }
        } elseif ($a === 'delete') {
            if (post('user_id') === $me['user_id']) throw new AppError('You can’t delete your own account.');
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([post('user_id')]);
            flash('User deleted.');
        }
    } catch (AppError $e) { flash($e->getMessage(), 'err'); }
    catch (PDOException $e) {
        $m = $e->getCode() === '23000' ? ((int)($e->errorInfo[1] ?? 0) === 1062 ? 'That email is already registered.' : 'This user has rental history, so suspend the account instead of deleting it.') : 'Database error. Please retry.';
        flash($m, 'err');
    }
    redirect(BASE . '/admin/users.php');
}
$q = trim((string)($_GET['q'] ?? '')); $page = page_num(); $per = 20; $like = "%$q%";
$c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE full_name LIKE ? OR email LIKE ? OR user_id LIKE ?'); $c->execute([$like, $like, $like]); $total = (int)$c->fetchColumn();
$off = ($page - 1) * $per;
// LEFT JOIN + GROUP BY: trips per user
$st = $pdo->prepare("SELECT u.*, COUNT(r.rental_id) AS trips FROM users u LEFT JOIN rentals r ON r.user_id = u.user_id
                     WHERE u.full_name LIKE ? OR u.email LIKE ? OR u.user_id LIKE ? GROUP BY u.user_id ORDER BY u.user_id LIMIT $per OFFSET $off");
$st->execute([$like, $like, $like]); $rows = $st->fetchAll();
admin_open('users.php', 'Users'); ?>
<div class="row sb" style="margin-bottom:16px"><h1>Users</h1><button class="btn amber" data-open="userDlg" data-title="Add user">+ Add user</button></div>
<section class="card"><header><form class="toolbar" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Search name, email or ID…" type="search"><button class="btn">Search</button></form><span class="mut"><?= $total ?> users</span></header>
<div class="tw"><table><thead><tr><th>User ID</th><th>Name</th><th>Email</th><th>Mobile</th><th>ID</th><th>Role</th><th>Status</th><th>Trips</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td class="mono"><b><?= h($u['user_id']) ?></b></td><td><?= h($u['full_name']) ?></td><td><?= h($u['email']) ?></td><td><?= h($u['mobile_no']) ?></td><td><?= h($u['id_type']) ?></td><td><?= h($u['role']) ?></td><td><span class="tag <?= h($u['status']) ?>"><?= h($u['status']) ?></span></td><td><?= (int)$u['trips'] ?></td>
<td class="row"><button class="btn light sm" data-open="userDlg" data-title="Edit user" data-json="<?= h(json_encode(['user_id' => $u['user_id'], 'first_name' => $u['first_name'], 'middle_name' => $u['middle_name'], 'last_name' => $u['last_name'], 'birth_date' => $u['birth_date'], 'email' => $u['email'], 'mobile_no' => $u['mobile_no'], 'id_type' => $u['id_type'], 'id_number' => $u['id_number'], 'address' => $u['address'], 'role' => $u['role'], 'status' => $u['status']])) ?>">Edit</button>
<?php if ($u['user_id'] !== $me['user_id']): ?><form method="post" data-confirm="Delete <?= h($u['full_name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= h($u['user_id']) ?>"><button class="btn light sm">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="9" class="empty">No users match your search.</td></tr><?php endif; ?></tbody></table></div><?= pager($total, $per, $page, '&q=' . urlencode($q)) ?></section>
<dialog id="userDlg"><h2>Add user</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="user_id">
  <div class="cols3"><label class="field"><span>First name</span><input name="first_name" required></label><label class="field"><span>Middle</span><input name="middle_name"></label><label class="field"><span>Last name</span><input name="last_name" required></label></div>
  <div class="cols"><label class="field"><span>Birth date</span><input name="birth_date" type="date" required></label><label class="field"><span>Mobile</span><input name="mobile_no" placeholder="09171234567" required></label></div>
  <label class="field"><span>Email</span><input name="email" type="email" required></label>
  <div class="cols"><label class="field"><span>ID type</span><select name="id_type"><?php foreach (ID_TYPES as $t): ?><option><?= h($t) ?></option><?php endforeach; ?></select></label><label class="field"><span>ID number</span><input name="id_number" required></label></div>
  <label class="field"><span>Address</span><input name="address" required></label>
  <div class="cols"><label class="field"><span>Role</span><select name="role"><option value="rider">Rider</option><option value="admin">Admin</option></select></label><label class="field"><span>Status</span><select name="status"><option value="active">Active</option><option value="suspended">Suspended</option></select></label></div>
  <label class="field"><span>Password (leave blank to keep current)</span><input name="password" type="password" autocomplete="new-password"></label>
  <div class="row"><button class="btn amber">Save</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>
<?php admin_close();
