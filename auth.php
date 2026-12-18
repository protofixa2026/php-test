<?php
/**
 * Authentication helpers: session, reCAPTCHA, email OTP.
 */

require_once __DIR__ . '/smtp_mailer.php';

if (!isset($CONFIG) || !is_array($CONFIG)) {
    $CONFIG = require __DIR__ . '/config.php';
}

function authConfig($key = null, $default = null)
{
    global $CONFIG;
    if ($key === null) {
        return $CONFIG;
    }
    $parts = explode('.', $key);
    $value = $CONFIG;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function startAuthSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $name = authConfig('session_name', 'otc_auth_session');
    $lifetime = (int)authConfig('session_lifetime', 28800);

    session_name($name);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

function currentUser()
{
    startAuthSession();
    if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
        return null;
    }
    return [
        'id' => (int)$_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'],
    ];
}

function isLoggedIn()
{
    return currentUser() !== null;
}

function loginUser(array $user)
{
    startAuthSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['logged_in_at'] = time();
}

function logoutUser()
{
    startAuthSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function requireLogin()
{
    if (isLoggedIn()) {
        return;
    }

    startAuthSession();
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'index.php';

    $isAjax = (
        (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    );

    if ($isAjax || (isset($_SERVER['SCRIPT_NAME']) && basename($_SERVER['SCRIPT_NAME']) === 'get_party_balance.php')) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized', 'login' => 'login.php']);
        exit;
    }

    header('Location: login.php');
    exit;
}

function findActiveUserByEmail(PDO $pdo, $email)
{
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || !(int)$user['is_active']) {
        return null;
    }
    return $user;
}

/**
 * Validate email + password. Returns [user|null, error|null].
 */
function authenticateWithPassword(PDO $pdo, $email, $password)
{
    $user = findActiveUserByEmail($pdo, $email);
    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        return [null, 'Invalid email or password.'];
    }
    unset($user['password_hash']);
    return [$user, null];
}

function hashUserPassword($plainPassword)
{
    return password_hash($plainPassword, PASSWORD_DEFAULT);
}

function markPasswordVerified(array $user)
{
    startAuthSession();
    $_SESSION['pending_auth'] = [
        'user_id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'verified_at' => time(),
    ];
}

function getPendingAuthUser()
{
    startAuthSession();
    if (empty($_SESSION['pending_auth']['user_id']) || empty($_SESSION['pending_auth']['email'])) {
        return null;
    }
    // Pending password step expires after 15 minutes
    $verifiedAt = (int)($_SESSION['pending_auth']['verified_at'] ?? 0);
    if ($verifiedAt < time() - 900) {
        unset($_SESSION['pending_auth']);
        return null;
    }
    return [
        'id' => (int)$_SESSION['pending_auth']['user_id'],
        'name' => $_SESSION['pending_auth']['name'] ?? '',
        'email' => $_SESSION['pending_auth']['email'],
    ];
}

function clearPendingAuth()
{
    startAuthSession();
    unset($_SESSION['pending_auth'], $_SESSION['otp_email'], $_SESSION['otp_sent_at']);
}

function verifyRecaptcha($token)
{
    $secret = authConfig('recaptcha.secret_key', '');
    if ($secret === '' || $secret === 'YOUR_RECAPTCHA_SECRET_KEY') {
        return [false, 'reCAPTCHA is not configured. Update .env.'];
    }

    if ($token === '' || $token === null) {
        return [false, 'Please complete the captcha.'];
    }

    $payload = http_build_query([
        'secret' => $secret,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n" .
                        'Content-Length: ' . strlen($payload) . "\r\n",
            'content' => $payload,
            'timeout' => 10,
        ],
    ]);

    $verifyUrl = authConfig('recaptcha.verify_url', 'https://www.google.com/recaptcha/api/siteverify');
    $raw = @file_get_contents($verifyUrl, false, $context);
    if ($raw === false) {
        return [false, 'Unable to verify captcha. Please try again.'];
    }

    $result = json_decode($raw, true);
    if (empty($result['success'])) {
        return [false, 'Captcha verification failed. Please try again.'];
    }

    return [true, null];
}

function generateOtpCode()
{
    $length = (int)authConfig('otp_length', 6);
    $max = (10 ** $length) - 1;
    return str_pad((string)random_int(0, $max), $length, '0', STR_PAD_LEFT);
}

function countRecentOtps(PDO $pdo, $email)
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM email_otps WHERE email = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)'
    );
    $stmt->execute([strtolower(trim($email))]);
    return (int)$stmt->fetchColumn();
}

function secondsUntilResend(PDO $pdo, $email)
{
    $wait = (int)authConfig('otp_resend_seconds', 60);
    $stmt = $pdo->prepare(
        'SELECT created_at FROM email_otps WHERE email = ? ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([strtolower(trim($email))]);
    $createdAt = $stmt->fetchColumn();
    if (!$createdAt) {
        return 0;
    }
    $elapsed = time() - strtotime($createdAt);
    // Ignore clock/timezone skew that makes created_at look like the future
    if ($elapsed < 0) {
        return 0;
    }
    return max(0, $wait - $elapsed);
}

function formatWaitDuration($seconds)
{
    $seconds = max(0, (int)$seconds);
    $minutes = intdiv($seconds, 60);
    $secs = $seconds % 60;

    $parts = [];
    if ($minutes > 0) {
        $parts[] = $minutes . ($minutes === 1 ? ' min' : ' mins');
    }
    if ($secs > 0 || $minutes === 0) {
        $parts[] = $secs . ($secs === 1 ? ' sec' : ' secs');
    }
    return implode(' ', $parts);
}

function createAndSendOtp(PDO $pdo, array $user)
{
    $email = strtolower(trim($user['email']));
    $maxPerHour = (int)authConfig('otp_max_per_hour', 5);

    if (countRecentOtps($pdo, $email) >= $maxPerHour) {
        return [false, 'Too many OTP requests. Please try again later.'];
    }

    $wait = secondsUntilResend($pdo, $email);
    if ($wait > 0) {
        return [false, 'Please wait ' . formatWaitDuration($wait) . ' before requesting another OTP.'];
    }

    $otp = generateOtpCode();
    $expiryMinutes = (int)authConfig('otp_expiry_minutes', 10);
    $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

    // Invalidate previous unused OTPs
    $pdo->prepare('UPDATE email_otps SET is_used = 1 WHERE user_id = ? AND is_used = 0')
        ->execute([(int)$user['id']]);

    $stmt = $pdo->prepare(
        'INSERT INTO email_otps (user_id, email, otp_hash, expires_at, ip_address) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        (int)$user['id'],
        $email,
        password_hash($otp, PASSWORD_DEFAULT),
        $expiresAt,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $mailer = new SmtpMailer(authConfig('smtp', []));
    $subject = 'Your login OTP - OTC Arbitrage';
    $html = '
        <div style="font-family:Segoe UI,Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;border:1px solid #e5e7eb;border-radius:8px;">
            <h2 style="color:#2c3e50;margin:0 0 12px;">Login verification</h2>
            <p style="color:#555;margin:0 0 16px;">Use this one-time password to sign in. It expires in ' . (int)$expiryMinutes . ' minutes.</p>
            <div style="font-size:32px;letter-spacing:8px;font-weight:700;color:#1a73e8;background:#f4f6f9;padding:16px;text-align:center;border-radius:6px;">'
            . htmlspecialchars($otp) .
            '</div>
            <p style="color:#888;font-size:13px;margin:16px 0 0;">If you did not request this, you can ignore this email.</p>
        </div>';

    if (!$mailer->send($email, $subject, $html)) {
        return [false, 'Failed to send OTP email: ' . $mailer->getLastError()];
    }

    return [true, null];
}

function verifyOtpCode(PDO $pdo, $email, $otp)
{
    $email = strtolower(trim($email));
    $otp = trim((string)$otp);
    $maxAttempts = (int)authConfig('otp_max_attempts', 5);

    $stmt = $pdo->prepare(
        'SELECT * FROM email_otps
         WHERE email = ? AND is_used = 0
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return [false, 'No active OTP found. Please request a new one.'];
    }

    if (strtotime($row['expires_at']) < time()) {
        $pdo->prepare('UPDATE email_otps SET is_used = 1 WHERE id = ?')->execute([(int)$row['id']]);
        return [false, 'OTP has expired. Please request a new one.'];
    }

    if ((int)$row['attempts'] >= $maxAttempts) {
        $pdo->prepare('UPDATE email_otps SET is_used = 1 WHERE id = ?')->execute([(int)$row['id']]);
        return [false, 'Too many invalid attempts. Please request a new OTP.'];
    }

    if (!password_verify($otp, $row['otp_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$row['id']]);
        $left = $maxAttempts - ((int)$row['attempts'] + 1);
        return [false, 'Invalid OTP. ' . max(0, $left) . ' attempt(s) remaining.'];
    }

    $pdo->prepare('UPDATE email_otps SET is_used = 1 WHERE id = ?')->execute([(int)$row['id']]);

    $user = findActiveUserByEmail($pdo, $email);
    if (!$user) {
        return [false, 'User account is inactive or not found.'];
    }

    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int)$user['id']]);
    clearPendingAuth();
    loginUser($user);

    return [true, null];
}

function maskEmail($email)
{
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return $email;
    }
    $name = $parts[0];
    $domain = $parts[1];
    $visible = max(1, (int)floor(strlen($name) / 3));
    return substr($name, 0, $visible) . str_repeat('*', max(1, strlen($name) - $visible)) . '@' . $domain;
}
