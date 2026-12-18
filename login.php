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

$error = $_GET['error'] ?? '';
$success = $_GET['msg'] ?? '';
$siteKey = authConfig('recaptcha.site_key', '');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - OTC Arbitrage Manager</title>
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
        .auth-card h1 {
            font-size: 22px;
            color: #2c3e50;
            margin-bottom: 6px;
        }
        .auth-card p.sub {
            color: #777;
            font-size: 14px;
            margin-bottom: 24px;
        }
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
            font-size: 14px;
        }
        .form-group input:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 5px rgba(52,152,219,0.3);
        }
        .g-recaptcha { margin: 8px 0 4px; }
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
        }
        .btn:hover { background: #2980b9; }
        .alert {
            padding: 12px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .alert-danger { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .brand {
            font-size: 13px;
            color: #95a5a6;
            text-align: center;
            margin-top: 18px;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <h1>Sign in</h1>
        <p class="sub">Enter your email and password. We’ll email an OTP to finish login.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="send_otp.php" autocomplete="off">
            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" required placeholder="you@example.com"
                       value="<?php echo htmlspecialchars($_GET['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Your password">
            </div>

            <div class="form-group">
                <div class="g-recaptcha" data-sitekey="<?php echo htmlspecialchars($siteKey); ?>"></div>
            </div>

            <button type="submit" class="btn">Continue</button>
        </form>

        <p class="brand">OTC Arbitrage Manager</p>
    </div>
</body>
</html>
