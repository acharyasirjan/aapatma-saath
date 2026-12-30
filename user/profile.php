<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$errors = [];
$success = "";

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        die("Invalid security token. Please refresh the page.");
    }

    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $contact_name = trim($_POST["emergency_contact_name"] ?? "");
    $relationship = trim($_POST["emergency_contact_relationship"] ?? "");
    $contact_phone = trim($_POST["emergency_contact_phone"] ?? "");

    // Validate personal information
    if ($full_name === "" || strlen($full_name) > 150) {
        $errors[] = "Please enter a valid full name (maximum 150 characters).";
    }

    if (
        $username === "" ||
        strlen($username) > 50 ||
        !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)
    ) {
        $errors[] = "Username must contain only letters, numbers, dots, underscores or hyphens (maximum 50 characters).";
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate emergency contact
    if ($contact_name !== "" && strlen($contact_name) > 150) {
        $errors[] = "Emergency contact name is too long.";
    }

    $allowed_relationships = [
        "",
        "Father",
        "Mother",
        "Brother",
        "Sister",
        "Spouse",
        "Son",
        "Daughter",
        "Friend",
        "Relative",
        "Other"
    ];

    if (!in_array($relationship, $allowed_relationships, true)) {
        $errors[] = "Please select a valid emergency contact relationship.";
    }

    if ($contact_phone !== "") {

        if (
            strlen($contact_phone) > 20 ||
            !preg_match('/^\+?[0-9]{7,15}$/', $contact_phone)
        ) {
            $errors[] = "Emergency contact phone must contain 7–15 digits, optionally starting with +.";
        }

    }

    if (
        ($contact_name === "") !==
        ($contact_phone === "")
    ) {
        $errors[] = "Please provide both emergency contact name and phone number, or leave both empty.";
    }

    if (
        ($contact_name === "") !==
        ($relationship === "")
    ) {
        $errors[] = "Please provide the emergency contact relationship along with the contact name.";
    }

    // Check duplicate username and email
    if (empty($errors)) {

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE (username = ? OR email = ?)
            AND id != ?
            LIMIT 1
        ");

        $stmt->execute([
            $username,
            $email,
            $user_id
        ]);

        if ($stmt->fetch()) {
            $errors[] = "Username or email address is already being used by another account.";
        }

    }

    // Save changes
    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?,
                    email = ?,
                    emergency_contact_name = ?,
                    emergency_contact_relationship = ?,
                    emergency_contact_phone = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $full_name,
                $username,
                $email,
                $contact_name ?: null,
                $relationship ?: null,
                $contact_phone ?: null,
                $user_id
            ]);

            // Update session name
            $_SESSION["user_name"] = $full_name;

            header("Location: profile.php?updated=1");
            exit;

        } catch (PDOException $e) {

            error_log("Profile update error: " . $e->getMessage());

            $errors[] = "Unable to update your profile. Please try again.";

        }

    }

}

// Fetch latest user information
$stmt = $pdo->prepare("
    SELECT
        full_name,
        username,
        email,
        emergency_contact_name,
        emergency_contact_relationship,
        emergency_contact_phone,
        created_at
    FROM users
    WHERE id = ?
");

$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    die("User information not found.");
}

$initial = strtoupper(substr($user["full_name"], 0, 1));

if (isset($_GET["updated"])) {
    $success = "Your profile information has been updated successfully.";
}

// Display submitted values again if validation fails
if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($errors)) {

    $user["full_name"] = $full_name;
    $user["username"] = $username;
    $user["email"] = $email;

    $user["emergency_contact_name"] = $contact_name;
    $user["emergency_contact_relationship"] = $relationship;
    $user["emergency_contact_phone"] = $contact_phone;

    $initial = strtoupper(substr($full_name, 0, 1));

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | My Profile</title>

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

/* Messages */

.success-message {
    background: #dcfce7;
    color: #16803c;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.error-message {
    background: #fee2e2;
    color: #b42318;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.8;
}

/* Profile Header */

.profile-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 22px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.avatar {
    width: 75px;
    height: 75px;
    border-radius: 50%;
    background: #1769aa;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 30px;
    font-weight: bold;
    flex-shrink: 0;
}

.profile-info h2 {
    font-size: 22px;
    margin-bottom: 7px;
}

.profile-info p {
    color: #64748b;
    font-size: 14px;
}

/* Form */

.form-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.form-card h3 {
    font-size: 18px;
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid #edf0f5;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #1769aa;
}

.form-group small {
    display: block;
    color: #94a3b8;
    font-size: 11px;
    margin-top: 7px;
}

.section-divider {
    margin: 30px 0 22px;
    border: none;
    border-top: 1px solid #edf0f5;
}

/* Buttons */

.button-group {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 28px;
}

.btn {
    display: inline-block;
    padding: 12px 20px;
    border-radius: 7px;
    border: none;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
}

.save-btn {
    background: #1769aa;
    color: white;
}

.save-btn:hover {
    background: #12548a;
}

.cancel-btn {
    background: #e9edf3;
    color: #344054;
}

.security-btn {
    background: #172b4d;
    color: white;
}

.security-btn:hover {
    background: #294b78;
}

.account-note {
    color: #64748b;
    font-size: 13px;
    line-height: 1.7;
    margin-top: 22px;
}

.footer {
    margin-top: 30px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

/* Responsive */

@media (max-width: 850px) {
    .form-grid {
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

    .profile-card,
    .form-card {
        padding: 20px;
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

        <a href="report.php">Submit Report</a>

        <a href="my_reports.php">My Reports</a>

        <a href="notifications.php">Notifications</a>

        <a href="profile.php" class="active">My Profile</a>

        <a href="../auth/logout.php">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">

            <h1>My Profile</h1>

            <div class="user-name">
                Welcome, <?= escape($user["full_name"]) ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Manage Your Account</h2>

            <p>
                View and update your personal details and emergency contact information.
                Keep your information accurate so the emergency response team
                can contact you when necessary.
            </p>

        </section>

        <?php if ($success !== ""): ?>

            <div class="success-message">
                <?= escape($success) ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($errors)): ?>

            <div class="error-message">

                <strong>Please correct the following:</strong>

                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>

            </div>

        <?php endif; ?>

        <!-- Profile Header -->

        <section class="profile-card">

            <div class="avatar">
                <?= escape($initial) ?>
            </div>

            <div class="profile-info">

                <h2><?= escape($user["full_name"]) ?></h2>

                <p>@<?= escape($user["username"]) ?></p>

            </div>

        </section>

        <!-- Edit Profile Form -->

        <section class="form-card">

            <form method="POST" action="profile.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escape($_SESSION["csrf_token"]) ?>"
                >

                <h3>Personal Information</h3>

                <div class="form-grid">

                    <div class="form-group">

                        <label>Full Name</label>

                        <input
                            type="text"
                            name="full_name"
                            maxlength="150"
                            value="<?= escape($user["full_name"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Username</label>

                        <input
                            type="text"
                            name="username"
                            maxlength="50"
                            value="<?= escape($user["username"]) ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Email Address</label>

                        <input
                            type="email"
                            name="email"
                            maxlength="150"
                            value="<?= escape($user["email"]) ?>"
                            required
                        >

                    </div>

                </div>

                <hr class="section-divider">

                <h3>Emergency Contact Information</h3>

                <div class="form-grid">

                    <div class="form-group">

                        <label>Emergency Contact Name</label>

                        <input
                            type="text"
                            name="emergency_contact_name"
                            maxlength="150"
                            value="<?= escape($user["emergency_contact_name"]) ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label>Relationship</label>

                        <select name="emergency_contact_relationship">

                            <option value="">Select Relationship</option>

                            <?php
                            $relationships = [
                                "Father", "Mother", "Brother", "Sister",
                                "Spouse", "Son", "Daughter",
                                "Friend", "Relative", "Other"
                            ];
                            ?>

                            <?php foreach ($relationships as $relation): ?>

                                <option
                                    value="<?= escape($relation) ?>"
                                    <?= $user["emergency_contact_relationship"] === $relation ? "selected" : "" ?>
                                >
                                    <?= escape($relation) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Emergency Contact Phone</label>

                        <input
                            type="tel"
                            name="emergency_contact_phone"
                            maxlength="20"
                            value="<?= escape($user["emergency_contact_phone"]) ?>"
                            placeholder="e.g. 98XXXXXXXX"
                        >

                        <small>
                            Enter 7–15 digits, optionally starting with +.
                        </small>

                    </div>

                </div>

                <div class="button-group">

                    <button type="submit" class="btn save-btn">
                        Save Changes
                    </button>

                    <a href="profile.php" class="btn cancel-btn">
                        Cancel
                    </a>

                </div>

            </form>

            <p class="account-note">
                Your updated information will be saved in the Aapatma Saath MySQL database.
                Your password is not changed through this form.
            </p>

        </section>

        <!-- Account Security Section -->

        <section class="form-card" style="margin-top: 25px;">

            <h3>Account Security</h3>

            <p class="account-note" style="margin-top: 0;">
                Protect your account by regularly updating your password.
                Your password is securely hashed and stored in the MySQL database.
            </p>

            <div class="button-group">

                <a href="change_password.php" class="btn security-btn">
                    Change Password
                </a>

                <a href="dashboard.php" class="btn cancel-btn">
                    Back to Dashboard
                </a>

            </div>

        </section>

        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

</body>
</html>