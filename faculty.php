<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$message = "";

// Add faculty
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_faculty"])) {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $departmentId = (int)$_POST["department_id"];

    $teacherPassword = "Teacher@123";
    $hashedPassword = password_hash($teacherPassword, PASSWORD_DEFAULT);
    $role = "teacher";

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password, role)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
        $stmt->execute();

        $userId = $conn->insert_id;

        $stmt2 = $conn->prepare(
            "INSERT INTO faculty (user_id, department_id)
             VALUES (?, ?)"
        );

        $stmt2->bind_param("ii", $userId, $departmentId);
        $stmt2->execute();

        $conn->commit();

        $message = "Faculty added successfully! Common Teacher Password: Teacher@123";

    } catch (Throwable $e) {
        $conn->rollback();
        $message = "Unable to add faculty. Check whether the email already exists.";
    }
}

// Fetch departments
$departments = $conn->query(
    "SELECT * FROM departments ORDER BY department_name"
);

// Fetch faculty
$facultyList = $conn->query(
    "SELECT f.id, u.name, u.email, d.department_name
     FROM faculty f
     JOIN users u ON f.user_id = u.id
     LEFT JOIN departments d ON f.department_id = d.id
     ORDER BY f.id DESC"
);
?>

<!DOCTYPE html>

<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>EDUCORE | Faculty Management</title>

<link rel="stylesheet" href="style.css">

<style>
.faculty-panel {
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

.faculty-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.faculty-form input,
.faculty-form select {
    width: 100%;
    padding: 13px;
    border: 1px solid #dfe4ec;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    background: white;
}

.faculty-form input:focus,
.faculty-form select:focus {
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

.faculty-table {
    width: 100%;
    min-width: 550px;
    border-collapse: collapse;
}

.faculty-table th,
.faculty-table td {
    padding: 15px 13px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
}

.faculty-table th {
    background: #f3f6fa;
    color: #53627a;
    font-weight: 600;
}

.faculty-table tr:hover td {
    background: #fafbfd;
}

.department-badge {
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
    .faculty-form {
        grid-template-columns: 1fr;
    }

    .faculty-panel {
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
<a href="students.php">♙ Students</a>
<a href="faculty.php" class="active">♙ Faculty</a>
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
        <h2>Faculty Management</h2>
        <p>Add and manage your institution's teaching staff.</p>
    </div>

    <div class="admin">
        <span class="admin-dot"></span>
        Administrator
    </div>

</header>

<div class="faculty-panel">

    <h3 class="page-heading">Add New Faculty</h3>

    <p class="page-description">
        Enter faculty information and assign a department.
    </p>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="faculty-form">

            <input type="text"
                   name="name"
                   placeholder="Faculty Full Name"
                   required>

            <input type="email"
                   name="email"
                   placeholder="Faculty Email"
                   required>

            <select name="department_id" required>

                <option value="">Select Department</option>

                <?php while ($d = $departments->fetch_assoc()): ?>

                    <option value="<?= $d["id"] ?>">
                        <?= htmlspecialchars($d["department_name"]) ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <button type="submit"
                name="add_faculty"
                class="primary-btn">
            + Add Faculty
        </button>

    </form>

</div>

<div class="faculty-panel">

    <h3 class="page-heading">Faculty Directory</h3>

    <p class="page-description">
        View registered faculty members and their departments.
    </p>

    <div class="table-wrap">

        <table class="faculty-table">

            <thead>
                <tr>
                    <th>Faculty Name</th>
                    <th>Email Address</th>
                    <th>Department</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($facultyList && $facultyList->num_rows > 0): ?>

                <?php while ($f = $facultyList->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($f["name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($f["email"]) ?>
                        </td>

                        <td>
                            <span class="department-badge">
                                <?= htmlspecialchars($f["department_name"] ?? "Not assigned") ?>
                            </span>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="3" class="empty-message">
                        No faculty added yet.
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