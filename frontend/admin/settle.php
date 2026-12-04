<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$me = require_role('admin'); csrf_check();
try {
    settle_return(post('rental_id'), $me['user_id'], post('payment_type'), post('reference_no'), post('return_condition'), (float)post('damage_fee'));
    flash('Bike returned and payment recorded.');
}
catch (AppError $e) { flash($e->getMessage(), 'err'); }
catch (PDOException $e) { flash('Could not settle this rental. Please retry.', 'err'); }
redirect(BASE . '/admin/');
