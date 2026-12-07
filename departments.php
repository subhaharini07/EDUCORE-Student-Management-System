<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$message = "";
$messageType = "success";

// Add department
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_department"])) {
    $name = trim($_POST["department_name"]);

    if ($name !== "") {
        $stmt = $conn->prepare(
            "INSERT INTO departments (department_name) VALUES (?)"
        );
        $stmt->bind_param("s", $name);

        if ($stmt->execute()) {
            $message = "Department added successfully!";
        } else {
            $message = "Unable to add department. Please check if it already exists.";
            $messageType = "error";
        }
        $stmt->close();
    }
}

// Add class
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_class"])) {
    $name = trim($_POST["class_name"]);
    $departmentId = (int)$_POST["department_id"];

    if ($name !== "" && $departmentId > 0) {
        $stmt = $conn->prepare(
            "INSERT INTO classes (class_name, department_id) VALUES (?, ?)"
        );
        $stmt->bind_param("si", $name, $departmentId);

        if ($stmt->execute()) {
            $message = "Class added successfully!";
        } else {
            $message = "Unable to add class.";
            $messageType = "error";
        }
        $stmt->close();
    }
}

$departments = $conn->query(
    "SELECT * FROM departments ORDER BY department_name"
);

$classes = $conn->query(
    "SELECT c.class_name, d.department_name
     FROM classes c
     LEFT JOIN departments d ON c.department_id = d.id
     ORDER BY c.id DESC"
);

$departmentCount = $conn->query("SELECT COUNT(*) AS total FROM departments")->fetch_assoc()["total"];
$classCount = $conn->query("SELECT COUNT(*) AS total FROM classes")->fetch_assoc()["total"];
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>EDUCORE | Departments & Classes</title>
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
    margin-bottom: 25px;
}
.summary-card, .content-panel {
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
.department-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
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
    margin-bottom: 16px;
}
.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #46536a;
}
.form-group input, .form-group select {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dfe4ec;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    background: #fff;
}
.form-group input:focus, .form-group select:focus {
    border-color: #526fa8;
}
.primary-btn {
    background: #263b67;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px 19px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}
.primary-btn:hover {
    background: #1b2e53;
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
.directory-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 300px;
}
.directory-table th {
    background: #f1f4f9;
    color: #56647a;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .4px;
}
.directory-table th, .directory-table td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}
.directory-table td {
    color: #4b5669;
}
.directory-table tr:last-child td {
    border-bottom: none;
}
.empty-state {
    text-align: center;
    padding: 20px;
    color: #8992a1;
}
@media(max-width:800px) {
    .department-grid {
        grid-template-columns: 1fr;
    }
}
@media(max-width:500px) {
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
<a href="departments.php" class="active">Departments</a>
<a href="attendance.php">Attendance</a>
<a href="academics.php">Academics</a>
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
    <h3>Departments & Classes</h3>
    <div class="admin">
        <span class="admin-dot"></span>
        Administrator
    </div>
</div>

<section class="page-heading">
    <h1>Departments & Classes</h1>
    <p>Organise academic departments and manage their classes.</p>
</section>

<?php if ($message): ?>
    <div class="notice <?= htmlspecialchars($messageType) ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<section class="summary-grid">
    <div class="summary-card">
        <span>Total Departments</span>
        <h2><?= (int)$departmentCount ?></h2>
    </div>

    <div class="summary-card">
        <span>Total Classes</span>
        <h2><?= (int)$classCount ?></h2>
    </div>
</section>

<section class="department-grid">

    <div class="content-panel">
        <h3>Add New Department</h3>
        <p class="panel-description">Create a department in your institution.</p>

        <form method="POST">
            <div class="form-group">
                <label>Department Name</label>
                <input type="text" name="department_name"
                       placeholder="e.g. Computer Science" required>
            </div>

            <button type="submit" name="add_department" class="primary-btn">
                + Add Department
            </button>
        </form>
    </div>

    <div class="content-panel">
        <h3>Add New Class</h3>
        <p class="panel-description">Assign a class to an existing department.</p>

        <form method="POST">
            <div class="form-group">
                <label>Class Name</label>
                <input type="text" name="class_name"
                       placeholder="e.g. CSE - II Year" required>
            </div>

            <div class="form-group">
                <label>Select Department</label>
                <select name="department_id" required>
                    <option value="">Choose Department</option>
                    <?php
                    $options = $conn->query(
                        "SELECT * FROM departments ORDER BY department_name"
                    );

                    while ($d = $options->fetch_assoc()):
                    ?>
                        <option value="<?= (int)$d["id"] ?>">
                            <?= htmlspecialchars($d["department_name"]) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" name="add_class" class="primary-btn">
                + Add Class
            </button>
        </form>
    </div>

</section>

<section class="department-grid">

    <div class="content-panel">
        <h3>Department Directory</h3>
        <p class="panel-description">All departments registered in EDUCORE.</p>

        <div class="table-wrap">
            <table class="directory-table">
                <tr>
                    <th>Department Name</th>
                </tr>

                <?php if ($departments->num_rows > 0): ?>
                    <?php while ($d = $departments->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($d["department_name"]) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td class="empty-state">No departments added yet.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="content-panel">
        <h3>Class Directory</h3>
        <p class="panel-description">View classes and their assigned departments.</p>

        <div class="table-wrap">
            <table class="directory-table">
                <tr>
                    <th>Class</th>
                    <th>Department</th>
                </tr>

                <?php if ($classes->num_rows > 0): ?>
                    <?php while ($c = $classes->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($c["class_name"]) ?></td>
                            <td><?= htmlspecialchars($c["department_name"] ?? "Not assigned") ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2" class="empty-state">No classes added yet.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

</section>

</main>
</body>
</html>