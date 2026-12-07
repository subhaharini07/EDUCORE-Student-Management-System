<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

/* ADD RESULT */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_result'])) {

    $student_id = (int)($_POST['student_id'] ?? 0);
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $exam_id = (int)($_POST['exam_id'] ?? 0);
    $marks = $_POST['marks'] ?? "";

    if (
        $student_id <= 0 ||
        $subject_id <= 0 ||
        $exam_id <= 0 ||
        !is_numeric($marks) ||
        $marks < 0 ||
        $marks > 100
    ) {
        $message = "Please enter valid result details. Marks must be between 0 and 100.";
        $messageType = "error";
    } else {

        /* CHECK WHETHER STUDENT, SUBJECT AND EXAM EXIST */
        $check = $conn->prepare("
            SELECT
                (SELECT COUNT(*) FROM students WHERE id = ?) AS student_count,
                (SELECT COUNT(*) FROM subjects WHERE id = ?) AS subject_count,
                (SELECT COUNT(*) FROM exams WHERE id = ?) AS exam_count
        ");

        $check->bind_param("iii", $student_id, $subject_id, $exam_id);
        $check->execute();
        $checkResult = $check->get_result()->fetch_assoc();
        $check->close();

        if (
            $checkResult['student_count'] == 0 ||
            $checkResult['subject_count'] == 0 ||
            $checkResult['exam_count'] == 0
        ) {
            $message = "Selected student, subject or examination does not exist.";
            $messageType = "error";
        } else {

            /* CHECK DUPLICATE RESULT */
            $duplicate = $conn->prepare("
                SELECT id FROM results
                WHERE student_id = ?
                AND subject_id = ?
                AND exam_id = ?
            ");

            $duplicate->bind_param("iii", $student_id, $subject_id, $exam_id);
            $duplicate->execute();
            $duplicateResult = $duplicate->get_result();

            if ($duplicateResult->num_rows > 0) {
                $message = "Result already exists for this student, subject and examination.";
                $messageType = "error";
            } else {

                /* INSERT RESULT */
                $insert = $conn->prepare("
                    INSERT INTO results (student_id, subject_id, exam_id, marks)
                    VALUES (?, ?, ?, ?)
                ");

                $marks = (float)$marks;
                $insert->bind_param("iiid", $student_id, $subject_id, $exam_id, $marks);

                if ($insert->execute()) {
                    $message = "Student result added successfully!";
                    $messageType = "success";
                } else {
                    $message = "Unable to add result. Please try again.";
                    $messageType = "error";
                }

                $insert->close();
            }

            $duplicate->close();
        }
    }
}

/* TOTAL RESULTS AND AVERAGE MARKS */
$summaryQuery = $conn->query("
    SELECT COUNT(*) AS total_results, AVG(marks) AS average_marks
    FROM results
");

$summary = $summaryQuery->fetch_assoc();
$totalResults = $summary['total_results'];
$averageMarks = $summary['average_marks'] !== null
    ? number_format((float)$summary['average_marks'], 2)
    : "0.00";

/* FETCH STUDENTS */
$students = $conn->query("
    SELECT s.id, s.roll_number, u.name
    FROM students s
    JOIN users u ON s.user_id = u.id
    ORDER BY u.name
");

/* FETCH SUBJECTS */
$subjects = $conn->query("
    SELECT id, subject_name
    FROM subjects
    ORDER BY subject_name
");

/* FETCH EXAMS */
$exams = $conn->query("
    SELECT id, exam_name, exam_date
    FROM exams
    ORDER BY exam_date DESC
");

/* FETCH RESULTS */
$results = $conn->query("
    SELECT
        r.id,
        r.marks,
        s.roll_number,
        u.name AS student_name,
        sub.subject_name,
        e.exam_name,
        e.exam_date
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN users u ON s.user_id = u.id
    JOIN subjects sub ON r.subject_id = sub.id
    JOIN exams e ON r.exam_id = e.id
    ORDER BY r.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results | EDUCORE</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
            font-size: 14px;
            color: #26332e;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce2eb;
            border-radius: 8px;
            background: #fff;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3976d2;
        }

        .submit-btn {
            margin-top: 20px;
            padding: 12px 22px;
            background: #2864b4;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #1d4f91;
        }

        .message {
            padding: 13px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 14px;
        }

        .message.success {
            background: #e8f7ee;
            color: #197344;
        }

        .message.error {
            background: #fff0f0;
            color: #b42318;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        .results-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        .results-table th,
        .results-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            font-size: 14px;
        }

        .results-table th {
            background: #f5f7fb;
            color: #344563;
            font-weight: 600;
        }

        .marks-badge {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 20px;
            background: #eaf1ff;
            color: #2459a6;
            font-weight: 700;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <div class="brand">
        <h2>EDUCORE</h2>
        <span class="logo-sub">INSTITUTION MANAGEMENT</span>
    </div>

    <p class="nav-heading">MAIN MENU</p>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Students</a>
    <a href="faculty.php">Faculty</a>
    <a href="departments.php">Departments</a>
    <a href="attendance.php">Attendance</a>
    <a href="academics.php">Academics</a>
    <a href="examinations.php">Examinations</a>
    <a href="results.php" class="active">Results</a>
    <a href="fees.php">Fees Management</a>
    <a href="announcements.php">Announcements</a>
    <a href="reports.php">Reports</a>

    <p class="nav-heading">ACCOUNT</p>

    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <div>
            <h2>Results Management</h2>
            <p class="section-subtitle">Manage student examination results</p>
        </div>

        <div class="admin">
            <span class="admin-dot"></span>
            Administrator
        </div>
    </div>

    <div class="welcome-banner">
        <div>
            <span class="banner-label">ACADEMIC PERFORMANCE</span>
            <h2>Student Results</h2>
            <p>Record, manage and review student examination marks.</p>
        </div>

        <div class="banner-icon">📊</div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="cards">

        <div class="card">
            <div class="card-icon">📋</div>
            <h3>Total Results</h3>
            <h2><?= htmlspecialchars((string)$totalResults) ?></h2>
        </div>

        <div class="card">
            <div class="card-icon">📈</div>
            <h3>Average Marks</h3>
            <h2><?= htmlspecialchars($averageMarks) ?> <small>/ 100</small></h2>
        </div>

    </div>

    <!-- ADD RESULT FORM -->
    <div class="section">

        <h3>Add Student Result</h3>
        <p class="section-subtitle">Enter the student's examination marks below.</p>

        <?php if ($message): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Select Student</label>

                    <select name="student_id" required>
                        <option value="">Choose Student</option>

                        <?php while ($student = $students->fetch_assoc()): ?>
                            <option value="<?= $student['id'] ?>">
                                <?= htmlspecialchars($student['name']) ?>
                                (<?= htmlspecialchars($student['roll_number']) ?>)
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Select Subject</label>

                    <select name="subject_id" required>
                        <option value="">Choose Subject</option>

                        <?php while ($subject = $subjects->fetch_assoc()): ?>
                            <option value="<?= $subject['id'] ?>">
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Select Examination</label>

                    <select name="exam_id" required>
                        <option value="">Choose Examination</option>

                        <?php while ($exam = $exams->fetch_assoc()): ?>
                            <option value="<?= $exam['id'] ?>">
                                <?= htmlspecialchars($exam['exam_name']) ?>
                                (<?= htmlspecialchars($exam['exam_date']) ?>)
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Marks (Out of 100)</label>
                    <input
                        type="number"
                        name="marks"
                        min="0"
                        max="100"
                        step="0.01"
                        placeholder="Enter marks"
                        required
                    >
                </div>

            </div>

            <button type="submit" name="add_result" class="submit-btn">
                + Add Result
            </button>

        </form>

    </div>

    <!-- RESULTS TABLE -->
    <div class="section">

        <h3>Student Results Directory</h3>
        <p class="section-subtitle">View all recorded examination results.</p>

        <div class="table-container">

            <table class="results-table">

                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Student Name</th>
                        <th>Roll Number</th>
                        <th>Subject</th>
                        <th>Examination</th>
                        <th>Exam Date</th>
                        <th>Marks</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($results->num_rows > 0): ?>

                        <?php $count = 1; ?>

                        <?php while ($row = $results->fetch_assoc()): ?>

                            <tr>
                                <td><?= $count++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['student_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['roll_number']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['subject_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['exam_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['exam_date']) ?>
                                </td>

                                <td>
                                    <span class="marks-badge">
                                        <?= htmlspecialchars((string)$row['marks']) ?>/100
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-message">
                                No student results have been added yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>