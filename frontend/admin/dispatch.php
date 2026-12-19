<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
require_role('admin'); csrf_check();
$action = post('action') ?: 'rent';

try {
    if ($action === 'reserve') {
        $id = reserve_bike(
            post('user_id'),
            post('bike_id'),
            post('pickup_time'),
            (int)post('hours'),
            trim(post('gcash_ref')),
            (float)post('deposit_amount')
        );
        flash("Reservation $id created.");
    } elseif ($action === 'start_reservation') {
        $rid = post('rental_id');
        start_reservation($rid);
        flash("Reservation $rid started as an active ride.");
    } elseif ($action === 'cancel_reservation') {
        $rid = post('rental_id');
        cancel_reservation($rid);
        flash("Reservation $rid cancelled.");
    } else {
        $id = book_bike(post('user_id'), post('bike_id'), (int)post('hours'));
        flash("Rental $id started.");
    }
} catch (AppError $e) {
    flash($e->getMessage(), 'err');
} catch (PDOException $e) {
    flash('Could not process request. Please retry.', 'err');
}
redirect(BASE . '/admin/');