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

$pending = getPendingAuthUser();
if (!$pending) {
    clearPendingAuth();
    header('Location: login.php?error=' . urlencode('Please sign in with your email and password first.'));
    exit;
}

$email = $pending['email'];
$error = $_GET['error'] ?? '';
$success = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if ($otp === '') {
        $error = 'Please enter the OTP.';
    } else {
        list($ok, $verifyError) = verifyOtpCode($pdo, $email, $otp);
        if ($ok) {
            $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            if (!$redirect || strpos($redirect, 'login.php') !== false || strpos($redirect, 'verify_otp.php') !== false) {
                $redirect = 'index.php';
            }
            header('Location: ' . $redirect);
            exit;
        }
        $error = $verifyError;
    }
}

$siteKey = authConfig('recaptcha.site_key', '');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - OTC Arbitrage Manager</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #333;
        }
        .auth-card {
            background: #fff;
            width: 100%;
            max-width: 420px;
            border-radius: 10px;
            box-shadow: 0 12px 40px rgba(0,0,0,0.2);
            padding: 32px;
        }
        .auth-card h1 { font-size: 22px; color: #2c3e50; margin-bottom: 6px; }
        .auth-card p.sub { color: #777; font-size: 14px; margin-bottom: 24px; }
        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #555;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 18px;
            letter-spacing: 6px;
            text-align: center;
        }
        .form-group input:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 5px rgba(52,152,219,0.3);
        }
        .btn {
            display: inline-block;
            width: 100%;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            font-size: 15px;
            cursor: pointer;
            background: #3498db;
            color: #fff;
            transition: 0.3s;
            margin-bottom: 10px;
            text-decoration: none;
            text-align: center;
        }
        .btn:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; }
        .btn-secondary:hover { background: #7f8c8d; }
        .alert {
            padding: 12px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-danger { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .resend {
            margin-top: 8px;
            font-size: 13px;
            color: #666;
            text-align: center;
        }
        .resend button {
            background: none;
            border: none;
            color: #3498db;
            cursor: pointer;
            font-size: 13px;
            text-decoration: underline;
            padding: 0;
        }
        .g-recaptcha { transform: scale(0.92); transform-origin: center center; margin: 10px auto; display: inline-block; }
    </style>
</head>
<body>
    <div class="auth-card">
        <h1>Verify OTP</h1>
        <p class="sub">Password accepted. Enter the code sent to <strong><?php echo htmlspecialchars(maskEmail($email)); ?></strong></p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="verify_otp.php" autocomplete="off">
            <div class="form-group">
                <label for="otp">One-time password</label>
                <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{4,8}"
                       maxlength="8" required autofocus placeholder="••••••">
            </div>
            <button type="submit" class="btn">Verify &amp; Sign in</button>
        </form>

        <a class="btn btn-secondary" href="login.php">Back to login</a>

        <div class="resend">
            Didn’t get the code?
            <form method="POST" action="send_otp.php">
                <input type="hidden" name="resend" value="1">
                <div class="g-recaptcha" data-sitekey="<?php echo htmlspecialchars($siteKey); ?>"></div>
                <button type="submit">Resend OTP</button>
            </form>
        </div>
    </div>
</body>
</html>
