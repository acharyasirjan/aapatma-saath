<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// Search and filter values
$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";
$emergency_type = $_GET["emergency_type"] ?? "";
$urgency = $_GET["urgency"] ?? "";
$sort = $_GET["sort"] ?? "newest";

// Allowed filter values
$allowed_statuses = [
    "Pending",
    "In Progress",
    "Resolved"
];

$allowed_types = [
    "Accident",
    "Fire",
    "Snake Bite",
    "Other"
];

$allowed_urgencies = [
    "Critical",
    "High",
    "Medium",
    "Low",
    "Normal"
];

// Validate filters
if (!in_array($status, $allowed_statuses, true)) {
    $status = "";
}

if (!in_array($emergency_type, $allowed_types, true)) {
    $emergency_type = "";
}

if (!in_array($urgency, $allowed_urgencies, true)) {
    $urgency = "";
}

if (!in_array($sort, ["newest", "oldest"], true)) {
    $sort = "newest";
}

// Build query
$sql = "
    SELECT *
    FROM emergency_reports
    WHERE 1=1
";

$params = [];

// Search
if ($search !== "") {

    $sql .= "
        AND (
            report_id LIKE ?
            OR reporter_name LIKE ?
            OR reporter_phone LIKE ?
            OR location LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

// Status filter
if ($status !== "") {
    $sql .= " AND status = ?";
    $params[] = $status;
}

// Emergency type filter
if ($emergency_type !== "") {
    $sql .= " AND emergency_type = ?";
    $params[] = $emergency_type;
}

// Urgency filter
if ($urgency !== "") {
    $sql .= " AND urgency = ?";
    $params[] = $urgency;
}

// Sorting
$order = ($sort === "oldest") ? "ASC" : "DESC";

$sql .= " ORDER BY created_at $order, id $order";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Escape output
function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Status badge
function statusClass($status) {

    if ($status === "Resolved") {
        return "resolved";
    }

    if ($status === "In Progress") {
        return "progress";
    }

    return "pending";
}

// Urgency badge
function urgencyClass($urgency) {

    switch (strtolower(trim((string)$urgency))) {

        case "critical":
            return "critical";

        case "high":
            return "high";

        case "medium":
            return "medium";

        case "normal":
            return "normal";

        case "low":
            return "low";

        default:
            return "normal";
    }
}

// Format date
function formatDate($date) {

    if (empty($date)) {
        return "N/A";
    }

    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return "N/A";
    }

    return date("d M Y", $timestamp);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Manage Reports</title>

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
    padding: 30px;
    min-width: 0;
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
    line-height: 1.6;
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
    margin-bottom: 20px;
    font-size: 18px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
    gap: 15px;
    align-items: end;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    outline: none;
    background: white;
    font-size: 13px;
}

input:focus,
select:focus {
    border-color: #2874c7;
}

/* Buttons */

button,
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
    background: #12558a;
}

.reset-btn {
    background: #e9edf3;
    color: #344054;
}

.reset-btn:hover {
    background: #dce2eb;
}

.filter-actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

/* Table */

.table-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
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
    border-collapse: collapse;
    min-width: 900px;
}

th {
    text-align: left;
    padding: 14px 12px;
    background: #f5f7fb;
    color: #475569;
    font-size: 12px;
    white-space: nowrap;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

tr:hover td {
    background: #fafbfe;
}

.report-id {
    font-weight: bold;
    color: #1769aa;
    white-space: nowrap;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

/* Status Badges */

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

/* Urgency Badges */

.critical {
    background: #7f1d1d;
    color: white;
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

.normal {
    background: #e9edf3;
    color: #475569;
}

/* View Button */

.view-btn {
    display: inline-block;
    background: #1769aa;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    white-space: nowrap;
}

.view-btn:hover {
    background: #12558a;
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

@media (max-width: 1200px) {

    .filter-form {
        grid-template-columns: repeat(3, 1fr);
    }

    .search-group {
        grid-column: span 2;
    }
}

@media (max-width: 850px) {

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
        padding: 20px;
    }

    .filter-form {
        grid-template-columns: repeat(2, 1fr);
    }

    .search-group {
        grid-column: span 2;
    }
}

@media (max-width: 550px) {

    .main {
        padding: 15px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .search-group {
        grid-column: span 1;
    }

    .filter-actions {
        flex-direction: column;
    }

    .table-card,
    .filter-box {
        padding: 16px;
    }

    .table-header {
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
            Emergency Management System
        </div>

        <a href="dashboard.php">Dashboard</a>

        <a href="reports.php" class="active">Manage Reports</a>

        <a href="users.php">Registered Users</a>

        <a href="login_history.php">Login History</a>

        <a href="activity_logs.php">Activity Logs</a>

        <a href="emergency_map.php">Live Emergency Map</a>

        <a href="notifications.php">Notifications</a>

        <a href="admin_logout.php">Logout</a>

    </aside>

    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>Manage Reports</h1>

            <div class="admin-name">
                Administrator:
                <?= escape($_SESSION["admin_name"] ?? "Admin") ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Emergency Report Management</h2>

            <p>
                View, search, filter, sort and manage emergency reports
                submitted through the Aapatma Saath platform.
            </p>

        </section>

        <!-- Search and Filters -->

        <section class="filter-box">

            <h3>Search and Filter Reports</h3>

            <form method="GET">

                <div class="filter-form">

                    <div class="form-group search-group">

                        <label>Search Reports</label>

                        <input
                            type="text"
                            name="search"
                            placeholder="Report ID, reporter, phone or location"
                            value="<?= escape($search) ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label>Report Status</label>

                        <select name="status">

                            <option value="">All Statuses</option>

                            <?php foreach ($allowed_statuses as $item): ?>

                                <option value="<?= escape($item) ?>"
                                    <?= $status === $item ? "selected" : "" ?>>
                                    <?= escape($item) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Emergency Type</label>

                        <select name="emergency_type">

                            <option value="">All Types</option>

                            <?php foreach ($allowed_types as $item): ?>

                                <option value="<?= escape($item) ?>"
                                    <?= $emergency_type === $item ? "selected" : "" ?>>
                                    <?= escape($item) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Urgency Level</label>

                        <select name="urgency">

                            <option value="">All Urgency Levels</option>

                            <?php foreach ($allowed_urgencies as $item): ?>

                                <option value="<?= escape($item) ?>"
                                    <?= $urgency === $item ? "selected" : "" ?>>
                                    <?= escape($item) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Sort Reports</label>

                        <select name="sort">

                            <option value="newest"
                                <?= $sort === "newest" ? "selected" : "" ?>>
                                Newest First
                            </option>

                            <option value="oldest"
                                <?= $sort === "oldest" ? "selected" : "" ?>>
                                Oldest First
                            </option>

                        </select>

                    </div>

                </div>

                <div class="filter-actions">

                    <button type="submit" class="search-btn">
                        Apply Filters
                    </button>

                    <a href="reports.php" class="reset-btn">
                        Clear Filters
                    </a>

                </div>

            </form>

        </section>

        <!-- Reports Table -->

        <section class="table-card">

            <div class="table-header">

                <h3>Emergency Reports</h3>

                <span class="result-count">
                    <?= count($reports) ?> report(s) found
                </span>

            </div>

            <?php if (count($reports) > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>Report ID</th>
                                <th>Reporter</th>
                                <th>Emergency Type</th>
                                <th>Location</th>
                                <th>Urgency</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($reports as $report): ?>

                                <tr>

                                    <td class="report-id">
                                        <?= escape($report["report_id"]) ?>
                                    </td>

                                    <td>
                                        <?= escape($report["reporter_name"]) ?>
                                    </td>

                                    <td>
                                        <?= escape($report["emergency_type"]) ?>
                                    </td>

                                    <td>
                                        <?= escape($report["location"]) ?>
                                    </td>

                                    <td>

                                        <span class="badge <?= urgencyClass($report["urgency"]) ?>">
                                            <?= escape($report["urgency"]) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="badge <?= statusClass($report["status"]) ?>">
                                            <?= escape($report["status"]) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= escape(formatDate($report["created_at"])) ?>
                                    </td>

                                    <td>

                                        <a
                                            href="view_report.php?id=<?= (int)$report["id"] ?>"
                                            class="view-btn"
                                        >
                                            View Details
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <h3>No Reports Found</h3>

                    <p>
                        No emergency reports match your search
                        or selected filters.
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