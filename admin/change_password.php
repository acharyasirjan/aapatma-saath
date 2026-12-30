<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

// Verify admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$admin_id = (int)$_SESSION["admin_id"];

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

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

                // Fetch current admin password
                $stmt = $pdo->prepare("
                    SELECT password
                    FROM admins
                    WHERE id = ?
                    LIMIT 1
                ");

                $stmt->execute([$admin_id]);

                $admin = $stmt->fetch();

                if (
                    !$admin ||
                    !password_verify($current_password, $admin["password"])
                ) {
                    $error = "Your current password is incorrect.";

                } else {

                    // Hash new password
                    $hashed_password = password_hash(
                        $new_password,
                        PASSWORD_DEFAULT
                    );

                    if ($hashed_password === false) {
                        throw new RuntimeException(
                            "Password hashing failed."
                        );
                    }

                    // Start database transaction
                    $pdo->beginTransaction();

                    // Update admin password
                    $stmt = $pdo->prepare("
                        UPDATE admins
                        SET password = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $hashed_password,
                        $admin_id
                    ]);

                    // Record password change in activity logs
                    $stmt = $pdo->prepare("
                        INSERT INTO activity_logs (
                            actor_type,
                            actor_id,
                            action,
                            entity_type,
                            entity_id,
                            details,
                            ip_address
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        "admin",
                        $admin_id,
                        "Changed administrator password",
                        "admin_account",
                        (string)$admin_id,
                        "Administrator successfully changed their account password.",
                        $_SERVER["REMOTE_ADDR"] ?? null
                    ]);

                    // Commit both operations
                    $pdo->commit();

                    // Regenerate session ID
                    session_regenerate_id(true);

                    // Regenerate CSRF token
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    $success = "Admin password changed successfully.";

                }

            } catch (Throwable $e) {

                // Roll back database changes if necessary
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log(
                    "Admin password update error: " . $e->getMessage()
                );

                $error = "Unable to change your password. Please try again.";

            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Admin Change Password</title>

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

    .btn {
        margin: 5px 0;
    }

}

</style>

</head>

<body>

<div class="container">

    <section class="card">

        <h1>Admin Change Password</h1>

        <p class="description">
            Update your administrator password to protect
            the Aapatma Saath management system.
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

                <label for="current_password">
                    Current Password
                </label>

                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <div class="form-group">

                <label for="new_password">
                    New Password
                </label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>

            <div class="form-group">

                <label for="confirm_password">
                    Confirm New Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>

            <button type="submit" class="btn save-btn">
                Update Password
            </button>

            <a href="dashboard.php" class="btn back-btn">
                Back to Dashboard
            </a>

        </form>

        <p class="note">
            Your administrator password is securely hashed
            before being stored in the MySQL database.
            Successful password changes are recorded in
            the system activity logs.
        </p>

    </section>

</div>

</body>
</html>s