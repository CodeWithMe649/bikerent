<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); $pdo = db();
$st = $pdo->prepare("SELECT SUM(status='active') active, SUM(status='returned') done, SUM(status='reserved') reserved FROM rentals WHERE user_id = ?");
$st->execute([$me['user_id']]); $s = $st->fetch();

$resStmt = $pdo->prepare("SELECT r.rental_id, r.bike_id, r.start_time, r.due_time, r.hours_booked, r.total_amount, b.model, b.color, p.reference_no, p.amount AS deposit_paid
                          FROM rentals r
                          JOIN bicycles b ON b.bike_id = r.bike_id
                          LEFT JOIN payments p ON p.rental_id = r.rental_id
                          WHERE r.user_id = ? AND r.status = 'reserved'
                          ORDER BY r.start_time ASC");
$resStmt->execute([$me['user_id']]);
$myReservations = $resStmt->fetchAll();

// Fetch bike maintenance / replaced-parts history from issue_reports
$histStmt = $pdo->query("SELECT bike_id, issue_type, description, status FROM issue_reports ORDER BY reported_at DESC");
$bikeHistory = [];
foreach ($histStmt->fetchAll() as $hr) {
    $label = ucfirst($hr['issue_type']) . ' (' . $hr['status'] . '): ' . $hr['description'];
    $bikeHistory[$hr['bike_id']][] = $label;
}

$free = (int)$pdo->query("SELECT COUNT(*) FROM bicycles WHERE status='available'")->fetchColumn();
$bikes = $pdo->query("SELECT bike_id, brand, model_name, model, category, color, photo, hourly_rate, late_fee_per_hour FROM bicycles WHERE status='available' ORDER BY bike_id DESC")->fetchAll();
$defaultPickup = date('Y-m-d\TH:i', strtotime('+1 hour'));
rider_open('index.php', 'Browse Bikes'); ?>
<section class="hero">
  <div class="row sb">
    <div><div class="mono c-am">WELCOME BACK · <?= date('h:i:s A') ?></div><h2 style="margin-top:6px;font-size:26px">Ready to ride, <span class="c-am"><?= h($me['full_name']) ?></span>?</h2></div>
    <div class="row"><button class="btn ghost" data-open="reportDlg">Report a Problem</button><a class="btn amber" href="#catalog">Pick a Bike ↓</a></div>
  </div>
  <div class="stats">
    <div class="stat"><span class="mono">Riding now</span><b class="c-am"><?= (int)$s['active'] ?></b></div>
    <div class="stat"><span class="mono">Reserved</span><b class="c-am"><?= (int)$s['reserved'] ?></b></div>
    <div class="stat"><span class="mono">Past rides</span><b class="c-gr"><?= (int)$s['done'] ?></b></div>
    <div class="stat"><span class="mono">Bikes ready</span><b><?= $free ?></b></div>
  </div>
</section>

<?php foreach ($myReservations as $myRes): ?>
<section class="hero" style="margin-top:16px;border:1px solid var(--am)">
  <div class="row sb">
    <div>
      <div class="mono c-am">PENDING RESERVATION · <?= h($myRes['rental_id']) ?></div>
      <h3 style="margin-top:4px"><?= h($myRes['model']) ?> (<?= h($myRes['bike_id']) ?> · <?= h($myRes['color']) ?>)</h3>
      <p class="mut" style="margin-top:4px">
        Pickup: <b><?= date('M j, Y · g:i A', strtotime($myRes['start_time'])) ?></b> ·
        Duration: <b><?= (int)$myRes['hours_booked'] ?> hr(s)</b> ·
        Est. Total: <b><?= peso($myRes['total_amount']) ?></b>
        <?php if (!empty($myRes['reference_no'])): ?>
          · GCash Downpayment: <b><?= peso($myRes['deposit_paid']) ?></b> (Ref: <code><?= h($myRes['reference_no']) ?></code> · Non-refundable)
        <?php endif; ?>
      </p>
    </div>
    <form method="post" action="<?= BASE ?>/rider/rent.php" onsubmit="return confirm('Cancel this reservation? Note: Reservation downpayments are non-refundable.');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="cancel_reservation">
      <input type="hidden" name="rental_id" value="<?= h($myRes['rental_id']) ?>">
      <button class="btn light">Cancel Reservation</button>
    </form>
  </div>
</section>
<?php endforeach; ?>

<section class="cat" id="catalog">
  <div><h3>Available Bikes</h3><span class="mut">Choose any available bike below to rent now or reserve ahead</span></div>
  <div class="row"><input id="cs" type="search" placeholder="Search bike name, color, or code…" aria-label="Search bikes">
    <div class="chips"><button class="on" data-cat="">All</button><button data-cat="Mountain">Mountain</button><button data-cat="Hybrid">Hybrid</button><button data-cat="City">City</button></div></div>
</section>
<div class="bikes">
<?php foreach ($bikes as $b):
  $img = bike_photo($b['photo'], $b['category']);
  $histList = $bikeHistory[$b['bike_id']] ?? [];
  $histText = $histList ? implode('; ', array_slice($histList, 0, 5)) : 'None (no replaced parts or reported issues)';
?>
  <article class="bike" data-q="<?= h(strtolower($b['bike_id'] . ' ' . $b['model'] . ' ' . $b['color'])) ?>" data-cat="<?= h($b['category']) ?>">
    <img class="bphoto" src="<?= h($img) ?>" alt="<?= h($b['model'] . ', ' . $b['color']) ?>" width="320" height="200" loading="lazy">
    <div class="top"><span class="bid"><?= h($b['bike_id']) ?></span><span class="tag available">Ready</span></div>
    <div class="mono mut" style="margin-top:12px"><?= h($b['category']) ?> · <?= h($b['color']) ?></div><h3><?= h($b['model']) ?></h3>
    <div class="cta"><div><div class="mono mut">Price per hour</div><b style="font:700 18px var(--m)"><?= peso($b['hourly_rate']) ?>/hr</b></div>
      <div class="row" style="flex-wrap:nowrap">
        <button class="btn light" onclick="showBikeHistory(<?= h(json_encode($histText)) ?>)" data-specs="<?= h(json_encode(['id' => $b['bike_id'], 'model' => $b['model'], 'brand' => $b['brand'], 'category' => $b['category'], 'color' => $b['color'], 'rate' => peso($b['hourly_rate']) . '/hr', 'late' => peso($b['late_fee_per_hour']) . '/hr', 'img' => $img])) ?>">Details</button>
        <button class="btn amber" data-open="rentDlg" data-bike="<?= h($b['bike_id']) ?>" data-model="<?= h($b['model']) ?>" data-rate="<?= h($b['hourly_rate']) ?>" onclick="window.currentBikeRate = <?= (float)$b['hourly_rate'] ?>; toggleReserveUI();">Book / Reserve</button>
      </div></div>
  </article>
<?php endforeach; ?>
</div>
<p id="cnone" class="empty" hidden>No bikes match your search. Try another bike name, color, or category.</p>
<?php if (!$bikes): ?><p class="empty">All bikes are currently reserved or out on rides. Please check back soon!</p><?php endif; ?>

<dialog id="specsDlg"><img id="specImg" class="bphoto" alt="" width="320" height="200">
  <h2 data-f="model" style="margin-top:12px"></h2>
  <dl class="specs">
    <dt>Bike Code</dt><dd data-f="id"></dd>
    <dt>Brand</dt><dd data-f="brand"></dd>
    <dt>Style</dt><dd data-f="category"></dd>
    <dt>Color</dt><dd data-f="color"></dd>
    <dt>Price per hour</dt><dd data-f="rate"></dd>
    <dt>Overtime rate</dt><dd data-f="late"></dd>
    <dt>Bike History / Replaced Parts</dt><dd id="specHistory">None</dd>
  </dl>
  <div class="row"><button class="btn amber" id="specRent">Rent or Reserve</button><button class="btn light" data-close>Close</button></div></dialog>

<dialog id="rentDlg"><h2>Book <span id="rentName"></span></h2>
  <form method="post" action="<?= BASE ?>/rider/rent.php" id="rentForm"><?= csrf_field() ?><input type="hidden" name="bike_id">
    <label class="field"><span>Booking Type</span>
      <select name="action" id="bookMode" onchange="toggleReserveUI()">
        <option value="rent">Rent Now (Start riding immediately)</option>
        <option value="reserve">Reserve for Later (50% GCash downpayment required)</option>
      </select>
    </label>
    <label class="field" id="pickupWrap" hidden><span>Pickup Date &amp; Time</span>
      <input type="datetime-local" name="pickup_time" value="<?= h($defaultPickup) ?>">
    </label>
    <label class="field"><span>How long would you like to ride?</span>
      <select name="hours" id="rentHours" onchange="toggleReserveUI()">
        <?php foreach ([1,2,3,4,5,6,8,10,12] as $h): ?><option value="<?= $h ?>"><?= $h ?> hour<?= $h > 1 ? 's' : '' ?></option><?php endforeach; ?>
      </select>
    </label>

    <div id="gcashWrap" hidden style="padding:12px;border:1px solid var(--am);border-radius:8px;margin-bottom:12px;background:rgba(245,158,11,0.08)">
      <div class="mono c-am" style="margin-bottom:4px">GCASH RESERVATION PAYMENT (50% DOWNPAYMENT)</div>
      <p style="margin:0 0 8px;font-size:14px">
        Send at least <b id="minDepositTxt">₱85.00</b> (50% downpayment) to:<br>
        GCash Number: <b style="font-size:16px"><?= GCASH_NUMBER ?></b><br>
        <span style="color:#b45309;font-size:12px"><b>Note:</b> Reservation payments are strictly <b>non-refundable</b>.</span>
      </p>
      <label class="field"><span>Reservation Payment Amount (₱)</span>
        <input type="number" step="0.01" name="deposit_amount" id="depositInput" placeholder="e.g., 85.00">
      </label>
      <label class="field"><span>GCash Reference Number</span>
        <input type="text" name="gcash_ref" id="gcashRefInput" placeholder="Enter 6–30 digit GCash reference no." pattern="[A-Za-z0-9]{6,30}">
      </label>
    </div>

    <p>Estimated total: <b id="rentTotal"></b> <span class="mut">(Max <?= MAX_BIKES_PER_RIDER ?> active/reserved bikes per account.)</span></p>
    <div class="row"><button class="btn amber" id="bookSubmitBtn">Confirm &amp; Start Ride</button><button type="button" class="btn light" data-close>Cancel</button></div>
  </form>
</dialog>

<dialog id="reportDlg"><h2>Report a Bike Problem</h2>
  <form method="post" action="<?= BASE ?>/rider/report.php"><?= csrf_field() ?>
    <label class="field"><span>Bike Code</span><input name="bike_id" placeholder="e.g., BIK20260012" pattern="BIK[0-9]{8}" required></label>
    <div class="cols"><label class="field"><span>What needs fixing?</span><select name="issue_type"><?php foreach (['brake','tire','chain','gears','frame','accessory','other'] as $t): ?><option value="<?= $t ?>"><?= ucfirst($t) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>How urgent is it?</span><select name="severity"><option value="low">Low – minor issue</option><option value="medium">Medium – needs attention</option><option value="high">High – unsafe to ride</option></select></label></div>
    <label class="field"><span>Tell us what happened</span><textarea name="description" rows="3" maxlength="255" required placeholder="Briefly describe the problem…"></textarea></label>
    <div class="row"><button class="btn amber">Submit Report</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>

<script>
window.currentBikeRate = 170;
function showBikeHistory(text) {
  document.getElementById('specHistory').textContent = text;
}
function toggleReserveUI() {
  const isRes = document.getElementById('bookMode').value === 'reserve';
  const hrs = parseInt(document.getElementById('rentHours').value || '1', 10);
  const total = hrs * (window.currentBikeRate || 0);
  const minDep = Math.round(total * <?= MIN_RES_DOWNPAYMENT_RATE ?> * 100) / 100;
  document.getElementById('pickupWrap').hidden = !isRes;
  document.getElementById('gcashWrap').hidden = !isRes;
  document.getElementById('gcashRefInput').required = isRes;
  document.getElementById('depositInput').required = isRes;
  document.getElementById('depositInput').min = minDep.toFixed(2);
  document.getElementById('depositInput').max = total.toFixed(2);
  document.getElementById('depositInput').value = minDep.toFixed(2);
  document.getElementById('minDepositTxt').textContent = '₱' + minDep.toFixed(2);
  document.getElementById('bookSubmitBtn').textContent = isRes ? 'Confirm Reservation' : 'Confirm & Start Ride';
}
</script>
<?php rider_close();