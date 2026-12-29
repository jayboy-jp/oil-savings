<?php

declare(strict_types=1);

const APP_NAME = 'Oil Savings Portal';

function render_header(string $title, string $active = '', string $bodyClass = ''): void
{
    $user = current_user();
    $links = [
        'dashboard' => ['/dashboard.php', 'My savings'],
        'calculator' => ['/calculator.php', 'New calculation'],
        'products' => ['/products.php', 'Products & % saved'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <!-- Not deferred on purpose: the theme must be set before the first paint. -->
    <script src="/assets/js/theme-init.js"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="<?= e($bodyClass) ?>">
<header class="site-header">
    <a class="brand" href="/">Oil<span>Savings</span></a>
    <?php if ($user): ?>
        <nav class="site-nav" aria-label="Main">
            <?php foreach ($links as $key => [$href, $label]): ?>
                <a href="<?= e($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div class="site-tools">
        <?php if ($user): ?>
            <form class="site-user" method="post" action="/logout.php">
                <?= csrf_field() ?>
                <span><?= e($user['name']) ?></span>
                <button type="submit" class="button button-outline button-small">Log out</button>
            </form>
        <?php endif; ?>
        <?php render_theme_toggle(); ?>
    </div>
</header>
<main class="container">
    <?php foreach (take_flashes() as $flash): ?>
        <p class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
    <?php endforeach; ?>
<?php
}

/** Sun / moon button that swaps yellow and black. Hidden until app.js is running. */
function render_theme_toggle(): void
{
    ?>
    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Theme: Light. Click to change." hidden>
        <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="5"/>
            <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
        </svg>
        <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
    </button>
<?php
}

/** @param list<string> $scripts Extra page scripts, as URL paths. */
function render_footer(array $scripts = []): void
{
    ?>
</main>
<footer class="site-footer">
    Practice project. Not affiliated with VITO AG.
</footer>
<?php foreach ($scripts as $script): ?>
<script src="<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** @param list<string> $errors */
function render_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert alert-error" role="alert"><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}
