<?php
require __DIR__ . '/../backend/includes/bootstrap.php';
$u = current_user();
redirect(BASE . (!$u ? '/login.php' : ($u['role'] === 'admin' ? '/admin/' : '/rider/')));
