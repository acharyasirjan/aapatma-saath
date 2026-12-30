<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

// Admin authentication
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// Search and sorting
$search = trim($_GET["search"] ?? "");
$sort = $_GET["sort"] ?? "newest";

if (!in_array($sort, ["newest", "oldest"], true)) {
    $sort = "newest";
}

// Total registered users
$total_users = (int)$pdo
    ->query("SELECT COUNT(*) FROM users")
    ->fetchColumn();

// Consent statistics
$total_consented = (int)$pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE terms_accepted_at IS NOT NULL
")->fetchColumn();

$total_not_recorded = $total_users - $total_consented;

// Build search query
$sql = "
    SELECT
        id,
        full_name,
        username,
        email,
        emergency_contact_name,
        emergency_contact_relationship,
        emergency_contact_phone,
        created_at,
        terms_accepted_at,
        consent_version
    FROM users
";

$params = [];

if ($search !== "") {

    $sql .= "
        WHERE
            full_name LIKE ?
            OR username LIKE ?
            OR email LIKE ?
            OR emergency_contact_name LIKE ?
            OR emergency_contact_phone LIKE ?
    ";

    $keyword = "%" . $search . "%";

    $params = [
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    ];
}

// Sorting
$order = ($sort === "oldest") ? "ASC" : "DESC";

$sql .= " ORDER BY created_at $order, id $order";

// Execute query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();

// Helper functions
function escape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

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

function formatDateTime($date) {

    if (empty($date)) {
        return "Not recorded";
    }

    try {
        $datetime = new DateTime($date, new DateTimeZone("UTC"));
        $datetime->setTimezone(new DateTimeZone(date_default_timezone_get()));

        return $datetime->format("d M Y, h:i A") . " (Local Time)";

    } catch (Exception $e) {
        return "Not available";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Registered Users</title>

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
    line-height: 1.6;
}

/* Statistics */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stats-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    border-left: 4px solid #1769aa;
}

.stats-card p {
    color: #64748b;
    font-size: 12px;
    margin-bottom: 10px;
}

.stats-card h2 {
    font-size: 27px;
    color: #1769aa;
}

.stats-card.accepted {
    border-left-color: #16a34a;
}

.stats-card.accepted h2 {
    color: #16a34a;
}

.stats-card.pending {
    border-left-color: #d97706;
}

.stats-card.pending h2 {
    color: #d97706;
}

.search-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.search-box h3 {
    margin-bottom: 18px;
}

.search-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto auto;
    gap: 12px;
    align-items: end;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}

.search-form input,
.search-form select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    outline: none;
    background: white;
    font-size: 13px;
}

.search-form input:focus,
.search-form select:focus {
    border-color: #1769aa;
}

.search-btn,
.reset-btn {
    display: inline-block;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    cursor: pointer;
    text-align: center;
    white-space: nowrap;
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
    min-width: 1250px;
    border-collapse: collapse;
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
    vertical-align: middle;
}

tr:hover td {
    background: #fafbfe;
}

.user-id {
    font-weight: bold;
    color: #1769aa;
}

.username {
    font-weight: bold;
}

.contact-info {
    color: #475569;
}

.muted {
    color: #94a3b8;
    font-style: italic;
}

.date {
    white-space: nowrap;
    color: #64748b;
}

/* Consent Badges */

.consent-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.consent-accepted {
    background: #dcfce7;
    color: #166534;
}

.consent-missing {
    background: #fef3c7;
    color: #92400e;
}

.view-btn {
    display: inline-block;
    background: #1769aa;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    white-space: nowrap;
    border: none;
    cursor: pointer;
}

.view-btn:hover {
    background: #12558a;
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

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .search-form {
        grid-template-columns: 1fr 1fr;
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

    .search-form {
        grid-template-columns: 1fr;
    }

    .table-card,
    .search-box {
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

    <aside class="sidebar">

        <div class="logo">Aapatma Saath</div>

        <div class="logo-subtitle">
            Emergency Management System
        </div>

        <a href="dashboard.php">Dashboard</a>

        <a href="reports.php">Manage Reports</a>

        <a href="users.php" class="active">Registered Users</a>

        <a href="login_history.php">Login History</a>

        <a href="activity_logs.php">Activity Logs</a>

        <a href="admin_logout.php">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">

            <h1>Registered Users</h1>

            <div class="admin-name">

                Administrator:
                <?= escape($_SESSION["admin_name"] ?? "Admin") ?>

            </div>

        </div>

        <section class="page-header">

            <h2>User Management</h2>

            <p>
                View registered users, emergency contact information,
                and their recorded Terms and Conditions consent.
            </p>

        </section>

        <!-- Statistics -->

        <section class="stats-grid">

            <div class="stats-card">

                <p>Total Registered Users</p>

                <h2><?= $total_users ?></h2>

            </div>

            <div class="stats-card">

                <p>Matching Search Results</p>

                <h2><?= count($users) ?></h2>

            </div>

            <div class="stats-card accepted">

                <p>Consent Recorded</p>

                <h2><?= $total_consented ?></h2>

            </div>

            <div class="stats-card pending">

                <p>Consent Not Recorded</p>

                <h2><?= $total_not_recorded ?></h2>

            </div>

        </section>

        <!-- Search -->

        <section class="search-box">

            <h3>Search Registered Users</h3>

            <form method="GET" class="search-form">

                <div class="form-group">

                    <label>Search Users</label>

                    <input
                        type="text"
                        name="search"
                        placeholder="Name, username, email or contact phone"
                        value="<?= escape($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Sort Registration</label>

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

                <button type="submit" class="search-btn">
                    Search
                </button>

                <a href="users.php" class="reset-btn">
                    Reset
                </a>

            </form>

        </section>

        <!-- Users Table -->

        <section class="table-card">

            <div class="table-header">

                <h3>Registered User Records</h3>

                <span class="result-count">
                    <?= count($users) ?> user(s) found
                </span>

            </div>

            <?php if (count($users) > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Emergency Contact</th>
                                <th>Relationship</th>
                                <th>Contact Phone</th>
                                <th>Registration Date</th>
                                <th>Consent Status</th>
                                <th>Terms Version</th>
                                <th>Action</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($users as $user): ?>

                                <?php
                                $hasConsent = !empty($user["terms_accepted_at"]);
                                ?>

                                <tr>

                                    <td class="user-id">
                                        #<?= (int)$user["id"] ?>
                                    </td>

                                    <td>
                                        <?= escape($user["full_name"]) ?>
                                    </td>

                                    <td class="username">
                                        <?= escape($user["username"]) ?>
                                    </td>

                                    <td>
                                        <?= escape($user["email"]) ?>
                                    </td>

                                    <td class="contact-info">
                                        <?= escape(
                                            $user["emergency_contact_name"] ?: "Not provided"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= escape(
                                            $user["emergency_contact_relationship"] ?: "Not provided"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= escape(
                                            $user["emergency_contact_phone"] ?: "Not provided"
                                        ) ?>
                                    </td>

                                    <td class="date">
                                        <?= escape(formatDate($user["created_at"])) ?>
                                    </td>

                                    <td>

                                        <?php if ($hasConsent): ?>

                                            <span class="consent-badge consent-accepted">
                                                Accepted
                                            </span>

                                        <?php else: ?>

                                            <span class="consent-badge consent-missing">
                                                Not Recorded
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= escape($user["consent_version"] ?: "N/A") ?>
                                    </td>

                                    <td>

                                        <button
                                            type="button"
                                            class="view-btn"
                                            onclick="showUserDetails(
                                                <?= (int)$user["id"] ?>,
                                                <?= htmlspecialchars(json_encode($user["full_name"]), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($user["username"]), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($user["email"]), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($user["emergency_contact_name"] ?? ""), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($user["emergency_contact_relationship"] ?? ""), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($user["emergency_contact_phone"] ?? ""), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode(formatDate($user["created_at"])), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($hasConsent ? "Accepted" : "Not Recorded"), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode(formatDateTime($user["terms_accepted_at"])), ENT_QUOTES, "UTF-8") ?>,
                                                <?= htmlspecialchars(json_encode($user["consent_version"] ?? "Not recorded"), ENT_QUOTES, "UTF-8") ?>
                                            )"
                                        >
                                            View Details
                                        </button>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <h3>No Users Found</h3>

                    <p>
                        No registered users match your search.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

<!-- User Details Modal -->

<div id="userModal" style="
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.55);
    z-index:1000;
    justify-content:center;
    align-items:center;
    padding:15px;
">

    <div style="
        background:white;
        width:100%;
        max-width:500px;
        padding:25px;
        border-radius:12px;
        max-height:90vh;
        overflow-y:auto;
    ">

        <div style="
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:22px;
        ">

            <h2 style="font-size:20px;">User Details</h2>

            <button
                type="button"
                onclick="closeUserDetails()"
                style="
                    border:none;
                    background:#f1f5f9;
                    padding:8px 12px;
                    border-radius:6px;
                    cursor:pointer;
                "
            >
                Close
            </button>

        </div>

        <div id="userDetailsContent"></div>

    </div>

</div>

<script>

function showUserDetails(
    id,
    name,
    username,
    email,
    contactName,
    relationship,
    contactPhone,
    registrationDate,
    consentStatus,
    consentDate,
    consentVersion
) {

    const modal = document.getElementById("userModal");

    const content = document.getElementById("userDetailsContent");

    const details = [
        ["User ID", "#" + id],
        ["Full Name", name],
        ["Username", username],
        ["Email Address", email],
        ["Emergency Contact", contactName || "Not provided"],
        ["Relationship", relationship || "Not provided"],
        ["Emergency Phone", contactPhone || "Not provided"],
        ["Registration Date", registrationDate],
        ["Terms and Privacy Consent", consentStatus],
        ["Consent Date and Time", consentDate],
        ["Accepted Terms Version", consentVersion]
    ];

    content.innerHTML = "";

    details.forEach(function(item) {

        const row = document.createElement("div");

        row.style.padding = "13px 0";
        row.style.borderBottom = "1px solid #edf0f5";

        const label = document.createElement("strong");

        label.textContent = item[0];

        label.style.display = "block";
        label.style.fontSize = "12px";
        label.style.color = "#64748b";
        label.style.marginBottom = "6px";

        const value = document.createElement("div");

        value.textContent = item[1];

        value.style.fontSize = "14px";
        value.style.color = "#263238";

        row.appendChild(label);
        row.appendChild(value);

        content.appendChild(row);

    });

    modal.style.display = "flex";

}

function closeUserDetails() {

    document.getElementById("userModal").style.display = "none";

}

document.getElementById("userModal").addEventListener("click", function(event) {

    if (event.target === this) {
        closeUserDetails();
    }

});

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape") {
        closeUserDetails();
    }

});

</script>

</body>
</html>