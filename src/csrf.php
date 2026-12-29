<?php

declare(strict_types=1);

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop any state-changing request that does not carry this session's token. */
function require_csrf(): void
{
    if (is_post() && hash_equals(csrf_token(), post_string('csrf'))) {
        return;
    }

    http_response_code(403);
    render_header('Request blocked');
    echo '<section class="card"><h1>Your form expired</h1>'
        . '<p>Please go back, reload the page and try again.</p></section>';
    render_footer();
    exit;
}
