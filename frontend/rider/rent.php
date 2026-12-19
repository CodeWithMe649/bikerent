<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); csrf_check();
$action = post('action') ?: 'rent';

try {
    if ($action === 'reserve') {
        $id = reserve_bike(
            $me['user_id'],
            post('bike_id'),
            post('pickup_time'),
            (int)post('hours'),
            trim(post('gcash_ref')),
            (float)post('deposit_amount')
        );
        flash("Reservation $id confirmed! Please show your GCash reference number on pickup.");
    } elseif ($action === 'cancel_reservation') {
        $rid = post('rental_id');
        cancel_reservation($rid, $me['user_id']);
        flash("Reservation $rid cancelled.");
    } else {
        $id = book_bike($me['user_id'], post('bike_id'), (int)post('hours'));
        flash("Rental $id started. Enjoy your ride!");
    }
} catch (AppError $e) {
    flash($e->getMessage(), 'err');
} catch (PDOException $e) {
    flash('Could not process request. Please retry.', 'err');
}
redirect(BASE . '/rider/');