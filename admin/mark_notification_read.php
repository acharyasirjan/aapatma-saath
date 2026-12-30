<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

// Verify admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: notifications.php");
    exit;
}

// Verify CSRF token
$csrf_token = $_POST["csrf_token"] ?? "";

if (
    !is_string($csrf_token) ||
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $csrf_token)
) {
    die("Invalid security token. Please refresh the page and try again.");
}

// Validate notification ID
$notification_id = $_POST["notification_id"] ?? "";

if (
    !is_string($notification_id) ||
    !ctype_digit($notification_id) ||
    (int)$notification_id <= 0
) {
    die("Invalid notification ID.");
}

$notification_id = (int)$notification_id;

try {

    // Update only admin notifications
    $stmt = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = ?
        AND recipient_type = 'admin'
    ");

    $stmt->execute([$notification_id]);

    header("Location: notifications.php?marked=1");
    exit;

} catch (PDOException $e) {

    error_log("Admin notification update error: " . $e->getMessage());

    die("Unable to update notification status. Please try again.");

}