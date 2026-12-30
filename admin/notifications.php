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

// Mark all notifications as read
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        die("Invalid security token. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "mark_all_read") {

        $stmt = $pdo->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE recipient_type = 'admin'
            AND is_read = 0
        ");

        $stmt->execute();

        header("Location: notifications.php?marked_all=1");
        exit;
    }

    header("Location: notifications.php");
    exit;
}

// Search and filters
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

// Overall statistics
$total_notifications = (int)$pdo->query("
    SELECT COUNT(*)
    FROM notifications
    WHERE recipient_type = 'admin'
")->fetchColumn();

$unread_count = (int)$pdo->query("
    SELECT COUNT(*)
    FROM notifications
    WHERE recipient_type = 'admin'
    AND is_read = 0
")->fetchColumn();

$read_count = (int)$pdo->query("
    SELECT COUNT(*)
    FROM notifications
    WHERE recipient_type = 'admin'
    AND is_read = 1
")->fetchColumn();

// Build notification query
$sql = "
    SELECT id, recipient_type, report_id,
           title, message, is_read, created_at
    FROM notifications
    WHERE recipient_type = 'admin'
";

$params = [];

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

<title>Aapatma Saath | Admin Notifications</title>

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
    font-size: 21px;
    margin-bottom: 8px;
}

.page-header p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

/* Success Message */

.success-message {
    background: #dcfce7;
    color: #16803c;
    padding: 14px 18px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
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

.total h2 {
    color: #1769aa;
}

.unread h2 {
    color: #d97706;
}

.read h2 {
    color: #16803c;
}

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
.reset-btn,
.mark-all-btn {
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
    margin-bottom: 22px;
    gap: 15px;
    flex-wrap: wrap;
}

.section-heading h3 {
    font-size: 19px;
}

.section-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.result-count {
    color: #64748b;
    font-size: 12px;
}

.mark-all-btn {
    background: #1769aa;
    color: white;
    font-weight: bold;
}

.mark-all-btn:hover {
    background: #12548a;
}

.mark-all-btn:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

/* Notification Cards */

.notification {
    border: 1px solid #edf0f5;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 15px;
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
    color: #263238;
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
}

.badge-unread {
    background: #dbeafe;
    color: #1769aa;
}

.badge-read {
    background: #dcfce7;
    color: #16803c;
}

/* Individual Button */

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

/* Footer */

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

    .section-heading {
        align-items: flex-start;
        flex-direction: column;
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
            Administration Panel
        </div>

        <a href="dashboard.php">Dashboard</a>

        <a href="reports.php">Emergency Reports</a>

        <a href="users.php">Manage Users</a>

        <a href="login_history.php">Login History</a>

        <a href="activity_logs.php">Activity Logs</a>

        <a href="notifications.php" class="active">Notifications</a>

        <a href="admin_logout.php">Logout</a>

    </aside>

    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>Admin Notifications</h1>

            <div class="admin-name">
                Welcome, <?= escape($_SESSION["admin_name"] ?? "Administrator") ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Notification Center</h2>

            <p>
                Monitor emergency report notifications and
                stay informed about important system activities.
            </p>

        </section>

        <?php if (isset($_GET["marked_all"])): ?>

            <div class="success-message">
                All admin notifications have been marked as read.
            </div>

        <?php endif; ?>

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

                <h3>Notifications</h3>

                <div class="section-actions">

                    <span class="result-count">
                        Showing <?= count($notifications) ?> of maximum 200
                    </span>

                    <form method="POST" action="notifications.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($_SESSION["csrf_token"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="mark_all_read"
                        >

                        <button
                            type="submit"
                            class="mark-all-btn"
                            <?= $unread_count === 0 ? "disabled" : "" ?>
                            onclick="return confirm('Mark all admin notifications as read?');"
                        >
                            Mark All as Read
                        </button>

                    </form>

                </div>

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

        <div class="footer">
            Aapatma Saath | Administration Panel
        </div>

    </main>

</div>

</body>
</html>