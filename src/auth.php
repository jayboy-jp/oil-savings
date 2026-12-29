<?php

declare(strict_types=1);

// Verified against when an email is unknown, so both failure cases take equally long.
const DUMMY_PASSWORD_HASH = '$2y$12$laOyQlyIK/lEmpvekERAgePpJfaHCo3utMgC4MjLCk.9yplvOD51e';

// bcrypt ignores everything after 72 bytes, so longer passwords are refused.
const PASSWORD_MIN_LENGTH = 8;
const PASSWORD_MAX_BYTES = 72;

/** @return array{id: int, name: string, email: string, company: ?string}|null */
function current_user(): ?array
{
    static $cache = [];

    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }

    if (!array_key_exists($id, $cache)) {
        $statement = db()->prepare('SELECT id, name, email, company FROM users WHERE id = ?');
        $statement->execute([$id]);
        $cache[$id] = $statement->fetch() ?: null;
    }

    return $cache[$id];
}

/** @return array{id: int, name: string, email: string, company: ?string} */
function require_login(): array
{
    return current_user() ?? redirect('/login.php');
}

function start_user_session(int $userId): void
{
    // A fresh session ID on login blocks session fixation.
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $userId];
}

function attempt_login(string $email, #[\SensitiveParameter] string $password): bool
{
    $statement = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();

    $matches = password_verify($password, $user['password_hash'] ?? DUMMY_PASSWORD_HASH);
    if (!$user || !$matches) {
        return false;
    }

    start_user_session((int) $user['id']);

    return true;
}

/**
 * Create an account and sign it in.
 *
 * @return list<string> Validation errors; empty on success.
 */
function register_user(
    string $name,
    string $email,
    string $company,
    #[\SensitiveParameter] string $password,
    #[\SensitiveParameter] string $confirmation
): array
{
    $errors = [];

    if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 100) {
        $errors[] = 'Enter your name (up to 100 characters).';
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!mb_check_encoding($company, 'UTF-8') || mb_strlen($company) > 150) {
        $errors[] = 'The company name can be up to 150 characters.';
    }
    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Use a password of at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if (strlen($password) > PASSWORD_MAX_BYTES || str_contains($password, "\0")) {
        $errors[] = 'That password is too long or contains characters we cannot store.';
    }
    if ($password !== $confirmation) {
        $errors[] = 'The two passwords do not match.';
    }

    if ($errors) {
        return $errors;
    }

    try {
        $statement = db()->prepare('INSERT INTO users (name, email, company, password_hash) VALUES (?, ?, ?, ?)');
        $statement->execute([$name, $email, $company ?: null, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        // 23000: the unique index on users.email rejected a duplicate.
        if ($e->getCode() === '23000') {
            return ['An account with that email already exists.'];
        }
        throw $e;
    }

    start_user_session((int) db()->lastInsertId());

    return [];
}

function logout(): void
{
    $_SESSION = [];

    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'httponly' => $cookie['httponly'],
        'secure' => $cookie['secure'],
        'samesite' => $cookie['samesite'],
    ]);

    session_destroy();
}
