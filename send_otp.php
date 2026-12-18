<?php
$AUTH_PUBLIC = true;
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';

startAuthSession();

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$captchaToken = $_POST['g-recaptcha-response'] ?? '';
list($captchaOk, $captchaError) = verifyRecaptcha($captchaToken);
if (!$captchaOk) {
    $emailQS = isset($_POST['email']) ? '&email=' . urlencode(strtolower(trim($_POST['email']))) : '';
    // Resend from verify page goes back there if pending auth exists
    $pending = getPendingAuthUser();
    if ($pending && empty($_POST['password'])) {
        header('Location: verify_otp.php?error=' . urlencode($captchaError));
        exit;
    }
    header('Location: login.php?error=' . urlencode($captchaError) . $emailQS);
    exit;
}

// Resend OTP: password already verified in this session
$isResend = !empty($_POST['resend']) || (empty($_POST['password']) && getPendingAuthUser());
if ($isResend) {
    $user = getPendingAuthUser();
    if (!$user) {
        header('Location: login.php?error=' . urlencode('Session expired. Please sign in again.'));
        exit;
    }

    // Re-check account is still active
    $fresh = findActiveUserByEmail($pdo, $user['email']);
    if (!$fresh) {
        clearPendingAuth();
        header('Location: login.php?error=' . urlencode('Account is inactive or not found.'));
        exit;
    }
    $user = ['id' => (int)$fresh['id'], 'name' => $fresh['name'], 'email' => $fresh['email']];
} else {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: login.php?error=' . urlencode('Please enter a valid email address.'));
        exit;
    }

    if ($password === '') {
        header('Location: login.php?email=' . urlencode($email) . '&error=' . urlencode('Please enter your password.'));
        exit;
    }

    list($user, $authError) = authenticateWithPassword($pdo, $email, $password);
    if (!$user) {
        header('Location: login.php?email=' . urlencode($email) . '&error=' . urlencode($authError));
        exit;
    }

    markPasswordVerified($user);
}

list($sent, $sendError) = createAndSendOtp($pdo, $user);
if (!$sent) {
    if ($isResend) {
        header('Location: verify_otp.php?error=' . urlencode($sendError));
        exit;
    }
    header('Location: login.php?email=' . urlencode($user['email']) . '&error=' . urlencode($sendError));
    exit;
}

$_SESSION['otp_email'] = $user['email'];
$_SESSION['otp_sent_at'] = time();

header('Location: verify_otp.php?msg=' . urlencode('OTP sent to ' . maskEmail($user['email'])));
exit;
