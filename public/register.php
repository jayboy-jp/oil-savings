<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('/dashboard.php');
}

$errors = [];
$name = $email = $company = '';

if (is_post()) {
    require_csrf();

    $name = trim(post_string('name'));
    $email = trim(post_string('email'));
    $company = trim(post_string('company'));

    $errors = register_user(
        $name,
        $email,
        $company,
        post_string('password'),
        post_string('password_confirmation')
    );

    if (!$errors) {
        flash('success', 'Your account is ready. Add your first calculation.');
        redirect('/calculator.php');
    }
}

render_header('Create account', bodyClass: 'auth');
?>
<div class="auth-card">
    <section class="auth-intro">
        <p class="eyebrow">Frying oil calculator</p>
        <h1>Create your account</h1>
        <p>Your calculations are private to you.</p>
    </section>

    <section class="auth-form">
        <h2>Register</h2>
        <?php render_errors($errors); ?>
        <form method="post" action="/register.php">
            <?= csrf_field() ?>
            <label for="name">Your name</label>
            <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>

            <label for="company">Restaurant or company <span class="optional">(optional)</span></label>
            <input type="text" id="company" name="company" value="<?= e($company) ?>" maxlength="150" autocomplete="organization">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="190" autocomplete="username" required>

            <label for="password">Password <span class="optional">(at least <?= PASSWORD_MIN_LENGTH ?> characters)</span></label>
            <input type="password" id="password" name="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" autocomplete="new-password" required>

            <label for="password_confirmation">Repeat password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>

            <button type="submit" class="button button-block">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="/login.php">Log in</a></p>
    </section>
</div>
<?php
render_footer();
