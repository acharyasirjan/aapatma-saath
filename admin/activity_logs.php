<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// Search and filters
$search = trim($_GET["search"] ?? "");
$actor_type = $_GET["actor_type"] ?? "";
$entity_type = $_GET["entity_type"] ?? "";
$sort = $_GET["sort"] ?? "newest";

// Validate filters
if (!in_array($actor_type, ["", "user", "admin", "system"], true)) {
    $actor_type = "";
}

if (!in_array($sort, ["newest", "oldest"], true)) {
    $sort = "newest";
}

if (strlen($entity_type) > 50) {
    $entity_type = "";
}

// Build query
$sql = "
    SELECT id, actor_type, actor_id, action,
           entity_type, entity_id, details,
           ip_address, created_at
    FROM activity_logs
    WHERE 1=1
";

$params = [];

if ($search !== "") {
    $sql .= "
        AND (
            action LIKE ?
            OR details LIKE ?
            OR CAST(actor_id AS CHAR) LIKE ?
            OR CAST(entity_id AS CHAR) LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($actor_type !== "") {
    $sql .= " AND actor_type = ?";
    $params[] = $actor_type;
}

if ($entity_type !== "") {
    $sql .= " AND entity_type = ?";
    $params[] = $entity_type;
}

// Sorting
$order = $sort === "oldest" ? "ASC" : "DESC";

$sql .= " ORDER BY created_at $order, id $order LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$activities = $stmt->fetchAll();

// Overall statistics
$total_activities = (int)$pdo->query("
    SELECT COUNT(*) FROM activity_logs
")->fetchColumn();

$total_user_activities = (int)$pdo->query("
    SELECT COUNT(*) FROM activity_logs
    WHERE actor_type = 'user'
")->fetchColumn();

$total_admin_activities = (int)$pdo->query("
    SELECT COUNT(*) FROM activity_logs
    WHERE actor_type = 'admin'
")->fetchColumn();

$total_system_activities = (int)$pdo->query("
    SELECT COUNT(*) FROM activity_logs
    WHERE actor_type = 'system'
")->fetchColumn();

// Count report-related activities
$total_report_activities = (int)$pdo->query("
    SELECT COUNT(*)
    FROM activity_logs
    WHERE entity_type IN ('report', 'emergency_report')
")->fetchColumn();

// Available entity types
$entity_types = $pdo->query("
    SELECT DISTINCT entity_type
    FROM activity_logs
    WHERE entity_type IS NOT NULL
    AND entity_type != ''
    ORDER BY entity_type
")->fetchAll(PDO::FETCH_COLUMN);

// Helper functions
function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function actorClass($type) {
    if ($type === "admin") {
        return "admin-badge";
    }

    if ($type === "system") {
        return "system-badge";
    }

    return "user-badge";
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

<title>Aapatma Saath | Activity Logs</title>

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
    margin-bottom: 28px;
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

/* Statistics */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    border-left: 4px solid #1769aa;
}

.stat-card p {
    color: #64748b;
    font-size: 12px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 25px;
}

.user-card {
    border-color: #1769aa;
}

.admin-card {
    border-color: #7c3aed;
}

.system-card {
    border-color: #d97706;
}

.report-card {
    border-color: #16a34a;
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
    grid-template-columns: 2fr 1fr 1fr 1fr auto auto;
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

.search-btn, .reset-btn {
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
    background: #12558b;
}

.reset-btn {
    background: #e9edf3;
    color: #344054;
}

/* Table */

.table-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 10px;
}

.table-header h3 {
    font-size: 19px;
}

.result-count {
    color: #64748b;
    font-size: 13px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1200px;
    border-collapse: collapse;
}

th {
    text-align: left;
    padding: 14px 12px;
    background: #f5f7fb;
    color: #475569;
    font-size: 12px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
    vertical-align: top;
}

tr:hover td {
    background: #fafbfe;
}

/* Badges */

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.user-badge {
    background: #e0efff;
    color: #1769aa;
}

.admin-badge {
    background: #f1e8ff;
    color: #7136a5;
}

.system-badge {
    background: #dcfce7;
    color: #16803c;
}

.action-text {
    font-weight: bold;
    color: #334155;
}

.details {
    max-width: 250px;
    overflow-wrap: anywhere;
    color: #64748b;
}

.ip-address {
    white-space: nowrap;
    color: #475569;
}

.date {
    white-space: nowrap;
    color: #475569;
}

/* Empty State */

.empty-state {
    text-align: center;
    padding: 45px 15px;
    color: #64748b;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #344054;
}

/* Footer */

.footer {
    margin-top: 25px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

/* Responsive */

@media (max-width: 1250px) {
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .filter-form {
        grid-template-columns: repeat(2, 1fr);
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

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .table-card, .filter-box {
        padding: 16px;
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

        <a href="reports.php">Manage Reports</a>

        <a href="users.php">Registered Users</a>

        <a href="login_history.php">Login History</a>

        <a href="activity_logs.php" class="active">Activity Logs</a>

        <a href="admin_logout.php">Logout</a>

    </aside>

    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>Activity Logs</h1>

            <div class="admin-name">
                Administrator:
                <?= escape($_SESSION["admin_name"] ?? "Admin") ?>
            </div>

        </div>

        <section class="page-header">

            <h2>System Activity Monitoring</h2>

            <p>
                Monitor important actions performed by users,
                administrators and system processes throughout
                the Aapatma Saath platform.
            </p>

        </section>

        <!-- Statistics -->

        <section class="stats-grid">

            <div class="stat-card">

                <p>Total Activity Records</p>

                <h2><?= number_format($total_activities) ?></h2>

            </div>

            <div class="stat-card user-card">

                <p>User Activities</p>

                <h2><?= number_format($total_user_activities) ?></h2>

            </div>

            <div class="stat-card admin-card">

                <p>Admin Activities</p>

                <h2><?= number_format($total_admin_activities) ?></h2>

            </div>

            <div class="stat-card system-card">

                <p>System Activities</p>

                <h2><?= number_format($total_system_activities) ?></h2>

            </div>

            <div class="stat-card report-card">

                <p>Report Activities</p>

                <h2><?= number_format($total_report_activities) ?></h2>

            </div>

        </section>

        <!-- Search and Filters -->

        <section class="filter-box">

            <h3>Search and Filter Activities</h3>

            <form method="GET" class="filter-form">

                <div class="form-group">

                    <label>Search Activity</label>

                    <input
                        type="text"
                        name="search"
                        placeholder="Search action, details or ID"
                        value="<?= escape($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Actor Type</label>

                    <select name="actor_type">

                        <option value="">All Actors</option>

                        <option value="user" <?= $actor_type === "user" ? "selected" : "" ?>>
                            User
                        </option>

                        <option value="admin" <?= $actor_type === "admin" ? "selected" : "" ?>>
                            Admin
                        </option>

                        <option value="system" <?= $actor_type === "system" ? "selected" : "" ?>>
                            System
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Entity Type</label>

                    <select name="entity_type">

                        <option value="">All Entities</option>

                        <?php foreach ($entity_types as $type): ?>

                            <option
                                value="<?= escape($type) ?>"
                                <?= $entity_type === $type ? "selected" : "" ?>
                            >
                                <?= escape(ucfirst($type)) ?>
                            </option>

                        <?php endforeach; ?>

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

                <a href="activity_logs.php" class="reset-btn">
                    Reset
                </a>

            </form>

        </section>

        <!-- Activity Table -->

        <section class="table-card">

            <div class="table-header">

                <h3>System Activity Records</h3>

                <span class="result-count">
                    Showing <?= count($activities) ?> of maximum 200 matching records
                </span>

            </div>

            <?php if (count($activities) > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Actor Type</th>
                                <th>Actor ID</th>
                                <th>Action</th>
                                <th>Entity Type</th>
                                <th>Entity ID</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th>Date and Time</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($activities as $activity): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$activity["id"] ?>
                                    </td>

                                    <td>

                                        <span class="badge <?= actorClass($activity["actor_type"]) ?>">
                                            <?= escape(ucfirst($activity["actor_type"])) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= escape($activity["actor_id"] ?? "N/A") ?>
                                    </td>

                                    <td class="action-text">
                                        <?= escape($activity["action"]) ?>
                                    </td>

                                    <td>
                                        <?= escape($activity["entity_type"] ?? "N/A") ?>
                                    </td>

                                    <td>
                                        <?= escape($activity["entity_id"] ?? "N/A") ?>
                                    </td>

                                    <td class="details">
                                        <?= escape($activity["details"] ?? "N/A") ?>
                                    </td>

                                    <td class="ip-address">
                                        <?= escape($activity["ip_address"] ?? "N/A") ?>
                                    </td>

                                    <td class="date">
                                        <?= escape(formatDate($activity["created_at"])) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <h3>No Activity Records Found</h3>

                    <p>
                        No activities match your search or selected filters.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

</body>
</html>