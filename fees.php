<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$message = "";
$messageType = "";

// Record a fee payment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["record_payment"])) {

    $feeId = (int)($_POST["fee_id"] ?? 0);
    $amount = filter_var($_POST["amount"] ?? "", FILTER_VALIDATE_FLOAT);
    $paymentDate = $_POST["payment_date"] ?? "";

    $dateCheck = DateTime::createFromFormat("Y-m-d", $paymentDate);

    if ($feeId <= 0 || $amount === false || $amount <= 0 ||
        !$dateCheck || $dateCheck->format("Y-m-d") !== $paymentDate) {

        $message = "Enter valid payment details.";
        $messageType = "error";

    } else {

        $conn->begin_transaction();

        try {

            $stmt = $conn->prepare(
                "SELECT total_amount, paid_amount
                 FROM fees WHERE id = ? FOR UPDATE"
            );

            $stmt->bind_param("i", $feeId);
            $stmt->execute();

            $fee = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$fee) {
                throw new Exception("Fee record not found.");
            }

            $pending = (float)$fee["total_amount"] -
                       (float)$fee["paid_amount"];

            if ($amount > $pending) {
                throw new Exception(
                    "Payment cannot exceed the pending amount."
                );
            }

            $payment = $conn->prepare(
                "INSERT INTO fee_payments
                 (fee_id, amount, payment_date)
                 VALUES (?, ?, ?)"
            );

            $payment->bind_param("ids", $feeId, $amount, $paymentDate);
            $payment->execute();
            $payment->close();

            $update = $conn->prepare(
                "UPDATE fees
                 SET paid_amount = paid_amount + ?
                 WHERE id = ?"
            );

            $update->bind_param("di", $amount, $feeId);
            $update->execute();
            $update->close();

            $conn->commit();

            $message = "Payment recorded successfully!";
            $messageType = "success";

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

// Fetch fee records
$fees = $conn->query(
    "SELECT f.id, f.fee_category, f.total_amount, f.paid_amount,
            s.roll_number, u.name
     FROM fees f
     JOIN students s ON f.student_id = s.id
     JOIN users u ON s.user_id = u.id
     ORDER BY u.name, f.fee_category"
);

// Fetch payment history
$history = $conn->query(
    "SELECT fp.amount, fp.payment_date, f.fee_category,
            u.name, s.roll_number
     FROM fee_payments fp
     JOIN fees f ON fp.fee_id = f.id
     JOIN students s ON f.student_id = s.id
     JOIN users u ON s.user_id = u.id
     ORDER BY fp.id DESC LIMIT 30"
);

// Calculate fee summary
$summary = $conn->query(
    "SELECT
        COALESCE(SUM(total_amount), 0) AS total_fees,
        COALESCE(SUM(paid_amount), 0) AS collected
     FROM fees"
)->fetch_assoc();

$totalFees = (float)$summary["total_fees"];
$collected = (float)$summary["collected"];
$pendingTotal = max(0, $totalFees - $collected);

// Fetch payment options
$options = $conn->query(
    "SELECT f.id, f.fee_category, f.total_amount,
            f.paid_amount, u.name, s.roll_number
     FROM fees f
     JOIN students s ON f.student_id = s.id
     JOIN users u ON s.user_id = u.id
     ORDER BY u.name"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Fee Management | EDUCORE</title>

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

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    border: 1px solid #edf0f5;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.summary-card h3 {
    margin: 0;
    color: #718096;
    font-size: 13px;
    font-weight: normal;
}

.summary-number {
    font-size: 26px;
    font-weight: bold;
    margin-top: 12px;
    color: #26364b;
}

.summary-card:nth-child(2) .summary-number {
    color: #20966b;
}

.summary-card:nth-child(3) .summary-number {
    color: #d18b28;
}

.content-grid {
    display: grid;
    grid-template-columns: minmax(280px, 0.85fr) minmax(350px, 1.5fr);
    gap: 22px;
    align-items: start;
    margin-bottom: 25px;
}

.section {
    background: white;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid #edf0f5;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    margin-bottom: 25px;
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

input, select {
    width: 100%;
    padding: 12px 13px;
    margin-bottom: 18px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
    background: white;
}

input:focus, select:focus {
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

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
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

.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    display: inline-block;
}

.paid {
    background: #e5f6ec;
    color: #197344;
}

.partial {
    background: #fff3dc;
    color: #a66a10;
}

.pending {
    background: #ffeded;
    color: #b52c2c;
}

.empty {
    text-align: center;
    color: #8792a2;
    padding: 25px 10px;
}

@media(max-width: 1000px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 750px) {
    .summary-grid {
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

    <a href="fees.php" class="active">Fees Management</a>
    <a href="announcements.php">Announcements</a>
    <a href="reports.php">Reports</a>
    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <div>
            <h2>Fee Management</h2>
            <div class="page-subtitle">
                Track student fees, payments and pending balances.
            </div>
        </div>
    </div>

    <div class="welcome-banner">
        <div>
            <div class="banner-label">Financial Administration</div>
            <h2>Fee Collection Overview</h2>
            <p>Manage student fee records and monitor payment activities.</p>
        </div>

        <div class="banner-icon">💳</div>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="summary-grid">

        <div class="summary-card">
            <h3>Total Fees</h3>
            <div class="summary-number">
                ₹<?= number_format($totalFees, 2) ?>
            </div>
        </div>

        <div class="summary-card">
            <h3>Total Collected</h3>
            <div class="summary-number">
                ₹<?= number_format($collected, 2) ?>
            </div>
        </div>

        <div class="summary-card">
            <h3>Pending Balance</h3>
            <div class="summary-number">
                ₹<?= number_format($pendingTotal, 2) ?>
            </div>
        </div>

    </div>

    <div class="content-grid">

        <div class="section">

            <h3>Record Fee Payment</h3>

            <div class="section-subtitle">
                Enter the payment details to update a student's fee record.
            </div>

            <form method="POST">

                <label>Student Fee Record</label>

                <select name="fee_id" required>
                    <option value="">Select Student Fee</option>

                    <?php if ($options): ?>
                        <?php while ($option = $options->fetch_assoc()):

                            $pendingAmount =
                                (float)$option["total_amount"] -
                                (float)$option["paid_amount"];

                            if ($pendingAmount <= 0) continue;
                        ?>

                            <option value="<?= (int)$option["id"] ?>">
                                <?= htmlspecialchars($option["name"]) ?>
                                (<?= htmlspecialchars($option["roll_number"]) ?>)
                                - <?= htmlspecialchars($option["fee_category"]) ?>
                                - Pending: ₹<?= number_format($pendingAmount, 2) ?>
                            </option>

                        <?php endwhile; ?>
                    <?php endif; ?>

                </select>

                <label>Payment Amount (₹)</label>

                <input
                    type="number"
                    name="amount"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter payment amount"
                    required
                >

                <label>Payment Date</label>

                <input
                    type="date"
                    name="payment_date"
                    value="<?= date("Y-m-d") ?>"
                    required
                >

                <button type="submit" name="record_payment">
                    + Record Payment
                </button>

            </form>

        </div>

        <div class="section">

            <h3>Student Fee Details</h3>

            <div class="section-subtitle">
                Complete fee information and payment status of students.
            </div>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Roll Number</th>
                            <th>Category</th>
                            <th>Total</th>
                            <th>Paid</th>
                            <th>Pending</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($fees && $fees->num_rows > 0): ?>

                        <?php while ($f = $fees->fetch_assoc()):

                            $pending = max(
                                0,
                                (float)$f["total_amount"] -
                                (float)$f["paid_amount"]
                            );

                            if ($pending <= 0) {
                                $status = "Paid";
                                $class = "paid";
                            } elseif ($f["paid_amount"] > 0) {
                                $status = "Partial";
                                $class = "partial";
                            } else {
                                $status = "Pending";
                                $class = "pending";
                            }
                        ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($f["name"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($f["roll_number"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($f["fee_category"]) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($f["total_amount"], 2) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($f["paid_amount"], 2) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($pending, 2) ?>
                                </td>

                                <td>
                                    <span class="status <?= $class ?>">
                                        <?= $status ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                No fee records available.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <div class="section">

        <h3>Recent Payment History</h3>

        <div class="section-subtitle">
            Latest 30 payment transactions recorded in EDUCORE.
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Roll Number</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($history && $history->num_rows > 0): ?>

                    <?php while ($h = $history->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= htmlspecialchars($h["name"]) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($h["roll_number"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($h["fee_category"]) ?>
                            </td>

                            <td>
                                <strong>
                                    ₹<?= number_format($h["amount"], 2) ?>
                                </strong>
                            </td>

                            <td>
                                <?= date("d-m-Y", strtotime($h["payment_date"])) ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No payments recorded yet.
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