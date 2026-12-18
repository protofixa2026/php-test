<?php
/**
 * One-time admin bootstrap.
 *
 * Reads ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD from .env and creates/updates
 * the admin user. Prefer CLI. Web access requires SETUP_TOKEN.
 *
 * CLI:  php setup_admin.php
 * Web:  setup_admin.php?token=YOUR_SETUP_TOKEN
 *
 * After use: remove ADMIN_PASSWORD (and SETUP_TOKEN) from .env, then delete this file.
 */

$AUTH_PUBLIC = true;
error_reporting(E_ALL);
ini_set('display_errors', 1);

$isCli = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg');

function setupOut($message, $isCli)
{
    if ($isCli) {
        echo $message . PHP_EOL;
        return;
    }
    echo '<pre style="font-family:Consolas,monospace;font-size:14px;">'
        . htmlspecialchars($message)
        . '</pre>';
}

function setupFail($message, $isCli, $code = 1)
{
    if (!$isCli) {
        http_response_code(400);
    }
    setupOut('ERROR: ' . $message, $isCli);
    exit($code);
}

include __DIR__ . '/db.php';

$setupToken = trim((string)env('SETUP_TOKEN', ''));
if (!$isCli) {
    if ($setupToken === '') {
        setupFail('Web setup is disabled. Set SETUP_TOKEN in .env, or run via CLI: php setup_admin.php', $isCli, 403);
    }
    $provided = (string)($_GET['token'] ?? $_POST['token'] ?? '');
    if (!hash_equals($setupToken, $provided)) {
        setupFail('Invalid setup token.', $isCli, 403);
    }
}

$name = trim((string)env('ADMIN_NAME', ''));
$email = strtolower(trim((string)env('ADMIN_EMAIL', '')));
$password = (string)env('ADMIN_PASSWORD', '');

if ($name === '') {
    setupFail('ADMIN_NAME is missing in .env', $isCli);
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setupFail('ADMIN_EMAIL must be a valid email in .env', $isCli);
}
if (strlen($password) < 8) {
    setupFail('ADMIN_PASSWORD must be at least 8 characters in .env', $isCli);
}

try {
    $pdo->query('SELECT 1 FROM users LIMIT 1');
} catch (PDOException $e) {
    setupFail('users table not found. Import auth_schema.sql first.', $isCli);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    $update = $pdo->prepare(
        'UPDATE users SET name = ?, password_hash = ?, is_active = 1 WHERE id = ?'
    );
    $update->execute([$name, $hash, (int)$existing['id']]);
    setupOut('Updated admin user #' . (int)$existing['id'] . ' (' . $email . ').', $isCli);
} else {
    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, is_active) VALUES (?, ?, ?, 1)'
    );
    $insert->execute([$name, $email, $hash]);
    setupOut('Created admin user #' . (int)$pdo->lastInsertId() . ' (' . $email . ').', $isCli);
}

setupOut('', $isCli);
setupOut('Next steps (important):', $isCli);
setupOut('1. Remove ADMIN_PASSWORD and SETUP_TOKEN from .env', $isCli);
setupOut('2. Delete setup_admin.php from the server', $isCli);
setupOut('3. Sign in at login.php with this email/password, then complete OTP', $isCli);
