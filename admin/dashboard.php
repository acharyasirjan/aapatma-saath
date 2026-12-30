<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$admin_name = $_SESSION["admin_name"] ?? "Administrator";

// Secure output helper
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Dashboard statistics
$total_users = (int)$pdo->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$total_reports = (int)$pdo->query(
    "SELECT COUNT(*) FROM emergency_reports"
)->fetchColumn();

$pending_reports = (int)$pdo->query(
    "SELECT COUNT(*) FROM emergency_reports WHERE status = 'Pending'"
)->fetchColumn();

$progress_reports = (int)$pdo->query(
    "SELECT COUNT(*) FROM emergency_reports WHERE status = 'In Progress'"
)->fetchColumn();

$resolved_reports = (int)$pdo->query(
    "SELECT COUNT(*) FROM emergency_reports WHERE status = 'Resolved'"
)->fetchColumn();

$unread_notifications = (int)$pdo->query("
    SELECT COUNT(*)
    FROM notifications
    WHERE recipient_type = 'admin'
    AND is_read = 0
")->fetchColumn();

// Consent statistics
$total_consented = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE terms_accepted_at IS NOT NULL
")->fetchColumn();

$total_not_recorded = $total_users - $total_consented;

$consent_percentage = $total_users > 0
    ? round(($total_consented / $total_users) * 100)
    : 0;

// Emergency priority statistics
$priority_data = $pdo->query("
    SELECT urgency, COUNT(*) AS total
    FROM emergency_reports
    GROUP BY urgency
")->fetchAll();

$priorities = [
    "Critical" => 0,
    "High" => 0,
    "Medium" => 0,
    "Low" => 0,
    "Normal" => 0
];

foreach ($priority_data as $row) {

    $key = ucfirst(strtolower(trim($row["urgency"] ?? "")));

    if (isset($priorities[$key])) {
        $priorities[$key] = (int)$row["total"];
    }
}

// Emergency category statistics
$category_data = $pdo->query("
    SELECT emergency_type, COUNT(*) AS total
    FROM emergency_reports
    GROUP BY emergency_type
    ORDER BY total DESC
")->fetchAll();

// Recent reports
$recent_reports = $pdo->query("
    SELECT id, report_id, reporter_name,
           emergency_type, location, urgency,
           status, created_at
    FROM emergency_reports
    ORDER BY created_at DESC
    LIMIT 8
")->fetchAll();

// Recent login activity
$recent_logins = $pdo->query("
    SELECT account_type, username,
           login_status, login_time
    FROM login_history
    ORDER BY id DESC
    LIMIT 6
")->fetchAll();

// Resolution percentage
$resolution_rate = $total_reports > 0
    ? round(($resolved_reports / $total_reports) * 100)
    : 0;

// Status CSS
function statusClass($status) {
    return match ($status) {
        "Resolved" => "resolved",
        "In Progress" => "progress",
        default => "pending"
    };
}

// Priority CSS
function priorityClass($priority) {
    return match (strtolower(trim($priority))) {
        "critical" => "critical",
        "high" => "high",
        "medium" => "medium",
        "low" => "low",
        "normal" => "normal",
        default => "medium"
    };
}

// Login CSS
function loginClass($status) {
    return strtolower(trim($status)) === "success"
        ? "success"
        : "failed";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Admin Control Center</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    color: #1e293b;
}

/* SIDEBAR */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 250px;
    height: 100vh;
    background: #101827;
    padding: 28px 18px;
    color: white;
    overflow-y: auto;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    color: #ef4444;
    margin-bottom: 40px;
    padding-left: 10px;
}

.logo span {
    color: white;
}

.sidebar h4 {
    color: #94a3b8;
    font-size: 11px;
    margin: 25px 10px 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.sidebar a {
    display: block;
    color: #cbd5e1;
    text-decoration: none;
    padding: 13px 14px;
    border-radius: 8px;
    margin-bottom: 6px;
    font-size: 14px;
    transition: 0.2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #dc2626;
    color: white;
}

/* MAIN */

.main {
    margin-left: 250px;
    padding: 30px;
}

/* TOPBAR */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 7px;
    font-size: 14px;
}

.admin-badge {
    background: white;
    padding: 13px 19px;
    border-radius: 9px;
    font-weight: bold;
    border: 1px solid #e2e8f0;
}

/* WELCOME */

.welcome {
    background: linear-gradient(120deg, #111827, #334155);
    color: white;
    padding: 32px;
    border-radius: 13px;
    margin-bottom: 30px;
}

.welcome h1 {
    font-size: 27px;
    margin-bottom: 12px;
}

.welcome p {
    color: #cbd5e1;
    line-height: 1.7;
}

/* SECTION */

.section-title {
    font-size: 20px;
    margin-bottom: 19px;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #2563eb;
}

.stat-card p {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 15px;
}

.stat-card h2 {
    font-size: 30px;
}

.stat-card.users {
    border-left-color: #8b5cf6;
}

.stat-card.users h2 {
    color: #7c3aed;
}

.stat-card.total {
    border-left-color: #2563eb;
}

.stat-card.total h2 {
    color: #2563eb;
}

.stat-card.pending {
    border-left-color: #f59e0b;
}

.stat-card.pending h2 {
    color: #d97706;
}

.stat-card.progress {
    border-left-color: #0284c7;
}

.stat-card.progress h2 {
    color: #0284c7;
}

.stat-card.resolved {
    border-left-color: #16a34a;
}

.stat-card.resolved h2 {
    color: #16a34a;
}

/* CONSENT MONITORING */

.consent-panel {
    background: white;
    padding: 25px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
    margin-bottom: 30px;
}

.consent-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.consent-header h3 {
    font-size: 18px;
}

.consent-header p {
    color: #64748b;
    font-size: 12px;
    margin-top: 6px;
}

.consent-percentage {
    color: #16a34a;
    font-size: 27px;
    font-weight: bold;
}

.consent-progress {
    height: 12px;
    background: #e2e8f0;
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 22px;
}

.consent-progress-fill {
    height: 100%;
    background: #16a34a;
    border-radius: 20px;
    transition: width 0.3s;
}

.consent-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.consent-stat {
    padding: 17px;
    border-radius: 9px;
    background: #f8fafc;
}

.consent-stat p {
    color: #64748b;
    font-size: 12px;
    margin-bottom: 9px;
}

.consent-stat h3 {
    font-size: 24px;
}

.consent-stat.accepted h3 {
    color: #16a34a;
}

.consent-stat.missing h3 {
    color: #d97706;
}

.consent-link {
    display: inline-block;
    margin-top: 20px;
    background: #172b4d;
    color: white;
    text-decoration: none;
    padding: 11px 17px;
    border-radius: 7px;
    font-size: 13px;
}

.consent-link:hover {
    background: #294b78;
}

/* ANALYTICS */

.analytics {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
}

.panel h3 {
    margin-bottom: 22px;
    font-size: 17px;
}

/* PRIORITY */

.priority-item {
    margin-bottom: 19px;
}

.priority-header {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    margin-bottom: 8px;
}

.priority-bar {
    height: 9px;
    background: #e2e8f0;
    border-radius: 20px;
    overflow: hidden;
}

.priority-fill {
    height: 100%;
    border-radius: 20px;
}

.priority-fill.critical {
    background: #dc2626;
}

.priority-fill.high {
    background: #f97316;
}

.priority-fill.medium {
    background: #eab308;
}

.priority-fill.low {
    background: #16a34a;
}

.priority-fill.normal {
    background: #94a3b8;
}

/* CATEGORY */

.category-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 14px;
}

.category-item:last-child {
    border-bottom: none;
}

.category-count {
    background: #fee2e2;
    color: #b91c1c;
    padding: 5px 11px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 12px;
}

/* RESOLUTION */

.resolution-panel {
    background: white;
    padding: 24px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
    margin-bottom: 30px;
}

.resolution-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
}

.resolution-header h3 {
    font-size: 17px;
}

.resolution-header strong {
    color: #16a34a;
    font-size: 22px;
}

.resolution-bar {
    height: 12px;
    background: #e2e8f0;
    border-radius: 20px;
    overflow: hidden;
}

.resolution-fill {
    height: 100%;
    background: #16a34a;
    border-radius: 20px;
}

/* CONTENT */

.content-card {
    background: white;
    padding: 25px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
    margin-bottom: 25px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 13px;
}

th {
    color: #64748b;
    background: #f8fafc;
}

.status,
.priority,
.login-status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.status.pending {
    background: #fef3c7;
    color: #92400e;
}

.status.progress {
    background: #e0f2fe;
    color: #075985;
}

.status.resolved {
    background: #dcfce7;
    color: #166534;
}

.priority.critical {
    background: #7f1d1d;
    color: white;
}

.priority.high {
    background: #fee2e2;
    color: #b91c1c;
}

.priority.medium {
    background: #fef9c3;
    color: #854d0e;
}

.priority.low {
    background: #dcfce7;
    color: #166534;
}

.priority.normal {
    background: #e2e8f0;
    color: #475569;
}

.login-status.success {
    background: #dcfce7;
    color: #166534;
}

.login-status.failed {
    background: #fee2e2;
    color: #b91c1c;
}

.view-link {
    color: #dc2626;
    text-decoration: none;
    font-weight: bold;
}

.view-link:hover {
    text-decoration: underline;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #64748b;
}

/* QUICK LINKS */

.quick-links {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 30px;
}

.quick-card {
    background: white;
    padding: 22px;
    border-radius: 11px;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    color: #1e293b;
    transition: 0.3s;
}

.quick-card:hover {
    transform: translateY(-4px);
    border-color: #dc2626;
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
}

.quick-card h3 {
    font-size: 15px;
    margin-bottom: 10px;
}

.quick-card p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
}

/* LIVE EMERGENCY MAP CARD */

.quick-card.map-card-link {
    border-left: 4px solid #16a34a;
    background: linear-gradient(135deg, #ffffff, #f0fdf4);
}

.quick-card.map-card-link:hover {
    border-color: #16a34a;
    box-shadow: 0 8px 20px rgba(22,163,74,0.12);
}

.quick-card.map-card-link h3 {
    color: #15803d;
}

/* ANALYTICS CARD */

.quick-card.analytics-card-link {
    border-left: 4px solid #2563eb;
    background: linear-gradient(135deg, #ffffff, #eff6ff);
}

.quick-card.analytics-card-link:hover {
    border-color: #2563eb;
    box-shadow: 0 8px 20px rgba(37,99,235,0.12);
}

.quick-card.analytics-card-link h3 {
    color: #1d4ed8;
}

/* FOOTER */

footer {
    text-align: center;
    padding: 25px;
    color: #94a3b8;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 1200px) {
    .stats {
        grid-template-columns: repeat(3, 1fr);
    }

    .quick-links {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 850px) {
    .analytics {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 750px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media(max-width: 600px) {
    .consent-stats {
        grid-template-columns: 1fr;
    }

    .consent-header {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media(max-width: 480px) {
    .stats,
    .quick-links {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 22px;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="logo">
        Aapatma <span>Saath</span>
    </div>

    <h4>Administration</h4>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="reports.php">Manage Reports</a>
    <a href="emergency_map.php">📍 Live Emergency Map</a>
    <a href="analytics.php">📊 Emergency Analytics</a>
    <a href="users.php">Registered Users</a>

    <h4>System Monitoring</h4>

    <a href="login_history.php">Login History</a>
    <a href="activity_logs.php">Activity Logs</a>

    <a href="notifications.php">
        Notifications (<?= $unread_notifications ?>)
    </a>

    <h4>Account</h4>

    <a href="change_password.php">Change Password</a>
    <a href="admin_logout.php">Logout</a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <div class="topbar">

        <div>
            <h2>Admin Control Center</h2>
            <p>Emergency response monitoring and management system</p>
        </div>

        <div class="admin-badge">
            Administrator: <?= e($admin_name) ?>
        </div>

    </div>

    <!-- WELCOME -->

    <section class="welcome">

        <h1>Welcome, <?= e($admin_name) ?>!</h1>

        <p>
            Monitor emergency incidents, manage registered users,
            track emergency priorities and oversee system activities
            from your central administration dashboard.
        </p>

    </section>

    <!-- SYSTEM STATISTICS -->

    <h2 class="section-title">System Overview</h2>

    <div class="stats">

        <div class="stat-card users">
            <p>Registered Users</p>
            <h2><?= $total_users ?></h2>
        </div>

        <div class="stat-card total">
            <p>Total Reports</p>
            <h2><?= $total_reports ?></h2>
        </div>

        <div class="stat-card pending">
            <p>Pending Reports</p>
            <h2><?= $pending_reports ?></h2>
        </div>

        <div class="stat-card progress">
            <p>In Progress</p>
            <h2><?= $progress_reports ?></h2>
        </div>

        <div class="stat-card resolved">
            <p>Resolved Reports</p>
            <h2><?= $resolved_reports ?></h2>
        </div>

    </div>

    <!-- CONSENT MONITORING -->

    <h2 class="section-title">Privacy & Consent Monitoring</h2>

    <section class="consent-panel">

        <div class="consent-header">

            <div>

                <h3>Terms & Conditions Acceptance</h3>

                <p>
                    Monitoring user consent records stored in the database.
                </p>

            </div>

            <div class="consent-percentage">
                <?= $consent_percentage ?>%
            </div>

        </div>

        <div class="consent-progress">

            <div
                class="consent-progress-fill"
                style="width: <?= $consent_percentage ?>%"
            ></div>

        </div>

        <div class="consent-stats">

            <div class="consent-stat">

                <p>Total Registered Users</p>

                <h3><?= $total_users ?></h3>

            </div>

            <div class="consent-stat accepted">

                <p>Consent Recorded</p>

                <h3><?= $total_consented ?></h3>

            </div>

            <div class="consent-stat missing">

                <p>Consent Not Recorded</p>

                <h3><?= $total_not_recorded ?></h3>

            </div>

        </div>

        <a href="users.php" class="consent-link">
            View User Consent Records →
        </a>

    </section>

    <!-- ANALYTICS -->

    <h2 class="section-title">Emergency Analytics</h2>

    <div class="analytics">

        <div class="panel">

            <h3>Emergency Priority Monitoring</h3>

            <?php foreach ($priorities as $name => $count):

                $percentage = $total_reports > 0
                    ? ($count / $total_reports) * 100
                    : 0;

            ?>

                <div class="priority-item">

                    <div class="priority-header">

                        <span><?= e($name) ?> Priority</span>

                        <strong><?= $count ?></strong>

                    </div>

                    <div class="priority-bar">

                        <div
                            class="priority-fill <?= strtolower($name) ?>"
                            style="width: <?= $percentage ?>%">
                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="panel">

            <h3>Emergency Categories</h3>

            <?php if (count($category_data) > 0): ?>

                <?php foreach ($category_data as $category): ?>

                    <div class="category-item">

                        <span>
                            <?= e($category["emergency_type"]) ?>
                        </span>

                        <span class="category-count">
                            <?= (int)$category["total"] ?> Reports
                        </span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">
                    No emergency categories available.
                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- RESOLUTION RATE -->

    <div class="resolution-panel">

        <div class="resolution-header">

            <h3>Emergency Report Resolution Rate</h3>

            <strong><?= $resolution_rate ?>%</strong>

        </div>

        <div class="resolution-bar">

            <div
                class="resolution-fill"
                style="width: <?= $resolution_rate ?>%">
            </div>

        </div>

        <p style="margin-top:12px;color:#64748b;font-size:13px;">

            <?= $resolved_reports ?> out of
            <?= $total_reports ?> emergency reports resolved.

        </p>

    </div>

    <!-- RECENT REPORTS -->

    <div class="content-card">

        <h2 class="section-title">Recent Emergency Reports</h2>

        <?php if (count($recent_reports) > 0): ?>

            <table>

                <thead>

                    <tr>
                        <th>Report ID</th>
                        <th>Reporter</th>
                        <th>Emergency Type</th>
                        <th>Urgency</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($recent_reports as $report): ?>

                        <tr>

                            <td><?= e($report["report_id"]) ?></td>

                            <td><?= e($report["reporter_name"]) ?></td>

                            <td><?= e($report["emergency_type"]) ?></td>

                            <td>
                                <span class="priority <?= priorityClass($report["urgency"]) ?>">
                                    <?= e($report["urgency"]) ?>
                                </span>
                            </td>

                            <td>
                                <span class="status <?= statusClass($report["status"]) ?>">
                                    <?= e($report["status"]) ?>
                                </span>
                            </td>

                            <td><?= e($report["created_at"]) ?></td>

                            <td>
                                <a
                                    class="view-link"
                                    href="view_report.php?id=<?= (int)$report["id"] ?>"
                                >
                                    View Details
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                No emergency reports available.
            </div>

        <?php endif; ?>

    </div>

    <!-- LOGIN ACTIVITY -->

    <div class="content-card">

        <h2 class="section-title">Recent Login Activity</h2>

        <table>

            <thead>

                <tr>
                    <th>Account Type</th>
                    <th>Username</th>
                    <th>Login Status</th>
                    <th>Login Time</th>
                </tr>

            </thead>

            <tbody>

                <?php if (count($recent_logins) > 0): ?>

                    <?php foreach ($recent_logins as $login): ?>

                        <tr>

                            <td><?= e($login["account_type"]) ?></td>

                            <td><?= e($login["username"]) ?></td>

                            <td>
                                <span class="login-status <?= loginClass($login["login_status"]) ?>">
                                    <?= e($login["login_status"]) ?>
                                </span>
                            </td>

                            <td><?= e($login["login_time"]) ?></td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No login activity available.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- QUICK MANAGEMENT -->

    <h2 class="section-title">Quick Management</h2>

    <div class="quick-links">

        <a href="reports.php" class="quick-card">

            <h3>Manage Reports</h3>

            <p>
                Review emergency reports and update their status.
            </p>

        </a>

        <a href="emergency_map.php" class="quick-card map-card-link">

            <h3>📍 Live Emergency Map</h3>

            <p>
                View GPS-based emergency locations, explore reported
                incidents and monitor their geographical distribution
                across Nepal.
            </p>

        </a>

        <a href="analytics.php" class="quick-card analytics-card-link">

            <h3>📊 Emergency Analytics</h3>

            <p>
                View emergency statistics, priority distribution,
                reporting trends and resolution rates through charts.
            </p>

        </a>

        <a href="users.php" class="quick-card">

            <h3>Manage Users</h3>

            <p>
                View registered users and their consent information.
            </p>

        </a>

        <a href="login_history.php" class="quick-card">

            <h3>Login History</h3>

            <p>
                Monitor successful and failed login attempts.
            </p>

        </a>

        <a href="activity_logs.php" class="quick-card">

            <h3>Activity Logs</h3>

            <p>
                Review recorded system activities.
            </p>

        </a>

        <a href="notifications.php" class="quick-card">

            <h3>Notifications</h3>

            <p>
                Monitor emergency updates and unread notifications.
                Unread: <?= $unread_notifications ?>
            </p>

        </a>

        <a href="change_password.php" class="quick-card">

            <h3>Account Security</h3>

            <p>
                Change your administrator password and protect
                your management account.
            </p>

        </a>

    </div>

    <footer>

        © <?= date("Y") ?> Aapatma Saath.
        All Rights Reserved.

    </footer>

</main>

</body>
</html>