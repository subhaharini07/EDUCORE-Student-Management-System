<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "teacher") {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];

// Get teacher details
$stmt = $conn->prepare("
    SELECT f.id, u.name, u.email, d.department_name, f.department_id
    FROM faculty f
    JOIN users u ON f.user_id = u.id
    LEFT JOIN departments d ON f.department_id = d.id
    WHERE f.user_id = ?
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

if (!$teacher) {
    die("Teacher profile not found. Please contact the administrator.");
}

$departmentId = (int)$teacher["department_id"];

// Department student count
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM students
    WHERE department_id = ?
");
$stmt->bind_param("i", $departmentId);
$stmt->execute();
$totalStudents = (int)$stmt->get_result()->fetch_assoc()["total"];

// Department subject count
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM subjects
    WHERE department_id = ?
");
$stmt->bind_param("i", $departmentId);
$stmt->execute();
$totalSubjects = (int)$stmt->get_result()->fetch_assoc()["total"];

// Today's attendance for this department
$stmt = $conn->prepare("
    SELECT
        SUM(a.status = 'Present') AS present_count,
        SUM(a.status = 'Absent') AS absent_count
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    WHERE s.department_id = ?
    AND a.attendance_date = CURDATE()
");
$stmt->bind_param("i", $departmentId);
$stmt->execute();
$attendance = $stmt->get_result()->fetch_assoc();

$presentCount = (int)($attendance["present_count"] ?? 0);
$absentCount = (int)($attendance["absent_count"] ?? 0);

// Latest announcements
$announcements = $conn->query("
    SELECT title, message, created_at
    FROM announcements
    ORDER BY created_at DESC
    LIMIT 5
");

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teacher Dashboard | EDUCORE</title>

<link rel="stylesheet" href="style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #26332e;
}

/* Sidebar */

.sidebar {
    width: 245px;
    height: 100vh;
    background: #172b4d;
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 28px 20px;
    overflow-y: auto;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 7px;
}

.subtitle {
    color: #aebdd1;
    font-size: 11px;
    letter-spacing: 1.5px;
    margin-bottom: 38px;
}

.nav-heading {
    color: #91a4bd;
    font-size: 11px;
    margin: 20px 10px 12px;
    letter-spacing: 1px;
}

.sidebar a {
    display: block;
    color: #dce4ed;
    text-decoration: none;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 8px;
    font-size: 14px;
    transition: 0.2s;
}

.sidebar a.active,
.sidebar a:hover {
    background: #315b91;
    color: white;
}

/* Main content */

.main {
    margin-left: 245px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.topbar h1 {
    font-size: 25px;
    margin: 0;
    color: #172b4d;
}

.account-label {
    color: #68778b;
    font-size: 13px;
}

.logout {
    background: #d9534f;
    color: white;
    text-decoration: none;
    padding: 10px 17px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
}

.logout:hover {
    background: #bd3d39;
}

/* Welcome banner */

.welcome {
    background: linear-gradient(120deg, #172b4d, #315b91);
    color: white;
    padding: 28px;
    border-radius: 14px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.welcome-label {
    font-size: 11px;
    letter-spacing: 1.5px;
    color: #c5d6ec;
    margin-bottom: 10px;
}

.welcome h2 {
    margin: 0 0 9px;
    font-size: 25px;
}

.welcome p {
    margin: 5px 0;
    color: #e0e8f3;
    font-size: 14px;
    line-height: 1.6;
}

.welcome-icon {
    font-size: 48px;
}

/* Statistics cards */

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    border: 1px solid #edf0f4;
}

.card-icon {
    font-size: 23px;
    margin-bottom: 13px;
}

.card p {
    color: #718096;
    font-size: 13px;
    margin: 0 0 12px;
}

.card h2 {
    color: #172b4d;
    font-size: 27px;
    margin: 0;
}

/* Sections */

.section {
    background: white;
    padding: 24px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    border: 1px solid #edf0f4;
}

.section h2 {
    font-size: 19px;
    margin: 0 0 18px;
    color: #172b4d;
}

.section-subtitle {
    color: #8793a1;
    font-size: 13px;
    margin: -10px 0 18px;
}

/* Quick actions */

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.actions a {
    background: #315b91;
    color: white;
    padding: 13px 19px;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: bold;
    transition: 0.2s;
}

.actions a:hover {
    background: #172b4d;
}

/* Profile */

.profile-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #edf0f4;
    gap: 15px;
}

.profile-row:last-child {
    border-bottom: none;
}

.profile-row span {
    color: #718096;
    font-size: 14px;
}

.profile-row strong {
    color: #263d55;
    font-size: 14px;
    text-align: right;
}

/* Announcements */

.announcement {
    padding: 17px 0;
    border-bottom: 1px solid #edf0f4;
}

.announcement:last-child {
    border-bottom: none;
}

.announcement h3 {
    font-size: 16px;
    color: #263d55;
    margin: 0 0 8px;
}

.announcement p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
    margin: 0 0 9px;
}

.announcement small {
    color: #8793a1;
    font-size: 12px;
}

.empty {
    color: #8793a1;
    font-size: 14px;
}

/* Responsive */

@media(max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        padding: 20px;
    }

    .subtitle {
        margin-bottom: 18px;
    }

    .nav-heading {
        margin-top: 12px;
    }

    .sidebar a {
        display: inline-block;
        margin: 3px;
        padding: 10px;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .topbar h1 {
        font-size: 20px;
    }

    .welcome {
        padding: 22px;
    }

    .welcome-icon {
        font-size: 35px;
    }
}

@media(max-width: 480px) {
    .cards {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .card {
        padding: 16px;
    }

    .card h2 {
        font-size: 23px;
    }

    .section {
        padding: 17px;
    }
}
</style>

</head>

<body>

<!-- Sidebar -->

<aside class="sidebar">

    <div class="logo">EDUCORE</div>

    <div class="subtitle">TEACHER PORTAL</div>

    <div class="nav-heading">MAIN MENU</div>

    <a href="teacher_dashboard.php" class="active">▦ Dashboard</a>

    <a href="attendance.php">✓ Mark Attendance</a>

    <div class="nav-heading">ACCOUNT</div>

    <a href="change_password.php">⚙ Change Password</a>

    <a href="logout.php">↪ Logout</a>

</aside>

<!-- Main content -->

<main class="main">

    <div class="topbar">

        <h1>Teacher Dashboard</h1>

        <div class="account-label">
            Teacher Account
        </div>

    </div>

    <!-- Welcome banner -->

    <div class="welcome">

        <div>

            <div class="welcome-label">
                EDUCORE / TEACHER DASHBOARD
            </div>

            <h2>Welcome, <?= e($teacher["name"]) ?>!</h2>

            <p>
                Department:
                <?= e($teacher["department_name"] ?? "Not assigned") ?>
            </p>

            <p>
                Manage student attendance and stay updated
                with institution announcements.
            </p>

        </div>

        <div class="welcome-icon">👨‍🏫</div>

    </div>

    <!-- Department statistics -->

    <div class="cards">

        <div class="card">
            <div class="card-icon">🎓</div>
            <p>Department Students</p>
            <h2><?= number_format($totalStudents) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">📚</div>
            <p>Department Subjects</p>
            <h2><?= number_format($totalSubjects) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">✅</div>
            <p>Present Today</p>
            <h2><?= number_format($presentCount) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">❌</div>
            <p>Absent Today</p>
            <h2><?= number_format($absentCount) ?></h2>
        </div>

    </div>

    <!-- Quick actions -->

    <section class="section">

        <h2>Quick Actions</h2>

        <p class="section-subtitle">
            Access your frequently used teacher activities.
        </p>

        <div class="actions">

            <a href="attendance.php">
                ✓ Mark Student Attendance
            </a>

        </div>

    </section>

    <!-- Teacher profile -->

    <section class="section">

        <h2>Teacher Profile</h2>

        <p class="section-subtitle">
            Your registered faculty information.
        </p>

        <div class="profile-row">
            <span>Name</span>
            <strong><?= e($teacher["name"]) ?></strong>
        </div>

        <div class="profile-row">
            <span>Email</span>
            <strong><?= e($teacher["email"]) ?></strong>
        </div>

        <div class="profile-row">
            <span>Department</span>
            <strong>
                <?= e($teacher["department_name"] ?? "Not assigned") ?>
            </strong>
        </div>

    </section>

    <!-- Announcements -->

    <section class="section">

        <h2>Latest Announcements</h2>

        <p class="section-subtitle">
            Stay informed about the latest institutional updates.
        </p>

        <?php if ($announcements && $announcements->num_rows > 0): ?>

            <?php while ($announcement = $announcements->fetch_assoc()): ?>

                <div class="announcement">

                    <h3><?= e($announcement["title"]) ?></h3>

                    <p>
                        <?= nl2br(e($announcement["message"])) ?>
                    </p>

                    <small>
                        Published:
                        <?= e($announcement["created_at"]) ?>
                    </small>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="empty">
                No announcements available.
            </p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>