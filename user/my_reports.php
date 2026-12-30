<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Fetch only the logged-in user's reports
$stmt = $pdo->prepare("
    SELECT
        id,
        report_id,
        emergency_type,
        urgency,
        location,
        status,
        created_at
    FROM emergency_reports
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->execute([$_SESSION["user_id"]]);
$reports = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function statusClass($status) {
    if ($status === "Resolved") return "resolved";
    if ($status === "In Progress") return "progress";
    return "pending";
}

function urgencyClass($urgency) {
    if ($urgency === "Critical" || $urgency === "High") {
        return "high";
    }

    if ($urgency === "Normal") {
        return "normal";
    }

    return "low";
}

// Statistics
$totalReports = count($reports);
$pendingReports = 0;
$progressReports = 0;
$resolvedReports = 0;

foreach ($reports as $report) {

    if ($report["status"] === "Pending") {
        $pendingReports++;
    } elseif ($report["status"] === "In Progress") {
        $progressReports++;
    } elseif ($report["status"] === "Resolved") {
        $resolvedReports++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | My Reports</title>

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
    margin-bottom: 8px;
    font-size: 21px;
}

.page-header p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

/* Statistics */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 11px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    border-left: 4px solid #1769aa;
}

.stat-card h3 {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 12px;
}

.stat-card p {
    font-size: 27px;
    font-weight: bold;
}

.stat-card.pending-stat {
    border-left-color: #d99b21;
}

.stat-card.progress-stat {
    border-left-color: #1769aa;
}

.stat-card.resolved-stat {
    border-left-color: #16a34a;
}

/* Reports Section */

.reports-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.reports-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 15px;
}

.reports-header h3 {
    font-size: 18px;
}

.new-report-btn {
    display: inline-block;
    padding: 11px 17px;
    background: #1769aa;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
}

.new-report-btn:hover {
    background: #12558a;
}

/* Filters */

.filters {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}

.search-box,
.filter-select {
    padding: 12px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    outline: none;
    font-size: 13px;
}

.search-box {
    flex: 1;
    min-width: 0;
}

.filter-select {
    min-width: 160px;
    background: white;
}

.search-box:focus,
.filter-select:focus {
    border-color: #1769aa;
}

/* Table */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    text-align: left;
    background: #f5f7fb;
    padding: 15px 12px;
    font-size: 12px;
    color: #64748b;
    text-transform: uppercase;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

tr:hover td {
    background: #fafbfe;
}

/* Badges */

.badge {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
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

/* View Button */

.view-btn {
    display: inline-block;
    padding: 8px 12px;
    background: #e0efff;
    color: #1769aa;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
}

.view-btn:hover {
    background: #c9e2ff;
}

/* Empty State */

.empty-state {
    text-align: center;
    padding: 55px 20px;
}

.empty-state h3 {
    margin-bottom: 12px;
}

.empty-state p {
    color: #64748b;
    margin-bottom: 20px;
    font-size: 14px;
}

.empty-state a {
    display: inline-block;
    background: #1769aa;
    color: white;
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 7px;
}

/* No Results */

.no-results {
    display: none;
    text-align: center;
    padding: 30px;
    color: #64748b;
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

@media (max-width: 1000px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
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

    .reports-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .filters {
        flex-direction: column;
    }

    .filter-select {
        width: 100%;
    }

}

@media (max-width: 450px) {

    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-card p {
        font-size: 22px;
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

        <a href="my_reports.php" class="active">My Reports</a>

        <a href="notifications.php">Notifications</a>

        <a href="profile.php">My Profile</a>

        <a href="../auth/logout.php">Logout</a>

    </aside>


    <!-- Main Content -->

    <main class="main">

        <div class="topbar">

            <h1>My Emergency Reports</h1>

            <div class="user-name">
                Welcome, <?= escape($_SESSION["user_name"] ?? "User") ?>
            </div>

        </div>


        <section class="page-header">

            <h2>Report Tracking</h2>

            <p>
                View all your submitted emergency reports and
                monitor their current processing status.
            </p>

        </section>


        <!-- Statistics -->

        <div class="stats-grid">

            <div class="stat-card">

                <h3>Total Reports</h3>

                <p><?= $totalReports ?></p>

            </div>

            <div class="stat-card pending-stat">

                <h3>Pending</h3>

                <p><?= $pendingReports ?></p>

            </div>

            <div class="stat-card progress-stat">

                <h3>In Progress</h3>

                <p><?= $progressReports ?></p>

            </div>

            <div class="stat-card resolved-stat">

                <h3>Resolved</h3>

                <p><?= $resolvedReports ?></p>

            </div>

        </div>


        <!-- Reports -->

        <section class="reports-card">

            <div class="reports-header">

                <h3>All Submitted Reports</h3>

                <a href="report.php" class="new-report-btn">
                    + Submit New Report
                </a>

            </div>


            <?php if (count($reports) > 0): ?>

                <!-- Search and Filter -->

                <div class="filters">

                    <input
                        type="text"
                        id="searchInput"
                        class="search-box"
                        placeholder="Search report ID, type or location..."
                    >

                    <select id="statusFilter" class="filter-select">

                        <option value="">All Statuses</option>

                        <option value="Pending">Pending</option>

                        <option value="In Progress">In Progress</option>

                        <option value="Resolved">Resolved</option>

                    </select>

                </div>


                <!-- Table -->

                <div class="table-container">

                    <table id="reportsTable">

                        <thead>

                            <tr>

                                <th>Report ID</th>

                                <th>Emergency Type</th>

                                <th>Location</th>

                                <th>Urgency</th>

                                <th>Status</th>

                                <th>Submitted Date</th>

                                <th>Action</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($reports as $report): ?>

                                <tr class="report-row">

                                    <td>
                                        <strong><?= escape($report["report_id"]) ?></strong>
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
                                        <?= escape(date(
                                            "d M Y, h:i A",
                                            strtotime($report["created_at"])
                                        )) ?>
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


                <div class="no-results" id="noResults">
                    No matching reports found.
                </div>


            <?php else: ?>

                <div class="empty-state">

                    <h3>No Emergency Reports Yet</h3>

                    <p>
                        You have not submitted any emergency reports.
                        Submit your first report to start tracking it here.
                    </p>

                    <a href="report.php">
                        Submit Emergency Report
                    </a>

                </div>

            <?php endif; ?>

        </section>


        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>


<script>

// Search and status filtering
const searchInput = document.getElementById("searchInput");
const statusFilter = document.getElementById("statusFilter");
const rows = document.querySelectorAll(".report-row");
const noResults = document.getElementById("noResults");

function filterReports() {

    const searchValue = searchInput.value.toLowerCase().trim();
    const selectedStatus = statusFilter.value.toLowerCase();

    let visibleCount = 0;

    rows.forEach(row => {

        const rowText = row.textContent.toLowerCase();

        const matchesSearch = rowText.includes(searchValue);

        const statusCell = row.children[4].textContent
            .toLowerCase().trim();

        const matchesStatus =
            selectedStatus === "" ||
            statusCell === selectedStatus;

        if (matchesSearch && matchesStatus) {

            row.style.display = "";
            visibleCount++;

        } else {

            row.style.display = "none";

        }

    });

    if (noResults) {
        noResults.style.display =
            visibleCount === 0 ? "block" : "none";
    }

}

if (searchInput && statusFilter) {

    searchInput.addEventListener("input", filterReports);

    statusFilter.addEventListener("change", filterReports);

}

</script>

</body>
</html>