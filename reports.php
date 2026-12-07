<?php
session_start();
require_once "db.php";

// Admin access only
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: login.php");
    exit();
}

// Total students
$studentResult = $conn->query("SELECT COUNT(*) AS total FROM students");
$totalStudents = $studentResult->fetch_assoc()["total"];

// Total faculty
$facultyResult = $conn->query("SELECT COUNT(*) AS total FROM faculty");
$totalFaculty = $facultyResult->fetch_assoc()["total"];

// Total departments
$departmentResult = $conn->query("SELECT COUNT(*) AS total FROM departments");
$totalDepartments = $departmentResult->fetch_assoc()["total"];

// Total subjects
$subjectResult = $conn->query("SELECT COUNT(*) AS total FROM subjects");
$totalSubjects = $subjectResult->fetch_assoc()["total"];

// Today's attendance
$attendanceResult = $conn->query("
    SELECT
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_count,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_count
    FROM attendance
    WHERE attendance_date = CURDATE()
");

$attendance = $attendanceResult->fetch_assoc();
$presentCount = $attendance["present_count"] ?? 0;
$absentCount = $attendance["absent_count"] ?? 0;

// Fee summary
$feeResult = $conn->query("
    SELECT
        COALESCE(SUM(total_amount), 0) AS total_fees,
        COALESCE(SUM(paid_amount), 0) AS collected_fees,
        COALESCE(SUM(total_amount - paid_amount), 0) AS pending_fees
    FROM fees
");

$fees = $feeResult->fetch_assoc();

// Examination count
$examResult = $conn->query("SELECT COUNT(*) AS total FROM exams");
$totalExams = $examResult->fetch_assoc()["total"];

// Result count
$resultResult = $conn->query("SELECT COUNT(*) AS total FROM results");
$totalResults = $resultResult->fetch_assoc()["total"];

// Department-wise student count
$departmentStudents = $conn->query("
    SELECT
        departments.department_name,
        COUNT(students.id) AS student_count
    FROM departments
    LEFT JOIN students
        ON departments.id = students.department_id
    GROUP BY departments.id, departments.department_name
    ORDER BY departments.department_name
");

// Recent announcements
$announcementResult = $conn->query("
    SELECT title, created_at
    FROM announcements
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reports | EDUCORE</title>

<link rel="stylesheet" href="style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #26332e;
}

.main {
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 12px;
}

.topbar h2 {
    margin: 0;
    font-size: 25px;
}

.admin {
    color: #555;
    font-size: 14px;
}

.welcome-banner {
    background: linear-gradient(120deg, #172b4d, #315b91);
    color: white;
    padding: 28px;
    border-radius: 15px;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.welcome-banner h2 {
    margin: 8px 0;
    font-size: 25px;
}

.welcome-banner p {
    margin: 0;
    color: #e0e8f3;
}

.banner-label {
    font-size: 12px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #d6e4f5;
}

.banner-icon {
    font-size: 48px;
}

.section {
    margin-bottom: 30px;
}

.section h3 {
    margin: 0 0 7px;
    font-size: 19px;
}

.section-subtitle {
    color: #7a8492;
    font-size: 13px;
    margin-bottom: 18px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    border: 1px solid #edf0f4;
}

.stat-card h4 {
    margin: 0 0 13px;
    color: #7a8492;
    font-size: 13px;
    font-weight: normal;
}

.stat-card h2 {
    margin: 0;
    font-size: 27px;
    color: #172b4d;
}

.stat-icon {
    font-size: 23px;
    margin-bottom: 12px;
}

.content-card {
    background: white;
    padding: 24px;
    border-radius: 13px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    border: 1px solid #edf0f4;
}

.content-card h3 {
    margin: 0 0 8px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 400px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #e8ece9;
    font-size: 14px;
}

th {
    background: #f0f3f7;
    color: #34445c;
    font-weight: 600;
}

.status-present {
    color: #16813b;
    font-weight: bold;
}

.status-absent {
    color: #c0392b;
    font-weight: bold;
}

.empty {
    color: #777;
    text-align: center;
    padding: 20px;
}

.fee-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 0;
    border-bottom: 1px solid #edf0f4;
    gap: 10px;
}

.fee-row:last-child {
    border-bottom: none;
}

.fee-row span {
    color: #697586;
    font-size: 14px;
}

.fee-row strong {
    color: #172b4d;
    font-size: 18px;
}

.collected {
    color: #16813b !important;
}

.pending {
    color: #c0392b !important;
}

.announcement-row {
    padding: 15px 0;
    border-bottom: 1px solid #e8ece9;
}

.announcement-row:last-child {
    border-bottom: none;
}

.announcement-row h4 {
    margin: 0;
    font-size: 15px;
}

.date {
    color: #7a8492;
    font-size: 12px;
    margin-top: 6px;
}

.back-btn {
    display: inline-block;
    padding: 10px 16px;
    background: #e9eff7;
    color: #172b4d;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 20px;
}

.back-btn:hover {
    background: #dce6f3;
}

@media(max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 650px) {
    .main {
        padding: 18px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .welcome-banner {
        padding: 22px;
    }

    .banner-icon {
        font-size: 35px;
    }
}
</style>

</head>

<body>

<div class="main">

    <div class="topbar">
        <h2>Reports Management</h2>

        <div class="admin">
            Administrator
        </div>
    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

    <div class="welcome-banner">

        <div>
            <div class="banner-label">EDUCORE / ADMINISTRATION</div>

            <h2>Institution Reports</h2>

            <p>
                View institution statistics, attendance,
                fee collection and academic information.
            </p>
        </div>

        <div class="banner-icon">📊</div>

    </div>

    <!-- Institution Overview -->

    <div class="section">

        <h3>Institution Overview</h3>

        <p class="section-subtitle">
            Overall statistics of your institution.
        </p>

        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon">🎓</div>
                <h4>Total Students</h4>
                <h2><?= number_format((int)$totalStudents) ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👨‍🏫</div>
                <h4>Total Faculty</h4>
                <h2><?= number_format((int)$totalFaculty) ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🏢</div>
                <h4>Total Departments</h4>
                <h2><?= number_format((int)$totalDepartments) ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <h4>Total Subjects</h4>
                <h2><?= number_format((int)$totalSubjects) ?></h2>
            </div>

        </div>

    </div>

    <!-- Academic Overview -->

    <div class="section">

        <h3>Academic Overview</h3>

        <p class="section-subtitle">
            Examination and result information.
        </p>

        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <h4>Total Examinations</h4>
                <h2><?= number_format((int)$totalExams) ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <h4>Total Results</h4>
                <h2><?= number_format((int)$totalResults) ?></h2>
            </div>

        </div>

    </div>

    <!-- Attendance Report -->

    <div class="section">

        <h3>Attendance Report – Today</h3>

        <p class="section-subtitle">
            Today's recorded attendance details.
        </p>

        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <h4>Present</h4>
                <h2 class="status-present">
                    <?= number_format((int)$presentCount) ?>
                </h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">❌</div>
                <h4>Absent</h4>
                <h2 class="status-absent">
                    <?= number_format((int)$absentCount) ?>
                </h2>
            </div>

        </div>

    </div>

    <!-- Fee Summary -->

    <div class="section">

        <h3>Fee Collection Report</h3>

        <p class="section-subtitle">
            Overall fee collection and pending balance.
        </p>

        <div class="content-card">

            <div class="fee-row">
                <span>Total Fees</span>

                <strong>
                    ₹<?= number_format((float)$fees["total_fees"], 2) ?>
                </strong>
            </div>

            <div class="fee-row">
                <span>Collected Fees</span>

                <strong class="collected">
                    ₹<?= number_format((float)$fees["collected_fees"], 2) ?>
                </strong>
            </div>

            <div class="fee-row">
                <span>Pending Fees</span>

                <strong class="pending">
                    ₹<?= number_format((float)$fees["pending_fees"], 2) ?>
                </strong>
            </div>

        </div>

    </div>

    <!-- Department-wise Students -->

    <div class="section">

        <h3>Department-wise Student Report</h3>

        <p class="section-subtitle">
            Student distribution across departments.
        </p>

        <div class="content-card">

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Department Name</th>
                            <th>Student Count</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $serialNumber = 1;

                    if ($departmentStudents && $departmentStudents->num_rows > 0):

                        while ($row = $departmentStudents->fetch_assoc()):
                    ?>

                        <tr>
                            <td><?= $serialNumber++ ?></td>

                            <td>
                                <?= htmlspecialchars($row["department_name"]) ?>
                            </td>

                            <td>
                                <?= number_format((int)$row["student_count"]) ?>
                            </td>
                        </tr>

                    <?php
                        endwhile;

                    else:
                    ?>

                        <tr>
                            <td colspan="3" class="empty">
                                No department information available.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Recent Announcements -->

    <div class="section">

        <h3>Recent Announcements</h3>

        <p class="section-subtitle">
            Latest five announcements published by the institution.
        </p>

        <div class="content-card">

            <?php if ($announcementResult && $announcementResult->num_rows > 0): ?>

                <?php while ($announcement = $announcementResult->fetch_assoc()): ?>

                    <div class="announcement-row">

                        <h4>
                            <?= htmlspecialchars($announcement["title"]) ?>
                        </h4>

                        <div class="date">
                            Published on:
                            <?= date("d M Y", strtotime($announcement["created_at"])) ?>
                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="empty">
                    No announcements available.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>