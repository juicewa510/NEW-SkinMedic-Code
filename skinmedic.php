<?php
session_start();
require_once 'config.php';

// Helper function to return JSON response for AJAX
function ajaxResponse($success, $error = '', $redirect = '', $message = '') {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'error' => $error, 'redirect' => $redirect, 'message' => $message]);
    exit();
}

// Check if request is AJAX
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (isset($_POST['signup'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $firstName = trim($_POST['firstname'] ?? '');
    $lastName = trim($_POST['lastname'] ?? '');

    
    // Basic validation
    if (empty($email) || empty($password) || empty($confirmPassword) || empty($firstName) || empty($lastName)) {
        $error = 'All fields are required.';
        if ($isAjax) ajaxResponse(false, $error);
        $_SESSION['signup_error'] = $error;
        header("Location: index.php");
        exit();
    }
    if ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
        if ($isAjax) ajaxResponse(false, $error);
        $_SESSION['signup_error'] = $error;
        header("Location: index.php");
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
        if ($isAjax) ajaxResponse(false, $error);
        $_SESSION['signup_error'] = $error;
        header("Location: index.php");
        exit();
    }
    
   
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Password strength validation
    if (strlen($password) < 8)               { $error = 'Password must be at least 8 characters.';                    if ($isAjax) ajaxResponse(false, $error); $_SESSION['signup_error'] = $error; header("Location: index.php"); exit(); }
    if (!preg_match('/[A-Z]/', $password))   { $error = 'Password must contain at least one uppercase letter.';        if ($isAjax) ajaxResponse(false, $error); $_SESSION['signup_error'] = $error; header("Location: index.php"); exit(); }
    if (!preg_match('/[a-z]/', $password))   { $error = 'Password must contain at least one lowercase letter.';        if ($isAjax) ajaxResponse(false, $error); $_SESSION['signup_error'] = $error; header("Location: index.php"); exit(); }
    if (!preg_match('/[0-9]/', $password))   { $error = 'Password must contain at least one number.';                  if ($isAjax) ajaxResponse(false, $error); $_SESSION['signup_error'] = $error; header("Location: index.php"); exit(); }
    if (!preg_match('/[\W_]/', $password))   { $error = 'Password must contain at least one special character (!@#$).'; if ($isAjax) ajaxResponse(false, $error); $_SESSION['signup_error'] = $error; header("Location: index.php"); exit(); }
    
    // Check for existing email
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $error = 'Email is already registered!';
        if ($isAjax) ajaxResponse(false, $error);
        $_SESSION['signup_error'] = $error;
        header("Location: index.php");
        exit();
    }
    
    // Insert new user with defaults for missing fields
    $gender   = $_POST['gender'] ?? 'Not specified';
    $address  = trim($_POST['address'] ?? 'Not provided');
    $phone_no = trim($_POST['phone_no'] ?? 'Not provided');
    $role     = 'patient'; // Default role
    $stmt = $conn->prepare("INSERT INTO users (email, firstName, lastName, password_hash, gender, address, phone_no, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $email, $firstName, $lastName, $hashedPassword, $gender, $address, $phone_no, $role);
    if ($stmt->execute()) {
    // Redirect new users to login page instead of auto-login
        if ($isAjax) {
            ajaxResponse(true, '', 'index.php?login=true');
        } else {
        header("Location: index.php?login=true");
        }
    exit();
    } else {
        $error = 'Signup failed. Please try again.';
        if ($isAjax) ajaxResponse(false, $error);
        $_SESSION['signup_error'] = $error;
        header("Location: index.php");
        exit();
    }

}

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Basic validation
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
        if ($isAjax) ajaxResponse(false, $error);
        $_SESSION['login_error'] = $error;
        header("Location: index.php");
        exit();
    }
    
    // Fetch user
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            // Set session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['firstName'] = $user['firstName'];
            $_SESSION['lastName'] = $user['lastName'];
            $_SESSION['gender'] = $user['gender'];
            $_SESSION['address'] = $user['address'];
            $_SESSION['phone_no'] = $user['phone_no'];
            $_SESSION['profile_image'] = $user['profile_image'];
            $_SESSION['role'] = $user['role'];
            
           // Determine redirect based on role
            $redirect = ($user['role'] === 'doctor') ? 'doctor_page.php' : (($user['role'] === 'staff') ? 'staff_page.php' : 'patient_page.php');
            if ($isAjax) ajaxResponse(true, '', $redirect);
            header("Location: $redirect");
            exit();


        }
    }
    
    $error = 'Incorrect email or password.';
    if ($isAjax) ajaxResponse(false, $error);
    $_SESSION['login_error'] = $error;
    header("Location: index.php");
    exit();
}

if (isset($_POST['admin_login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
        if ($isAjax) ajaxResponse(false, $error);
        exit();
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['firstName'] = $user['firstName'];
            $_SESSION['lastName'] = $user['lastName'];
            $_SESSION['gender'] = $user['gender'];
            $_SESSION['address'] = $user['address'];
            $_SESSION['phone_no'] = $user['phone_no'];
            $_SESSION['profile_image'] = $user['profile_image'];
            $_SESSION['role'] = $user['role'];
            
            $redirect = 'admin_page.php';
            if ($isAjax) ajaxResponse(true, '', $redirect);
            header("Location: $redirect");
            exit();
        }
    }

    $error = 'Invalid admin credentials.';
    if ($isAjax) ajaxResponse(false, $error);
    exit();
}

/* ══════════════════════════════════════
   FORGOT PASSWORD — Step 1: Send OTP
══════════════════════════════════════ */
if (isset($_POST['forgot_password'])) {
    $email = trim($_POST['fp_email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($isAjax) ajaxResponse(false, 'Please enter a valid email address.');
        exit();
    }

    $stmt = $conn->prepare("SELECT user_id, firstName FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Always return success to prevent email enumeration
    if ($user) {
        // Generate 6-digit OTP
        $otp     = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = time() + 600; // 10 minutes

        // Store OTP in session
        $_SESSION['reset_otp']     = $otp;
        $_SESSION['reset_email']   = $email;
        $_SESSION['reset_expires'] = $expires;
        $_SESSION['reset_user_id'] = $user['user_id'];

        // Send OTP email
        $to      = $email;
        $name    = $user['firstName'];
        $subject = "Skin Medic — Password Reset Code";
        $body    = "
        <html><body style='font-family:Arial,sans-serif;background:#f4f4f4;padding:30px;'>
        <div style='max-width:480px;margin:auto;background:#fff;border-radius:12px;overflow:hidden;'>
          <div style='background:#80a833;padding:24px;text-align:center;'>
            <h2 style='color:#fff;margin:0;'>Skin Medic</h2>
            <p style='color:#e8f5c8;margin:4px 0 0;font-size:13px;'>Password Reset</p>
          </div>
          <div style='padding:28px 32px;'>
            <p style='color:#333;'>Hi <strong>{$name}</strong>,</p>
            <p style='color:#555;'>Use this code to reset your password. It expires in <strong>10 minutes</strong>.</p>
            <div style='text-align:center;margin:24px 0;'>
              <span style='display:inline-block;background:#f0f7e0;border:2px dashed #80a833;border-radius:10px;padding:14px 40px;font-size:36px;font-weight:700;color:#4a6e10;letter-spacing:10px;'>{$otp}</span>
            </div>
            <p style='color:#999;font-size:12px;'>If you didn't request this, please ignore this email.</p>
          </div>
        </div>
        </body></html>";

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: Skin Medic <noreply@skinmedic.com>\r\n";
        mail($to, $subject, $body, $headers);
    }

    if ($isAjax) ajaxResponse(true, '', '', 'Reset code sent! Check your email.');
    exit();
}

/* ══════════════════════════════════════
   FORGOT PASSWORD — Step 2: Verify OTP
══════════════════════════════════════ */
if (isset($_POST['verify_reset_otp'])) {
    $inputOtp = trim($_POST['otp'] ?? '');

    if (empty($_SESSION['reset_otp']) || empty($_SESSION['reset_expires'])) {
        if ($isAjax) ajaxResponse(false, 'Session expired. Please start over.');
        exit();
    }
    if (time() > $_SESSION['reset_expires']) {
        unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_expires'], $_SESSION['reset_user_id']);
        if ($isAjax) ajaxResponse(false, 'OTP has expired. Please request a new one.');
        exit();
    }
    if (!hash_equals($_SESSION['reset_otp'], $inputOtp)) {
        if ($isAjax) ajaxResponse(false, 'Invalid code. Please try again.');
        exit();
    }

    // Mark OTP as verified
    $_SESSION['otp_verified'] = true;
    unset($_SESSION['reset_otp'], $_SESSION['reset_expires']);

    if ($isAjax) ajaxResponse(true, '');
    exit();
}

/* ══════════════════════════════════════
   FORGOT PASSWORD — Step 3: Reset Password
══════════════════════════════════════ */
if (isset($_POST['reset_password'])) {
    if (empty($_SESSION['otp_verified']) || empty($_SESSION['reset_user_id'])) {
        if ($isAjax) ajaxResponse(false, 'Unauthorized. Please restart the reset process.');
        exit();
    }

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm) {
        if ($isAjax) ajaxResponse(false, 'Passwords do not match.');
        exit();
    }

    // Server-side strength validation
    if (strlen($password) < 8)              { if ($isAjax) ajaxResponse(false, 'Password must be at least 8 characters.'); exit(); }
    if (!preg_match('/[A-Z]/', $password))  { if ($isAjax) ajaxResponse(false, 'Password needs an uppercase letter.'); exit(); }
    if (!preg_match('/[a-z]/', $password))  { if ($isAjax) ajaxResponse(false, 'Password needs a lowercase letter.'); exit(); }
    if (!preg_match('/[0-9]/', $password))  { if ($isAjax) ajaxResponse(false, 'Password needs a number.'); exit(); }
    if (!preg_match('/[\W_]/', $password))  { if ($isAjax) ajaxResponse(false, 'Password needs a special character.'); exit(); }

    $hash   = password_hash($password, PASSWORD_DEFAULT);
    $userId = $_SESSION['reset_user_id'];

    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
    $stmt->bind_param("si", $hash, $userId);
    $stmt->execute();

    // Clean up session
    unset($_SESSION['otp_verified'], $_SESSION['reset_user_id'], $_SESSION['reset_email']);

    if ($isAjax) ajaxResponse(true, '', '', '✓ Password reset successfully! You can now log in.');
    exit();
}
?>