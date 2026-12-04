<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider');
$st = db()->prepare("SELECT r.rental_id, r.start_time, r.due_time, r.hours_booked, r.total_amount, b.bike_id, b.model, b.category, b.color, b.photo, b.late_fee_per_hour
                     FROM rentals r JOIN bicycles b ON b.bike_id = r.bike_id WHERE r.user_id = ? AND r.status = 'active'");
$st->execute([$me['user_id']]); $r = $st->fetch();
rider_open('ride.php', 'My Active Ride'); ?>
<h1 style="margin:10px 0 18px">My Active Ride</h1>
<?php if ($r): ?>
<section class="hero ride"><img class="bphoto" src="<?= h(bike_photo($r['photo'], $r['category'])) ?>" alt="<?= h($r['model']) ?>" width="320" height="200">
 <div><div class="row sb"><div><span class="bid"><?= h($r['bike_id']) ?></span> <b style="margin-left:8px;font-size:18px"><?= h($r['model']) ?></b>
  <div class="mut" style="margin-top:8px">Started <?= date('M j, g:i A', strtotime($r['start_time'])) ?> · <?= (int)$r['hours_booked'] ?>-hour pass · Return by <?= date('M j, g:i A', strtotime($r['due_time'])) ?></div></div>
  <div class="due" data-due="<?= strtotime($r['due_time']) ?>"></div></div>
  <div class="stats"><div class="stat"><span class="mono">Ride cost</span><b class="c-am"><?= peso($r['total_amount']) ?></b></div><div class="stat"><span class="mono">Overtime rate</span><b><?= peso($r['late_fee_per_hour']) ?></b><small>per hour if returned late</small></div></div>
  <p class="mut" style="margin-bottom:0">Bring the bike back to our station desk when you're done to pay and end your trip. Booking Code: <b class="mono"><?= h($r['rental_id']) ?></b></p></div></section>
<?php else: ?><div class="card"><p class="empty">You don't have an active ride right now. <a href="<?= BASE ?>/rider/"><b>Browse available bikes</b></a> to start riding!</p></div><?php endif; ?>
<?php rider_close();
