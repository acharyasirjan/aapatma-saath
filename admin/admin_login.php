<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/login_protection.php";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate CSRF token
    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $error = "Invalid security token. Please refresh the page and try again.";

    } else {

        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if (
            !is_string($username) ||
            !is_string($password) ||
            $username === "" ||
            $password === ""
        ) {
            $error = "Please enter username and password.";

        } elseif (isLoginLocked($pdo, "admin", $username)) {

            $error = "Too many failed attempts. Please try again after 15 minutes.";

        } else {

            try {

                $stmt = $pdo->prepare(
                    "SELECT * FROM admins WHERE username = ? LIMIT 1"
                );

                $stmt->execute([$username]);
                $admin = $stmt->fetch();

                $status = (
                    $admin &&
                    password_verify($password, $admin["password"])
                ) ? "Success" : "Failed";

                // Store login history
                $log = $pdo->prepare("
                    INSERT INTO login_history
                    (
                        account_type,
                        account_id,
                        username,
                        login_status,
                        ip_address,
                        user_agent
                    )
                    VALUES ('admin', ?, ?, ?, ?, ?)
                ");

                $log->execute([
                    $admin ? $admin["id"] : null,
                    $username,
                    $status,
                    $_SERVER["REMOTE_ADDR"] ?? null,
                    $_SERVER["HTTP_USER_AGENT"] ?? null
                ]);

                if ($status === "Success") {

                    session_regenerate_id(true);

                    $_SESSION["admin_id"] = $admin["id"];
                    $_SESSION["admin_name"] = $admin["full_name"];
                    $_SESSION["admin_username"] = $admin["username"];

                    header("Location: dashboard.php");
                    exit;

                } else {

                    $error = "Invalid admin username or password.";

                }

            } catch (PDOException $e) {

                error_log("Admin login error: " . $e->getMessage());

                $error = "Login failed. Please try again.";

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

<title>Aapatma Saath | Admin Login</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    min-height: 100vh;
    background: #f1f5f9;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 420px;
}

.login-card {
    background: white;
    padding: 35px;
    border-radius: 13px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 8px 25px rgba(0,0,0,0.06);
}

.logo {
    text-align: center;
    font-size: 25px;
    font-weight: bold;
    color: #dc2626;
    margin-bottom: 10px;
}

.logo span {
    color: #1e293b;
}

h2 {
    text-align: center;
    font-size: 22px;
    margin-bottom: 10px;
    color: #1e293b;
}

.description {
    text-align: center;
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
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
    color: #334155;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #dc2626;
    box-shadow: 0 0 0 3px rgba(220,38,38,0.08);
}

/* PASSWORD VISIBILITY */

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #dc2626;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
    padding: 7px;
}

.toggle-password:hover {
    color: #991b1b;
}

/* ERROR MESSAGE */

.error {
    background: #fee2e2;
    color: #b91c1c;
    padding: 13px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
}

/* LOGIN BUTTON */

.login-btn {
    width: 100%;
    padding: 14px;
    background: #dc2626;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.login-btn:hover {
    background: #b91c1c;
}

.security-note {
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 22px;
    line-height: 1.6;
}

</style>

</head>

<body>

<div class="login-container">

    <section class="login-card">

        <div class="logo">
            Aapatma <span>Saath</span>
        </div>

        <h2>Administrator Login</h2>

        <p class="description">
            Access the Aapatma Saath emergency management
            and administration system.
        </p>

        <?php if ($error): ?>

            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- CSRF Security Token -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="form-group">

                <label for="username">
                    Admin Username
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        id="togglePassword"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        Show
                    </button>

                </div>

            </div>

            <button type="submit" class="login-btn">
                Admin Login
            </button>

        </form>

        <p class="security-note">
            Authorized administrators only.
            Your login activity is recorded for security monitoring.
        </p>

    </section>

</div>

<script>

// Show / Hide Password

const passwordInput = document.getElementById("password");
const toggleButton = document.getElementById("togglePassword");

toggleButton.addEventListener("click", function () {

    if (passwordInput.type === "password") {

        passwordInput.type = "text";
        toggleButton.textContent = "Hide";
        toggleButton.setAttribute("aria-label", "Hide password");
        toggleButton.setAttribute("aria-pressed", "true");

    } else {

        passwordInput.type = "password";
        toggleButton.textContent = "Show";
        toggleButton.setAttribute("aria-label", "Show password");
        toggleButton.setAttribute("aria-pressed", "false");

    }

});

</script>

</body>
</html>