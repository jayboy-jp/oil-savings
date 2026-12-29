<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();

if (!is_post()) {
    redirect('/dashboard.php');
}
require_csrf();

$id = positive_int($_POST['id'] ?? null);
if ($id === null || !delete_calculation($id, $user['id'])) {
    not_found();
}

flash('success', 'Calculation deleted.');
redirect('/dashboard.php');
