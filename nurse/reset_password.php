<?php
require '../config/db_connect.php';
$message = '';
$show_form = false;

// Handle reset link with token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $email = $row['email'];
        $show_form = true;
    } else {
        $message = 'Invalid or expired reset link.';
    }
    $stmt->close();
}

// Handle password reset submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'])) {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    if ($new_password !== $confirm_password) {
        $message = 'Passwords do not match.';
        $show_form = true;
    } else {
        // No password length validation: allow any length, including 1 or 2 characters
        // Remove any previous length checks (none present in current code)
        // Everything else remains unchanged, as the code already allows short passwords
        // The password will be updated for the student in the database and visible to admin
        // No changes needed to admin side, since it reads from the same student_tbl
        // Validate token again
        $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $email = $row['email'];
            // Store password as plain text (not recommended for production)
            $stmt2 = $conn->prepare("UPDATE student_tbl SET password = ? WHERE email = ?");
            $stmt2->bind_param('ss', $new_password, $email);
            $stmt2->execute();
            if ($stmt2->affected_rows > 0) {
                // Remove used token
                $conn->query("DELETE FROM password_resets WHERE email = '$email'");
                // Redirect to login page
                header('Location: ../index.php?reset=success');
                exit();
            } else {
                $message = 'Password update failed. Please contact support or try again.';
            }
            $stmt2->close();
        } else {
            $message = 'Invalid or expired reset link.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        body {
            background: #f5f8fa;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .reset-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 6px 32px 0 rgba(0,0,0,0.14);
            max-width: 380px;
            width: 100%;
            padding: 38px 32px 32px 32px;
            margin: 0 auto;
            text-align: center;
        }
        .reset-card h2 {
            margin-top: 0;
            color: var(--button-bg, #0F172A);
            font-size: 2rem;
            margin-bottom: 18px;
        }
        .reset-card input[type="password"] {
            width: 100%;
            padding: 13px;
            margin-bottom: 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            background: #f0f4f8;
            font-size: 1.1rem;
            color: #0F172A;
        }
        .reset-card button {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: none;
            background: var(--button-bg, #0F172A);
            color: #fff;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.2s;
        }
        .reset-card button:hover {
            background: var(--color3b, #007B83);
        }
        .reset-message {
            color: #e74c3c;
            margin-bottom: 14px;
            font-size: 1.1rem;
        }
        @media (max-width: 600px) {
            .reset-card {
                padding: 20px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <h2>Reset Password</h2>
        <?php if ($message) echo '<div class="reset-message">'.$message.'</div>'; ?>
        <?php if ($show_form): ?>
        <form method="POST">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="password" name="new_password" placeholder="New Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
            <button type="submit">Reset Password</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>