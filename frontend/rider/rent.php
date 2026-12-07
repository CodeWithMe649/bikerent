<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); csrf_check();
$action = post('action') ?: 'rent';

try {
    if ($action === 'reserve') {
        $rid = reserve_bike($me['user_id'], post('bike_id'), post('pickup_time'), (int)post('hours'));
        flash("Bike reserved ($rid)! Please arrive at the station on time for pickup.");
        redirect(BASE . '/rider/');
    } elseif ($action === 'cancel_reservation') {
        cancel_reservation(post('rental_id'), $me['user_id']);
        flash('Reservation cancelled.');
        redirect(BASE . '/rider/');
    } else {
        book_bike($me['user_id'], post('bike_id'), (int)post('hours'));
        flash('Bike unlocked! Your timer has started.');
        redirect(BASE . '/rider/ride.php');
    }
} catch (AppError $e) {
    flash($e->getMessage(), 'err');
} catch (PDOException $e) {
    flash('Something went wrong. Please try again.', 'err');
}
redirect(BASE . '/rider/');