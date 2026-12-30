<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

// Check user authentication
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Validate report ID
if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    die("Invalid report ID.");
}

$id = (int) $_GET["id"];

// Fetch only the logged-in user's report
$stmt = $pdo->prepare("
    SELECT *
    FROM emergency_reports
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$id, $user_id]);
$report = $stmt->fetch();

if (!$report) {
    die("Report not found or you do not have permission to view it.");
}

// Fetch report status history
$stmt = $pdo->prepare("
    SELECT
        status,
        changed_by_type,
        changed_by_id,
        note,
        changed_at
    FROM report_status_history
    WHERE emergency_report_id = ?
    ORDER BY changed_at ASC, id ASC
");

$stmt->execute([$id]);
$status_history = $stmt->fetchAll();

// Escape output
function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Status badge styling
function statusClass($status) {

    if ($status === "Resolved") {
        return "resolved";
    }

    if ($status === "In Progress") {
        return "progress";
    }

    return "pending";
}

// Urgency badge styling
function urgencyClass($urgency) {

    if ($urgency === "Critical" || $urgency === "High") {
        return "high";
    }

    if ($urgency === "Normal") {
        return "normal";
    }

    return "low";
}

// Format dates safely
function formatDate($date) {

    if (empty($date)) {
        return "Not available";
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return "Not available";
    }

    return date("d M Y, h:i A", $timestamp);
}

// Progress stages
$progress_steps = [
    "Pending",
    "In Progress",
    "Resolved"
];

$current_status = $report["status"];

$status_order = array_search($current_status, $progress_steps, true);

if ($status_order === false) {
    $status_order = 0;
}

// Build report tracking timeline
$timeline = [
    [
        "status" => "Report Submitted",
        "note" => "Your emergency report was successfully submitted.",
        "changed_by" => "You",
        "changed_at" => $report["created_at"]
    ]
];

foreach ($status_history as $history) {

    $timeline[] = [
        "status" => $history["status"],
        "note" => $history["note"] ?: "Report status updated.",
        "changed_by" => ucfirst($history["changed_by_type"]),
        "changed_at" => $history["changed_at"]
    ];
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

/* Main Content */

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

.user-name {
    color: #64748b;
    font-size: 14px;
}

.page-header {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.page-header h2 {
    font-size: 21px;
    margin-bottom: 8px;
}

.page-header p {
    color: #64748b;
    font-size: 14px;
}

/* Content Grid */

.content-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 22px;
    align-items: start;
}

/* Cards */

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
}

/* Information Rows */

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

.normal {
    background: #e0efff;
    color: #1769aa;
}

.low {
    background: #dcfce7;
    color: #16803c;
}

/* Description */

.description {
    color: #475569;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

/* Status Card */

.status-card {
    border-top: 4px solid #1769aa;
}

.status-card p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.7;
    margin-top: 15px;
}

/* Photograph */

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
    background: #f5f7fb;
    color: #94a3b8;
    padding: 35px 15px;
    border-radius: 8px;
    font-size: 14px;
}

/* Report Progress Indicator */

.progress-container {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    position: relative;
    margin: 30px 5px;
}

.progress-container::before {
    content: "";
    position: absolute;
    top: 16px;
    left: 16%;
    right: 16%;
    height: 4px;
    background: #e2e8f0;
    z-index: 0;
}

.progress-step {
    position: relative;
    z-index: 1;
    flex: 1;
    text-align: center;
}

.progress-circle {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    font-weight: bold;
    border: 3px solid white;
}

.progress-step.completed .progress-circle {
    background: #22a06b;
    color: white;
}

.progress-step.current .progress-circle {
    background: #1769aa;
    color: white;
    box-shadow: 0 0 0 4px #dbeafe;
}

.progress-label {
    font-size: 12px;
    color: #94a3b8;
    font-weight: bold;
}

.progress-step.completed .progress-label,
.progress-step.current .progress-label {
    color: #263238;
}

/* Tracking Timeline */

.timeline {
    position: relative;
    padding-left: 32px;
}

.timeline::before {
    content: "";
    position: absolute;
    left: 9px;
    top: 10px;
    bottom: 10px;
    width: 2px;
    background: #dce5f0;
}

.timeline-item {
    position: relative;
    margin-bottom: 28px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.timeline-dot {
    position: absolute;
    left: -30px;
    top: 3px;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    border: 3px solid white;
    box-shadow: 0 0 0 2px #cbd5e1;
    background: #fbbf24;
}

.timeline-dot.progress-dot {
    background: #2684d9;
}

.timeline-dot.resolved-dot {
    background: #22a06b;
}

.timeline-item h4 {
    font-size: 15px;
    margin-bottom: 7px;
}

.timeline-item p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 6px;
}

.timeline-date {
    color: #94a3b8;
    font-size: 12px;
    margin-top: 5px;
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

.back-btn:hover {
    background: #12558c;
}

.dashboard-btn:hover {
    background: #dce3ec;
}

/* Footer */

.footer {
    margin-top: 30px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

/* Responsive Design */

@media (max-width: 1000px) {

    .content-grid {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 750px) {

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

@media (max-width: 480px) {

    .progress-label {
        font-size: 10px;
    }

    .progress-circle {
        width: 30px;
        height: 30px;
    }

}

</style>

</head>

<body>

<div class="layout">

    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="logo">
            Aapatma Saath
        </div>

        <div class="logo-subtitle">
            Emergency Management System
        </div>

        <a href="dashboard.php">Dashboard</a>

        <a href="report.php">Submit Report</a>

        <a href="my_reports.php" class="active">My Reports</a>

        <a href="notifications.php">Notifications</a>

        <a href="profile.php">My Profile</a>

        <a href="../auth/logout.php">Logout</a>

    </aside>

    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>Report Details</h1>

            <div class="user-name">
                Welcome, <?= escape($_SESSION["user_name"] ?? "User") ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Emergency Report Information</h2>

            <p>
                View your submitted information and monitor
                the progress of your emergency report.
            </p>

        </section>

        <div class="content-grid">

            <!-- Left Column -->

            <div>

                <!-- Report Information -->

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

                        <div class="info-label">Reporter Phone</div>

                        <div class="info-value">
                            <?= escape($report["reporter_phone"] ?: "Not provided") ?>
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
                            <?= escape(formatDate($report["created_at"])) ?>
                        </div>

                    </div>

                    <?php if (!empty($report["updated_at"])): ?>

                        <div class="info-row">

                            <div class="info-label">Last Updated</div>

                            <div class="info-value">
                                <?= escape(formatDate($report["updated_at"])) ?>
                            </div>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- Incident Description -->

                <section class="card">

                    <h3>Incident Description</h3>

                    <div class="description">
                        <?= nl2br(escape($report["description"])) ?>
                    </div>

                </section>

                <!-- Emergency Location -->

                <section class="card">

                    <h3>Emergency Location</h3>

                    <div class="description">
                        <?= nl2br(escape($report["location"])) ?>
                    </div>

                </section>

                <!-- Incident Photograph -->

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

                <!-- Current Processing Status -->

                <section class="card status-card">

                    <h3>Report Processing Status</h3>

                    <span class="badge <?= statusClass($report["status"]) ?>">
                        <?= escape($report["status"]) ?>
                    </span>

                    <p>

                        <?php if ($report["status"] === "Pending"): ?>

                            Your emergency report has been submitted
                            successfully and is waiting for administrative review.

                        <?php elseif ($report["status"] === "In Progress"): ?>

                            Your emergency report is currently being
                            processed by the administration.

                        <?php elseif ($report["status"] === "Resolved"): ?>

                            Your emergency report has been marked as resolved.

                        <?php else: ?>

                            Your report status will be updated by the administration.

                        <?php endif; ?>

                    </p>

                </section>

                <!-- Visual Progress Indicator -->

                <section class="card">

                    <h3>Report Progress</h3>

                    <div class="progress-container">

                        <?php foreach ($progress_steps as $index => $step): ?>

                            <?php

                            $step_class = "";

                            if ($index < $status_order) {
                                $step_class = "completed";
                            } elseif ($index === $status_order) {
                                $step_class = "current";
                            }

                            ?>

                            <div class="progress-step <?= escape($step_class) ?>">

                                <div class="progress-circle">

                                    <?php if ($index < $status_order): ?>

                                        &#10003;

                                    <?php else: ?>

                                        <?= $index + 1 ?>

                                    <?php endif; ?>

                                </div>

                                <div class="progress-label">
                                    <?= escape($step) ?>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <p style="color:#64748b;font-size:13px;line-height:1.6;">

                        Follow the progress of your emergency report
                        through each administrative processing stage.

                    </p>

                </section>

                <!-- Tracking Timeline -->

                <section class="card">

                    <h3>Report Tracking Timeline</h3>

                    <div class="timeline">

                        <?php foreach ($timeline as $item): ?>

                            <?php

                            $dot_class = "timeline-dot";

                            if ($item["status"] === "In Progress") {
                                $dot_class .= " progress-dot";
                            } elseif ($item["status"] === "Resolved") {
                                $dot_class .= " resolved-dot";
                            }

                            ?>

                            <div class="timeline-item">

                                <div class="<?= escape($dot_class) ?>"></div>

                                <h4>
                                    <?= escape($item["status"]) ?>
                                </h4>

                                <p>
                                    <?= escape($item["note"]) ?>
                                </p>

                                <div class="timeline-date">
                                    <?= escape(formatDate($item["changed_at"])) ?>
                                </div>

                                <div class="timeline-date">
                                    Updated by:
                                    <?= escape($item["changed_by"]) ?>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

                <!-- Report Summary -->

                <section class="card">

                    <h3>Report Summary</h3>

                    <div class="info-row">

                        <div class="info-label">Report Number</div>

                        <div class="info-value">
                            #<?= (int) $report["id"] ?>
                        </div>

                    </div>

                    <div class="info-row">

                        <div class="info-label">Emergency Type</div>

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

            <a href="my_reports.php" class="nav-btn back-btn">
                Back to My Reports
            </a>

            <a href="dashboard.php" class="nav-btn dashboard-btn">
                User Dashboard
            </a>

        </div>

        <!-- Footer -->

        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

</body>
</html>