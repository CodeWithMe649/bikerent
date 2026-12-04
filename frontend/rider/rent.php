<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('rider'); csrf_check();
try {
    book_bike($me['user_id'], post('bike_id'), (int)post('hours'));
    flash('Bike unlocked! Your timer has started.');
    redirect(BASE . '/rider/ride.php');
} catch (AppError $e) { flash($e->getMessage(), 'err'); }
catch (PDOException $e) { flash('Something went wrong. Please try again.', 'err'); }
redirect(BASE . '/rider/');
