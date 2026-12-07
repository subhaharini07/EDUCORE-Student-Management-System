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

$message = "";
$messageType = "";

// Publish announcement
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $announcementMessage = trim($_POST["message"] ?? "");

    if ($title === "" || $announcementMessage === "") {
        $message = "Please enter both the title and announcement message.";
        $messageType = "error";

    } elseif (strlen($title) > 200) {
        $message = "The title must not exceed 200 characters.";
        $messageType = "error";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO announcements (title, message) VALUES (?, ?)"
        );

        $stmt->bind_param("ss", $title, $announcementMessage);

        if ($stmt->execute()) {
            $message = "Announcement published successfully!";
            $messageType = "success";
        } else {
            $message = "Unable to publish announcement. Please try again.";
            $messageType = "error";
        }

        $stmt->close();
    }
}

// Fetch announcements
$announcements = $conn->query(
    "SELECT id, title, message, created_at
     FROM announcements
     ORDER BY created_at DESC, id DESC"
);

if (!$announcements) {
    die("Database Error: " . htmlspecialchars($conn->error));
}

$totalAnnouncements = $announcements->num_rows;
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Announcements | EDUCORE</title>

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
    border: 1px solid #edf0f5;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    margin-bottom: 25px;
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
    color: #2865a5;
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

input,
textarea {
    width: 100%;
    padding: 12px 13px;
    margin-bottom: 19px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    outline: none;
}

textarea {
    min-height: 150px;
    resize: vertical;
    line-height: 1.6;
}

input:focus,
textarea:focus {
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
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.success {
    background: #e5f6ec;
    color: #197344;
}

.error {
    background: #ffeded;
    color: #a52d2d;
}

.announcement {
    background: #ffffff;
    border: 1px solid #e8edf4;
    border-left: 4px solid #3976b9;
    padding: 20px;
    border-radius: 9px;
    margin-bottom: 17px;
    transition: transform 0.2s, box-shadow 0.2s;
}

.announcement:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.announcement h4 {
    margin: 0 0 12px;
    font-size: 17px;
    color: #26364b;
    overflow-wrap: anywhere;
}

.announcement p {
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    margin: 0 0 15px;
    font-size: 14px;
    color: #59677a;
}

.date {
    color: #8792a2;
    font-size: 12px;
    border-top: 1px solid #edf0f5;
    padding-top: 12px;
}

.announcement-tag {
    display: inline-block;
    background: #eaf2fc;
    color: #2865a5;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.empty {
    color: #8792a2;
    text-align: center;
    padding: 30px 10px;
}

@media(max-width: 1000px) {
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
    <a href="examinations.php">Examinations</a>
    <a href="results.php">Results</a>

    <div class="nav-heading">ADMINISTRATION</div>

    <a href="fees.php">Fees Management</a>
    <a href="announcements.php" class="active">Announcements</a>
    <a href="reports.php">Reports</a>
    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <div>
            <h2>Announcements</h2>
            <div class="page-subtitle">
                Share important institutional updates and information.
            </div>
        </div>
    </div>

    <div class="welcome-banner">

        <div>
            <div class="banner-label">Communication Centre</div>
            <h2>Stay Connected</h2>
            <p>Publish important updates and keep everyone informed.</p>
        </div>

        <div class="banner-icon">📢</div>

    </div>

    <div class="summary-card">

        <h3>Total Published Announcements</h3>

        <div class="summary-number">
            <?= $totalAnnouncements ?>
        </div>

    </div>

    <?php if ($message !== ""): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <div class="content-grid">

        <div class="section">

            <h3>Publish New Announcement</h3>

            <div class="section-subtitle">
                Create an announcement for students and faculty.
            </div>

            <form method="POST">

                <label>Announcement Title</label>

                <input
                    type="text"
                    name="title"
                    maxlength="200"
                    placeholder="Enter announcement title"
                    required
                >

                <label>Announcement Message</label>

                <textarea
                    name="message"
                    placeholder="Write your announcement here..."
                    required
                ></textarea>

                <button type="submit">
                    + Publish Announcement
                </button>

            </form>

        </div>

        <div class="section">

            <h3>Published Announcements</h3>

            <div class="section-subtitle">
                Latest institutional announcements.
            </div>

            <?php if ($announcements->num_rows > 0): ?>

                <?php while ($row = $announcements->fetch_assoc()): ?>

                    <div class="announcement">

                        <span class="announcement-tag">
                            Announcement
                        </span>

                        <h4>
                            <?= htmlspecialchars($row["title"]) ?>
                        </h4>

                        <p><?= htmlspecialchars($row["message"]) ?></p>

                        <div class="date">
                            Published:
                            <?= date("d-m-Y h:i A", strtotime($row["created_at"])) ?>
                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty">
                    No announcements published yet.
                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>