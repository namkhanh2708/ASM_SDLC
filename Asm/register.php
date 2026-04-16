<?php
include "db.php";
session_start();

$errors = [];
$old_data = [];

if (isset($_POST["register"])) {
    
    $fullname = trim($_POST["fullname"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    
    $old_data = [
        'fullname' => $fullname,
        'username' => $username,
        'email' => $email
    ];
    
    // Validate Full Name
    if(empty($fullname)) {
        $errors['fullname'] = "Please enter your full name";
    } elseif(strlen($fullname) < 5) {
        $errors['fullname'] = "Full name must be at least 5 characters";
    } elseif(strlen($fullname) > 100) {
        $errors['fullname'] = "Full name cannot exceed 100 characters";
    }
    
    // Validate Username
    if(empty($username)) {
        $errors['username'] = "Please enter a username";
    } elseif(strlen($username) < 3) {
        $errors['username'] = "Username must be at least 3 characters";
    } elseif(strlen($username) > 50) {
        $errors['username'] = "Username cannot exceed 50 characters";
    } elseif(!preg_match("/^[a-zA-Z0-9_]+$/", $username)) {
        $errors['username'] = "Username can only contain letters, numbers, and underscores";
    } else {
        $check_username = $conn->query("SELECT * FROM users WHERE username='$username'");
        if($check_username->num_rows > 0) {
            $errors['username'] = "Username already exists";
        }
    }
    
    // Validate Email
    if(empty($email)) {
        $errors['email'] = "Please enter your email";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format";
    } elseif(strlen($email) > 100) {
        $errors['email'] = "Email cannot exceed 100 characters";
    } else {
        $check_email = $conn->query("SELECT * FROM users WHERE email='$email'");
        if($check_email->num_rows > 0) {
            $errors['email'] = "Email already registered";
        }
    }
    
    // Validate Password
    if(empty($password)) {
        $errors['password'] = "Please enter a password";
    } elseif(strlen($password) < 6) {
        $errors['password'] = "Password must be at least 6 characters";
    } elseif(strlen($password) > 50) {
        $errors['password'] = "Password cannot exceed 50 characters";
    } elseif(!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/", $password)) {
        $errors['password'] = "Password must contain uppercase, lowercase, number, and special character";
    }
    
    // Validate Confirm Password
    if(empty($confirm_password)) {
        $errors['confirm_password'] = "Please confirm your password";
    } elseif($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match";
    }
    
    // If no errors, proceed with registration
    if(empty($errors)) {
        $password_hash = md5($password);
        
        if ($conn->query("INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password_hash')")) {
            $user_id = $conn->insert_id;
            
            // Add student role (role_id = 4)
            $conn->query("INSERT INTO user_role (id, role_id) VALUES ($user_id, 4)");
            
            // Auto-create student record
            $conn->query("
                INSERT INTO students (user_id, full_name, email, student_id) 
                VALUES ('$user_id', '$fullname', '$email', '$user_id')
            ");
            
            $success = "Registration successful! Please log in.";
            $old_data = [];
            
            echo "<script>setTimeout(function(){ window.location.href='login.php'; }, 2000);</script>";
        } else {
            $errors['general'] = "System error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register Account</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: linear-gradient(135deg, #fff7f0 0%, #ffe8d9 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    .form-container {
        background: white;
        border-radius: 24px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 500px;
        padding: 40px;
        animation: fadeInUp 0.5s ease-out;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    h2 {
        text-align: center;
        color: #ff7a18;
        font-size: 28px;
        margin-bottom: 10px;
    }

    .subtitle {
        text-align: center;
        color: #999;
        font-size: 14px;
        margin-bottom: 30px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #333;
        font-size: 14px;
    }

    .label-required {
        color: #ff7a18;
        margin-left: 3px;
    }

    input {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }

    input:focus {
        outline: none;
        border-color: #ff7a18;
        box-shadow: 0 0 0 3px rgba(255,122,24,0.1);
    }

    input.error {
        border-color: #dc3545;
        background: #fff8f8;
    }

    .error-message {
        color: #dc3545;
        font-size: 12px;
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .error-message::before {
        content: "⚠️";
    }

    .success-message {
        background: #d4edda;
        color: #155724;
        padding: 12px 15px;
        border-radius: 10px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
    }

    .general-error {
        background: #f8d7da;
        color: #721c24;
        padding: 12px 15px;
        border-radius: 10px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
    }

    .password-hint {
        font-size: 11px;
        color: #999;
        margin-top: 5px;
    }

    button {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #ff7a18, #ff944d);
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 10px;
    }

    button:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(255,122,24,0.3);
    }

    .register-link {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
        color: #666;
    }

    .register-link a {
        color: #ff7a18;
        text-decoration: none;
        font-weight: 600;
    }

    .register-link a:hover {
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        .form-container {
            padding: 25px;
        }
        h2 {
            font-size: 24px;
        }
    }
</style>
</head>

<body>

<div class="form-container">
    <h2>📝 Register Account</h2>
    <div class="subtitle">Create an account to start learning</div>

    <?php if(isset($success)): ?>
    <div class="success-message">
        <span>✅</span>
        <span><?= $success ?></span>
    </div>
    <?php endif; ?>

    <?php if(isset($errors['general'])): ?>
    <div class="general-error">
        <span>❌</span>
        <span><?= $errors['general'] ?></span>
    </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Full Name <span class="label-required">*</span></label>
            <input type="text" 
                   name="fullname" 
                   placeholder="Enter your full name"
                   value="<?= htmlspecialchars($old_data['fullname'] ?? '') ?>"
                   class="<?= isset($errors['fullname']) ? 'error' : '' ?>">
            <?php if(isset($errors['fullname'])): ?>
                <div class="error-message"><?= $errors['fullname'] ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Username <span class="label-required">*</span></label>
            <input type="text" 
                   name="username" 
                   placeholder="Letters, numbers, and underscores only"
                   value="<?= htmlspecialchars($old_data['username'] ?? '') ?>"
                   class="<?= isset($errors['username']) ? 'error' : '' ?>">
            <?php if(isset($errors['username'])): ?>
                <div class="error-message"><?= $errors['username'] ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Email <span class="label-required">*</span></label>
            <input type="email" 
                   name="email" 
                   placeholder="example@email.com"
                   value="<?= htmlspecialchars($old_data['email'] ?? '') ?>"
                   class="<?= isset($errors['email']) ? 'error' : '' ?>">
            <?php if(isset($errors['email'])): ?>
                <div class="error-message"><?= $errors['email'] ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Password <span class="label-required">*</span></label>
            <input type="password" 
                   name="password" 
                   placeholder="Enter password"
                   class="<?= isset($errors['password']) ? 'error' : '' ?>">
            <?php if(isset($errors['password'])): ?>
                <div class="error-message"><?= $errors['password'] ?></div>
            <?php endif; ?>
            <div class="password-hint">
                💡 Password must be at least 6 characters, including uppercase, lowercase, number, and special character
            </div>
        </div>

        <div class="form-group">
            <label>Confirm Password <span class="label-required">*</span></label>
            <input type="password" 
                   name="confirm_password" 
                   placeholder="Re-enter password"
                   class="<?= isset($errors['confirm_password']) ? 'error' : '' ?>">
            <?php if(isset($errors['confirm_password'])): ?>
                <div class="error-message"><?= $errors['confirm_password'] ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" name="register">Register</button>
    </form>

    <p class="register-link">
        Already have an account? 
        <a href="login.php">Login now</a>
    </p>
</div>

</body>
</html>