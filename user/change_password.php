<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

// Verify user login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// Handle password update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $error = "Invalid security token. Please refresh the page.";

    } else {

        $current_password = $_POST["current_password"] ?? "";
        $new_password = $_POST["new_password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        if (
            !is_string($current_password) ||
            !is_string($new_password) ||
            !is_string($confirm_password)
        ) {
            $error = "Invalid password information.";

        } elseif (
            $current_password === "" ||
            $new_password === "" ||
            $confirm_password === ""
        ) {
            $error = "Please complete all password fields.";

        } elseif (strlen($new_password) < 8) {
            $error = "New password must contain at least 8 characters.";

        } elseif (strlen($new_password) > 72) {
            $error = "New password must not exceed 72 bytes.";

        } elseif ($new_password !== $confirm_password) {
            $error = "New password and confirmation do not match.";

        } elseif ($current_password === $new_password) {
            $error = "Your new password must be different from your current password.";

        } else {

            try {

                // Fetch current password hash
                $stmt = $pdo->prepare("
                    SELECT password
                    FROM users
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->execute([$user_id]);
                $user = $stmt->fetch();

                if (
                    !$user ||
                    !password_verify($current_password, $user["password"])
                ) {
                    $error = "Your current password is incorrect.";

                } else {

                    // Generate secure password hash
                    $hashed_password = password_hash(
                        $new_password,
                        PASSWORD_DEFAULT
                    );

                    // Update password
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET password = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $hashed_password,
                        $user_id
                    ]);

                    // Regenerate CSRF token
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    $success = "Your password has been changed successfully.";

                }

            } catch (PDOException $e) {

                error_log("Password update error: " . $e->getMessage());

                $error = "Unable to change your password. Please try again.";

            }

        }

    }

}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Change Password</title>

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

.container {
    max-width: 650px;
    margin: 60px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.05);
}

h1 {
    font-size: 25px;
    margin-bottom: 10px;
}

.description {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 9px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #1769aa;
}

.success {
    background: #dcfce7;
    color: #16803c;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

.error {
    background: #fee2e2;
    color: #b42318;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

.btn {
    display: inline-block;
    padding: 13px 20px;
    border: none;
    border-radius: 7px;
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

.back-btn {
    background: #e9edf3;
    color: #344054;
    margin-left: 8px;
}

.note {
    color: #94a3b8;
    font-size: 12px;
    margin-top: 20px;
    line-height: 1.6;
}

@media (max-width: 600px) {

    .container {
        margin: 20px auto;
    }

    .card {
        padding: 22px;
    }

}

</style>

</head>

<body>

<div class="container">

    <section class="card">

        <h1>Change Password</h1>

        <p class="description">
            Update your account password to keep your
            Aapatma Saath account secure.
        </p>

        <?php if ($success): ?>

            <div class="success">
                <?= escape($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="error">
                <?= escape($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION["csrf_token"]) ?>"
            >

            <div class="form-group">

                <label>Current Password</label>

                <input
                    type="password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <div class="form-group">

                <label>New Password</label>

                <input
                    type="password"
                    name="new_password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

            </div>

            <div class="form-group">

                <label>Confirm New Password</label>

                <input
                    type="password"
                    name="confirm_password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

            </div>

            <button type="submit" class="btn save-btn">
                Update Password
            </button>

            <a href="profile.php" class="btn back-btn">
                Back to Profile
            </a>

        </form>

        <p class="note">
            Your new password is stored using secure password hashing.
            Your original password is never stored in plain text.
        </p>

    </section>

</div>

</body>
</html>