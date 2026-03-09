<?php
session_start();

// If already logged in, go straight to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

//HARDCODED ADMIN CREDENTIALS
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'amarworkshop2026');

$error = '';

// LOGIN FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — AutoCare Workshop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --red:       #E8210A;
            --red-dark:  #B91C0C;
            --red-glow:  rgba(232,33,10,0.18);
            --dark:      #0F0F0F;
            --dark2:     #1A1A1A;
            --dark3:     #242424;
            --dark4:     #2E2E2E;
            --steel:     #3A3A3A;
            --mid:       #6B6B6B;
            --light:     #A8A8A8;
            --off-white: #F0EFEB;
            --white:     #FFFFFF;
            --success:   #22C55E;
        }

        body {
            font-family: 'Barlow', sans-serif;
            background: var(--dark);
            color: var(--off-white);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-image:
                radial-gradient(ellipse 50% 50% at 50% 50%, rgba(232,33,10,0.05) 0%, transparent 70%),
                repeating-linear-gradient(0deg, transparent, transparent 39px, rgba(255,255,255,0.015) 39px, rgba(255,255,255,0.015) 40px),
                repeating-linear-gradient(90deg, transparent, transparent 39px, rgba(255,255,255,0.015) 39px, rgba(255,255,255,0.015) 40px);
        }

        .login-wrap {
            width: 100%;
            max-width: 420px;
        }

        /* Logo */
        .login-logo {
            text-align: center;
            margin-bottom: 36px;
        }

        .login-logo .icon {
            font-size: 40px;
            display: inline-block;
            animation: spin 8s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .login-logo .brand {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--white);
            display: block;
            margin-top: 8px;
        }

        .login-logo .sub {
            font-size: 11px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: var(--mid);
        }

        /* Card */
        .login-card {
            background: var(--dark2);
            border: 1px solid var(--dark4);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }

        .login-card-header {
            background: var(--red);
            padding: 18px 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .login-card-header h2 {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--white);
        }

        .lock-icon { font-size: 18px; }

        .login-body { padding: 32px 28px; }

        /* Error */
        .error-msg {
            background: rgba(232,33,10,0.12);
            border: 1px solid rgba(232,33,10,0.35);
            border-left: 4px solid var(--red);
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            animation: shake 0.4s ease;
        }

        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%      { transform: translateX(-6px); }
            60%      { transform: translateX(6px); }
        }

        /* Form */
        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--light);
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            pointer-events: none;
        }

        input {
            width: 100%;
            background: var(--dark3);
            border: 1px solid var(--dark4);
            border-radius: 8px;
            color: var(--off-white);
            font-family: 'Barlow', sans-serif;
            font-size: 15px;
            padding: 12px 14px 12px 44px;
            outline: none;
            transition: all 0.2s ease;
        }

        input:focus {
            border-color: var(--red);
            background: var(--dark);
            box-shadow: 0 0 0 3px var(--red-glow);
        }

        input::placeholder { color: var(--steel); }

        .btn-login {
            width: 100%;
            background: var(--red);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            padding: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 8px;
        }

        .btn-login:hover {
            background: var(--red-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px var(--red-glow);
        }

        .btn-login:active { transform: translateY(0); }

        /* Hint */
        .login-hint {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: var(--mid);
        }

        .login-hint a {
            color: var(--light);
            text-decoration: none;
            transition: color 0.2s;
        }

        .login-hint a:hover { color: var(--red); }

        /* Credentials hint for dev */
        .dev-hint {
            margin-top: 20px;
            background: var(--dark3);
            border: 1px dashed var(--steel);
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 12px;
            color: var(--mid);
            text-align: center;
            line-height: 1.7;
        }

        .dev-hint strong { color: var(--light); }
    </style>
</head>
<body>

<div class="login-wrap">

    <!-- Logo -->
    <div class="login-logo">
        <span class="icon">⚙</span>
        <span class="brand">AutoCare</span>
        <span class="sub">Workshop Management System</span>
    </div>

    <!-- Card -->
    <div class="login-card">
        <div class="login-card-header">
            <span class="lock-icon">🔐</span>
            <h2>Admin Login</h2>
        </div>

        <div class="login-body">

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="error-msg">⚠ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="">

                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input type="text" id="username" name="username"
                               placeholder="Enter admin username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔑</span>
                        <input type="password" id="password" name="password"
                               placeholder="Enter password" required>
                    </div>
                </div>

                <button type="submit" class="btn-login">Sign In →</button>

            </form>

            <!-- Dev credentials hint -->
            <!-- <div class="dev-hint">
                <strong>Demo Credentials</strong><br>
                Username: <strong>admin</strong> &nbsp;|&nbsp; Password: <strong>workshop2025</strong>
            </div> -->

        </div>
    </div>

    <div class="login-hint">
        <a href="../index.php">← Back to Booking Page</a>
    </div>

</div>

</body>
</html>