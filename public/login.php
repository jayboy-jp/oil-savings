<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('/dashboard.php');
}

$errors = [];
$email = '';

if (is_post()) {
    require_csrf();

    $email = trim(post_string('email'));
    $password = post_string('password');

    if ($email === '' || $password === '') {
        $errors[] = 'Enter your email and password.';
    } elseif (attempt_login($email, $password)) {
        redirect('/dashboard.php');
    } else {
        // One message for both cases, so it does not reveal which emails exist.
        $errors[] = 'Email or password is incorrect.';
    }
}

render_header('Log in', bodyClass: 'auth');
?>
<div class="auth-card">
    <section class="auth-intro">
        <p class="eyebrow">Frying oil calculator</p>
        <h1>See what your fryer oil could save you</h1>
        <p>Log in to work out yearly savings in litres, euros and CO<sub>2</sub>, and keep every calculation in one place.</p>
    </section>

    <section class="auth-form">
        <h2>Log in</h2>
        <?php render_errors($errors); ?>
        <form method="post" action="/login.php">
            <?= csrf_field() ?>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <div class="password-field">
                <input type="password" id="password" name="password" autocomplete="current-password" required>
                <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">Show</button>
            </div>

            <button type="submit" class="button button-block">Log in</button>
        </form>
        <p class="auth-switch">No account yet? <a href="/register.php">Create one</a></p>
    </section>
</div>
<?php
render_footer();
