<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// POST only, with a token, so another site cannot log the user out.
if (is_post()) {
    require_csrf();
    logout();
}

redirect('/login.php');
