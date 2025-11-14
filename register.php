<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'paysure_insurance';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve form data
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // --- Validation ---

    // 1. Check for empty fields
    if (empty($full_name) || empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Please fill in all fields!";
    }
    // 2. Check for valid email format
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format!";
    }
    // 3. Check if passwords match
    elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    }
    // 4. Check password length (optional but recommended)
    elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    }
    else {
        try {
            // 5. Check if username already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error_message = "Username is already taken!";
            } else {
                // 6. Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error_message = "Email is already registered!";
                } else {
                    // All checks passed, proceed with registration
                    
                    // Hash the password
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new user into the database
                    // Default role is 'user' and is_active is 1
                    $insertStmt = $pdo->prepare(
                        "INSERT INTO users (full_name, username, email, password_hash, role, is_active) 
                         VALUES (?, ?, ?, ?, 'user', 1)"
                    );
                    
                    $insertStmt->execute([$full_name, $username, $email, $password_hash]);
                    
                    // Set success message and redirect
                    $success_message = "Registration successful! You can now log in.";
                    
                    // Redirect to login page after a short delay
                    header("refresh:2;url=login.php");
                }
            }
        } catch(PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Check if already logged in
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Paysure Dashboard</title>
    <style>
        /* Using the same styles from your login.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: oklch(0.75 0.2 130);
            --sidebar-bg: oklch(0.15 0 0);
            --sidebar-accent: oklch(0.25 0 0);
            --background: oklch(0.98 0 0);
            --card-bg: white;
            --text-primary: oklch(0.145 0 0);
            --text-muted: oklch(0.556 0 0);
            --border: oklch(0.922 0 0);
            --shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--background);
            color: var(--text-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow: hidden;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .login-container {
            display: flex;
            width: 100%;
            max-width: 1000px;
            /* Increased height for extra fields */
            min-height: 650px; 
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            animation: scaleIn 0.6s ease-out;
        }

        .login-sidebar {
            width: 40%;
            background: var(--sidebar-bg);
            color: white;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            animation: slideInLeft 0.6s ease-out;
        }

        .login-logo {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .login-logo span {
            color: var(--primary);
        }

        .login-sidebar p {
            color: oklch(0.7 0 0);
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .login-form {
            flex: 1;
            padding: 40px 60px; /* Adjusted padding */
            display: flex;
            flex-direction: column;
            justify-content: center;
            animation: fadeIn 0.8s ease-out 0.2s both;
            overflow-y: auto; /* Add scroll if content overflows */
        }

        .form-header {
            margin-bottom: 30px; /* Reduced margin */
        }

        .form-header h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .form-header p {
            color: var(--text-muted);
        }

        .form-group {
            margin-bottom: 20px; /* Reduced margin */
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(117, 190, 218, 0.1);
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(117, 190, 218, 0.3);
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            animation: fadeIn 0.3s ease-out;
        }
        
        .success-message {
            background: #e6fffa;
            color: #09855c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            animation: fadeIn 0.3s ease-out;
        }

        .form-footer {
            margin-top: 20px;
            text-align: center;
            color: var(--text-muted);
            font-size: 14px;
        }
        
        .form-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .form-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                height: auto;
                margin: 20px;
                min-height: 0;
            }
            
            .login-sidebar {
                width: 100%;
                padding: 30px;
            }
            
            .login-form {
                padding: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-sidebar">
            <div class="login-logo">
                <span>Paysure</span> Dashboard
            </div>
            <p>Join our platform today! Create your account to get started with managing your business operations.</p>
            <p>Access to CRM, user management, analytics, and more awaits.</p>
        </div>
        
        <div class="login-form">
            <div class="form-header">
                <h1>Create Account</h1>
                <p>Enter your details to register</p>
            </div>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="success-message">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" placeholder="Enter your full name" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-input" placeholder="Choose a username" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Create a password" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm your password" required>
                </div>
                
                <button type="submit" class="login-btn">Sign Up</button>
            </form>
            
            <div class="form-footer">
                <p>Already have an account? <a href="login.php">Sign In</a></p>
            </div>
        </div>
    </div>
</body>
</html>