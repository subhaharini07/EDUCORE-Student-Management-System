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
    $subjectName = trim($_POST["subject_name"] ?? "");
    $departmentId = (int)($_POST["department_id"] ?? 0);

    if ($subjectName === "" || $departmentId <= 0) {
        $message = "Please enter the subject name and select a department.";
        $messageType = "error";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM subjects WHERE subject_name = ? AND department_id = ?"
        );
        $check->bind_param("si", $subjectName, $departmentId);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {
            $message = "This subject already exists in the selected department.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO subjects (subject_name, department_id) VALUES (?, ?)"
            );
            $stmt->bind_param("si", $subjectName, $departmentId);

            if ($stmt->execute()) {
                $message = "Subject added successfully!";
                $messageType = "success";
            } else {
                $message = "Unable to add subject. Please try again.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}

$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);

$subjects = $conn->query("
    SELECT subjects.id, subjects.subject_name, departments.department_name
    FROM subjects
    INNER JOIN departments ON subjects.department_id = departments.id
    ORDER BY departments.department_name, subjects.subject_name
");

$subjectCount = $conn->query(
    "SELECT COUNT(*) AS total FROM subjects"
)->fetch_assoc()["total"];

$departmentCount = $conn->query(
    "SELECT COUNT(DISTINCT department_id) AS total FROM subjects"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>EDUCORE | Academics</title>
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

.summary-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 23px;
}

.summary-card,
.content-panel {
    background: #fff;
    padding: 23px;
    border-radius: 13px;
    box-shadow: 0 3px 15px #00000008;
}

.summary-card span {
    color: #788397;
    font-size: 14px;
}

.summary-card h2 {
    margin: 12px 0 0;
    font-size: 29px;
    color: #263b67;
}

.content-panel {
    margin-bottom: 22px;
}

.content-panel h3 {
    margin: 0 0 8px;
    color: #263247;
    font-size: 18px;
}

.panel-description {
    color: #8992a1;
    font-size: 13px;
    margin: 0 0 20px;
}

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #46536a;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dfe4ec;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #526fa8;
}

.primary-btn {
    background: #263b67;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.primary-btn:hover {
    background: #172b4d;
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

.subject-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 450px;
}

.subject-table th {
    background: #f1f4f9;
    color: #56647a;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.subject-table th,
.subject-table td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

.subject-table td {
    color: #4b5669;
}

.subject-table tr:last-child td {
    border-bottom: none;
}

.subject-number {
    color: #8992a1;
    font-weight: 600;
}

.department-tag {
    display: inline-block;
    background: #eaf1ff;
    color: #34558e;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.empty-state {
    text-align: center;
    padding: 25px;
    color: #8992a1;
}

@media(max-width:600px) {
    .summary-grid {
        grid-template-columns: 1fr;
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

<a href="dashboard.php">Dashboard</a>
<a href="students.php">Students</a>
<a href="faculty.php">Faculty</a>
<a href="departments.php">Departments</a>
<a href="attendance.php">Attendance</a>
<a href="academics.php" class="active">Academics</a>
<a href="examinations.php">Examinations</a>
<a href="fees.php">Fees</a>
<a href="announcements.php">Announcements</a>
<a href="reports.php">Reports</a>

<p class="nav-heading">ACCOUNT</p>

<a href="change_password.php">Change Password</a>
<a href="logout.php">Logout</a>

</div>

<main class="main">

<div class="topbar">
    <h3>Academic Management</h3>

    <div class="admin">
        <span class="admin-dot"></span>
        Administrator
    </div>
</div>

<section class="page-heading">
    <h1>Academic Management</h1>
    <p>Manage subjects and organise academic departments.</p>
</section>

<?php if ($message !== ""): ?>
    <div class="notice <?= htmlspecialchars($messageType) ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<section class="summary-grid">

    <div class="summary-card">
        <span>Total Subjects</span>
        <h2><?= (int)$subjectCount ?></h2>
    </div>

    <div class="summary-card">
        <span>Departments with Subjects</span>
        <h2><?= (int)$departmentCount ?></h2>
    </div>

</section>

<section class="content-panel">

    <h3>Add New Subject</h3>
    <p class="panel-description">
        Register a subject and assign it to the appropriate department.
    </p>

    <form method="POST">

        <div class="form-group">
            <label>Subject Name</label>

            <input
                type="text"
                name="subject_name"
                placeholder="Enter subject name"
                maxlength="150"
                required
            >
        </div>

        <div class="form-group">
            <label>Select Department</label>

            <select name="department_id" required>
                <option value="">Choose Department</option>

                <?php while ($dept = $departments->fetch_assoc()): ?>

                    <option value="<?= (int)$dept["id"] ?>">
                        <?= htmlspecialchars($dept["department_name"]) ?>
                    </option>

                <?php endwhile; ?>

            </select>
        </div>

        <button type="submit" class="primary-btn">
            + Add Subject
        </button>

    </form>

</section>

<section class="content-panel">

    <h3>Subject Directory</h3>
    <p class="panel-description">
        View all registered subjects and their departments.
    </p>

    <div class="table-wrap">

        <table class="subject-table">

            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Subject Name</th>
                    <th>Department</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($subjects && $subjects->num_rows > 0): ?>

                    <?php $count = 1; ?>

                    <?php while ($row = $subjects->fetch_assoc()): ?>

                        <tr>
                            <td class="subject-number">
                                <?= $count++ ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["subject_name"]) ?>
                            </td>

                            <td>
                                <span class="department-tag">
                                    <?= htmlspecialchars($row["department_name"]) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3" class="empty-state">
                            No subjects added yet. Add your first subject above.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

</main>

</body>
</html>