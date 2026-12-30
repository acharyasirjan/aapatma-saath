<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

define("TERMS_VERSION", "1.0");

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $error = "Invalid security token. Please refresh the page and try again.";

    } else {

        $full_name = trim($_POST["full_name"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $contact_name = trim($_POST["emergency_contact_name"] ?? "");
        $relationship = trim($_POST["emergency_contact_relationship"] ?? "");
        $contact_phone = trim($_POST["emergency_contact_phone"] ?? "");

        $terms_accepted = isset($_POST["terms_accepted"]) &&
                          $_POST["terms_accepted"] === "1";

        if (
            !is_string($password) ||
            !$full_name ||
            !$username ||
            !$email ||
            !$password
        ) {
            $error = "Please complete all required fields.";

        } elseif (!$terms_accepted) {

            $error = "You must agree to the Terms and Conditions and Privacy Policy.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } elseif (strlen($password) < 6) {

            $error = "Password must contain at least 6 characters.";

        } else {

            try {

                $check = $pdo->prepare(
                    "SELECT id FROM users WHERE username = ? OR email = ?"
                );

                $check->execute([$username, $email]);

                if ($check->fetch()) {

                    $error = "Username or email already exists.";

                } else {

                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $terms_accepted_at = gmdate("Y-m-d H:i:s");
                    $consent_version = TERMS_VERSION;

                    $stmt = $pdo->prepare("
                        INSERT INTO users (
                            full_name,
                            username,
                            email,
                            password,
                            emergency_contact_name,
                            emergency_contact_relationship,
                            emergency_contact_phone,
                            terms_accepted_at,
                            consent_version
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $full_name,
                        $username,
                        $email,
                        $hashed_password,
                        $contact_name,
                        $relationship,
                        $contact_phone,
                        $terms_accepted_at,
                        $consent_version
                    ]);

                    $success = "Registration successful! You can now log in.";

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                }

            } catch (PDOException $e) {

                error_log("Registration error: " . $e->getMessage());

                $error = "Registration failed. Please try again.";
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

<title>Aapatma Saath | Create Account</title>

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
    align-items: flex-start;
    padding: 16px;
    color: #1e293b;
}

/* MAIN CONTAINER */

.register-container {
    width: 100%;
    max-width: 460px;
    margin: auto;
}

/* REGISTRATION CARD */

.register-card {
    background: white;
    padding: 24px 28px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 6px 20px rgba(0,0,0,0.05);
}

/* HEADER */

.logo {
    text-align: center;
    font-size: 23px;
    font-weight: bold;
    color: #dc2626;
    margin-bottom: 7px;
}

.logo span {
    color: #1e293b;
}

h2 {
    text-align: center;
    font-size: 20px;
    margin-bottom: 6px;
}

.description {
    text-align: center;
    color: #64748b;
    font-size: 12px;
    line-height: 1.5;
    margin-bottom: 18px;
}

/* FORM */

.form-group {
    margin-bottom: 11px;
}

label {
    display: block;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 5px;
    color: #334155;
}

input,
select {
    width: 100%;
    height: 39px;
    padding: 8px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13px;
    outline: none;
    background: white;
}

input:focus,
select:focus {
    border-color: #dc2626;
    box-shadow: 0 0 0 2px rgba(220,38,38,0.08);
}

/* PASSWORD */

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 60px;
}

.toggle-password {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #dc2626;
    font-size: 11px;
    font-weight: bold;
    cursor: pointer;
    padding: 6px;
}

/* SECTION TITLE */

.section-title {
    font-size: 13px;
    font-weight: bold;
    color: #dc2626;
    margin: 17px 0 12px;
    padding-bottom: 7px;
    border-bottom: 1px solid #e2e8f0;
}

/* MESSAGES */

.error,
.success {
    padding: 10px;
    border-radius: 6px;
    font-size: 12px;
    margin-bottom: 13px;
    line-height: 1.5;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
}

.success {
    background: #dcfce7;
    color: #166534;
}

/* CONSENT */

.consent-box {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin: 16px 0 12px;
    padding: 11px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}

.consent-box input {
    width: 15px;
    height: 15px;
    margin-top: 2px;
    flex-shrink: 0;
    cursor: pointer;
    accent-color: #dc2626;
}

.consent-box label {
    font-size: 11px;
    font-weight: normal;
    line-height: 1.5;
    margin: 0;
    color: #475569;
}

.consent-box a {
    color: #dc2626;
    font-weight: bold;
    text-decoration: none;
}

.consent-box a:hover {
    text-decoration: underline;
}

/* BUTTON */

.register-btn {
    width: 100%;
    height: 41px;
    background: #dc2626;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.register-btn:hover {
    background: #b91c1c;
}

/* LOGIN */

.login-link {
    text-align: center;
    margin-top: 15px;
    font-size: 12px;
    color: #64748b;
}

.login-link a {
    color: #dc2626;
    font-weight: bold;
    text-decoration: none;
}

.login-link a:hover {
    text-decoration: underline;
}

/* SECURITY NOTE */

.security-note {
    text-align: center;
    color: #94a3b8;
    font-size: 11px;
    margin-top: 12px;
    line-height: 1.5;
}

/* TABLET */

@media (max-width: 768px) {

    body {
        padding: 14px;
    }

    .register-container {
        max-width: 430px;
    }

}

/* MOBILE */

@media (max-width: 480px) {

    body {
        padding: 10px;
    }

    .register-card {
        padding: 20px 17px;
    }

    .logo {
        font-size: 21px;
    }

    h2 {
        font-size: 18px;
    }

    .description {
        font-size: 11px;
    }

    input,
    select {
        height: 40px;
        font-size: 13px;
    }

    .section-title {
        font-size: 12px;
    }

    .consent-box label {
        font-size: 10px;
    }

}

/* VERY SMALL MOBILE */

@media (max-width: 350px) {

    .register-card {
        padding: 17px 12px;
    }

    .logo {
        font-size: 19px;
    }

    h2 {
        font-size: 17px;
    }

}

</style>

</head>

<body>

<div class="register-container">

    <section class="register-card">

        <div class="logo">
            Aapatma <span>Saath</span>
        </div>

        <h2>Create Your Account</h2>

        <p class="description">
            Register to report emergencies and manage
            your emergency reports.
        </p>

        <?php if ($error): ?>

            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>

        <?php endif; ?>

        <?php if ($success): ?>

            <div class="success">
                <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
                <br><br>
                <a href="login.php">Go to Login</a>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="form-group">

                <label for="full_name">Full Name *</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    maxlength="150"
                    autocomplete="name"
                    required
                >

            </div>

            <div class="form-group">

                <label for="username">Username *</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="form-group">

                <label for="email">Email Address *</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    autocomplete="email"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password *</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="6"
                        maxlength="72"
                        autocomplete="new-password"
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

            <h3 class="section-title">
                Emergency Contact Information
            </h3>

            <div class="form-group">

                <label for="emergency_contact_name">
                    Emergency Contact Name
                </label>

                <input
                    type="text"
                    id="emergency_contact_name"
                    name="emergency_contact_name"
                    maxlength="150"
                >

            </div>

            <div class="form-group">

                <label for="emergency_contact_relationship">
                    Relationship
                </label>

                <select
                    id="emergency_contact_relationship"
                    name="emergency_contact_relationship"
                >

                    <option value="">Select Relationship</option>
                    <option value="Father">Father</option>
                    <option value="Mother">Mother</option>
                    <option value="Brother">Brother</option>
                    <option value="Sister">Sister</option>
                    <option value="Spouse">Spouse</option>
                    <option value="Son">Son</option>
                    <option value="Daughter">Daughter</option>
                    <option value="Friend">Friend</option>
                    <option value="Relative">Relative</option>
                    <option value="Other">Other</option>

                </select>

            </div>

            <div class="form-group">

                <label for="emergency_contact_phone">
                    Emergency Contact Phone
                </label>

                <input
                    type="tel"
                    id="emergency_contact_phone"
                    name="emergency_contact_phone"
                    maxlength="20"
                >

            </div>

            <div class="consent-box">

                <input
                    type="checkbox"
                    id="terms_accepted"
                    name="terms_accepted"
                    value="1"
                    required
                >

                <label for="terms_accepted">

                    I have read and agree to the

                    <a href="../terms.php" target="_blank" rel="noopener noreferrer">
                        Terms and Conditions
                    </a>

                    and

                    <a href="../privacy.php" target="_blank" rel="noopener noreferrer">
                        Privacy Policy
                    </a>

                    of Aapatma Saath.

                </label>

            </div>

            <button type="submit" class="register-btn">
                Create Account
            </button>

        </form>

        <div class="login-link">

            Already have an account?
            <a href="login.php">Login here</a>

        </div>

        <p class="security-note">
            Your account information is stored securely
            in the Aapatma Saath database.
        </p>

    </section>

</div>

<script>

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