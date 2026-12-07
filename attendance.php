<?php
session_start();
require_once "db.php";

// Allow only admin and teacher
if (
    !isset($_SESSION["user_id"], $_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["admin", "teacher"], true)
) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];
$role = $_SESSION["role"];

$message = "";
$messageType = "success";
$teacherDepartmentId = null;

// Get teacher's assigned department
if ($role === "teacher") {
    $stmt = $conn->prepare("
        SELECT department_id
        FROM faculty
        WHERE user_id = ?
    ");

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $teacher = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$teacher || !$teacher["department_id"]) {
        die("Your department is not assigned. Please contact the administrator.");
    }

    $teacherDepartmentId = (int)$teacher["department_id"];
}

// Validate date
function validDate($date) {
    $dateObject = DateTime::createFromFormat("Y-m-d", $date);
    return $dateObject && $dateObject->format("Y-m-d") === $date;
}

$selectedDate = $_GET["date"] ?? date("Y-m-d");

if (!validDate($selectedDate)) {
    $selectedDate = date("Y-m-d");
}

// Save attendance
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_attendance"])) {

    $date = $_POST["attendance_date"] ?? "";
    $studentIds = $_POST["student_id"] ?? [];
    $statuses = $_POST["status"] ?? [];

    if (!validDate($date)) {
        $message = "Invalid attendance date.";
        $messageType = "error";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO attendance
            (student_id, attendance_date, status, marked_by)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            status = VALUES(status),
            marked_by = VALUES(marked_by)
        ");

        $checkStudent = $conn->prepare("
            SELECT id
            FROM students
            WHERE id = ?
            AND department_id = ?
        ");

        $success = true;
        $savedCount = 0;

        foreach ($studentIds as $studentId) {

            $studentId = (int)$studentId;
            $status = $statuses[$studentId] ?? "";

            if (
                $studentId <= 0 ||
                !in_array($status, ["Present", "Absent"], true)
            ) {
                continue;
            }

            // Teacher can save only their department students
            if ($role === "teacher") {

                $checkStudent->bind_param(
                    "ii",
                    $studentId,
                    $teacherDepartmentId
                );

                $checkStudent->execute();

                if ($checkStudent->get_result()->num_rows === 0) {
                    $success = false;
                    continue;
                }
            }

            $stmt->bind_param(
                "issi",
                $studentId,
                $date,
                $status,
                $userId
            );

            if ($stmt->execute()) {
                $savedCount++;
            } else {
                $success = false;
            }
        }

        $stmt->close();
        $checkStudent->close();

        if ($success && $savedCount > 0) {
            $message = "Attendance saved successfully!";
        } elseif ($savedCount > 0) {
            $message = "Some attendance records could not be saved.";
            $messageType = "error";
        } else {
            $message = "No valid attendance records were saved.";
            $messageType = "error";
        }

        $selectedDate = $date;
    }
}

// Fetch students according to role
if ($role === "teacher") {

    $stmt = $conn->prepare("
        SELECT s.id, s.roll_number, u.name, a.status
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN attendance a
            ON a.student_id = s.id
            AND a.attendance_date = ?
        WHERE s.department_id = ?
        ORDER BY s.roll_number
    ");

    $stmt->bind_param("si", $selectedDate, $teacherDepartmentId);
    $stmt->execute();

    $students = $stmt->get_result();

} else {

    $stmt = $conn->prepare("
        SELECT s.id, s.roll_number, u.name, a.status
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN attendance a
            ON a.student_id = s.id
            AND a.attendance_date = ?
        ORDER BY s.roll_number
    ");

    $stmt->bind_param("s", $selectedDate);
    $stmt->execute();

    $students = $stmt->get_result();
}

$studentCount = $students->num_rows;

$presentCount = 0;
$absentCount = 0;
$markedCount = 0;

// Count existing attendance records
while ($row = $students->fetch_assoc()) {
    if ($row["status"] === "Present") {
        $presentCount++;
        $markedCount++;
    } elseif ($row["status"] === "Absent") {
        $absentCount++;
        $markedCount++;
    }
}

// Reset result pointer for displaying the table
$students->data_seek(0);

$backLink = ($role === "teacher")
    ? "teacher_dashboard.php"
    : "dashboard.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>EDUCORE | Attendance Management</title>

<link rel="stylesheet" href="style.css">

<style>
.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    font-size: 27px;
    margin: 0 0 7px;
    color: #263247;
}

.page-heading p {
    color: #7b8494;
    margin: 0;
}

.attendance-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 23px;
}

.stat-panel,
.content-panel {
    background: #fff;
    padding: 22px;
    border-radius: 13px;
    box-shadow: 0 3px 15px #00000008;
}

.stat-panel span {
    color: #788397;
    font-size: 13px;
}

.stat-panel h2 {
    margin: 10px 0 0;
    font-size: 27px;
    color: #263b67;
}

.content-panel {
    margin-bottom: 22px;
}

.content-panel h3 {
    margin: 0 0 8px;
    font-size: 18px;
    color: #263247;
}

.panel-description {
    color: #8992a1;
    font-size: 13px;
    margin: 0 0 20px;
}

.filter-form {
    display: flex;
    align-items: end;
    gap: 15px;
    flex-wrap: wrap;
}

.form-group {
    flex: 1;
    min-width: 200px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #46536a;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #dfe4ec;
    border-radius: 8px;
    font-size: 14px;
}

.primary-btn {
    background: #263b67;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.primary-btn:hover {
    background: #172b4d;
}

.department-note {
    background: #eaf1ff;
    color: #263b67;
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
}

.notice {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.notice.success {
    background: #e8f7ed;
    color: #247345;
}

.notice.error {
    background: #fff0f0;
    color: #b33b3b;
}

.table-wrap {
    overflow-x: auto;
}

.attendance-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

.attendance-table th {
    background: #f1f4f9;
    color: #56647a;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.attendance-table th,
.attendance-table td {
    padding: 15px 13px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

.attendance-table td {
    color: #4b5669;
}

.attendance-table select {
    padding: 9px 12px;
    border: 1px solid #dfe4ec;
    border-radius: 7px;
    background: white;
    min-width: 125px;
}

.student-name {
    font-weight: 600;
    color: #263247;
}

.empty-state {
    text-align: center;
    padding: 25px;
    color: #8992a1;
}

.save-area {
    margin-top: 20px;
    display: flex;
    justify-content: flex-end;
}

@media(max-width:700px) {
    .attendance-stats {
        grid-template-columns: 1fr;
    }

    .filter-form {
        align-items: stretch;
        flex-direction: column;
    }

    .form-group {
        width: 100%;
    }

    .save-area {
        justify-content: stretch;
    }

    .save-area button {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <div class="brand">
        <div class="logo">E</div>
        <div>
            <h2>EDUCORE</h2>
            <span class="logo-sub">INSTITUTION MANAGEMENT</span>
        </div>
    </div>

    <p class="nav-heading">MAIN MENU</p>

    <?php if ($role === "admin"): ?>

        <a href="dashboard.php">Dashboard</a>
        <a href="students.php">Students</a>
        <a href="faculty.php">Faculty</a>
        <a href="departments.php">Departments</a>
        <a href="attendance.php" class="active">Attendance</a>
        <a href="academics.php">Academics</a>
        <a href="examinations.php">Examinations</a>
        <a href="fees.php">Fees</a>
        <a href="announcements.php">Announcements</a>
        <a href="reports.php">Reports</a>

    <?php else: ?>

        <a href="teacher_dashboard.php">Dashboard</a>
        <a href="attendance.php" class="active">Attendance</a>

    <?php endif; ?>

    <p class="nav-heading">ACCOUNT</p>

    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>

</div>

<main class="main">

    <div class="topbar">
        <h3>Attendance Management</h3>

        <div class="admin">
            <span class="admin-dot"></span>
            <?= $role === "admin" ? "Administrator" : "Teacher" ?>
        </div>
    </div>

    <section class="page-heading">
        <h1>Attendance Management</h1>
        <p>Monitor and manage daily student attendance.</p>
    </section>

    <?php if ($message): ?>
        <div class="notice <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($role === "teacher"): ?>
        <div class="department-note">
            You can mark attendance only for students in your assigned department.
        </div>
    <?php endif; ?>

    <section class="attendance-stats">

        <div class="stat-panel">
            <span>Total Students</span>
            <h2><?= (int)$studentCount ?></h2>
        </div>

        <div class="stat-panel">
            <span>Present</span>
            <h2><?= (int)$presentCount ?></h2>
        </div>

        <div class="stat-panel">
            <span>Absent</span>
            <h2><?= (int)$absentCount ?></h2>
        </div>

    </section>

    <section class="content-panel">

        <h3>Select Attendance Date</h3>
        <p class="panel-description">
            Choose a date to view or update student attendance.
        </p>

        <form method="GET" class="filter-form">

            <div class="form-group">
                <label>Attendance Date</label>

                <input
                    type="date"
                    name="date"
                    value="<?= e($selectedDate) ?>"
                    required
                >
            </div>

            <button type="submit" class="primary-btn">
                View Attendance
            </button>

        </form>

    </section>

    <section class="content-panel">

        <h3>Student Attendance List</h3>

        <p class="panel-description">
            Select the attendance status for each student and save the records.
        </p>

        <form method="POST">

            <input
                type="hidden"
                name="attendance_date"
                value="<?= e($selectedDate) ?>"
            >

            <div class="table-wrap">

                <table class="attendance-table">

                    <tr>
                        <th>Roll Number</th>
                        <th>Student Name</th>
                        <th>Attendance Status</th>
                    </tr>

                    <?php if ($studentCount > 0): ?>

                        <?php while ($s = $students->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= e($s["roll_number"]) ?>
                                </td>

                                <td class="student-name">
                                    <?= e($s["name"]) ?>
                                </td>

                                <td>

                                    <input
                                        type="hidden"
                                        name="student_id[]"
                                        value="<?= (int)$s["id"] ?>"
                                    >

                                    <select name="status[<?= (int)$s["id"] ?>]" required>

                                        <option value="Present"
                                            <?= $s["status"] === "Present" ? "selected" : "" ?>>
                                            Present
                                        </option>

                                        <option value="Absent"
                                            <?= $s["status"] === "Absent" ? "selected" : "" ?>>
                                            Absent
                                        </option>

                                    </select>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty-state">
                                No students available.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

            </div>

            <?php if ($studentCount > 0): ?>

                <div class="save-area">
                    <button
                        type="submit"
                        name="save_attendance"
                        class="primary-btn"
                    >
                        Save Attendance
                    </button>
                </div>

            <?php endif; ?>

        </form>

    </section>

</main>

</body>
</html>