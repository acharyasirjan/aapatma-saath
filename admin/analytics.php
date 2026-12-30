<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

try {

    // Overall statistics
    $totalReports = (int)$pdo->query("
        SELECT COUNT(*) FROM emergency_reports
    ")->fetchColumn();

    $totalPending = (int)$pdo->query("
        SELECT COUNT(*) FROM emergency_reports
        WHERE status = 'Pending'
    ")->fetchColumn();

    $totalProgress = (int)$pdo->query("
        SELECT COUNT(*) FROM emergency_reports
        WHERE status = 'In Progress'
    ")->fetchColumn();

    $totalResolved = (int)$pdo->query("
        SELECT COUNT(*) FROM emergency_reports
        WHERE status = 'Resolved'
    ")->fetchColumn();

    // Priority statistics
    $priorityStats = [
        "Critical" => 0,
        "High" => 0,
        "Medium" => 0,
        "Low" => 0,
        "Normal" => 0
    ];

    $stmt = $pdo->query("
        SELECT urgency, COUNT(*) AS total
        FROM emergency_reports
        GROUP BY urgency
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $priority = trim($row["urgency"] ?? "");

        if (isset($priorityStats[$priority])) {
            $priorityStats[$priority] = (int)$row["total"];
        }
    }

    // Emergency type statistics
    $typeStats = [
        "Accident" => 0,
        "Fire" => 0,
        "Snake Bite" => 0,
        "Other" => 0
    ];

    $stmt = $pdo->query("
        SELECT emergency_type, COUNT(*) AS total
        FROM emergency_reports
        GROUP BY emergency_type
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $type = trim($row["emergency_type"] ?? "");

        if (isset($typeStats[$type])) {
            $typeStats[$type] = (int)$row["total"];
        }
    }

    // Daily reports - last 7 days
    $dailyStmt = $pdo->query("
        SELECT DATE(created_at) AS report_date,
               COUNT(*) AS total
        FROM emergency_reports
        WHERE created_at >= CURDATE() - INTERVAL 6 DAY
          AND created_at < CURDATE() + INTERVAL 1 DAY
        GROUP BY DATE(created_at)
        ORDER BY report_date ASC
    ");

    $dailyRows = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

    $dailyMap = [];

    foreach ($dailyRows as $row) {
        $dailyMap[$row["report_date"]] = (int)$row["total"];
    }

    $dailyLabels = [];
    $dailyValues = [];

    for ($i = 6; $i >= 0; $i--) {
        $date = date("Y-m-d", strtotime("-$i days"));

        $dailyLabels[] = date("d M", strtotime($date));
        $dailyValues[] = $dailyMap[$date] ?? 0;
    }

    // Monthly reports - last 6 months including current month
    $monthlyStmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS report_month,
               COUNT(*) AS total
        FROM emergency_reports
        WHERE created_at >= DATE_FORMAT(
            CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01'
        )
          AND created_at < DATE_FORMAT(
            CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01'
        )
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY report_month ASC
    ");

    $monthlyRows = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

    $monthlyMap = [];

    foreach ($monthlyRows as $row) {
        $monthlyMap[$row["report_month"]] = (int)$row["total"];
    }

    $monthlyLabels = [];
    $monthlyValues = [];

    for ($i = 5; $i >= 0; $i--) {
        $month = date("Y-m", strtotime("first day of -$i months"));

        $monthlyLabels[] = date("M Y", strtotime($month . "-01"));
        $monthlyValues[] = $monthlyMap[$month] ?? 0;
    }

    // Most frequently reported emergency type
    $mostCommonType = "N/A";

    if ($totalReports > 0) {
        $mostCommonType = array_search(
            max($typeStats),
            $typeStats
        );

        if ($mostCommonType === false) {
            $mostCommonType = "N/A";
        }
    }

    // Resolution rate
    $resolutionRate = $totalReports > 0
        ? round(($totalResolved / $totalReports) * 100, 1)
        : 0;

} catch (PDOException $e) {

    error_log("Analytics error: " . $e->getMessage());

    die("Unable to load analytics. Please check the database connection.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Analytics</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
    gap: 15px;
    margin-bottom: 25px;
}

.topbar h1 {
    font-size: 26px;
}

.admin-name {
    color: #64748b;
    font-size: 14px;
}

.intro {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.intro h2 {
    margin-bottom: 8px;
}

.intro p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    border-left: 5px solid #1769aa;
}

.stat-card h3 {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 12px;
}

.stat-card .number {
    font-size: 29px;
    font-weight: bold;
}

.stat-card p {
    margin-top: 8px;
    font-size: 12px;
    color: #94a3b8;
}

.blue { border-color: #1769aa; }
.orange { border-color: #f59e0b; }
.green { border-color: #16a34a; }
.red { border-color: #dc2626; }

.section-title {
    margin: 30px 0 18px;
    font-size: 20px;
}

.chart-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.chart-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    min-width: 0;
}

.chart-card h3 {
    font-size: 16px;
    margin-bottom: 20px;
}

.chart-container {
    position: relative;
    height: 280px;
}

.full-width {
    grid-column: 1 / -1;
}

.rate-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-top: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.rate-card h3 {
    margin-bottom: 15px;
}

.progress-track {
    height: 13px;
    background: #e9edf3;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #16a34a;
    border-radius: 20px;
    transition: width 0.5s ease;
}

.rate-text {
    margin-top: 12px;
    font-size: 14px;
    color: #64748b;
}

.footer {
    margin-top: 30px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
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

}

@media (max-width: 600px) {

    .chart-grid {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-card .number {
        font-size: 24px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .main {
        padding: 15px;
    }

    .full-width {
        grid-column: auto;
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

        <a href="emergency_map.php">Live Emergency Map</a>

        <a href="analytics.php" class="active">Analytics</a>

        <a href="users.php">Registered Users</a>

        <a href="login_history.php">Login History</a>

        <a href="activity_logs.php">Activity Logs</a>

        <a href="notifications.php">Notifications</a>

        <a href="admin_logout.php">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">

            <h1>Emergency Analytics</h1>

            <div class="admin-name">
                Administrator:
                <?= e($_SESSION["admin_name"] ?? "Admin") ?>
            </div>

        </div>

        <section class="intro">

            <h2>Emergency Statistics & Analytics</h2>

            <p>
                Monitor emergency reports, analyze priority levels,
                understand emergency categories and review reporting trends.
                Statistics are generated directly from the MySQL database.
            </p>

        </section>

        <!-- Overall Statistics -->

        <h2 class="section-title">Overall Statistics</h2>

        <div class="stats-grid">

            <div class="stat-card blue">

                <h3>Total Reports</h3>

                <div class="number">
                    <?= number_format($totalReports) ?>
                </div>

                <p>All submitted emergency reports</p>

            </div>

            <div class="stat-card orange">

                <h3>Pending Reports</h3>

                <div class="number">
                    <?= number_format($totalPending) ?>
                </div>

                <p>Awaiting administrator action</p>

            </div>

            <div class="stat-card blue">

                <h3>In Progress</h3>

                <div class="number">
                    <?= number_format($totalProgress) ?>
                </div>

                <p>Currently being handled</p>

            </div>

            <div class="stat-card green">

                <h3>Resolved Reports</h3>

                <div class="number">
                    <?= number_format($totalResolved) ?>
                </div>

                <p>Successfully marked resolved</p>

            </div>

        </div>

        <!-- Priority Statistics -->

        <h2 class="section-title">Priority Distribution</h2>

        <div class="chart-grid">

            <div class="chart-card">

                <h3>Emergency Priority Levels</h3>

                <div class="chart-container">
                    <canvas id="priorityChart"></canvas>
                </div>

            </div>

            <div class="chart-card">

                <h3>Report Status Distribution</h3>

                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>

            </div>

        </div>

        <!-- Emergency Categories -->

        <h2 class="section-title">Emergency Categories</h2>

        <div class="chart-grid">

            <div class="chart-card">

                <h3>Reports by Emergency Type</h3>

                <div class="chart-container">
                    <canvas id="typeChart"></canvas>
                </div>

            </div>

            <div class="chart-card">

                <h3>Daily Reports - Last 7 Days</h3>

                <div class="chart-container">
                    <canvas id="dailyChart"></canvas>
                </div>

            </div>

        </div>

        <!-- Monthly Trends -->

        <h2 class="section-title">Reporting Trends</h2>

        <div class="chart-grid">

            <div class="chart-card full-width">

                <h3>Monthly Emergency Reports - Last 6 Months</h3>

                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>

            </div>

        </div>

        <!-- Resolution Rate -->

        <div class="rate-card">

            <h3>Report Resolution Rate</h3>

            <div class="progress-track">

                <div
                    class="progress-fill"
                    style="width: <?= $resolutionRate ?>%;"
                ></div>

            </div>

            <div class="rate-text">

                <?= $resolutionRate ?>% of all emergency reports
                have been marked as resolved.

            </div>

            <div class="rate-text">

                Most frequently reported category:
                <strong><?= e($mostCommonType) ?></strong>

            </div>

        </div>

        <div class="footer">

            Aapatma Saath | Emergency Management System

        </div>

    </main>

</div>

<script>

// Data from PHP and MySQL

const priorityLabels = <?= json_encode(array_keys($priorityStats)) ?>;
const priorityValues = <?= json_encode(array_values($priorityStats)) ?>;

const typeLabels = <?= json_encode(array_keys($typeStats)) ?>;
const typeValues = <?= json_encode(array_values($typeStats)) ?>;

const dailyLabels = <?= json_encode($dailyLabels) ?>;
const dailyValues = <?= json_encode($dailyValues) ?>;

const monthlyLabels = <?= json_encode($monthlyLabels) ?>;
const monthlyValues = <?= json_encode($monthlyValues) ?>;

const statusLabels = [
    "Pending",
    "In Progress",
    "Resolved"
];

const statusValues = [
    <?= $totalPending ?>,
    <?= $totalProgress ?>,
    <?= $totalResolved ?>
];

// Common chart settings

Chart.defaults.font.family = "Arial";
Chart.defaults.plugins.legend.position = "bottom";

// Priority Chart

new Chart(document.getElementById("priorityChart"), {

    type: "doughnut",

    data: {

        labels: priorityLabels,

        datasets: [{

            data: priorityValues,

            backgroundColor: [
                "#7f1d1d",
                "#dc2626",
                "#f59e0b",
                "#16a34a",
                "#94a3b8"
            ],

            borderWidth: 2

        }]

    },

    options: {
        responsive: true,
        maintainAspectRatio: false
    }

});

// Status Chart

new Chart(document.getElementById("statusChart"), {

    type: "pie",

    data: {

        labels: statusLabels,

        datasets: [{

            data: statusValues,

            backgroundColor: [
                "#f59e0b",
                "#1769aa",
                "#16a34a"
            ],

            borderWidth: 2

        }]

    },

    options: {
        responsive: true,
        maintainAspectRatio: false
    }

});

// Emergency Type Chart

new Chart(document.getElementById("typeChart"), {

    type: "bar",

    data: {

        labels: typeLabels,

        datasets: [{

            label: "Number of Reports",

            data: typeValues,

            backgroundColor: [
                "#1769aa",
                "#f59e0b",
                "#8b5cf6",
                "#16a34a"
            ],

            borderRadius: 6

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }

    }

});

// Daily Reports Chart

new Chart(document.getElementById("dailyChart"), {

    type: "line",

    data: {

        labels: dailyLabels,

        datasets: [{

            label: "Daily Reports",

            data: dailyValues,

            borderColor: "#1769aa",

            backgroundColor: "rgba(23,105,170,0.15)",

            fill: true,

            tension: 0.35,

            pointRadius: 4

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }

    }

});

// Monthly Reports Chart

new Chart(document.getElementById("monthlyChart"), {

    type: "bar",

    data: {

        labels: monthlyLabels,

        datasets: [{

            label: "Monthly Reports",

            data: monthlyValues,

            backgroundColor: "#1769aa",

            borderRadius: 6

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }

    }

});

</script>

</body>
</html>