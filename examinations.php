<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $examName = trim($_POST["exam_name"] ?? "");
    $examDate = $_POST["exam_date"] ?? "";

    $dateObject = DateTime::createFromFormat("Y-m-d", $examDate);
    $validDate = $dateObject && $dateObject->format("Y-m-d") === $examDate;

    if ($examName === "" || !$validDate) {
        $message = "Please enter a valid examination name and date.";
        $messageType = "error";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM exams WHERE exam_name = ? AND exam_date = ?"
        );
        $check->bind_param("ss", $examName, $examDate);
        $check->execute();

        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {
            $message = "This examination is already scheduled on that date.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO exams (exam_name, exam_date) VALUES (?, ?)"
            );
            $stmt->bind_param("ss", $examName, $examDate);

            if ($stmt->execute()) {
                $message = "Examination scheduled successfully!";
                $messageType = "success";
            } else {
                $message = "Unable to schedule examination.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}

$exams = $conn->query(
    "SELECT id, exam_name, exam_date FROM exams ORDER BY exam_date DESC"
);

$totalExams = $exams ? $exams->num_rows : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Examination Management | EDUCORE</title>

<link rel="stylesheet" href="style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #26364b;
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
    gap: 15px;
}

.topbar h2 {
    margin: 0;
    font-size: 25px;
}

.page-subtitle {
    color: #7b8798;
    font-size: 14px;
    margin-top: 7px;
}

.welcome-banner {
    background: linear-gradient(120deg, #1d3557, #3568a5);
    color: white;
    padding: 27px 30px;
    border-radius: 14px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.welcome-banner h2 {
    margin: 8px 0;
    font-size: 23px;
}

.welcome-banner p {
    margin: 0;
    color: #e0eaf7;
    font-size: 14px;
}

.banner-label {
    font-size: 12px;
    letter-spacing: 1px;
    opacity: 0.85;
    text-transform: uppercase;
}

.banner-icon {
    font-size: 48px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    margin-bottom: 25px;
    border: 1px solid #edf0f5;
}

.summary-card h3 {
    margin: 0;
    color: #718096;
    font-size: 14px;
    font-weight: normal;
}

.summary-number {
    font-size: 29px;
    font-weight: bold;
    color: #245b9b;
    margin-top: 12px;
}

.content-grid {
    display: grid;
    grid-template-columns: minmax(280px, 0.85fr) minmax(350px, 1.5fr);
    gap: 22px;
    align-items: start;
}

.section {
    background: white;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid #edf0f5;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.section h3 {
    margin: 0 0 8px;
    font-size: 18px;
    color: #26364b;
}

.section-subtitle {
    color: #8792a2;
    font-size: 13px;
    margin-bottom: 22px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #46566c;
}

input {
    width: 100%;
    padding: 12px 13px;
    margin-bottom: 19px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #3976b9;
    box-shadow: 0 0 0 3px rgba(57,118,185,0.1);
}

button {
    background: #2865a5;
    color: white;
    border: none;
    padding: 12px 18px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    width: 100%;
}

button:hover {
    background: #1d4e83;
}

.message {
    padding: 12px 14px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
}

.success {
    background: #e5f6ec;
    color: #197344;
}

.error {
    background: #ffeded;
    color: #a52d2d;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 380px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

th {
    background: #f5f7fb;
    color: #65748a;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}

td {
    color: #46566c;
}

.exam-badge {
    background: #eaf2fc;
    color: #2865a5;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.empty {
    text-align: center;
    color: #8792a2;
    padding: 25px 10px;
}

@media(max-width: 900px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 650px) {
    .main {
        padding: 18px;
    }

    .welcome-banner {
        padding: 22px;
    }

    .welcome-banner h2 {
        font-size: 19px;
    }

    .banner-icon {
        font-size: 35px;
    }

    .section {
        padding: 18px;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <div class="brand">
        <h2>EDUCORE</h2>
        <span>Institution Management</span>
    </div>

    <div class="nav-heading">MAIN MENU</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="faculty.php">Faculty</a>
    <a href="departments.php">Departments</a>
    <a href="attendance.php">Attendance</a>

    <div class="nav-heading">ACADEMICS</div>

    <a href="academics.php">Subjects</a>
    <a href="examinations.php" class="active">Examinations</a>
    <a href="results.php">Results</a>

    <div class="nav-heading">ADMINISTRATION</div>

    <a href="fees.php">Fees Management</a>
    <a href="announcements.php">Announcements</a>
    <a href="reports.php">Reports</a>
    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <div>
            <h2>Examination Management</h2>
            <div class="page-subtitle">
                Schedule and manage institutional examinations.
            </div>
        </div>
    </div>

    <div class="welcome-banner">
        <div>
            <div class="banner-label">Academic Administration</div>
            <h2>Examination Planning</h2>
            <p>Organise examination schedules and keep academic activities on track.</p>
        </div>

        <div class="banner-icon">📅</div>
    </div>

    <div class="summary-card">
        <h3>Total Scheduled Examinations</h3>
        <div class="summary-number">
            <?= $totalExams ?>
        </div>
    </div>

    <div class="content-grid">

        <div class="section">

            <h3>Schedule New Examination</h3>

            <div class="section-subtitle">
                Enter the examination details below.
            </div>

            <?php if ($message !== ""): ?>
                <div class="message <?= htmlspecialchars($messageType) ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <label>Examination Name</label>

                <input
                    type="text"
                    name="exam_name"
                    placeholder="Example: Internal Assessment 1"
                    maxlength="150"
                    required
                >

                <label>Examination Date</label>

                <input
                    type="date"
                    name="exam_date"
                    required
                >

                <button type="submit">
                    + Schedule Examination
                </button>

            </form>

        </div>

        <div class="section">

            <h3>Scheduled Examinations</h3>

            <div class="section-subtitle">
                View all examinations registered in the system.
            </div>

            <?php if ($exams && $exams->num_rows > 0): ?>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Examination Name</th>
                                <th>Examination Date</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php
                        $count = 1;
                        while ($exam = $exams->fetch_assoc()):
                        ?>

                            <tr>
                                <td><?= $count++ ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($exam["exam_name"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="exam-badge">
                                        <?= date("d-m-Y", strtotime($exam["exam_date"])) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                        </tbody>
                    </table>

                </div>

            <?php else: ?>

                <div class="empty">
                    No examinations scheduled yet.
                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>