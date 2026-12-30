<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

// Verify user login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$user_id = (int)$_SESSION["user_id"];

// Search and filter values
$search = trim($_GET["search"] ?? "");
$read_status = $_GET["read_status"] ?? "";
$sort = $_GET["sort"] ?? "newest";

// Validate filters
if (!in_array($read_status, ["", "read", "unread"], true)) {
    $read_status = "";
}

if (!in_array($sort, ["newest", "oldest"], true)) {
    $sort = "newest";
}

// Total notification statistics
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) AS unread,
        SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) AS read_count
    FROM notifications
    WHERE recipient_type = 'user'
    AND recipient_user_id = ?
");

$stmt->execute([$user_id]);
$stats = $stmt->fetch();

$total_notifications = (int)($stats["total"] ?? 0);
$unread_count = (int)($stats["unread"] ?? 0);
$read_count = (int)($stats["read_count"] ?? 0);

// Build notification query
$sql = "
    SELECT id, report_id, title, message, is_read, created_at
    FROM notifications
    WHERE recipient_type = 'user'
    AND recipient_user_id = ?
";

$params = [$user_id];

if ($search !== "") {

    $sql .= "
        AND (
            title LIKE ?
            OR message LIKE ?
            OR report_id LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($read_status === "read") {
    $sql .= " AND is_read = 1";
} elseif ($read_status === "unread") {
    $sql .= " AND is_read = 0";
}

// Sorting
$order = $sort === "oldest" ? "ASC" : "DESC";

$sql .= " ORDER BY created_at $order, id $order LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$notifications = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function formatDate($date) {

    if (empty($date)) {
        return "N/A";
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date("d M Y, h:i A", $timestamp)
        : "N/A";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | My Notifications</title>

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

.user-name {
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
    font-size: 21px;
    margin-bottom: 8px;
}

.page-header p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

/* Statistics */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.stat-card p {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 29px;
}

.total h2 { color: #1769aa; }
.unread h2 { color: #d97706; }
.read h2 { color: #16803c; }

/* Filters */

.filter-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.filter-box h3 {
    margin-bottom: 18px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 12px;
    align-items: end;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    outline: none;
    background: white;
    font-size: 13px;
}

input:focus, select:focus {
    border-color: #1769aa;
}

.search-btn,
.reset-btn {
    padding: 12px 18px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    text-align: center;
}

.search-btn {
    background: #1769aa;
    color: white;
}

.search-btn:hover {
    background: #12548a;
}

.reset-btn {
    background: #e9edf3;
    color: #344054;
}

/* Notification Section */

.notification-section {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.section-heading h3 {
    font-size: 19px;
}

.result-count {
    color: #64748b;
    font-size: 12px;
}

/* Notification Cards */

.notification {
    border: 1px solid #edf0f5;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 15px;
    transition: 0.2s;
}

.notification:hover {
    border-color: #cbd5e1;
    transform: translateY(-2px);
}

.notification.unread-notification {
    background: #f0f7ff;
    border-left: 4px solid #1769aa;
}

.notification.read-notification {
    background: white;
}

.notification-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 12px;
}

.notification-title {
    font-size: 16px;
    font-weight: bold;
}

.notification-message {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 15px;
    overflow-wrap: anywhere;
}

.notification-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.notification-meta {
    color: #94a3b8;
    font-size: 12px;
    line-height: 1.7;
}

.badge {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.badge-unread {
    background: #dbeafe;
    color: #1769aa;
}

.badge-read {
    background: #dcfce7;
    color: #16803c;
}

/* Button */

.mark-btn {
    background: #1769aa;
    color: white;
    border: none;
    border-radius: 6px;
    padding: 9px 14px;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
}

.mark-btn:hover {
    background: #12548a;
}

/* Empty State */

.empty-state {
    text-align: center;
    padding: 55px 20px;
}

.empty-icon {
    font-size: 45px;
    margin-bottom: 15px;
}

.empty-state h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.empty-state p {
    color: #94a3b8;
    font-size: 14px;
}

/* Navigation */

.navigation {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.nav-btn {
    display: inline-block;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.reports-btn {
    background: #1769aa;
    color: white;
}

.dashboard-btn {
    background: #e9edf3;
    color: #344054;
}

.footer {
    margin-top: 30px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

/* Responsive */

@media (max-width: 1050px) {
    .filter-form {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 850px) {
    .stats-grid {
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

    .filter-form {
        grid-template-columns: 1fr;
    }

    .notification-section,
    .filter-box {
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

        <a href="report.php">Submit Report</a>

        <a href="my_reports.php">My Reports</a>

        <a href="notifications.php" class="active">Notifications</a>

        <a href="profile.php">My Profile</a>

        <a href="../auth/logout.php">Logout</a>

    </aside>

    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>My Notifications</h1>

            <div class="user-name">
                Welcome, <?= escape($_SESSION["user_name"] ?? "User") ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Notification Center</h2>

            <p>
                Stay informed about updates to your emergency reports
                and important messages from the administration.
            </p>

        </section>

        <!-- Statistics -->

        <div class="stats-grid">

            <div class="stat-card total">
                <p>Total Notifications</p>
                <h2><?= number_format($total_notifications) ?></h2>
            </div>

            <div class="stat-card unread">
                <p>Unread Notifications</p>
                <h2><?= number_format($unread_count) ?></h2>
            </div>

            <div class="stat-card read">
                <p>Read Notifications</p>
                <h2><?= number_format($read_count) ?></h2>
            </div>

        </div>

        <!-- Search and Filters -->

        <section class="filter-box">

            <h3>Search and Filter Notifications</h3>

            <form method="GET" class="filter-form">

                <div class="form-group">

                    <label>Search Notifications</label>

                    <input
                        type="text"
                        name="search"
                        placeholder="Search title, message or report ID"
                        value="<?= escape($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Read Status</label>

                    <select name="read_status">

                        <option value="">All Notifications</option>

                        <option value="unread" <?= $read_status === "unread" ? "selected" : "" ?>>
                            Unread
                        </option>

                        <option value="read" <?= $read_status === "read" ? "selected" : "" ?>>
                            Read
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Sort By</label>

                    <select name="sort">

                        <option value="newest" <?= $sort === "newest" ? "selected" : "" ?>>
                            Newest First
                        </option>

                        <option value="oldest" <?= $sort === "oldest" ? "selected" : "" ?>>
                            Oldest First
                        </option>

                    </select>

                </div>

                <button type="submit" class="search-btn">
                    Apply Filters
                </button>

                <a href="notifications.php" class="reset-btn">
                    Reset
                </a>

            </form>

        </section>

        <!-- Notification List -->

        <section class="notification-section">

            <div class="section-heading">

                <h3>My Notifications</h3>

                <span class="result-count">
                    Showing <?= count($notifications) ?> of maximum 200
                </span>

            </div>

            <?php if (count($notifications) > 0): ?>

                <?php foreach ($notifications as $notification): ?>

                    <div class="notification <?= $notification["is_read"] ? "read-notification" : "unread-notification" ?>">

                        <div class="notification-top">

                            <div class="notification-title">
                                <?= escape($notification["title"]) ?>
                            </div>

                            <?php if ($notification["is_read"]): ?>

                                <span class="badge badge-read">
                                    Read
                                </span>

                            <?php else: ?>

                                <span class="badge badge-unread">
                                    Unread
                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="notification-message">
                            <?= nl2br(escape($notification["message"])) ?>
                        </div>

                        <div class="notification-footer">

                            <div class="notification-meta">

                                Report ID:
                                <?= escape($notification["report_id"] ?? "N/A") ?>

                                <br>

                                <?= escape(formatDate($notification["created_at"])) ?>

                            </div>

                            <?php if (!$notification["is_read"]): ?>

                                <form method="POST" action="mark_notification_read.php">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escape($_SESSION["csrf_token"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= (int)$notification["id"] ?>"
                                    >

                                    <button type="submit" class="mark-btn">
                                        Mark as Read
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">

                    <div class="empty-icon">🔔</div>

                    <h3>No Notifications Found</h3>

                    <p>
                        No notifications match your search or selected filters.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <!-- Navigation -->

        <div class="navigation">

            <a href="my_reports.php" class="nav-btn reports-btn">
                My Reports
            </a>

            <a href="dashboard.php" class="nav-btn dashboard-btn">
                Back to Dashboard
            </a>

        </div>

        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

</body>
</html>