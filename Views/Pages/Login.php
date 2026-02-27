<?php
session_start();
// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header('Location: ../Admin/landing.php');
    } else {
        header('Location: ../User/landing.php');
    }
    exit();
}

// Retrieve and clear any flash messages
$error = $_SESSION['login_error'] ?? '';
$success = $_SESSION['login_success'] ?? '';
$remembered_username = $_COOKIE['remember_username'] ?? '';
$old_username = $_SESSION['login_old_username'] ?? $remembered_username;
$remember_checked = !empty($remembered_username);
unset($_SESSION['login_error'], $_SESSION['login_success'], $_SESSION['login_old_username']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once '../../Database/connection.php';
    require_once '../../Controllers/AuditLogger.php';
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($username) || empty($password)) {
        $_SESSION['login_error'] = 'Please fill in all fields';
        $_SESSION['login_old_username'] = $username;
        header('Location: Login.php');
        exit();
    } else {
        try {
            $conn = getDB();
            $stmt = $conn->prepare("SELECT id, username, email, password, role, status, barangay_id FROM Users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'active') {
                    session_regenerate_id(true);

                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['barangay_id'] = $user['barangay_id'];
                    
                    // Initialize audit logger
                    $auditLogger = new AuditLogger($conn);
                    
                    // Log successful login
                    $auditLogger->logLogin($user['id'], $user['username'], true);
                    
                    // Start session tracking
                    $auditLogger->startSession($user['id']);
                    
                    // Update last login time and set online status
                    $update_stmt = $conn->prepare("UPDATE Users SET last_login = NOW(), is_online = 1 WHERE id = ?");
                    $update_stmt->execute([$user['id']]);
                    
                    if ($remember_me) {
                        // Remember username for 30 days
                        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                        setcookie('remember_username', (string)$user['username'], [
                            'expires' => time() + (30 * 24 * 60 * 60),
                            'path' => '/',
                            'secure' => $is_https,
                            'httponly' => true,
                            'samesite' => 'Lax'
                        ]);
                    } else {
                        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                        setcookie('remember_username', '', [
                            'expires' => time() - 3600,
                            'path' => '/',
                            'secure' => $is_https,
                            'httponly' => true,
                            'samesite' => 'Lax'
                        ]);
                    }
                    
                    if ($user['role'] === 'admin') {
                        header('Location: ../Admin/landing.php');
                    } else {
                        header('Location: ../User/landing.php');
                    }
                    exit();
                } else {
                    $error = 'Your account is inactive. Please contact administrator.';
                    
                    // Log failed login attempt (inactive account)
                    $conn_temp = getDB();
                    $auditLogger = new AuditLogger($conn_temp);
                    $auditLogger->log(
                        'Failed Login - Inactive Account',
                        'authentication',
                        "Attempted login with inactive account: $username"
                    );
                    
                    $_SESSION['login_error'] = $error;
                    $_SESSION['login_old_username'] = $username;
                    header('Location: Login.php');
                    exit();
                }
            } else {
                $error = 'Invalid username or password';
                
                // Log failed login attempt
                try {
                    $conn_temp = getDB();
                    $auditLogger = new AuditLogger($conn_temp);
                    $auditLogger->log(
                        'Failed Login Attempt',
                        'authentication',
                        "Invalid login attempt for username: $username"
                    );
                } catch (Exception $e) {
                    // Silently fail if audit logging fails
                }
                
                $_SESSION['login_error'] = $error;
                $_SESSION['login_old_username'] = $username;
                header('Location: Login.php');
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['login_error'] = 'Login failed. Please try again later.';
            $_SESSION['login_old_username'] = $username;
            header('Location: Login.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Annual Investment Plan for Barangay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow: hidden;
            color: #1f2937;
        }

        .background-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
        }

        .background-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: blur(6px) saturate(95%);
            transform: scale(1.03);
        }

        .background-overlay {
            position: fixed;
            inset: 0;
            z-index: -1;
            background: linear-gradient(135deg, rgba(10, 28, 40, 0.26) 0%, rgba(35, 57, 77, 0.2) 50%, rgba(21, 42, 58, 0.24) 100%);
        }

        .login-container {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 28px;
        }

        .login-card {
            width: 100%;
            max-width: 760px;
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.45);
            box-shadow: 0 28px 60px rgba(17, 24, 39, 0.28);
            backdrop-filter: blur(2px);
        }

        .branding-section {
            flex: 0 0 40%;
            padding: 44px 28px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: linear-gradient(160deg, #deedf5 0%, #c7deeb 100%);
            border-right: 1px solid rgba(80, 112, 136, 0.14);
        }

        .logo-seal {
            width: 146px;
            height: 146px;
            border-radius: 50%;
            border: 0;
            background: rgba(255, 255, 255, 0.92);
            padding: 0;
            margin-bottom: 18px;
            box-shadow: 0 8px 20px rgba(41, 65, 86, 0.16);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .logo-seal img {
            display: block;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            object-position: center;
            image-rendering: -webkit-optimize-contrast;
            filter: contrast(1.03) saturate(1.03);
            transform: scale(1.08);
        }

        .municipality-name {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: 0.01em;
            color: #1e3a4f;
            margin-bottom: 8px;
            line-height: 1.05;
        }

        .system-name {
            max-width: 220px;
            font-size: 0.93rem;
            line-height: 1.5;
            color: #3f5d72;
            font-weight: 500;
        }

        .login-section {
            flex: 1;
            padding: 44px 40px 36px;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .welcome-title {
            margin: 0 0 4px;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #1f3a4d;
        }

        .welcome-subtitle {
            font-size: 0.95rem;
            color: #6b7280;
            margin-bottom: 26px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            margin-bottom: 7px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #374151;
            letter-spacing: 0.01em;
        }

        .form-control {
            width: 100%;
            height: 46px;
            padding: 10px 14px;
            border: 1px solid #d5dde8;
            border-radius: 10px;
            background: #fff;
            color: #1f2937;
            font-size: 0.95rem;
            transition: border-color 0.18s, box-shadow 0.18s;
        }

        .password-wrap {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #6b7280;
            width: 28px;
            height: 28px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
        }

        .password-toggle:hover {
            background: #eef2f7;
            color: #374151;
        }

        .password-wrap .form-control {
            padding-right: 44px;
        }

        .form-control::placeholder {
            color: #9ca3af;
        }

        .form-control:focus {
            border-color: #8fb886;
            box-shadow: 0 0 0 3px rgba(143, 184, 134, 0.22);
            outline: none;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            margin: 4px 0 22px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 16px;
            height: 16px;
            margin-right: 8px;
            accent-color: #8fb886;
            cursor: pointer;
        }

        .checkbox-group label {
            font-size: 0.86rem;
            color: #6b7280;
            cursor: pointer;
        }

        .btn-login {
            width: 100%;
            height: 46px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(180deg, #9fc193 0%, #8fb886 100%);
            color: #1c2a20;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            transition: transform 0.15s, box-shadow 0.2s, background 0.2s;
            box-shadow: 0 8px 18px rgba(143, 184, 134, 0.35);
            cursor: pointer;
        }

        .btn-login:hover {
            background: linear-gradient(180deg, #94ba87 0%, #83ad7b 100%);
            transform: translateY(-1px);
            box-shadow: 0 12px 22px rgba(131, 173, 123, 0.36);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .register-link {
            margin-top: 16px;
            font-size: 0.88rem;
            color: #6b7280;
            text-align: center;
        }

        .register-link a {
            color: #4f7b56;
            text-decoration: none;
            font-weight: 700;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .terms-link {
            margin-top: 12px;
            text-align: center;
            font-size: 0.8rem;
            color: #8792a2;
        }

        .terms-link a {
            color: #6b7280;
            text-decoration: none;
        }

        .terms-link a:hover {
            text-decoration: underline;
        }

        .alert {
            margin-bottom: 18px;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 0.9rem;
            border-left-width: 4px;
            border-left-style: solid;
        }

        .alert-danger {
            color: #9b1c1c;
            border: 1px solid #f4c7cc;
            border-left-color: #dc3545;
            background: #fdecee;
        }

        .alert-success {
            color: #0f5132;
            border: 1px solid #c8e8d4;
            border-left-color: #198754;
            background: #eaf8ef;
        }

        @media (max-width: 920px) {
            .login-card {
                max-width: 460px;
                flex-direction: column;
            }

            .branding-section {
                padding: 26px 24px;
                border-right: 0;
                border-bottom: 1px solid rgba(80, 112, 136, 0.14);
            }

            .logo-seal {
                width: 112px;
                height: 112px;
                margin-bottom: 12px;
            }

            .municipality-name {
                font-size: 1.45rem;
                margin-bottom: 4px;
            }

            .system-name {
                font-size: 0.86rem;
                max-width: 100%;
            }

            .login-section {
                padding: 30px 24px 26px;
            }

            .welcome-title {
                font-size: 1.7rem;
            }
        }

        @media (max-width: 520px) {
            body {
                overflow-y: auto;
            }

            .login-container {
                padding: 14px;
                min-height: 100vh;
            }

            .login-section {
                padding: 24px 18px 22px;
            }

            .welcome-title {
                font-size: 1.5rem;
            }

            .welcome-subtitle {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="background-container">
        <img src="../../Assets/Images/background.jpg" alt="Background">
    </div>
    <div class="background-overlay"></div>

    <div class="login-container">
        <div class="login-card">
            <!-- Branding Section -->
            <div class="branding-section">
                <div class="logo-seal">
                    <img src="../../Assets/Images/logo_aip.png" alt="Municipality Seal">
                </div>
                <div class="municipality-name">LIAN MUNICIPALITY</div>
                <div class="system-name">Annual Investment Plan for Barangay</div>
            </div>

            <!-- Login Form Section -->
            <div class="login-section">
                <h1 class="welcome-title">Welcome Back</h1>
                <p class="welcome-subtitle">Please login to your account</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required autocomplete="username" value="<?php echo htmlspecialchars($old_username); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                            <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="remember_me" name="remember_me" <?php echo $remember_checked ? 'checked' : ''; ?>>
                        <label for="remember_me">Remember me</label>
                    </div>

                    <button type="submit" class="btn-login">Login</button>
                </form>

                <div class="register-link">
                    Don't have an account? <a href="Register.php">Create one</a>
                </div>

                <div class="terms-link">
                    <i class="fas fa-file-alt"></i> <a href="Terms and Condition.php">Terms & Conditions</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        if (passwordInput && togglePassword && togglePasswordIcon) {
            togglePassword.addEventListener('click', function () {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                togglePasswordIcon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
                togglePassword.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            });
        }
    </script>
</body>
</html>

