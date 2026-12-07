<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

require_once "db.php";

function getCount($conn, $table) {
    $allowed = ["students", "faculty", "departments"];

    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM $table");
    return $result ? (int)$result->fetch_assoc()["total"] : 0;
}

$students = getCount($conn, "students");
$faculty = getCount($conn, "faculty");
$departments = getCount($conn, "departments");

$presentResult = $conn->query(
    "SELECT COUNT(*) AS total FROM attendance
     WHERE attendance_date = CURDATE() AND status = 'Present'"
);
$present = $presentResult ? (int)$presentResult->fetch_assoc()["total"] : 0;

$absentResult = $conn->query(
    "SELECT COUNT(*) AS total FROM attendance
     WHERE attendance_date = CURDATE() AND status = 'Absent'"
);
$absent = $absentResult ? (int)$absentResult->fetch_assoc()["total"] : 0;

$feeResult = $conn->query(
    "SELECT
        COALESCE(SUM(total_amount), 0) AS total,
        COALESCE(SUM(paid_amount), 0) AS paid
     FROM fees"
);
$feeData = $feeResult->fetch_assoc();

$totalFees = (float)$feeData["total"];
$paidFees = (float)$feeData["paid"];
$pendingFees = max(0, $totalFees - $paidFees);

$announcementResult = $conn->query(
    "SELECT title, message, created_at
     FROM announcements
     ORDER BY created_at DESC
     LIMIT 5"
);
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EDUCORE | Admin Dashboard</title>
<link rel="stylesheet" href="style.css">
</head>

<body>

<aside class="sidebar">

<div class="brand">
    <div class="logo">EDUCORE</div>
    <div class="logo-sub">INSTITUTION MANAGEMENT</div>
</div>

<div class="nav-heading">MAIN MENU</div>

<a href="dashboard.php" class="active">▦ Dashboard</a>
<a href="students.php">♙ Students</a>
<a href="faculty.php">♙ Faculty</a>
<a href="departments.php">▤ Departments & Classes</a>
<a href="attendance.php">✓ Attendance</a>
<a href="academics.php">▣ Academics</a>
<a href="examinations.php">✎ Examination</a>
<a href="fees.php">₹ Fee Management</a>
<a href="announcements.php">▣ Announcements</a>
<a href="reports.php">▥ Reports</a>

<div class="nav-heading">ACCOUNT</div>

<a href="change_password.php">⚙ Change Password</a>
<a href="logout.php" class="logout">↪ Logout</a>

<div class="sidebar-footer">
    <strong>EDUCORE</strong>
    <p>Institution Management System</p>
</div>

</aside>

<main class="main">

<header class="topbar">
    <div>
        <h2>Dashboard Overview</h2>
        <p>Welcome back, <?= htmlspecialchars($_SESSION["name"]) ?>!</p>
    </div>

    <div class="admin">
        <span class="admin-dot"></span>
        Administrator
    </div>
</header>

<section class="welcome-banner">
    <div>
        <span class="banner-label">ADMIN CONTROL PANEL</span>
        <h2>Welcome to EDUCORE</h2>
        <p>Manage your institution's activities from one place.</p>
    </div>
    <div class="banner-icon">▦</div>
</section>

<section class="cards">

    <div class="card">
        <div class="card-icon">♙</div>
        <p>Total Students</p>
        <h2><?= $students ?></h2>
        <small>Registered students</small>
    </div>

    <div class="card">
        <div class="card-icon">♟</div>
        <p>Total Faculty</p>
        <h2><?= $faculty ?></h2>
        <small>Teaching staff</small>
    </div>

    <div class="card">
        <div class="card-icon">▤</div>
        <p>Departments</p>
        <h2><?= $departments ?></h2>
        <small>Active departments</small>
    </div>

    <div class="card">
        <div class="card-icon">✓</div>
        <p>Today's Present</p>
        <h2><?= $present ?></h2>
        <small>Attendance records</small>
    </div>

</section>

<section class="dashboard-grid">

    <div class="section">
        <h3>Attendance Overview</h3>
        <p class="section-subtitle">Today's attendance records</p>

        <div class="fee-row">
            <span>Present</span>
            <strong class="success-text"><?= $present ?></strong>
        </div>

        <div class="fee-row">
            <span>Absent</span>
            <strong class="danger-text"><?= $absent ?></strong>
        </div>

        <div class="fee-row">
            <span>Total Marked</span>
            <strong><?= $present + $absent ?></strong>
        </div>
    </div>

    <div class="section">
        <h3>Fee Collection Overview</h3>
        <p class="section-subtitle">Institution fee summary</p>

        <div class="fee-row">
            <span>Total Fees</span>
            <strong>₹<?= number_format($totalFees, 2) ?></strong>
        </div>

        <div class="fee-row">
            <span>Collected</span>
            <strong class="success-text">₹<?= number_format($paidFees, 2) ?></strong>
        </div>

        <div class="fee-row">
            <span>Pending</span>
            <strong class="danger-text">₹<?= number_format($pendingFees, 2) ?></strong>
        </div>
    </div>

</section>

<section class="section">
    <h3>Recent Announcements</h3>
    <p class="section-subtitle">Latest updates from your institution</p>

    <?php if ($announcementResult && $announcementResult->num_rows > 0): ?>

        <?php while ($item = $announcementResult->fetch_assoc()): ?>

            <div class="announcement">
                <strong><?= htmlspecialchars($item["title"]) ?></strong>

                <p><?= nl2br(htmlspecialchars($item["message"])) ?></p>

                <small>
                    <?= htmlspecialchars(date("d M Y", strtotime($item["created_at"]))) ?>
                </small>
            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No announcements available.</p>

    <?php endif; ?>

</section>

</main>

</body>
</html>