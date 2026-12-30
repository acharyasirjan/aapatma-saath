<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/priority_detector.php";
require_once __DIR__ . "/../config/send_email.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$error = "";
$success = "";
$report_id = "";
$email_sent = false;

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get logged-in user
$stmt = $pdo->prepare("
    SELECT full_name, email
    FROM users
    WHERE id = ?
");

$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// Preserve entered values
$emergency_type = "";
$description = "";
$location = "";
$reporter_phone = "";
$urgency = "Medium";

$suggested_urgency = "Medium";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $emergency_type = trim($_POST["emergency_type"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $reporter_phone = trim($_POST["reporter_phone"] ?? "");
    $urgency = trim($_POST["urgency"] ?? "");
    $csrf_token = $_POST["csrf_token"] ?? "";

    // Detect suggested priority on the server
    $suggested_urgency = detect_emergency_priority(
        $emergency_type,
        $description
    );

    $allowed_types = [
        "Accident",
        "Fire",
        "Snake Bite",
        "Other"
    ];

    $allowed_urgency = [
        "Low",
        "Medium",
        "Normal",
        "High",
        "Critical"
    ];

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {

        $error = "Invalid form submission. Please refresh the page.";

    } elseif (
        !in_array($emergency_type, $allowed_types, true) ||
        !in_array($urgency, $allowed_urgency, true)
    ) {

        $error = "Please select valid emergency details.";

    } elseif (!$description || !$location) {

        $error = "Please complete all required fields.";

    } elseif (
        $reporter_phone !== "" &&
        !preg_match('/^\+?[0-9]{7,15}$/', $reporter_phone)
    ) {

        $error = "Please enter a valid phone number (7–15 digits).";

    } elseif (
        strlen($description) > 10000 ||
        strlen($location) > 1000
    ) {

        $error = "Description or location is too long.";

    } else {

        $photo_path = null;
        $saved_photo = null;

        try {

            // Photo upload validation
            if (
                isset($_FILES["photo"]) &&
                $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException("Photo upload failed.");
                }

                if ($_FILES["photo"]["size"] > 5 * 1024 * 1024) {
                    throw new RuntimeException(
                        "Photo must be smaller than 5 MB."
                    );
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES["photo"]["tmp_name"]);

                $allowed_mimes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed_mimes[$mime])) {
                    throw new RuntimeException(
                        "Only JPG, PNG and WEBP photos are allowed."
                    );
                }

                $upload_dir = __DIR__ . "/../uploads/reports/";

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = bin2hex(random_bytes(16))
                    . "." . $allowed_mimes[$mime];

                $saved_photo = $upload_dir . $filename;

                if (!move_uploaded_file(
                    $_FILES["photo"]["tmp_name"],
                    $saved_photo
                )) {
                    throw new RuntimeException(
                        "Unable to save photo."
                    );
                }

                $photo_path = "uploads/reports/" . $filename;
            }

            // Generate unique report ID
            $report_id = "AS-" . date("YmdHis") .
                strtoupper(bin2hex(random_bytes(2)));

            $pdo->beginTransaction();

            // Store emergency report
            $stmt = $pdo->prepare("
                INSERT INTO emergency_reports (
                    report_id,
                    user_id,
                    reporter_name,
                    reporter_phone,
                    emergency_type,
                    description,
                    location,
                    urgency,
                    photo_path,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");

            $stmt->execute([
                $report_id,
                $_SESSION["user_id"],
                $user["full_name"],
                $reporter_phone !== "" ? $reporter_phone : null,
                $emergency_type,
                $description,
                $location,
                $urgency,
                $photo_path
            ]);

            // Activity log
            $log = $pdo->prepare("
                INSERT INTO activity_logs (
                    actor_type,
                    actor_id,
                    action,
                    entity_type,
                    entity_id,
                    details,
                    ip_address
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $log->execute([
                "user",
                $_SESSION["user_id"],
                "Emergency report submitted",
                "emergency_report",
                $report_id,
                "Emergency type: " . $emergency_type .
                " | Suggested priority: " . $suggested_urgency .
                " | Selected priority: " . $urgency,
                $_SERVER["REMOTE_ADDR"] ?? null
            ]);

            // Commit database transaction
            $pdo->commit();

            // ========================================
            // SEND REPORT SUBMISSION EMAIL
            // ========================================

            $email_subject = "Aapatma Saath - Emergency Report Received";

            $email_body = "
            <html>
            <body style='font-family: Arial, sans-serif; color: #263238;'>

                <h2 style='color: #1769aa;'>Aapatma Saath</h2>

                <h3>Emergency Report Submitted Successfully</h3>

                <p>Hello " .
                htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8") .
                ",</p>

                <p>
                    Your emergency report has been successfully received
                    and stored in our system.
                </p>

                <div style='background: #f1f5f9; padding: 18px; border-radius: 8px;'>

                    <p><strong>Report ID:</strong> " .
                    htmlspecialchars($report_id, ENT_QUOTES, "UTF-8") .
                    "</p>

                    <p><strong>Emergency Type:</strong> " .
                    htmlspecialchars($emergency_type, ENT_QUOTES, "UTF-8") .
                    "</p>

                    <p><strong>Priority:</strong> " .
                    htmlspecialchars($urgency, ENT_QUOTES, "UTF-8") .
                    "</p>

                    <p><strong>Status:</strong> Pending</p>

                    <p><strong>Location:</strong> " .
                    htmlspecialchars($location, ENT_QUOTES, "UTF-8") .
                    "</p>

                </div>

                <p>
                    You can log in to Aapatma Saath to monitor your report status.
                </p>

                <p style='color: #dc2626;'>
                    Important: This email confirms receipt of your report.
                    It does not mean emergency services have been dispatched.
                </p>

                <p>
                    Thank you,<br>
                    <strong>Aapatma Saath Team</strong>
                </p>

            </body>
            </html>
            ";

            $email_sent = sendEmail(
                $user["email"],
                $email_subject,
                $email_body
            );

            if (!$email_sent) {
                error_log(
                    "Email notification failed for report: " . $report_id
                );
            }

            // Generate new CSRF token
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            $success = "Emergency report submitted successfully!";

            // Clear form values
            $emergency_type = "";
            $description = "";
            $location = "";
            $reporter_phone = "";
            $urgency = "Medium";
            $suggested_urgency = "Medium";

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($saved_photo && file_exists($saved_photo)) {
                unlink($saved_photo);
            }

            error_log($e->getMessage());

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : "Unable to submit report. Please try again.";
        }
    }
}

function escape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Aapatma Saath | Submit Emergency Report</title>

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
    margin-bottom: 22px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.page-header h2 {
    margin-bottom: 10px;
    font-size: 21px;
}

.page-header p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

/* Warning */

.warning {
    background: #fff1f0;
    border-left: 4px solid #dc2626;
    padding: 17px;
    border-radius: 7px;
    margin-bottom: 22px;
    color: #991b1b;
    font-size: 13px;
    line-height: 1.6;
}

/* Form */

.form-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
    max-width: 900px;
}

.form-card h3 {
    font-size: 19px;
    margin-bottom: 8px;
}

.form-description {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 22px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 9px;
}

.required {
    color: #dc2626;
}

input,
select,
textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #d8dee8;
    border-radius: 7px;
    background: white;
    outline: none;
    font-size: 14px;
    color: #263238;
}

input:focus,
select:focus,
textarea:focus {
    border-color: #1769aa;
    box-shadow: 0 0 0 2px rgba(23,105,170,0.08);
}

textarea {
    resize: vertical;
    line-height: 1.6;
}

.form-group small {
    display: block;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 7px;
}

/* Priority Detection */

.priority-box {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    border-radius: 8px;
    padding: 15px;
    margin-top: 12px;
}

.priority-heading {
    font-size: 13px;
    font-weight: bold;
    color: #075985;
    margin-bottom: 8px;
}

.priority-result {
    display: inline-block;
    padding: 7px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    background: #e2e8f0;
    color: #334155;
}

.priority-result.Low {
    background: #dcfce7;
    color: #166534;
}

.priority-result.Medium {
    background: #fef3c7;
    color: #92400e;
}

.priority-result.High {
    background: #ffedd5;
    color: #c2410c;
}

.priority-result.Critical {
    background: #fee2e2;
    color: #b91c1c;
}

.priority-note {
    font-size: 12px;
    color: #64748b;
    line-height: 1.5;
    margin-top: 9px;
}

/* Location */

.location-btn {
    display: block;
    width: 100%;
    padding: 13px;
    margin-bottom: 12px;
    background: #e0f2fe;
    color: #075985;
    border: 1px solid #7dd3fc;
    border-radius: 7px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.location-btn:hover {
    background: #bae6fd;
}

.location-btn:disabled {
    opacity: 0.6;
    cursor: wait;
}

.location-message {
    font-size: 13px;
    margin-bottom: 10px;
    line-height: 1.5;
}

.location-message.success {
    color: #15803d;
}

.location-message.error {
    color: #dc2626;
}

/* Columns */

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* Photo */

.photo-box {
    border: 2px dashed #cbd5e1;
    padding: 25px;
    border-radius: 9px;
    text-align: center;
    background: #f8fafc;
}

.photo-box input {
    border: none;
    background: transparent;
    padding: 10px;
}

.photo-preview {
    display: none;
    max-width: 100%;
    max-height: 250px;
    margin: 15px auto 0;
    border-radius: 8px;
}

/* Buttons */

.submit-btn {
    width: 100%;
    padding: 15px;
    background: #1769aa;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.submit-btn:hover {
    background: #12558a;
}

.cancel-btn {
    display: block;
    text-align: center;
    margin-top: 13px;
    padding: 13px;
    background: #edf1f6;
    color: #344054;
    text-decoration: none;
    border-radius: 7px;
    font-size: 14px;
}

/* Messages */

.error-message {
    background: #fee2e2;
    color: #b42318;
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success-message {
    background: #dcfce7;
    color: #166534;
    padding: 20px;
    border-radius: 9px;
    margin-bottom: 22px;
    line-height: 1.7;
}

.report-number {
    font-size: 20px;
    font-weight: bold;
    margin: 10px 0;
}

.success-link {
    display: inline-block;
    margin-top: 10px;
    color: #166534;
    font-weight: bold;
}

/* Email information */

.email-message {
    margin-top: 12px;
    font-size: 13px;
    font-weight: bold;
}

.email-message.sent {
    color: #166534;
}

.email-message.failed {
    color: #92400e;
}

/* Footer */

.footer {
    margin-top: 30px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

/* Responsive */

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

    .form-row {
        grid-template-columns: 1fr;
        gap: 0;
    }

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

        <a href="report.php" class="active">Submit Report</a>

        <a href="my_reports.php">My Reports</a>

        <a href="notifications.php">Notifications</a>

        <a href="profile.php">My Profile</a>

        <a href="../auth/logout.php">Logout</a>

    </aside>

    <main class="main">

        <div class="topbar">

            <h1>Submit Emergency Report</h1>

            <div class="user-name">
                Welcome, <?= escape($user["full_name"]) ?>
            </div>

        </div>

        <section class="page-header">

            <h2>Report an Emergency</h2>

            <p>
                Provide accurate information about the emergency.
                Your report will be stored securely and forwarded
                for administrative review.
            </p>

        </section>

        <div class="warning">

            <strong>Important Emergency Notice</strong><br>

            If someone is in immediate danger, contact the appropriate
            local emergency services directly. Do not rely only on
            this online reporting system for urgent assistance.

        </div>

        <?php if ($error): ?>

            <div class="error-message">
                <?= escape($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($success): ?>

            <div class="success-message">

                <strong><?= escape($success) ?></strong>

                <div>Your Report ID:</div>

                <div class="report-number">
                    <?= escape($report_id) ?>
                </div>

                <div>
                    Current Status: Pending
                </div>

                <?php if ($email_sent): ?>

                    <div class="email-message sent">
                        ✓ Confirmation email sent to your registered email address.
                    </div>

                <?php else: ?>

                    <div class="email-message failed">
                        Your report was saved successfully, but the confirmation email could not be sent.
                    </div>

                <?php endif; ?>

                <a href="my_reports.php" class="success-link">
                    View My Reports
                </a>

            </div>

        <?php endif; ?>

        <section class="form-card">

            <h3>Emergency Information Form</h3>

            <p class="form-description">
                Fields marked with * are required.
            </p>

            <form method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escape($_SESSION["csrf_token"]) ?>"
                >

                <!-- Emergency Type -->

                <div class="form-group">

                    <label>
                        Emergency Type <span class="required">*</span>
                    </label>

                    <select name="emergency_type" id="emergencyType" required>

                        <option value="">Select Emergency Type</option>

                        <?php
                        $types = [
                            "Accident",
                            "Fire",
                            "Snake Bite",
                            "Other"
                        ];
                        ?>

                        <?php foreach ($types as $type): ?>

                            <option
                                value="<?= escape($type) ?>"
                                <?= $emergency_type === $type ? "selected" : "" ?>
                            >
                                <?= escape($type) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Description -->

                <div class="form-group">

                    <label>
                        Incident Description <span class="required">*</span>
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        rows="6"
                        maxlength="10000"
                        placeholder="Describe what happened, who is affected, and any important details..."
                        required
                    ><?= escape($description) ?></textarea>

                    <small>
                        Provide clear and accurate information about the incident.
                    </small>

                </div>

                <!-- Automatic Priority Detection -->

                <div class="form-group">

                    <label>
                        Emergency Priority <span class="required">*</span>
                    </label>

                    <select name="urgency" id="urgency" required>

                        <?php
                        $levels = [
                            "Low",
                            "Medium",
                            "High",
                            "Critical",
                            "Normal"
                        ];
                        ?>

                        <?php foreach ($levels as $level): ?>

                            <option
                                value="<?= escape($level) ?>"
                                <?= $urgency === $level ? "selected" : "" ?>
                            >
                                <?= escape($level) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <div class="priority-box">

                        <div class="priority-heading">
                            🤖 AUTOMATIC PRIORITY SUGGESTION
                        </div>

                        <span
                            id="priorityResult"
                            class="priority-result <?= escape($suggested_urgency) ?>"
                        >
                            <?= escape($suggested_urgency) ?>
                        </span>

                        <p class="priority-note" id="priorityExplanation">
                            The system analyses the emergency type and
                            description to suggest a priority.
                            You can manually change the selected priority.
                        </p>

                    </div>

                    <small>
                        This is an automated suggestion, not a medical
                        assessment. Always verify the actual urgency.
                    </small>

                </div>

                <!-- Location -->

                <div class="form-group">

                    <label>
                        Emergency Location <span class="required">*</span>
                    </label>

                    <button
                        type="button"
                        id="getLocationBtn"
                        class="location-btn"
                    >
                        📍 Use My Current Location
                    </button>

                    <div
                        id="locationMessage"
                        class="location-message"
                        role="status"
                        aria-live="polite"
                    ></div>

                    <textarea
                        name="location"
                        id="location"
                        rows="3"
                        maxlength="1000"
                        placeholder="Enter district, municipality, ward, street or nearby landmark..."
                        required
                    ><?= escape($location) ?></textarea>

                    <small>
                        Detect your GPS coordinates automatically or manually
                        enter your district, municipality, ward, street or landmark.
                    </small>

                </div>

                <!-- Reporter Details -->

                <div class="form-row">

                    <div class="form-group">

                        <label>Reporter Name</label>

                        <input
                            type="text"
                            value="<?= escape($user["full_name"]) ?>"
                            readonly
                        >

                        <small>
                            Automatically retrieved from your account.
                        </small>

                    </div>

                    <div class="form-group">

                        <label>Reporter Phone Number (Optional)</label>

                        <input
                            type="tel"
                            name="reporter_phone"
                            value="<?= escape($reporter_phone) ?>"
                            maxlength="16"
                            placeholder="Enter your contact number"
                        >

                    </div>

                </div>

                <!-- Photo -->

                <div class="form-group">

                    <label>Upload Emergency Photograph (Optional)</label>

                    <div class="photo-box">

                        <p>
                            Select a photograph related to the emergency.
                        </p>

                        <input
                            type="file"
                            name="photo"
                            id="photo"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                        <small>
                            Accepted formats: JPG, PNG, WEBP.
                            Maximum size: 5 MB.
                        </small>

                        <img
                            id="photoPreview"
                            class="photo-preview"
                            alt="Selected emergency photograph preview"
                        >

                    </div>

                </div>

                <button type="submit" class="submit-btn">
                    Submit Emergency Report
                </button>

                <a href="dashboard.php" class="cancel-btn">
                    Back to Dashboard
                </a>

            </form>

        </section>

        <div class="footer">
            Aapatma Saath | Emergency Management System
        </div>

    </main>

</div>

<script>

// ========================================
// AUTOMATIC EMERGENCY PRIORITY DETECTION
// ========================================

const emergencyType = document.getElementById("emergencyType");
const descriptionField = document.getElementById("description");
const urgencyField = document.getElementById("urgency");

const priorityResult = document.getElementById("priorityResult");
const priorityExplanation = document.getElementById("priorityExplanation");

let priorityManuallyChanged = false;

function detectPriority(type, description) {

    type = type.toLowerCase().trim();
    description = description.toLowerCase().trim();

    const criticalKeywords = [
        "unconscious",
        "not breathing",
        "difficulty breathing",
        "severe bleeding",
        "heavy bleeding",
        "major accident",
        "multiple injuries",
        "trapped",
        "building collapse",
        "spreading fire",
        "explosion",
        "cardiac arrest",
        "severe burns",
        "life threatening",
        "critical condition"
    ];

    const highKeywords = [
        "snake bite",
        "snakebite",
        "serious injury",
        "bleeding",
        "burn injury",
        "fire",
        "fracture",
        "chest pain",
        "injured",
        "smoke",
        "poisoning",
        "electric shock",
        "severe pain"
    ];

    if (criticalKeywords.some(keyword =>
        description.includes(keyword)
    )) {
        return "Critical";
    }

    if (highKeywords.some(keyword =>
        description.includes(keyword)
    )) {
        return "High";
    }

    switch (type) {

        case "snake bite":
            return "High";

        case "fire":
            return "High";

        case "accident":
            return "Medium";

        default:
            return "Low";
    }
}

function updatePrioritySuggestion() {

    const type = emergencyType.value;
    const description = descriptionField.value;

    const detectedPriority = detectPriority(type, description);

    priorityResult.textContent = detectedPriority;

    priorityResult.className =
        "priority-result " + detectedPriority;

    priorityExplanation.textContent =
        "Based on the emergency information, the system suggests " +
        detectedPriority +
        " priority.";

    if (!priorityManuallyChanged) {
        urgencyField.value = detectedPriority;
    }
}

emergencyType.addEventListener(
    "change",
    updatePrioritySuggestion
);

descriptionField.addEventListener(
    "input",
    updatePrioritySuggestion
);

urgencyField.addEventListener("change", function () {
    priorityManuallyChanged = true;
});

updatePrioritySuggestion();


// ========================================
// IMAGE PREVIEW
// ========================================

const photoInput = document.getElementById("photo");
const photoPreview = document.getElementById("photoPreview");

photoInput.addEventListener("change", function () {

    const file = this.files[0];

    if (!file) {
        photoPreview.style.display = "none";
        photoPreview.removeAttribute("src");
        return;
    }

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type)) {
        alert("Only JPG, PNG and WEBP photos are allowed.");
        this.value = "";
        photoPreview.style.display = "none";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("Photo must be smaller than 5 MB.");
        this.value = "";
        photoPreview.style.display = "none";
        return;
    }

    const reader = new FileReader();

    reader.onload = function (event) {
        photoPreview.src = event.target.result;
        photoPreview.style.display = "block";
    };

    reader.readAsDataURL(file);
});


// ========================================
// CURRENT GPS LOCATION DETECTION
// ========================================

const getLocationBtn = document.getElementById("getLocationBtn");
const locationField = document.getElementById("location");
const locationMessage = document.getElementById("locationMessage");

getLocationBtn.addEventListener("click", function () {

    if (!navigator.geolocation) {

        locationMessage.textContent =
            "Your browser does not support GPS location detection.";

        locationMessage.className = "location-message error";
        return;
    }

    getLocationBtn.disabled = true;
    getLocationBtn.textContent = "Detecting your location...";

    locationMessage.textContent =
        "Please allow location access when your browser asks.";

    locationMessage.className = "location-message";

    navigator.geolocation.getCurrentPosition(

        function (position) {

            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;

            locationField.value =
                "GPS Coordinates: " +
                latitude.toFixed(6) +
                ", " +
                longitude.toFixed(6);

            locationMessage.textContent =
                "✓ Your current GPS location has been detected successfully.";

            locationMessage.className = "location-message success";

            getLocationBtn.disabled = false;

            getLocationBtn.textContent =
                "📍 Update My Current Location";
        },

        function (error) {

            let message = "Unable to detect your location.";

            if (error.code === error.PERMISSION_DENIED) {
                message =
                    "Location permission denied. Please allow location access in your browser.";
            } else if (error.code === error.POSITION_UNAVAILABLE) {
                message = "Your current location is unavailable.";
            } else if (error.code === error.TIMEOUT) {
                message =
                    "Location request timed out. Please try again.";
            }

            locationMessage.textContent = message;
            locationMessage.className = "location-message error";

            getLocationBtn.disabled = false;
            getLocationBtn.textContent = "📍 Try Again";
        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }
    );
});

</script>

</body>
</html>
