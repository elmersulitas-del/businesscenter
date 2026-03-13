<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/helpers/auth.php";

redirect_if_logged_in();

$error = "";
$username = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = "Please enter your username and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, username, password, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'head') {
                header("Location: head_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Center Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
        }

        body {
            font-family: 'DM Sans', Arial, Helvetica, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(59,130,246,0.25), transparent 28%),
                radial-gradient(circle at bottom right, rgba(139,92,246,0.22), transparent 25%),
                linear-gradient(135deg, #eef4ff 0%, #f7f9ff 45%, #eef2ff 100%);
            color: #1f1c2e;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow: hidden;
            position: relative;
        }

        body::before,
        body::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            filter: blur(10px);
            z-index: 0;
        }

        body::before {
            width: 260px;
            height: 260px;
            background: rgba(37, 99, 235, 0.12);
            top: -80px;
            left: -80px;
        }

        body::after {
            width: 320px;
            height: 320px;
            background: rgba(124, 58, 237, 0.10);
            bottom: -120px;
            right: -100px;
        }

        .login-shell {
            width: 100%;
            max-width: 1040px;
            min-height: 620px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            background: rgba(255,255,255,0.72);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255,255,255,0.55);
            border-radius: 34px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(31, 28, 46, 0.12);
            position: relative;
            z-index: 1;
        }

        .login-brand {
            background:
                linear-gradient(160deg, rgba(37,99,235,0.96), rgba(30,41,59,0.96)),
                linear-gradient(135deg, #2563eb, #1e293b);
            color: #fff;
            padding: 54px 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .login-brand::before {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            top: -70px;
            right: -60px;
        }

        .login-brand::after {
            content: "";
            position: absolute;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
            bottom: -60px;
            left: -50px;
        }

        .brand-top,
        .brand-bottom {
            position: relative;
            z-index: 1;
        }

        .brand-badge {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: rgba(255,255,255,0.16);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.14);
        }

        .brand-badge svg {
            width: 28px;
            height: 28px;
        }

        .brand-title {
            font-size: 36px;
            line-height: 1.1;
            font-weight: 700;
            margin-bottom: 14px;
            max-width: 360px;
        }

        .brand-subtitle {
            font-size: 15px;
            line-height: 1.75;
            color: rgba(255,255,255,0.82);
            max-width: 420px;
        }

        .brand-points {
            display: grid;
            gap: 14px;
            margin-top: 28px;
        }

        .brand-point {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            color: rgba(255,255,255,0.88);
        }

        .brand-point-icon {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            background: rgba(255,255,255,0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-foot {
            font-size: 13px;
            color: rgba(255,255,255,0.75);
        }

        .login-panel {
            background: rgba(255,255,255,0.82);
            padding: 56px 48px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            width: 100%;
            max-width: 380px;
        }

        .panel-title {
            font-size: 32px;
            line-height: 1.15;
            font-weight: 700;
            color: #1f1c2e;
            margin-bottom: 8px;
        }

        .panel-subtitle {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 28px;
        }

        .error-box {
            background: #fee2e2;
            color: #b91c1c;
            padding: 13px 14px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 14px;
            border: 1px solid #fecaca;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 700;
            color: #334155;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            width: 18px;
            height: 18px;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            padding: 14px 14px 14px 44px;
            border: 1px solid #dbe3f1;
            border-radius: 14px;
            outline: none;
            font-size: 15px;
            color: #1f1c2e;
            background: #fff;
            transition: 0.2s ease;
            appearance: none;
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .btn-login {
            width: 100%;
            border: none;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
            padding: 14px;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s ease;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.22);
            margin-top: 6px;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(37, 99, 235, 0.26);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .footer-note {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #64748b;
        }

        .footer-note strong {
            color: #334155;
        }

        @media (max-width: 920px) {
            .login-shell {
                grid-template-columns: 1fr;
                max-width: 520px;
            }

            .login-brand {
                padding: 38px 30px 30px;
            }

            .brand-title {
                font-size: 28px;
                max-width: none;
            }

            .brand-bottom {
                margin-top: 28px;
            }

            .login-panel {
                padding: 36px 28px 40px;
            }
        }

        @media (max-width: 520px) {
            body {
                padding: 14px;
            }

            .login-shell {
                border-radius: 24px;
            }

            .login-brand,
            .login-panel {
                padding-left: 22px;
                padding-right: 22px;
            }

            .panel-title {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
    <div class="login-shell">
        <div class="login-brand">
            <div class="brand-top">
                <div class="brand-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="7.5 4.21 12 6.81 16.5 4.21"></polyline>
                    </svg>
                </div>

                <h1 class="brand-title">Business Center Uniform Management System</h1>
                <p class="brand-subtitle">
                    Manage inventory, transactions, monthly reports, and profit tracking in one clean and modern dashboard.
                </p>

                <div class="brand-points">
                    <div class="brand-point">
                        <div class="brand-point-icon">✓</div>
                        <span>Track released uniforms and daily sales</span>
                    </div>
                    <div class="brand-point">
                        <div class="brand-point-icon">✓</div>
                        <span>Monitor inventory, stock levels, and reports</span>
                    </div>
                    <div class="brand-point">
                        <div class="brand-point-icon">✓</div>
                        <span>Separate access for admin and head users</span>
                    </div>
                </div>
            </div>

            <div class="brand-bottom">
                <div class="brand-foot">Authorized staff access only</div>
            </div>
        </div>

        <div class="login-panel">
            <div class="login-card">
                <h2 class="panel-title">Welcome back</h2>
                <p class="panel-subtitle">Sign in to continue to the Business Center system.</p>

                <?php if ($error !== ''): ?>
                    <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-wrap">
                            <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M20 21a8 8 0 0 0-16 0"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="form-control"
                                placeholder="Enter username"
                                value="<?php echo htmlspecialchars($username); ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Enter password"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn-login">Login</button>
                </form>

                <div class="footer-note">
                    <strong>Business Center</strong> Staff and Head Access Only
                </div>
            </div>
        </div>
    </div>
</body>
</html>