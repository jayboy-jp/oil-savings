<?php

declare(strict_types=1);

// Loaded first by every page: helpers, database, session.

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/calculator.php';
require __DIR__ . '/calculations.php';
require __DIR__ . '/catalogue.php';
require __DIR__ . '/layout.php';

set_exception_handler(static function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo 'Something went wrong. Please try again in a moment.';
});

session_name('oil_session');
session_set_cookie_params([
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();

// Pages show personal figures: keep them out of shared and back-button caches.
header('Cache-Control: no-store');
