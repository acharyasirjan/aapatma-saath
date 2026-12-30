<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// Search and filter values
$search = trim($_GET["search"] ?? "");
$account_type = $_GET["account_type"] ?? "";
$login_status = $_GET["login_status"] ?? "";
$sort = $_GET["sort"] ?? "newest";

// Validate filters
if (!in_array($account_type, ["", "user", "admin"], true)) {
    $account_type = "";
}

if (!in_array($login_status, ["", "Success", "Failed"], true)) {
    $login_status = "";
}

if (!in_array($sort, ["newest", "oldest"], true)) {
    $sort = "newest";
}

// Build query
$sql = "
    SELECT id, account_type, account_id, username,
           login_status, ip_address, user_agent, login_time
    FROM login_history
    WHERE 1=1
";

$params = [];

if ($search !== "") {
    $sql .= " AND username LIKE ?";
    $params[] = "%" . $search . "%";
}

if ($account_type !== "") {
    $sql .= " AND account_type = ?";
    $params[] = $account_type;
}

if ($login_status !== "") {
    $sql .= " AND login_status = ?";
    $params[] = $login_status;
}

// Sorting
$order = $sort === "oldest" ? "ASC" : "DESC";

$sql .= " ORDER BY login_time $order, id $order LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$login_records = $stmt->fetchAll();

// Overall statistics
$total_logins = (int)$pdo->query("
    SELECT COUNT(*) FROM login_history
")->fetchColumn();

$successful_logins = (int)$pdo->query("
    SELECT COUNT(*) FROM login_history
    WHERE login_status = 'Success'
")->fetchColumn();

$failed_logins = (int)$pdo->query("
    SELECT COUNT(*) FROM login_history
    WHERE login_status = 'Failed'
")->fetchColumn();

$total_user_logins = (int)$pdo->query("
    SELECT COUNT(*) FROM login_history
    WHERE account_type = 'user'
")->fetchColumn();

$total_admin_logins = (int)$pdo->query("
    SELECT COUNT(*) FROM login_history
    WHERE account_type = 'admin'
")->fetchColumn();

// Helper functions
function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function statusClass($status) {
    return $status === "Success" ? "success" : "failed";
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

<title>Aapatma Saath | Login History</title>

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

.stat-card.success-card {
    border-color: #16a34a;
}

.stat-card.failed-card {
    border-color: #dc2626;
}

.stat-card.user-card {
    border-color: #d97706;
}

.stat-card.admin-card {
    border-color: #7c3aed;
}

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
    background: white;
    outline: none;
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

.reset-btn {
    background: #e9edf3;
    color: #344054;
}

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

.result-count {
    color: #64748b;
    font-size: 13px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1150px;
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
}

tr:hover td {
    background: #fafbfe;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.success {
    background: #dcfce7;
    color: #16803c;
}

.failed {
    background: #fee2e2;
    color: #b42318;
}

.account-user {
    background: #e0efff;
    color: #1769aa;
}

.account-admin {
    background: #f1e8ff;
    color: #7136a5;
}

.ip-address {
    color: #475569;
    white-space: nowrap;
}

.device-info {
    max-width: 230px;
    overflow-wrap: anywhere;
    color: #64748b;
}

.date {
    white-space: nowrap;
    color: #475569;
}

.empty-state {
    text-align: center;
    padding: 45px 15px;
    color: #64748b;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #344054;
}

.footer {
    margin-top: 25px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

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
        grid-template-columns: repeat(2, 1fr);
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .table-card, .filter-box {
        padding: 16px;
    }
}

@media (max-width: 400px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">Aapatma Saath</div>

        <div class="logo-subtitle">
            Emergency Management System
        </div>

        <a href="dashboard.php">Dashboard</a>
        <a href="reports.php">Manage Reports</a>
        <a href="users.php">Registered Users</a>
        <a href="login_history.php" class="active">Login History</a>
        <a href="activity_logs.php">Activity Logs</a>
        <a href="admin_logout.php">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">

            <h1>Login History</h1>

            <div class="admin-name">
                Administrator:
                <?= escape($_SESSION["admin_name"] ?? "Admin") ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Login Activity Monitoring</h2>

            <p>
                Monitor user and administrator login attempts,
                including successful and unsuccessful authentication.
            </p>

        </section>

        <!-- Statistics -->

        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Login Records</p>
                <h2><?= number_format($total_logins) ?></h2>
            </div>

            <div class="stat-card success-card">
                <p>Successful Logins</p>
                <h2><?= number_format($successful_logins) ?></h2>
            </div>

            <div class="stat-card failed-card">
                <p>Failed Logins</p>
                <h2><?= number_format($failed_logins) ?></h2>
            </div>

            <div class="stat-card user-card">
                <p>User Login Attempts</p>
                <h2><?= number_format($total_user_logins) ?></h2>
            </div>

            <div class="stat-card admin-card">
                <p>Admin Login Attempts</p>
                <h2><?= number_format($total_admin_logins) ?></h2>
            </div>

        </section>

        <!-- Search and Filters -->

        <section class="filter-box">

            <h3>Search and Filter Login Records</h3>

            <form method="GET" class="filter-form">

                <div class="form-group">

                    <label>Search Username</label>

                    <input
                        type="text"
                        name="search"
                        placeholder="Enter username"
                        value="<?= escape($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Account Type</label>

                    <select name="account_type">

                        <option value="">All Accounts</option>

                        <option value="user" <?= $account_type === "user" ? "selected" : "" ?>>
                            User
                        </option>

                        <option value="admin" <?= $account_type === "admin" ? "selected" : "" ?>>
                            Admin
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Login Status</label>

                    <select name="login_status">

                        <option value="">All Statuses</option>

                        <option value="Success" <?= $login_status === "Success" ? "selected" : "" ?>>
                            Success
                        </option>

                        <option value="Failed" <?= $login_status === "Failed" ? "selected" : "" ?>>
                            Failed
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

                <a href="login_history.php" class="reset-btn">
                    Reset
                </a>

            </form>

        </section>

        <!-- Login Records -->

        <section class="table-card">

            <div class="table-header">

                <h3>Login Records</h3>

                <span class="result-count">
                    Showing <?= count($login_records) ?> of maximum 200 matching records
                </span>

            </div>

            <?php if (count($login_records) > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Account Type</th>
                                <th>Account ID</th>
                                <th>Username</th>
                                <th>Login Status</th>
                                <th>IP Address</th>
                                <th>Device / Browser</th>
                                <th>Login Time</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($login_records as $record): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$record["id"] ?>
                                    </td>

                                    <td>

                                        <span class="badge <?= $record["account_type"] === "admin" ? "account-admin" : "account-user" ?>">
                                            <?= escape(ucfirst($record["account_type"])) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= escape($record["account_id"] ?? "N/A") ?>
                                    </td>

                                    <td>
                                        <strong><?= escape($record["username"]) ?></strong>
                                    </td>

                                    <td>

                                        <span class="badge <?= statusClass($record["login_status"]) ?>">
                                            <?= escape($record["login_status"]) ?>
                                        </span>

                                    </td>

                                    <td class="ip-address">
                                        <?= escape($record["ip_address"] ?? "N/A") ?>
                                    </td>

                                    <td class="device-info">
                                        <?= escape($record["user_agent"] ?? "N/A") ?>
                                    </td>

                                    <td class="date">
                                        <?= escape(formatDate($record["login_time"])) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <h3>No Login Records Found</h3>

                    <p>
                        No login records match your search or selected filters.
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