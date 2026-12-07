<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT id, name, email, password, role FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {

        if (password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {
                header("Location: dashboard.php");
            } elseif ($user["role"] === "teacher") {
                header("Location: teacher_dashboard.php");
            } else {
                header("Location: student_portal.php");
            }

            exit();

        }
    }

    $stmt->close();

    $error = "Invalid email or password. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | EDUCORE</title>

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
    padding: 20px;
}

/* Main Layout */

.login-wrapper {
    width: 100%;
    max-width: 950px;
    min-height: 540px;
    background: white;
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 12px 40px rgba(23, 43, 77, 0.10);
}

/* Left Panel */

.brand-panel {
    background: #172b4d;
    color: white;
    padding: 55px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.brand-logo {
    width: 65px;
    height: 65px;
    background: white;
    color: #172b4d;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 30px;
}

.brand-panel h1 {
    font-size: 34px;
    letter-spacing: 2px;
    margin-bottom: 14px;
}

.brand-panel p {
    color: #d5deeb;
    font-size: 14px;
    line-height: 1.8;
}

.brand-line {
    width: 55px;
    height: 4px;
    background: #c58b68;
    border-radius: 5px;
    margin: 22px 0;
}

.brand-footer {
    margin-top: 55px;
    font-size: 12px;
    color: #aebbd0;
}

/* Right Panel */

.form-panel {
    padding: 55px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-panel h2 {
    color: #172b4d;
    font-size: 27px;
    margin-bottom: 10px;
}

.subtitle {
    color: #8792a2;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 30px;
}

/* Form */

.form-group {
    margin-bottom: 21px;
}

label {
    display: block;
    color: #35445a;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #dce2e9;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    color: #263b67;
}

input:focus {
    border-color: #315a80;
    box-shadow: 0 0 0 3px rgba(49, 90, 128, 0.08);
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 65px;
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
}

/* Login Button */

.login-btn {
    width: 100%;
    padding: 15px;
    background: #263b67;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 8px;
    transition: 0.3s;
}

.login-btn:hover {
    background: #172b4d;
    transform: translateY(-2px);
}

/* Error Message */

.error {
    background: #fff0f0;
    border: 1px solid #f5cccc;
    color: #a52c2c;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
}

/* Footer */

.form-footer {
    text-align: center;
    color: #a0aab7;
    font-size: 11px;
    margin-top: 30px;
}

/* Responsive */

@media (max-width: 700px) {

    .login-wrapper {
        grid-template-columns: 1fr;
        max-width: 430px;
    }

    .brand-panel {
        padding: 30px;
        min-height: 220px;
    }

    .brand-logo {
        width: 48px;
        height: 48px;
        font-size: 24px;
        margin-bottom: 15px;
    }

    .brand-panel h1 {
        font-size: 27px;
    }

    .brand-footer {
        margin-top: 20px;
    }

    .form-panel {
        padding: 35px 30px;
    }
}
</style>

</head>

<body>

<div class="login-wrapper">

    <!-- Brand Panel -->

    <div class="brand-panel">

        <div class="brand-logo">E</div>

        <h1>EDUCORE</h1>

        <div class="brand-line"></div>

        <p>
            Institution Management System
            <br><br>
            A centralized platform designed to simplify
            academic administration, student management
            and institutional activities.
        </p>

        <div class="brand-footer">
            © 2026 EDUCORE. All rights reserved.
        </div>

    </div>

    <!-- Login Form -->

    <div class="form-panel">

        <h2>Welcome Back</h2>

        <p class="subtitle">
            Sign in to access your EDUCORE account.
        </p>

        <?php if ($error): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email address"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <div class="password-box">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()">
                        Show
                    </button>

                </div>

            </div>

            <button type="submit" class="login-btn">
                Sign In
            </button>

        </form>

        <div class="form-footer">
            Secure Login Portal | EDUCORE
        </div>

    </div>

</div>

<script>
function togglePassword() {

    const password = document.getElementById("password");
    const button = document.querySelector(".toggle-password");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>