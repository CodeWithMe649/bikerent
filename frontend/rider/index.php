<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); $pdo = db();
$st = $pdo->prepare("SELECT SUM(status='active') active, SUM(status='returned') done FROM rentals WHERE user_id = ?");
$st->execute([$me['user_id']]); $s = $st->fetch();
$free = (int)$pdo->query("SELECT COUNT(*) FROM bicycles WHERE status='available'")->fetchColumn();
$bikes = $pdo->query("SELECT bike_id, brand, model_name, model, category, color, photo, hourly_rate, late_fee_per_hour FROM bicycles WHERE status='available' ORDER BY bike_id DESC")->fetchAll();
rider_open('index.php', 'Browse Bikes'); ?>
<section class="hero">
  <div class="row sb">
    <div><div class="mono c-am">WELCOME BACK · <?= date('h:i:s A') ?></div><h2 style="margin-top:6px;font-size:26px">Ready to ride, <span class="c-am"><?= h($me['full_name']) ?></span>?</h2></div>
    <div class="row"><button class="btn ghost" data-open="reportDlg">Report a Problem</button><a class="btn amber" href="#catalog">Pick a Bike ↓</a></div>
  </div>
  <div class="stats">
    <div class="stat"><span class="mono">Riding now</span><b class="c-am"><?= (int)$s['active'] ?></b></div>
    <div class="stat"><span class="mono">Past rides</span><b class="c-gr"><?= (int)$s['done'] ?></b></div>
    <div class="stat"><span class="mono">Bikes ready</span><b><?= $free ?></b></div>
  </div>
</section>
<section class="cat" id="catalog">
  <div><h3>Available Bikes</h3><span class="mut">Choose any available bike below to start riding right away</span></div>
  <div class="row"><input id="cs" type="search" placeholder="Search bike name, color, or code…" aria-label="Search bikes">
    <div class="chips"><button class="on" data-cat="">All</button><button data-cat="Mountain">Mountain</button><button data-cat="Hybrid">Hybrid</button><button data-cat="City">City</button></div></div>
</section>
<div class="bikes">
<?php foreach ($bikes as $b): $img = bike_photo($b['photo'], $b['category']); ?>
  <article class="bike" data-q="<?= h(strtolower($b['bike_id'] . ' ' . $b['model'] . ' ' . $b['color'])) ?>" data-cat="<?= h($b['category']) ?>">
    <img class="bphoto" src="<?= h($img) ?>" alt="<?= h($b['model'] . ', ' . $b['color']) ?>" width="320" height="200" loading="lazy">
    <div class="top"><span class="bid"><?= h($b['bike_id']) ?></span><span class="tag available">Ready</span></div>
    <div class="mono mut" style="margin-top:12px"><?= h($b['category']) ?> · <?= h($b['color']) ?></div><h3><?= h($b['model']) ?></h3>
    <div class="cta"><div><div class="mono mut">Price per hour</div><b style="font:700 18px var(--m)"><?= peso($b['hourly_rate']) ?>/hr</b></div>
      <div class="row" style="flex-wrap:nowrap"><button class="btn light" data-specs="<?= h(json_encode(['id' => $b['bike_id'], 'model' => $b['model'], 'brand' => $b['brand'], 'category' => $b['category'], 'color' => $b['color'], 'rate' => peso($b['hourly_rate']) . '/hr', 'late' => peso($b['late_fee_per_hour']) . '/hr', 'img' => $img])) ?>">Details</button>
      <button class="btn amber" data-open="rentDlg" data-bike="<?= h($b['bike_id']) ?>" data-model="<?= h($b['model']) ?>" data-rate="<?= h($b['hourly_rate']) ?>">Rent Now</button></div></div>
  </article>
<?php endforeach; ?>
</div>
<p id="cnone" class="empty" hidden>No bikes match your search. Try another bike name, color, or category.</p>
<?php if (!$bikes): ?><p class="empty">All bikes are currently out on rides. Please check back soon!</p><?php endif; ?>

<dialog id="specsDlg"><img id="specImg" class="bphoto" alt="" width="320" height="200">
  <h2 data-f="model" style="margin-top:12px"></h2>
  <dl class="specs"><dt>Bike Code</dt><dd data-f="id"></dd><dt>Brand</dt><dd data-f="brand"></dd><dt>Style</dt><dd data-f="category"></dd><dt>Color</dt><dd data-f="color"></dd><dt>Price per hour</dt><dd data-f="rate"></dd><dt>Overtime rate</dt><dd data-f="late"></dd></dl>
  <div class="row"><button class="btn amber" id="specRent">Rent this bike</button><button class="btn light" data-close>Close</button></div></dialog>
<dialog id="rentDlg"><h2>Rent <span id="rentName"></span></h2>
  <form method="post" action="<?= BASE ?>/rider/rent.php" id="rentForm"><?= csrf_field() ?><input type="hidden" name="bike_id">
    <label class="field"><span>How long would you like to ride?</span><select name="hours"><?php foreach ([1,2,3,4,5,6,8,10,12] as $h): ?><option value="<?= $h ?>"><?= $h ?> hour<?= $h > 1 ? 's' : '' ?></option><?php endforeach; ?></select></label>
    <p>Estimated total: <b id="rentTotal"></b> <span class="mut">(Pay at the station when you return. Returning late adds an hourly overtime fee.)</span></p>
    <div class="row"><button class="btn amber">Confirm &amp; Start Ride</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>
<dialog id="reportDlg"><h2>Report a Bike Problem</h2>
  <form method="post" action="<?= BASE ?>/rider/report.php"><?= csrf_field() ?>
    <label class="field"><span>Bike Code</span><input name="bike_id" placeholder="e.g., BIK20260012" pattern="BIK[0-9]{8}" required></label>
    <div class="cols"><label class="field"><span>What needs fixing?</span><select name="issue_type"><?php foreach (['brake','tire','chain','gears','frame','accessory','other'] as $t): ?><option value="<?= $t ?>"><?= ucfirst($t) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>How urgent is it?</span><select name="severity"><option value="low">Low – minor issue</option><option value="medium">Medium – needs attention</option><option value="high">High – unsafe to ride</option></select></label></div>
    <label class="field"><span>Tell us what happened</span><textarea name="description" rows="3" maxlength="255" required placeholder="Briefly describe the problem…"></textarea></label>
    <div class="row"><button class="btn amber">Submit Report</button><button type="button" class="btn light" data-close>Cancel</button></div></form></dialog>
<?php rider_close();
