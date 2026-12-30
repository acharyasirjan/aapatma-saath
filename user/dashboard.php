<?php
require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$userName = $_SESSION["user_name"] ?? "User";

// Get report statistics
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Resolved') AS resolved
    FROM emergency_reports
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

// Get recent reports
$stmt = $pdo->prepare("
    SELECT report_id, emergency_type, location, status, created_at
    FROM emergency_reports
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$recentReports = $stmt->fetchAll();

// Get unread notification count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE recipient_type = 'user'
    AND recipient_user_id = ?
    AND is_read = 0
");
$stmt->execute([$userId]);
$unreadNotifications = (int) $stmt->fetchColumn();

function statusClass($status) {
    if ($status === "Resolved") return "resolved";
    if ($status === "In Progress") return "progress";
    return "pending";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath - User Dashboard</title>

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

.sidebar {
    position: fixed;
    width: 250px;
    height: 100vh;
    background: #0f172a;
    padding: 30px 20px;
    color: white;
    overflow-y: auto;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    color: #f87171;
    margin-bottom: 45px;
}

.logo span {
    color: white;
}

.sidebar h4 {
    color: #94a3b8;
    font-size: 12px;
    margin: 25px 10px 15px;
    text-transform: uppercase;
}

.sidebar a {
    display: block;
    color: #cbd5e1;
    text-decoration: none;
    padding: 13px 14px;
    border-radius: 7px;
    margin-bottom: 7px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #dc2626;
    color: white;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
    gap: 15px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 7px;
}

.profile-badge {
    background: white;
    padding: 12px 18px;
    border-radius: 8px;
    font-weight: bold;
}

.welcome {
    background: linear-gradient(120deg, #dc2626, #991b1b);
    color: white;
    padding: 35px;
    border-radius: 12px;
    margin-bottom: 30px;
}

.welcome h1 {
    font-size: 29px;
    margin-bottom: 12px;
}

.welcome p {
    line-height: 1.7;
    color: #fee2e2;
    margin-bottom: 22px;
}

.report-button {
    display: inline-block;
    background: white;
    color: #dc2626;
    padding: 13px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
}

.section-title {
    margin-bottom: 20px;
    font-size: 21px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
}

.stat-card p {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 15px;
}

.stat-card h2 {
    font-size: 30px;
}

.stat-card.total h2 {
    color: #2563eb;
}

.stat-card.pending h2 {
    color: #d97706;
}

.stat-card.progress h2 {
    color: #0284c7;
}

.stat-card.resolved h2 {
    color: #16a34a;
}

.content-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    margin-bottom: 25px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

th {
    color: #64748b;
    background: #f8fafc;
}

.status {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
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

.view-link {
    color: #dc2626;
    text-decoration: none;
    font-weight: bold;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.quick-card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    text-decoration: none;
    color: #1e293b;
    transition: 0.3s;
}

.quick-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
}

.quick-card h3 {
    margin-bottom: 10px;
    font-size: 17px;
}

.quick-card p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
}

.badge {
    display: inline-block;
    background: #dc2626;
    color: white;
    border-radius: 15px;
    padding: 3px 8px;
    font-size: 11px;
    margin-left: 5px;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #64748b;
}

footer {
    text-align: center;
    padding: 25px;
    color: #94a3b8;
    font-size: 13px;
}

@media(max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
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

    .quick-links {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media(max-width: 450px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        Aapatma <span>Saath</span>
    </div>

    <h4>Main Menu</h4>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="report.php">Submit Emergency Report</a>
    <a href="my_reports.php">My Reports</a>
    <a href="nearby_services.php">Nearby Emergency Services</a>

    <a href="notifications.php">
        Notifications
        <?php if ($unreadNotifications > 0): ?>
            <span class="badge"><?= $unreadNotifications ?></span>
        <?php endif; ?>
    </a>

    <h4>Account</h4>

    <a href="profile.php">My Profile</a>
    <a href="../auth/logout.php">Logout</a>

</aside>

<main class="main">

    <div class="topbar">

        <div>
            <h2>User Dashboard</h2>
            <p>Emergency reporting and management overview</p>
        </div>

        <div class="profile-badge">
            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
        </div>

    </div>

    <section class="welcome">

        <h1>
            Welcome, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>!
        </h1>

        <p>
            Your safety matters. Use Aapatma Saath to report
            emergencies and track the progress of your reports.
        </p>

        <a href="report.php" class="report-button">
            + Submit Emergency Report
        </a>

    </section>

    <h2 class="section-title">Your Report Overview</h2>

    <div class="stats">

        <div class="stat-card total">
            <p>Total Reports</p>
            <h2><?= (int)($stats["total"] ?? 0) ?></h2>
        </div>

        <div class="stat-card pending">
            <p>Pending Reports</p>
            <h2><?= (int)($stats["pending"] ?? 0) ?></h2>
        </div>

        <div class="stat-card progress">
            <p>In Progress</p>
            <h2><?= (int)($stats["in_progress"] ?? 0) ?></h2>
        </div>

        <div class="stat-card resolved">
            <p>Resolved Reports</p>
            <h2><?= (int)($stats["resolved"] ?? 0) ?></h2>
        </div>

    </div>

    <div class="content-card">

        <h2 class="section-title">Recent Emergency Reports</h2>

        <?php if (count($recentReports) > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>Report ID</th>
                        <th>Emergency Type</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($recentReports as $report): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($report["report_id"], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($report["emergency_type"], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($report["location"], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <span class="status <?= statusClass($report["status"]) ?>">
                                <?= htmlspecialchars($report["status"], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>

                        <td>
                            <?= htmlspecialchars($report["created_at"], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <a class="view-link" href="my_reports.php">View</a>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                <p>You haven't submitted any emergency reports yet.</p>
                <br>
                <a href="report.php" class="view-link">
                    Submit Your First Report
                </a>
            </div>

        <?php endif; ?>

    </div>

    <h2 class="section-title">Quick Access</h2>

    <div class="quick-links">

        <a href="report.php" class="quick-card">
            <h3>Emergency Reporting</h3>
            <p>Submit a new emergency incident report.</p>
        </a>

        <a href="my_reports.php" class="quick-card">
            <h3>My Reports</h3>
            <p>View and track all your submitted reports.</p>
        </a>

        <a href="nearby_services.php" class="quick-card">
            <h3>Nearby Emergency Services</h3>
            <p>Find nearby hospitals, clinics, police stations, fire stations and ambulance services using your location.</p>
        </a>

        <a href="notifications.php" class="quick-card">
            <h3>Notifications</h3>
            <p>
                You have <?= $unreadNotifications ?>
                unread notifications.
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