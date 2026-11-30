<?php
// ---- UPDATED login.php ----
require __DIR__ . '/includes/bootstrap.php';
if ($cu = current_user()) redirect(BASE . ($cu['role'] === 'admin' ? '/admin/' : '/rider/'));
$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email'));
    $pw = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pw === '') {
        $err = 'Enter a valid email and your password.';
    } else {
        $st = db()->prepare('SELECT user_id, password_hash, role, status FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && $u['status'] === 'active' && password_verify($pw, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $u['user_id'];
            redirect(BASE . ($u['role'] === 'admin' ? '/admin/' : '/rider/'));
        }
        usleep(400000);
        $err = 'Email or password is incorrect, or the account is suspended.';
    }
}
page_open('Sign in', 'auth'); ?>
<div class="acard">
  <section class="aleft">
    <div class="row sb"><?= brand('CITY BIKE RENTALS') ?><span class="ok-tag">● BIKES AVAILABLE</span></div>
    <div class="mono eyebrow">RIDE IN MINUTES</div>
    <h1>Your next ride is <em>unlocked</em> in seconds.</h1>
    <p>Reserve mountain, hybrid, or city bikes online and track your ride in real time.</p>
    <div style="margin: 14px 0; text-align: center;">
      <img src="<?= BASE ?>/assets/img/bikes/bike_001.svg" alt="Featured Bicycle" style="max-height: 120px; width: auto; filter: drop-shadow(0 8px 16px rgba(0,0,0,.45));">
    </div>
    <div class="tiles cols">
      <div class="tile"><b class="mono c-am">Live Ride Timer</b><span>Track your pass &amp; return time easily</span></div>
      <div class="tile"><b class="mono c-gr">105+ Ready Bikes</b><span>Inspected daily for a smooth ride</span></div>
    </div>
  </section>
  <section class="aright">
    <div class="mono mut">WELCOME TO BIKERENT</div>
    <h2>Sign In</h2><p class="mut" style="margin:0 0 18px">Enter your email and password to start riding.</p>
    <?php if ($err): ?><div class="err" role="alert"><?= h($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <label class="field"><span>Email address</span><input type="email" name="email" value="<?= h($email) ?>" placeholder="you@example.com" required autocomplete="email"></label>
      <label class="field"><span>Password</span><input type="password" name="password" placeholder="••••••••" required autocomplete="current-password"></label>
      <button class="btn amber block">Start Riding →</button>
    </form>
    <div class="alt">New to BikeRent? <a href="<?= BASE ?>/register.php">Create a Free Account</a></div>
  </section>
</div>
<?php page_close();