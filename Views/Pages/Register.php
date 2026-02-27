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

$error = '';
$success = '';
$registration_closed = false;
$available_barangays = [];

// Check registration status
require_once '../../Database/connection.php';
$conn = getDB();

try {
    // Check if database connection is established
    if (!$conn) {
        throw new PDOException('Database connection failed. Please check database configuration.');
    }
    
    // Get all barangays
    $stmt = $conn->query("SELECT id, barangay_name FROM all_barangay ORDER BY barangay_name");
    $all_barangays = $stmt->fetchAll();
    
    // Get registered barangays
    $stmt = $conn->query("SELECT barangay_id FROM Users WHERE barangay_id IS NOT NULL AND role = 'user'");
    $registered_barangay_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Filter available barangays
    foreach ($all_barangays as $barangay) {
        if (!in_array($barangay['id'], $registered_barangay_ids)) {
            $available_barangays[] = $barangay;
        }
    }
    
    // Check if all barangays are registered
    if (count($available_barangays) == 0) {
        $registration_closed = true;
    }
    
} catch (PDOException $e) {
    // Show detailed error in development, generic message in production
    $error_message = 'Unable to load barangay list. Please contact administrator.';
    if (isset($_GET['debug']) || $_SERVER['SERVER_NAME'] == 'localhost') {
        $error_message .= ' Error: ' . $e->getMessage();
    }
    $error = $error_message;
    error_log('Register.php - Database Error: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$registration_closed) {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $barangay_id = $_POST['barangay_id'] ?? '';
    
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($barangay_id)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        try {
            // Check if barangay is already registered
            $stmt = $conn->prepare("SELECT id FROM Users WHERE barangay_id = ?");
            $stmt->execute([$barangay_id]);
            if ($stmt->fetch()) {
                $error = 'This barangay is already registered. Please refresh the page.';
            } else {
                // Check if username already exists
                $stmt = $conn->prepare("SELECT id FROM Users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $error = 'Username already exists';
                } else {
                    // Check if email already exists
                    $stmt = $conn->prepare("SELECT id FROM Users WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = 'Email already exists';
                    } else {
                        // Create new user
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("INSERT INTO Users (username, email, password, first_name, last_name, barangay_id, role, status) VALUES (?, ?, ?, ?, ?, ?, 'user', 'active')");
                        $stmt->execute([$username, $email, $hashed_password, $first_name, $last_name, $barangay_id]);
                        
                        // Redirect with success parameter
                        header('Location: Register.php?success=1');
                        exit();
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Annual Investment Plan for Barangay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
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

        .register-container {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 28px;
            overflow-y: auto;
        }

        .register-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.45);
            box-shadow: 0 28px 60px rgba(17, 24, 39, 0.28);
            backdrop-filter: blur(2px);
            display: flex;
            max-width: 940px;
            width: 100%;
            overflow: hidden;
        }

        .branding-section {
            background: linear-gradient(160deg, #deedf5 0%, #c7deeb 100%);
            padding: 44px 28px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex: 0 0 40%;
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
            text-align: center;
        }

        .system-name {
            max-width: 220px;
            font-size: 0.93rem;
            line-height: 1.5;
            color: #3f5d72;
            text-align: center;
            font-weight: 500;
        }

        .register-section {
            background: #f8fafc;
            padding: 38px 36px 30px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            max-height: 88vh;
            overflow-y: auto;
        }

        .register-section::-webkit-scrollbar {
            width: 8px;
        }

        .register-section::-webkit-scrollbar-thumb {
            background: #cdd5df;
            border-radius: 8px;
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
            font-size: 0.82rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 7px;
            letter-spacing: 0.01em;
            display: block;
        }

        .form-control {
            width: 100%;
            height: 46px;
            padding: 10px 14px;
            background: #fff;
            border: 1px solid #d5dde8;
            border-radius: 10px;
            font-size: 0.95rem;
            color: #1f2937;
            transition: border-color 0.18s, box-shadow 0.18s;
        }

        .form-control::placeholder {
            color: #9ca3af;
        }

        select.form-control {
            cursor: pointer;
        }

        .form-control:focus {
            outline: none;
            border-color: #8fb886;
            box-shadow: 0 0 0 3px rgba(143, 184, 134, 0.22);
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

        .form-row {
            display: flex;
            gap: 14px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .btn-register {
            width: 100%;
            height: 46px;
            background: linear-gradient(180deg, #9fc193 0%, #8fb886 100%);
            color: #1c2a20;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.2s, background 0.2s;
            margin-top: 10px;
            box-shadow: 0 8px 18px rgba(143, 184, 134, 0.35);
        }

        .btn-register:hover {
            background: linear-gradient(180deg, #94ba87 0%, #83ad7b 100%);
            transform: translateY(-1px);
            box-shadow: 0 12px 22px rgba(131, 173, 123, 0.36);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: fit-content;
            padding: 7px 12px;
            margin-bottom: 14px;
            background: #f3f6f9;
            color: #607084;
            border: 1px solid #d7dee6;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-back:hover {
            background: #eaf0f5;
            border-color: #c5d0dc;
            color: #4d5e72;
        }

        .btn-back i {
            font-size: 0.8rem;
        }

        .login-link {
            margin-top: 16px;
            text-align: center;
            font-size: 0.88rem;
            color: #6b7280;
        }

        .login-link a {
            color: #4f7b56;
            text-decoration: none;
            font-weight: 700;
        }

        .login-link a:hover {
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
            .register-card {
                flex-direction: column;
                max-width: 460px;
            }

            .branding-section {
                flex: 0 0 auto;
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

            .register-section {
                max-height: none;
                padding: 30px 24px 26px;
            }

            .form-row {
                flex-direction: column;
            }

            .welcome-title {
                font-size: 1.7rem;
            }
        }

        @media (max-width: 520px) {
            .register-container {
                padding: 14px;
            }

            .register-section {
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

    <div class="register-container">
        <div class="register-card">
            <!-- Branding Section -->
            <div class="branding-section">
                <div class="logo-seal">
                    <img src="../../Assets/Images/logo_aip.png" alt="Municipality Seal">
                </div>
                <div class="municipality-name">LIAN MUNICIPALITY</div>
                <div class="system-name">Annual Investment Plan for Barangay</div>
            </div>

            <!-- Register Form Section -->
            <div class="register-section">
                <a href="Login.php" class="btn-back" title="Back to Login">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <h1 class="welcome-title">Create Account</h1>
                <p class="welcome-subtitle">Please fill in your information to register</p>

                <?php if ($registration_closed): ?>
                    <div class="alert alert-danger">
                        <h4 style="margin-bottom: 10px;">Registration Closed</h4>
                        <p>All barangays have been registered. Registration is now closed.</p>
                        <p style="margin-top: 15px;">
                            <a href="Login.php" style="color: #721c24; font-weight: bold;">Go to Login Page</a>
                        </p>
                    </div>
                <?php else: ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" placeholder="Enter your first name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="last_name">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Enter your last name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="barangay_id">Barangay <span style="color: red;">*</span></label>
                        <select class="form-control" id="barangay_id" name="barangay_id" required>
                            <option value="">-- Select Barangay --</option>
                            <?php foreach ($available_barangays as $barangay): ?>
                                <option value="<?php echo $barangay['id']; ?>" <?php echo (isset($_POST['barangay_id']) && $_POST['barangay_id'] == $barangay['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($barangay['barangay_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="username">Username <span style="color: red;">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email <span style="color: red;">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="Enter your email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password <span style="color: red;">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                            <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm Password <span style="color: red;">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                            <button type="button" class="password-toggle" id="toggleConfirmPassword" aria-label="Show confirm password">
                                <i class="fas fa-eye" id="toggleConfirmPasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-register">Register</button>
                </form>

                <?php endif; ?>

                <div class="login-link">
                    Already have an account? <a href="Login.php">Login here</a>
                </div>

                <div class="terms-link">
                    <i class="fas fa-file-alt"></i> <a href="Terms and Condition.php">Terms & Conditions</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Check if registration was successful
        <?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
        Swal.fire({
            icon: 'success',
            title: 'Registration Successful!',
            text: 'Your account has been created successfully. You can now login.',
            confirmButtonText: 'Go to Login',
            confirmButtonColor: '#A5C89E',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'Login.php';
            }
        });
        <?php endif; ?>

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

        const confirmPasswordInput = document.getElementById('confirm_password');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const toggleConfirmPasswordIcon = document.getElementById('toggleConfirmPasswordIcon');

        if (confirmPasswordInput && toggleConfirmPassword && toggleConfirmPasswordIcon) {
            toggleConfirmPassword.addEventListener('click', function () {
                const isPassword = confirmPasswordInput.type === 'password';
                confirmPasswordInput.type = isPassword ? 'text' : 'password';
                toggleConfirmPasswordIcon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
                toggleConfirmPassword.setAttribute('aria-label', isPassword ? 'Hide confirm password' : 'Show confirm password');
            });
        }
    </script>
</body>
</html>

