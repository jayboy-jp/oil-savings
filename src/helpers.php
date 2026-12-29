<?php

declare(strict_types=1);

/** Escape a value for HTML text or a quoted attribute. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** A submitted field as a string. Array values such as name[]=x become ''. */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

/** A positive integer from the query string or form body, or null. */
function positive_int(mixed $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? null : $id;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type: string, message: string}> */
function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $flashes;
}

function format_money(float|string $amount): string
{
    return '€' . number_format((float) $amount, 2);
}

/** Up to two decimals, without trailing zeros: 2600, 12.5, 1,234.75 */
function format_number(float|string $value): string
{
    $formatted = number_format((float) $value, 2);

    return rtrim(rtrim($formatted, '0'), '.');
}

function not_found(): never
{
    http_response_code(404);
    render_header('Not found');
    echo '<section class="card"><h1>Not found</h1><p>That page or calculation does not exist.</p>'
        . '<p><a class="button" href="/dashboard.php">Back to dashboard</a></p></section>';
    render_footer();
    exit;
}

/** Payback time as shown to the user. */
function format_payback(?float $months, ?float $devicePrice): string
{
    if ($months !== null) {
        return format_number($months) . ' months';
    }

    return $devicePrice > 0 ? 'Not recovered' : '–';
}
