<?php
session_start();
require_once "db.php";

// Only logged-in users can change passwords
if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];
$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (strlen($newPassword) < 8) {

        $message = "New password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($newPassword !== $confirmPassword) {

        $message = "New password and confirmation do not match.";
        $messageType = "error";

    } else {

        $stmt = $conn->prepare("
            SELECT password
            FROM users
            WHERE id = ?
        ");

        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$account || !password_verify($currentPassword, $account["password"])) {

            $message = "Current password is incorrect.";
            $messageType = "error";

        } else {

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $update = $conn->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
            ");

            $update->bind_param("si", $newHash, $userId);

            if ($update->execute()) {
                $message = "Password changed successfully!";
                $messageType = "success";
            } else {
                $message = "Unable to update password. Please try again.";
                $messageType = "error";
            }

            $update->close();
        }
    }
}

// Role-based dashboard navigation
$dashboardLink = "dashboard.php";

if ($_SESSION["role"] === "teacher") {
    $dashboardLink = "teacher_dashboard.php";
} elseif ($_SESSION["role"] === "student") {
    $dashboardLink = "student_portal.php";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Change Password | EDUCORE</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    min-height: 100vh;
    background: #f2f5fa;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
}

/* Main Container */

.container {
    width: 100%;
    max-width: 480px;
    background: #ffffff;
    border-radius: 16px;
    padding: 38px;
    box-shadow: 0 8px 30px rgba(23, 43, 77, 0.09);
}

/* Header */

.logo {
    width: 55px;
    height: 55px;
    background: #172b4d;
    color: white;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 25px;
}

h1 {
    color: #172b4d;
    font-size: 25px;
    margin-bottom: 10px;
}

.subtitle {
    color: #7b8795;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 28px;
}

/* Form */

.form-group {
    margin-bottom: 21px;
}

label {
    display: block;
    color: #35445a;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 9px;
}

.password-box {
    position: relative;
}

input {
    width: 100%;
    padding: 13px 75px 13px 14px;
    border: 1px solid #dce2e9;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    color: #263b67;
    transition: 0.2s;
}

input:focus {
    border-color: #315a80;
    box-shadow: 0 0 0 3px rgba(49, 90, 128, 0.09);
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #315a80;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
    width: auto;
    padding: 5px;
}

/* Button */

.submit-btn {
    width: 100%;
    padding: 14px;
    background: #263b67;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 5px;
    transition: 0.3s;
}

.submit-btn:hover {
    background: #172b4d;
    transform: translateY(-1px);
}

/* Messages */

.message {
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 14px;
    line-height: 1.5;
}

.success {
    background: #e4f6eb;
    color: #176b3b;
    border: 1px solid #c5e9d2;
}

.error {
    background: #fff0f0;
    color: #a52c2c;
    border: 1px solid #f5cccc;
}

/* Password Note */

.password-note {
    background: #f4f7fb;
    padding: 13px 15px;
    border-radius: 8px;
    color: #718096;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 20px;
}

/* Navigation */

.back {
    display: block;
    text-align: center;
    margin-top: 25px;
    color: #315a80;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
}

.back:hover {
    color: #172b4d;
}

/* Footer */

.footer {
    text-align: center;
    color: #a0aab7;
    font-size: 11px;
    margin-top: 28px;
}

/* Responsive */

@media (max-width: 500px) {
    .container {
        padding: 27px 22px;
    }

    h1 {
        font-size: 22px;
    }
}
</style>

</head>

<body>

<div class="container">

    <div class="logo">E</div>

    <h1>Change Password</h1>

    <p class="subtitle">
        Keep your EDUCORE account secure by updating your password regularly.
    </p>

    <?php if ($message): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label for="current_password">Current Password</label>

            <div class="password-box">
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    placeholder="Enter current password"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('current_password', this)">
                    Show
                </button>
            </div>
        </div>

        <div class="form-group">
            <label for="new_password">New Password</label>

            <div class="password-box">
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="Enter new password"
                    minlength="8"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('new_password', this)">
                    Show
                </button>
            </div>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>

            <div class="password-box">
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Re-enter new password"
                    minlength="8"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('confirm_password', this)">
                    Show
                </button>
            </div>
        </div>

        <button type="submit" class="submit-btn">
            Update Password
        </button>

    </form>

    <div class="password-note">
        <strong>Password requirement:</strong>
        Your new password must contain at least 8 characters.
    </div>

    <a class="back" href="<?= htmlspecialchars($dashboardLink) ?>">
        ← Back to Dashboard
    </a>

    <div class="footer">
        © 2026 EDUCORE | Institution Management System
    </div>

</div>

<script>
function togglePassword(inputId, button) {

    const input = document.getElementById(inputId);

    if (input.type === "password") {
        input.type = "text";
        button.textContent = "Hide";
    } else {
        input.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>