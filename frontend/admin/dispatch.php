<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
require_role('admin'); csrf_check();
try { $id = book_bike(post('user_id'), post('bike_id'), (int)post('hours')); flash("Rental $id started."); }
catch (AppError $e) { flash($e->getMessage(), 'err'); }
catch (PDOException $e) { flash('Could not dispatch. Please retry.', 'err'); }
redirect(BASE . '/admin/');
