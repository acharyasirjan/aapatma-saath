<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/send_email.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: reports.php");
    exit;
}

// CSRF protection
if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    die("Invalid security token. Please go back and try again.");
}

// Validate report ID
if (!isset($_POST["id"]) || !ctype_digit($_POST["id"])) {
    die("Invalid report ID.");
}

$id = (int) $_POST["id"];
$status = $_POST["status"] ?? "";

$allowed_statuses = ["Pending", "In Progress", "Resolved"];

if (!in_array($status, $allowed_statuses, true)) {
    die("Invalid report status.");
}

$email_sent = false;

try {

    $pdo->beginTransaction();

    // Get existing report and user email
    $stmt = $pdo->prepare("
        SELECT
            er.report_id,
            er.user_id,
            er.status,
            er.emergency_type,
            er.location,
            u.full_name,
            u.email
        FROM emergency_reports er
        LEFT JOIN users u ON er.user_id = u.id
        WHERE er.id = ?
        FOR UPDATE
    ");

    $stmt->execute([$id]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$report) {
        throw new Exception("Report not found.");
    }

    $old_status = $report["status"];
    $status_changed = ($old_status !== $status);

    // Continue only if status has changed
    if ($status_changed) {

        // Update emergency report
        $stmt = $pdo->prepare("
            UPDATE emergency_reports
            SET status = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");

        $stmt->execute([$status, $id]);

        // Save status history
        $stmt = $pdo->prepare("
            INSERT INTO report_status_history
            (
                emergency_report_id,
                status,
                changed_by_type,
                changed_by_id,
                note
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $id,
            $status,
            "admin",
            $_SESSION["admin_id"],
            "Status changed from " . $old_status . " to " . $status
        ]);

        // Record admin activity
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs
            (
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
            $_SESSION["admin_id"],
            "Updated emergency report status",
            "emergency_report",
            $report["report_id"],
            "Status changed from " . $old_status . " to " . $status,
            $_SERVER["REMOTE_ADDR"] ?? null
        ]);

        // Create in-app notification
        if ($report["user_id"] !== null) {

            $stmt = $pdo->prepare("
                INSERT INTO notifications
                (
                    recipient_type,
                    recipient_user_id,
                    report_id,
                    title,
                    message
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                "user",
                $report["user_id"],
                $report["report_id"],
                "Emergency Report Status Updated",
                "Your report " . $report["report_id"] .
                " status has changed to " . $status . "."
            ]);
        }
    }

    // Commit database changes first
    $pdo->commit();

    // Send email only when the status actually changes
    if (
        $status_changed &&
        !empty($report["email"]) &&
        filter_var($report["email"], FILTER_VALIDATE_EMAIL)
    ) {

        try {

            $user_name = htmlspecialchars(
                $report["full_name"] ?? "User",
                ENT_QUOTES,
                "UTF-8"
            );

            $report_id = htmlspecialchars(
                $report["report_id"],
                ENT_QUOTES,
                "UTF-8"
            );

            $emergency_type = htmlspecialchars(
                $report["emergency_type"] ?? "Emergency",
                ENT_QUOTES,
                "UTF-8"
            );

            $report_location = htmlspecialchars(
                $report["location"] ?? "Not provided",
                ENT_QUOTES,
                "UTF-8"
            );

            $safe_status = htmlspecialchars(
                $status,
                ENT_QUOTES,
                "UTF-8"
            );

            $email_subject = "Aapatma Saath - Report Status Updated";

            $email_body = "
            <html>
            <body style='font-family:Arial,sans-serif;line-height:1.6;color:#333;'>

                <div style='max-width:600px;margin:auto;padding:20px;border:1px solid #ddd;border-radius:10px;'>

                    <h2 style='color:#c0392b;'>Aapatma Saath</h2>

                    <h3>Emergency Report Status Updated</h3>

                    <p>Hello {$user_name},</p>

                    <p>
                        The status of your emergency report has been updated
                        by the administrator.
                    </p>

                    <table style='width:100%;border-collapse:collapse;'>

                        <tr>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                <strong>Report ID</strong>
                            </td>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                {$report_id}
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                <strong>Emergency Type</strong>
                            </td>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                {$emergency_type}
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                <strong>Previous Status</strong>
                            </td>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                " . htmlspecialchars($old_status, ENT_QUOTES, "UTF-8") . "
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                <strong>New Status</strong>
                            </td>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                <strong style='color:#c0392b;'>
                                    {$safe_status}
                                </strong>
                            </td>
                        </tr>

                        <tr>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                <strong>Location</strong>
                            </td>
                            <td style='padding:10px;border:1px solid #ddd;'>
                                {$report_location}
                            </td>
                        </tr>

                    </table>

                    <p>
                        You can log in to Aapatma Saath to view your report
                        and its latest status.
                    </p>

                    <p style='color:#777;font-size:13px;'>
                        This email is an automated status notification.
                        It does not confirm that emergency services have
                        been dispatched.
                    </p>

                    <hr>

                    <p style='font-size:12px;color:#999;'>
                        Aapatma Saath - Emergency Reporting and Response
                        Management System
                    </p>

                </div>

            </body>
            </html>
            ";

            $email_sent = sendEmail(
                $report["email"],
                $email_subject,
                $email_body
            );

            if (!$email_sent) {
                error_log(
                    "Status update email failed for report: " .
                    $report["report_id"]
                );
            }

        } catch (Throwable $email_error) {

            error_log(
                "Status email error: " . $email_error->getMessage()
            );

            $email_sent = false;
        }
    }

    // Redirect after successful database update
    $redirect = "view_report.php?id=" . $id . "&updated=1";

    if ($status_changed) {
        $redirect .= $email_sent ? "&email=sent" : "&email=failed";
    }

    header("Location: " . $redirect);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    die("Unable to update report status. Please try again.");
}

?>