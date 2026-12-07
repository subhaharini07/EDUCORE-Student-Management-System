<?php
session_start();
require_once "db.php";

// Allow only logged-in students
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];

// Get student details
$stmt = $conn->prepare("
    SELECT s.id, s.roll_number, u.name, u.email,
           d.department_name, c.class_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN departments d ON s.department_id = d.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student profile not found. Please contact the administrator.");
}

$studentId = (int)$student["id"];

// Attendance summary
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_days,
        SUM(status = 'Present') AS present_days,
        SUM(status = 'Absent') AS absent_days
    FROM attendance
    WHERE student_id = ?
");

$stmt->bind_param("i", $studentId);
$stmt->execute();
$attendance = $stmt->get_result()->fetch_assoc();

$totalDays = (int)($attendance["total_days"] ?? 0);
$presentDays = (int)($attendance["present_days"] ?? 0);
$absentDays = (int)($attendance["absent_days"] ?? 0);

$attendancePercentage = $totalDays > 0
    ? round(($presentDays / $totalDays) * 100, 1)
    : 0;

// Fee details
$stmt = $conn->prepare("
    SELECT fee_category, total_amount, paid_amount,
           (total_amount - paid_amount) AS pending_amount
    FROM fees
    WHERE student_id = ?
    ORDER BY fee_category
");

$stmt->bind_param("i", $studentId);
$stmt->execute();
$fees = $stmt->get_result();

// Results
$stmt = $conn->prepare("
    SELECT e.exam_name, sub.subject_name, r.marks
    FROM results r
    JOIN exams e ON r.exam_id = e.id
    JOIN subjects sub ON r.subject_id = sub.id
    WHERE r.student_id = ?
    ORDER BY e.exam_date DESC, sub.subject_name
");

$stmt->bind_param("i", $studentId);
$stmt->execute();
$results = $stmt->get_result();

// Recent attendance
$stmt = $conn->prepare("
    SELECT attendance_date, status
    FROM attendance
    WHERE student_id = ?
    ORDER BY attendance_date DESC
    LIMIT 10
");

$stmt->bind_param("i", $studentId);
$stmt->execute();
$recentAttendance = $stmt->get_result();

// Announcements
$announcements = $conn->query("
    SELECT title, message, created_at
    FROM announcements
    ORDER BY created_at DESC
    LIMIT 5
");

// Safe output function
function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Portal | EDUCORE</title>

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

.admin-info {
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
    margin: 0;
    color: #e0e8f3;
    font-size: 14px;
    line-height: 1.6;
}

.welcome-icon {
    font-size: 48px;
}

/* Dashboard cards */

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
    overflow-x: auto;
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

/* Tables */

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 450px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #edf0f4;
    font-size: 14px;
}

th {
    background: #f1f4f8;
    color: #34445c;
    font-weight: 600;
}

tr:last-child td {
    border-bottom: none;
}

/* Status badges */

.badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.present, .paid {
    background: #d8f5e5;
    color: #167443;
}

.absent, .pending {
    background: #ffe1e1;
    color: #b52d2d;
}

.partial {
    background: #fff0cf;
    color: #946000;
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
    line-height: 1.7;
    font-size: 14px;
    margin: 0 0 9px;
}

.announcement small {
    color: #8793a1;
    font-size: 12px;
}

.empty {
    color: #8793a1;
    padding: 15px 0;
    text-align: center;
}

/* Responsive layout */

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

    <div class="subtitle">STUDENT PORTAL</div>

    <div class="nav-heading">MAIN MENU</div>

    <a href="student_portal.php" class="active">▦ Dashboard</a>

    <a href="#profile">♙ My Profile</a>

    <a href="#attendance">✓ Attendance</a>

    <a href="#fees">₹ Fee Details</a>

    <a href="#results">▤ My Results</a>

    <a href="#announcements">◉ Announcements</a>

    <div class="nav-heading">ACCOUNT</div>

    <a href="change_password.php">⚙ Change Password</a>

    <a href="logout.php">↪ Logout</a>

</aside>

<!-- Main content -->

<main class="main">

    <div class="topbar">

        <h1>Student Dashboard</h1>

        <div class="admin-info">
            Student Account
        </div>

    </div>

    <!-- Welcome banner -->

    <div class="welcome">

        <div>

            <div class="welcome-label">
                EDUCORE / STUDENT DASHBOARD
            </div>

            <h2>Welcome, <?= e($student["name"]) ?>!</h2>

            <p>
                Access your academic information, attendance,
                fee details and examination updates in one place.
            </p>

        </div>

        <div class="welcome-icon">🎓</div>

    </div>

    <!-- Attendance summary -->

    <div class="cards">

        <div class="card">
            <div class="card-icon">📊</div>
            <p>Attendance Percentage</p>
            <h2><?= $attendancePercentage ?>%</h2>
        </div>

        <div class="card">
            <div class="card-icon">✅</div>
            <p>Present Days</p>
            <h2><?= $presentDays ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">❌</div>
            <p>Absent Days</p>
            <h2><?= $absentDays ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">📅</div>
            <p>Total Attendance Days</p>
            <h2><?= $totalDays ?></h2>
        </div>

    </div>

    <!-- Student profile -->

    <section class="section" id="profile">

        <h2>My Profile</h2>

        <p class="section-subtitle">
            Your registered personal and academic information.
        </p>

        <table>

            <tr>
                <th>Name</th>
                <td><?= e($student["name"]) ?></td>
            </tr>

            <tr>
                <th>Email</th>
                <td><?= e($student["email"]) ?></td>
            </tr>

            <tr>
                <th>Roll Number</th>
                <td><?= e($student["roll_number"]) ?></td>
            </tr>

            <tr>
                <th>Department</th>
                <td><?= e($student["department_name"] ?? "Not assigned") ?></td>
            </tr>

            <tr>
                <th>Class</th>
                <td><?= e($student["class_name"] ?? "Not assigned") ?></td>
            </tr>

        </table>

    </section>

    <!-- Attendance details -->

    <section class="section" id="attendance">

        <h2>Recent Attendance</h2>

        <p class="section-subtitle">
            Your latest ten attendance records.
        </p>

        <table>

            <tr>
                <th>Date</th>
                <th>Status</th>
            </tr>

            <?php if ($recentAttendance->num_rows > 0): ?>

                <?php while ($row = $recentAttendance->fetch_assoc()): ?>

                    <tr>

                        <td><?= e($row["attendance_date"]) ?></td>

                        <td>

                            <span class="badge <?= $row["status"] === "Present" ? "present" : "absent" ?>">
                                <?= e($row["status"]) ?>
                            </span>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="2" class="empty">
                        No attendance records available.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </section>

    <!-- Fee details -->

    <section class="section" id="fees">

        <h2>My Fee Details</h2>

        <p class="section-subtitle">
            View your total, paid and pending fee amounts.
        </p>

        <table>

            <tr>
                <th>Category</th>
                <th>Total Fee</th>
                <th>Paid</th>
                <th>Pending</th>
                <th>Status</th>
            </tr>

            <?php if ($fees->num_rows > 0): ?>

                <?php while ($fee = $fees->fetch_assoc()): ?>

                    <?php
                    $status = "Pending";
                    $badge = "pending";

                    if ((float)$fee["paid_amount"] >= (float)$fee["total_amount"]) {
                        $status = "Paid";
                        $badge = "paid";
                    } elseif ((float)$fee["paid_amount"] > 0) {
                        $status = "Partial";
                        $badge = "partial";
                    }
                    ?>

                    <tr>

                        <td><?= e($fee["fee_category"]) ?></td>

                        <td>
                            ₹<?= number_format((float)$fee["total_amount"], 2) ?>
                        </td>

                        <td>
                            ₹<?= number_format((float)$fee["paid_amount"], 2) ?>
                        </td>

                        <td>
                            ₹<?= number_format((float)$fee["pending_amount"], 2) ?>
                        </td>

                        <td>
                            <span class="badge <?= $badge ?>">
                                <?= $status ?>
                            </span>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="empty">
                        No fee records available.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </section>

    <!-- Examination results -->

    <section class="section" id="results">

        <h2>My Examination Results</h2>

        <p class="section-subtitle">
            View your published examination marks.
        </p>

        <table>

            <tr>
                <th>Examination</th>
                <th>Subject</th>
                <th>Marks</th>
            </tr>

            <?php if ($results->num_rows > 0): ?>

                <?php while ($result = $results->fetch_assoc()): ?>

                    <tr>

                        <td><?= e($result["exam_name"]) ?></td>

                        <td><?= e($result["subject_name"]) ?></td>

                        <td><?= e($result["marks"]) ?>/100</td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="3" class="empty">
                        No examination results published yet.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </section>

    <!-- Announcements -->

    <section class="section" id="announcements">

        <h2>Latest Announcements</h2>

        <p class="section-subtitle">
            Important updates from your institution.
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