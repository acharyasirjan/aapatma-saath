<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Validate report ID
if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    die("Invalid report ID.");
}

$id = (int)$_GET["id"];

// Fetch report and associated user information
$stmt = $pdo->prepare("
    SELECT er.*, u.username, u.email
    FROM emergency_reports er
    LEFT JOIN users u ON er.user_id = u.id
    WHERE er.id = ?
");

$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    die("Report not found.");
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function statusClass($status) {
    if ($status === "Resolved") return "resolved";
    if ($status === "In Progress") return "progress";
    return "pending";
}

function urgencyClass($urgency) {
    if (strtolower((string)$urgency) === "high") return "high";
    if (strtolower((string)$urgency) === "medium") return "medium";
    return "low";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Report Details</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f6fa;
    color: #263238;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */

.sidebar {
    width: 245px;
    background: #172b4d;
    color: white;
    padding: 25px 18px;
    flex-shrink: 0;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 8px;
}

.logo-subtitle {
    font-size: 12px;
    color: #bdc9dc;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: #dce5f2;
    text-decoration: none;
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 8px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #294b78;
    color: white;
}

/* Main */

.main {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 15px;
}

.topbar h1 {
    font-size: 26px;
}

.admin-name {
    color: #64748b;
    font-size: 14px;
}

/* Header */

.page-header {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.page-header h2 {
    margin-bottom: 8px;
    font-size: 21px;
}

.page-header p {
    color: #64748b;
    font-size: 14px;
}

/* Report Information */

.content-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 22px;
    align-items: start;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 22px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.card h3 {
    font-size: 18px;
    margin-bottom: 22px;
    color: #263238;
}

.info-row {
    display: grid;
    grid-template-columns: 155px 1fr;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #edf0f5;
    font-size: 14px;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: #64748b;
    font-weight: bold;
}

.info-value {
    color: #263238;
    overflow-wrap: anywhere;
}

/* Badges */

.badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.pending {
    background: #fff2d6;
    color: #a66a00;
}

.progress {
    background: #e0efff;
    color: #1769aa;
}

.resolved {
    background: #dcfce7;
    color: #16803c;
}

.high {
    background: #fee2e2;
    color: #b42318;
}

.medium {
    background: #fff2d6;
    color: #a66a00;
}

.low {
    background: #dcfce7;
    color: #16803c;
}

/* Description */

.description {
    line-height: 1.7;
    white-space: normal;
    overflow-wrap: anywhere;
    color: #475569;
}

/* Status Update */

.update-card {
    border-top: 4px solid #1769aa;
}

.update-card p {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 18px;
    line-height: 1.6;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    background: white;
    outline: none;
    font-size: 14px;
    margin-bottom: 17px;
}

select:focus {
    border-color: #1769aa;
}

.update-btn {
    width: 100%;
    padding: 13px;
    background: #1769aa;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.update-btn:hover {
    background: #12558a;
}

/* Photo */

.photo-container {
    text-align: center;
}

.report-photo {
    width: 100%;
    max-height: 400px;
    object-fit: contain;
    border-radius: 9px;
    background: #f4f6fa;
}

.no-photo {
    padding: 40px 15px;
    background: #f5f7fb;
    border-radius: 8px;
    color: #94a3b8;
    font-size: 14px;
}

/* Navigation Buttons */

.navigation {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 5px;
}

.nav-btn {
    display: inline-block;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.back-btn {
    background: #1769aa;
    color: white;
}

.dashboard-btn {
    background: #e9edf3;
    color: #344054;
}

.logout-btn {
    background: #fee2e2;
    color: #b42318;
}

/* Footer */

.footer {
    margin-top: 30px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

/* Responsive */

@media (max-width: 1000px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {

    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
    }

    .sidebar a {
        display: inline-block;
        margin-right: 5px;
    }

    .main {
        padding: 18px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .info-row {
        grid-template-columns: 1fr;
        gap: 7px;
    }

    .card {
        padding: 18px;
    }
}

</style>

</head>

<body>

<div class="layout">

    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="logo">Aapatma Saath</div>

        <div class="logo-subtitle">
            Emergency Management System
        </div>

        <a href="dashboard.php">Dashboard</a>

        <a href="reports.php" class="active">Manage Reports</a>

        <a href="users.php">Registered Users</a>

        <a href="login_history.php">Login History</a>

        <a href="activity_logs.php">Activity Logs</a>

        <a href="admin_logout.php">Logout</a>

    </aside>


    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>Report Details</h1>

            <div class="admin-name">
                Administrator:
                <?= escape($_SESSION["admin_name"] ?? "Admin") ?>
            </div>

        </div>


        <section class="page-header">

            <h2>Emergency Report Information</h2>

            <p>
                Review the submitted emergency information,
                inspect uploaded photographs, and update report status.
            </p>

        </section>


        <div class="content-grid">

            <!-- Left Column -->

            <div>

                <!-- Basic Information -->

                <section class="card">

                    <h3>Report Information</h3>

                    <div class="info-row">

                        <div class="info-label">Report ID</div>

                        <div class="info-value">
                            <strong><?= escape($report["report_id"]) ?></strong>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Reporter Name</div>

                        <div class="info-value">
                            <?= escape($report["reporter_name"]) ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Username</div>

                        <div class="info-value">
                            <?= escape($report["username"] ?? "N/A") ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Email Address</div>

                        <div class="info-value">
                            <?= escape($report["email"] ?? "N/A") ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Phone Number</div>

                        <div class="info-value">
                            <?= escape($report["reporter_phone"] ?: "N/A") ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Emergency Type</div>

                        <div class="info-value">
                            <?= escape($report["emergency_type"]) ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Urgency Level</div>

                        <div class="info-value">

                            <span class="badge <?= urgencyClass($report["urgency"]) ?>">
                                <?= escape($report["urgency"]) ?>
                            </span>

                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Current Status</div>

                        <div class="info-value">

                            <span class="badge <?= statusClass($report["status"]) ?>">
                                <?= escape($report["status"]) ?>
                            </span>

                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Submitted Date</div>

                        <div class="info-value">
                            <?= escape(date("d M Y, h:i A", strtotime($report["created_at"]))) ?>
                        </div>

                    </div>

                    <?php if (!empty($report["updated_at"])): ?>

                    <div class="info-row">

                        <div class="info-label">Last Updated</div>

                        <div class="info-value">
                            <?= escape(date("d M Y, h:i A", strtotime($report["updated_at"]))) ?>
                        </div>

                    </div>

                    <?php endif; ?>

                </section>


                <!-- Description -->

                <section class="card">

                    <h3>Incident Description</h3>

                    <div class="description">
                        <?= nl2br(escape($report["description"])) ?>
                    </div>

                </section>


                <!-- Location -->

                <section class="card">

                    <h3>Incident Location</h3>

                    <div class="description">
                        <?= nl2br(escape($report["location"])) ?>
                    </div>

                </section>


                <!-- Uploaded Photo -->

                <section class="card">

                    <h3>Uploaded Incident Photograph</h3>

                    <div class="photo-container">

                        <?php if (!empty($report["photo_path"])): ?>

                            <img
                                src="../<?= escape(ltrim($report["photo_path"], "/\\")) ?>"
                                alt="Emergency report photograph"
                                class="report-photo"
                            >

                        <?php else: ?>

                            <div class="no-photo">
                                No photograph was uploaded with this report.
                            </div>

                        <?php endif; ?>

                    </div>

                </section>

            </div>


            <!-- Right Column -->

            <div>

                <!-- Status Update -->

                <section class="card update-card">

                    <h3>Update Report Status</h3>

                    <p>
                        Change the current report status based on
                        the progress of emergency response.
                    </p>

                    <form method="POST" action="update_status.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($_SESSION["csrf_token"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$report["id"] ?>"
                        >

                        <div class="form-group">

                            <label for="status">
                                Select New Status
                            </label>

                            <select name="status" id="status" required>

                                <option value="Pending"
                                    <?= $report["status"] === "Pending" ? "selected" : "" ?>>
                                    Pending
                                </option>

                                <option value="In Progress"
                                    <?= $report["status"] === "In Progress" ? "selected" : "" ?>>
                                    In Progress
                                </option>

                                <option value="Resolved"
                                    <?= $report["status"] === "Resolved" ? "selected" : "" ?>>
                                    Resolved
                                </option>

                            </select>

                        </div>

                        <button type="submit" class="update-btn">
                            Update Report Status
                        </button>

                    </form>

                </section>


                <!-- Quick Information -->

                <section class="card">

                    <h3>Report Summary</h3>

                    <div class="info-row">

                        <div class="info-label">Report Number</div>

                        <div class="info-value">
                            #<?= (int)$report["id"] ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Emergency Category</div>

                        <div class="info-value">
                            <?= escape($report["emergency_type"]) ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Urgency</div>

                        <div class="info-value">
                            <?= escape($report["urgency"]) ?>
                        </div>

                    </div>

                </section>

            </div>

        </div>


        <!-- Navigation -->

        <div class="navigation">

            <a href="reports.php" class="nav-btn back-btn">
                Back to Reports
            </a>

            <a href="dashboard.php" class="nav-btn dashboard-btn">
                Admin Dashboard
            </a>

            <a href="admin_logout.php" class="nav-btn logout-btn">
                Logout
            </a>

        </div>


        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

</body>
</html>