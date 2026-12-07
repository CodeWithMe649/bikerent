<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('admin'); $pdo = db();
$s = $pdo->query("SELECT COUNT(*) total, SUM(status='available') ready, SUM(status='reserved') reserved, SUM(status='rented') rented, SUM(status='maintenance') maint FROM bicycles")->fetch();
$riders = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='rider'")->fetchColumn();
$rev = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid'")->fetchColumn();

// SQL JOIN: active rentals + rider + bike
$queue = $pdo->query("SELECT r.rental_id, r.due_time, r.hours_booked, u.full_name, u.mobile_no, b.bike_id, b.model, b.category, b.photo
                      FROM rentals r JOIN users u ON u.user_id = r.user_id JOIN bicycles b ON b.bike_id = r.bike_id
                      WHERE r.status = 'active' ORDER BY r.due_time")->fetchAll();

// SQL JOIN: pending reservations + rider + bike
$reservations = $pdo->query("SELECT r.rental_id, r.start_time, r.hours_booked, u.full_name, u.mobile_no, b.bike_id, b.model, b.category, b.photo
                             FROM rentals r JOIN users u ON u.user_id = r.user_id JOIN bicycles b ON b.bike_id = r.bike_id
                             WHERE r.status = 'reserved' ORDER BY r.start_time ASC")->fetchAll();

$ledger = $pdo->query('SELECT r.rental_id, r.status, b.bike_id FROM rentals r JOIN bicycles b ON b.bike_id = r.bike_id ORDER BY r.start_time DESC LIMIT 6')->fetchAll();
$freeBikes = $pdo->query("SELECT bike_id, model, hourly_rate FROM bicycles WHERE status='available' ORDER BY bike_id")->fetchAll();
$riderList = $pdo->query("SELECT user_id, full_name FROM users WHERE role='rider' AND status='active' ORDER BY full_name")->fetchAll();
$tot = max(1, (int)$s['total']); $pct = fn($n) => round($n / $tot * 100, 1);
$defaultPickup = date('Y-m-d\TH:i', strtotime('+1 hour'));
admin_open('index.php', 'Dashboard'); ?>
<section class="hero">
  <div class="row sb">
    <div class="row"><span class="logo" style="background:#26262b;color:var(--amber);width:46px;height:46px;font-weight:800">HQ</span>
      <div><h2>Station Desk <span class="ok-tag">OPEN</span></h2><span class="sub">Staff on duty: <b><?= h($me['full_name']) ?></b> · <?= date('h:i A') ?></span></div></div>
    <div class="row"><a class="btn ghost" href="<?= BASE ?>/admin/bicycles.php">Manage Bikes</a><button class="btn amber" data-open="dispatchDlg">+ New Rental / Reservation</button></div>
  </div>
  <div class="stats">
    <div class="stat"><span class="mono">Bikes Ready</span><b><?= (int)$s['ready'] ?> <small>/ <?= (int)$s['total'] ?> total</small></b></div>
    <div class="stat"><span class="mono">Reserved</span><b class="c-am"><?= (int)$s['reserved'] ?></b></div>
    <div class="stat"><span class="mono">Out on Ride</span><b class="c-am"><?= (int)$s['rented'] ?> <small>(<?= (int)$s['maint'] ?> in repair)</small></b></div>
    <div class="stat"><span class="mono">Total Earnings</span><b class="c-gr"><?= peso($rev) ?></b></div>
  </div>
</section>
<div class="grid2">
  <div>
    <section class="card">
      <header><div class="row"><h3>Bikes Currently Out</h3><span class="count"><?= count($queue) ?></span></div>
        <div class="row"><input id="qf" type="search" placeholder="Search bike or rider…" aria-label="Filter queue" style="width:210px">
          <div class="seg"><button class="on" data-qs="all">All</button><button data-qs="overdue">Late</button><button data-qs="ontime">On Time</button></div></div></header>
      <?php foreach ($queue as $q): ?>
      <div class="qi" data-q="<?= h(strtolower($q['bike_id'] . ' ' . $q['full_name'] . ' ' . $q['rental_id'])) ?>" data-state="ontime">
        <div class="row"><img class="thumb" src="<?= h(bike_photo($q['photo'], $q['category'])) ?>" alt="" width="72" height="45" loading="lazy"><span class="bid"><?= h($q['bike_id']) ?></span><div><b><?= h($q['full_name']) ?></b> <span class="mono mut"><?= h($q['rental_id']) ?></span>
          <div class="mut"><?= h($q['mobile_no']) ?> · <?= h($q['model']) ?></div></div></div>
        <div class="row"><div class="due" data-due="<?= strtotime($q['due_time']) ?>"></div>
          <button class="btn" data-open="settleDlg" data-title="Return &amp; Pay — <?= h($q['rental_id']) ?>" data-json="<?= h(json_encode(['rental_id' => $q['rental_id']])) ?>">Return &amp; Pay</button></div>
      </div>
      <?php endforeach; ?>
      <p id="qnone" class="empty" <?= $queue ? 'hidden' : '' ?>>No active rides match your search. Clear the filter or start a walk-in rental.</p>
    </section>

    <section class="card" style="margin-top:16px">
      <header><div class="row"><h3>Pending Reservations</h3><span class="count"><?= count($reservations) ?></span></div></header>
      <?php foreach ($reservations as $res): ?>
      <div class="qi">
        <div class="row"><img class="thumb" src="<?= h(bike_photo($res['photo'], $res['category'])) ?>" alt="" width="72" height="45" loading="lazy"><span class="bid"><?= h($res['bike_id']) ?></span><div><b><?= h($res['full_name']) ?></b> <span class="mono mut"><?= h($res['rental_id']) ?></span>
          <div class="mut"><?= h($res['mobile_no']) ?> · <?= h($res['model']) ?> (<?= (int)$res['hours_booked'] ?> hr)</div>
          <div class="mono c-am" style="font-size:12px;margin-top:2px">Pickup: <?= date('M j, Y · g:i A', strtotime($res['start_time'])) ?></div></div></div>
        <div class="row">
          <form method="post" action="<?= BASE ?>/admin/dispatch.php" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="start_reservation">
            <input type="hidden" name="rental_id" value="<?= h($res['rental_id']) ?>">
            <button class="btn amber">Start Ride</button>
          </form>
          <form method="post" action="<?= BASE ?>/admin/dispatch.php" style="display:inline" onsubmit="return confirm('Cancel this reservation?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel_reservation">
            <input type="hidden" name="rental_id" value="<?= h($res['rental_id']) ?>">
            <button class="btn light">Cancel</button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$reservations): ?><p class="empty">No pending reservations right now.</p><?php endif; ?>
    </section>
  </div>

  <div>
    <section class="card alloc"><div class="row sb"><b class="mono">BIKE AVAILABILITY</b><b class="mono"><?= round($s['rented'] / $tot * 100) ?>% Rented</b></div>
      <div class="bar"><i style="width:<?= $pct($s['ready']) ?>%;background:var(--grn)"></i><i style="width:<?= $pct($s['reserved']) ?>%;background:#3b82f6"></i><i style="width:<?= $pct($s['rented']) ?>%;background:var(--amber)"></i><i style="width:<?= $pct($s['maint']) ?>%;background:var(--red)"></i></div>
      <div class="legend"><span><i class="dot" style="background:var(--grn)"></i>Ready to Rent</span><b><?= (int)$s['ready'] ?></b></div>
      <div class="legend"><span><i class="dot" style="background:#3b82f6"></i>Reserved</span><b><?= (int)$s['reserved'] ?></b></div>
      <div class="legend"><span><i class="dot" style="background:var(--amber)"></i>Out on a Ride</span><b><?= (int)$s['rented'] ?></b></div>
      <div class="legend"><span><i class="dot" style="background:var(--red)"></i>In Repair</span><b><?= (int)$s['maint'] ?></b></div></section>
    <section class="card" style="margin-top:16px"><header><b class="mono">RECENT RIDES</b><a href="<?= BASE ?>/admin/transactions.php"><b>View All Payments →</b></a></header>
      <?php foreach ($ledger as $l): ?><div class="led"><div><b class="mono"><?= h($l['bike_id']) ?></b> <span class="mono mut"><?= h($l['rental_id']) ?></span><br><a href="<?= BASE ?>/receipt.php?id=<?= h($l['rental_id']) ?>">View Receipt</a></div><span class="tag <?= h($l['status']) ?>"><?= h($l['status']) ?></span></div><?php endforeach; ?></section>
  </div>
</div>

<dialog id="settleDlg"><h2>Return Bike &amp; Collect Payment</h2>
  <form method="post" action="<?= BASE ?>/admin/settle.php" id="settleForm"><?= csrf_field() ?><input type="hidden" name="rental_id">
    <p class="mut" style="margin-top:0">Any late fee is added automatically based on the return time.</p>
    <div class="cols"><label class="field"><span>Payment method</span><select name="payment_type" id="payType"><option value="cash">Cash</option><option value="gcash">GCash</option></select></label>
    <label class="field"><span>GCash reference no.</span><input name="reference_no" id="payRef" maxlength="30" placeholder="Required for GCash" disabled></label></div>
    <div class="cols"><label class="field"><span>Bike condition</span><select name="return_condition" id="retCond"><option value="good">Good condition</option><option value="minor_damage">Minor damage</option><option value="major_damage">Major damage</option></select></label>
    <label class="field"><span>Repair / damage fee (₱)</span><input name="damage_fee" id="dmgFee" type="number" min="0" max="50000" step="0.01" value="0" disabled></label></div>
    <p class="mut" style="font-size:12px">Note: Damaged bikes are automatically marked "In Repair" until fixed.</p>
    <div class="row"><button class="btn amber">Complete Return &amp; Pay</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>

<dialog id="dispatchDlg"><h2>New Walk-In Rental or Reservation</h2>
  <form method="post" action="<?= BASE ?>/admin/dispatch.php"><?= csrf_field() ?>
    <label class="field"><span>Booking Type</span>
      <select name="action" onchange="document.getElementById('adminPickupWrap').hidden = (this.value !== 'reserve'); document.getElementById('adminDispatchBtn').textContent = (this.value === 'reserve' ? 'Create Reservation' : 'Start Rental');">
        <option value="rent">Walk-In Rental (Start immediately)</option>
        <option value="reserve">Reservation (Schedule pickup for rider)</option>
      </select>
    </label>
    <label class="field"><span>Rider</span><select name="user_id" required><option value="">Choose a rider…</option><?php foreach ($riderList as $r): ?><option value="<?= h($r['user_id']) ?>"><?= h($r['full_name']) ?> (<?= h($r['user_id']) ?>)</option><?php endforeach; ?></select></label>
    <label class="field"><span>Available Bike</span><select name="bike_id" required><option value="">Choose a bike…</option><?php foreach ($freeBikes as $b): ?><option value="<?= h($b['bike_id']) ?>"><?= h($b['bike_id']) ?> · <?= h($b['model']) ?> · <?= peso($b['hourly_rate']) ?>/hr</option><?php endforeach; ?></select></label>
    <label class="field" id="adminPickupWrap" hidden><span>Pickup Date &amp; Time</span>
      <input type="datetime-local" name="pickup_time" value="<?= h($defaultPickup) ?>">
    </label>
    <label class="field"><span>Rental Duration (Hours)</span><select name="hours"><?php foreach ([1,2,3,4,5,6,8,10,12] as $h): ?><option value="<?= $h ?>"><?= $h ?> <?= $h === 1 ? 'hour' : 'hours' ?></option><?php endforeach; ?></select></label>
    <div class="row"><button class="btn amber" id="adminDispatchBtn">Start Rental</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>
<?php admin_close();