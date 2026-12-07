<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$message = "";

// Add student
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_student"])) {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $roll = trim($_POST["roll_number"]);
    $department = (int)$_POST["department_id"];
    $class = (int)$_POST["class_id"];

    $studentPassword = "Student@123";
    $hashedPassword = password_hash($studentPassword, PASSWORD_DEFAULT);
    $role = "student";

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)"
        );
        $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
        $stmt->execute();

        $userId = $conn->insert_id;

        $stmt2 = $conn->prepare(
            "INSERT INTO students (user_id,roll_number,department_id,class_id)
             VALUES (?,?,?,?)"
        );
        $stmt2->bind_param("isii", $userId, $roll, $department, $class);
        $stmt2->execute();

        $studentId = $conn->insert_id;

        $feeStmt = $conn->prepare(
            "INSERT INTO fees (student_id,fee_category,total_amount,paid_amount)
             VALUES (?, 'Tuition', 50000, 0),
                    (?, 'Exam', 2000, 0),
                    (?, 'Transport', 10000, 0)"
        );
        $feeStmt->bind_param("iii", $studentId, $studentId, $studentId);
        $feeStmt->execute();

        $conn->commit();

        $message = "Student added successfully! Common Student Password: Student@123";

    } catch (Throwable $e) {
        $conn->rollback();
        $message = "Unable to add student. Check whether the email and roll number already exist.";
    }
}

// Fetch departments
$departments = $conn->query(
    "SELECT * FROM departments ORDER BY department_name"
);

// Fetch classes
$classes = $conn->query(
    "SELECT * FROM classes ORDER BY class_name"
);

// Fetch students
$students = $conn->query(
    "SELECT s.id, s.roll_number, u.name, u.email,
            d.department_name, c.class_name
     FROM students s
     JOIN users u ON s.user_id = u.id
     LEFT JOIN departments d ON s.department_id = d.id
     LEFT JOIN classes c ON s.class_id = c.id
     ORDER BY s.id DESC"
);
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EDUCORE | Student Management</title>
<link rel="stylesheet" href="style.css">

<style>
.page-panel {
    background: white;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 22px;
    box-shadow: 0 3px 15px #00000008;
    border: 1px solid #edf0f5;
}

.page-heading {
    margin: 0 0 8px;
    font-size: 19px;
}

.page-description {
    color: #929baa;
    font-size: 12px;
    margin-bottom: 22px;
}

.student-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.student-form input,
.student-form select {
    width: 100%;
    padding: 13px;
    border: 1px solid #dfe4ec;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    background: #fff;
}

.student-form input:focus,
.student-form select:focus {
    border-color: #496c9c;
    box-shadow: 0 0 0 3px #496c9c18;
}

.primary-btn {
    background: #263f67;
    color: white;
    border: none;
    padding: 13px 23px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    margin-top: 20px;
}

.primary-btn:hover {
    background: #365782;
}

.message {
    background: #e5f6eb;
    color: #217447;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

.student-table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

.student-table th,
.student-table td {
    padding: 15px 13px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
}

.student-table th {
    background: #f3f6fa;
    color: #53627a;
    font-weight: 600;
}

.student-table tr:hover td {
    background: #fafbfd;
}

.roll-badge {
    background: #edf3fb;
    color: #365782;
    padding: 6px 9px;
    border-radius: 6px;
    font-weight: 600;
}

.empty-message {
    text-align: center;
    padding: 25px;
    color: #929baa;
}

@media(max-width: 650px) {
    .student-form {
        grid-template-columns: 1fr;
    }

    .page-panel {
        padding: 18px;
    }
}
</style>

</head>

<body>

<aside class="sidebar">

<div class="brand">
    <div class="logo">EDUCORE</div>
    <div class="logo-sub">INSTITUTION MANAGEMENT</div>
</div>

<div class="nav-heading">MAIN MENU</div>

<a href="dashboard.php">▦ Dashboard</a>
<a href="students.php" class="active">♙ Students</a>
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
        <h2>Student Management</h2>
        <p>Add students and manage student records.</p>
    </div>

    <div class="admin">
        <span class="admin-dot"></span>
        Administrator
    </div>
</header>

<div class="page-panel">

    <h3 class="page-heading">Add New Student</h3>
    <p class="page-description">
        Enter the student's details to create a new account.
    </p>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="student-form">

            <input type="text" name="name"
                   placeholder="Student Full Name" required>

            <input type="email" name="email"
                   placeholder="Student Email" required>

            <input type="text" name="roll_number"
                   placeholder="Roll Number" required>

            <select name="department_id" required>
                <option value="">Select Department</option>

                <?php while ($d = $departments->fetch_assoc()): ?>
                    <option value="<?= $d["id"] ?>">
                        <?= htmlspecialchars($d["department_name"]) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <select name="class_id" required>
                <option value="">Select Class</option>

                <?php while ($c = $classes->fetch_assoc()): ?>
                    <option value="<?= $c["id"] ?>">
                        <?= htmlspecialchars($c["class_name"]) ?>
                    </option>
                <?php endwhile; ?>
            </select>

        </div>

        <button type="submit" name="add_student" class="primary-btn">
            + Add Student
        </button>

    </form>

</div>

<div class="page-panel">

    <h3 class="page-heading">Student Directory</h3>
    <p class="page-description">
        View all registered students and their academic details.
    </p>

    <div class="table-wrap">

        <table class="student-table">

            <thead>
                <tr>
                    <th>Roll Number</th>
                    <th>Student Name</th>
                    <th>Email Address</th>
                    <th>Department</th>
                    <th>Class</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($students && $students->num_rows > 0): ?>

                <?php while ($s = $students->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <span class="roll-badge">
                                <?= htmlspecialchars($s["roll_number"]) ?>
                            </span>
                        </td>

                        <td><?= htmlspecialchars($s["name"]) ?></td>
                        <td><?= htmlspecialchars($s["email"]) ?></td>
                        <td><?= htmlspecialchars($s["department_name"] ?? "Not assigned") ?></td>
                        <td><?= htmlspecialchars($s["class_name"] ?? "Not assigned") ?></td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="empty-message">
                        No students added yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</main>

</body>
</html>