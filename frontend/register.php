<?php
// ---- UPDATED register.php ----
require __DIR__ . '/../backend/includes/bootstrap.php';
if (current_user()) redirect(BASE . '/');
$err = '';
$v = ['first_name' => '', 'middle_name' => '', 'last_name' => '', 'birth_date' => '', 'email' => '', 'mobile_no' => '', 'id_type' => '', 'id_number' => '', 'address' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = post($k);
    $pw = (string)($_POST['password'] ?? '');
    try {
        $c = validate_person($_POST);
        if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) throw new AppError('Password needs 8+ characters with letters and numbers.');
        $uid = with_tx(db(), function (PDO $pdo) use ($c, $pw) {
            $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ? FOR UPDATE');
            $st->execute([$c['email']]);
            if ($st->fetchColumn()) throw new AppError('That email already has an account. Sign in instead.');
            $id = next_id($pdo, 'users', 'user_id', 'USR');
            $pdo->prepare("INSERT INTO users (user_id,first_name,middle_name,last_name,birth_date,email,mobile_no,password_hash,id_type,id_number,address,role,status)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?, 'rider','active')")
                ->execute([$id, $c['first_name'], $c['middle_name'] ?: null, $c['last_name'], $c['birth_date'], $c['email'], $c['mobile_no'],
                           password_hash($pw, PASSWORD_DEFAULT), $c['id_type'], $c['id_number'], $c['address']]);
            return $id;
        });
        session_regenerate_id(true);
        $_SESSION['uid'] = $uid;
        flash("Welcome aboard! Your Rider ID is $uid.");
        redirect(BASE . '/rider/');
    } catch (AppError $e) { $err = $e->getMessage(); }
    catch (PDOException $e) { $err = 'Could not create the account right now. Please try again.'; }
}
page_open('Create account', 'auth'); ?>
<div class="acard">
  <section class="aleft">
    <?= brand('FREE RIDER PASS') ?>
    <div class="mono eyebrow" style="margin-top:14px">QUICK 1-MINUTE SIGNUP</div>
    <h1>Ride today with <em>zero deposit</em>.</h1>
    <p>Verify your ID once and unlock instant checkouts across our entire bicycle fleet.</p>
    <div style="margin: 14px 0; text-align: center;">
      <img src="<?= BASE ?>/assets/img/bikes/bike_038.svg" alt="BikeRent Fleet" style="max-height: 115px; width: auto; filter: drop-shadow(0 8px 16px rgba(0,0,0,.45));">
    </div>
    <div class="tiles">
      <div class="tile"><b>1 Valid ID Only</b><span>PhilSys, Driver’s License, School ID, or Passport</span></div>
      <div class="tile"><b>Instant Checkout</b><span>Book any available bike right after signing up</span></div>
    </div>
    <div class="mono" style="color:#9ca3af">SAFE • FAST • FREE TO JOIN</div>
  </section>
  <section class="aright">
    <h2>Create Rider Account</h2><p class="mut" style="margin:0 0 16px">Fill in your details below to get your Rider Pass.</p>
    <?php if ($err): ?><div class="err" role="alert"><?= h($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="cols3">
        <label class="field"><span>First name</span><input name="first_name" value="<?= h($v['first_name']) ?>" required autocomplete="given-name"></label>
        <label class="field"><span>Middle name <i class="mut">(optional)</i></span><input name="middle_name" value="<?= h($v['middle_name']) ?>" autocomplete="additional-name"></label>
        <label class="field"><span>Last name</span><input name="last_name" value="<?= h($v['last_name']) ?>" required autocomplete="family-name"></label>
      </div>
      <div class="cols">
        <label class="field"><span>Birth date</span><input type="date" name="birth_date" value="<?= h($v['birth_date']) ?>" required autocomplete="bday"></label>
        <label class="field"><span>Mobile number</span><input name="mobile_no" value="<?= h($v['mobile_no']) ?>" placeholder="09171234567" inputmode="tel" required></label>
      </div>
      <label class="field"><span>Email address</span><input type="email" name="email" value="<?= h($v['email']) ?>" placeholder="you@example.com" required autocomplete="email"></label>
      <div class="cols">
        <label class="field"><span>Valid ID type</span><select name="id_type" required><option value="">Choose ID…</option><?php foreach (ID_TYPES as $t): ?><option<?= $v['id_type'] === $t ? ' selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>ID number</span><input name="id_number" value="<?= h($v['id_number']) ?>" required></label>
      </div>
      <label class="field"><span>Address</span><input name="address" value="<?= h($v['address']) ?>" placeholder="Street, Barangay, City" required autocomplete="street-address"></label>
      <label class="field"><span>Create password <i class="mut">(8+ chars, letters &amp; numbers)</i></span><input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
      <button class="btn amber block">Get My Rider Pass →</button>
    </form>
    <div class="alt">Already have an account? <a href="<?= BASE ?>/login.php">Sign in here</a></div>
  </section>
</div>
<?php page_close();
