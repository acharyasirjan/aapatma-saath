<?php

require_once __DIR__ . "/../config/session.php";
require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate");

if (!isset($_SESSION["admin_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);

    exit;
}

try {

    $stmt = $pdo->query("
        SELECT
            id,
            report_id,
            emergency_type,
            description,
            location,
            urgency,
            status,
            created_at
        FROM emergency_reports
        ORDER BY created_at DESC
    ");

    $allReports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $mapReports = [];
    $unmappedReports = 0;

    foreach ($allReports as $report) {

        $location = trim($report["location"] ?? "");

        $hasValidCoordinates = false;

        if (
            preg_match(
                '/(?:GPS Coordinates:\s*)?(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i',
                $location,
                $matches
            )
        ) {

            $latitude = (float)$matches[1];
            $longitude = (float)$matches[2];

            if (
                $latitude >= -90 && $latitude <= 90 &&
                $longitude >= -180 && $longitude <= 180
            ) {

                $hasValidCoordinates = true;

                $mapReports[] = [
                    "report_id" => $report["report_id"],
                    "emergency_type" => $report["emergency_type"],
                    "description" => $report["description"],
                    "location" => $location,
                    "urgency" => $report["urgency"],
                    "status" => $report["status"],
                    "created_at" => $report["created_at"],
                    "latitude" => $latitude,
                    "longitude" => $longitude
                ];

            }
        }

        if (!$hasValidCoordinates) {
            $unmappedReports++;
        }
    }

    echo json_encode([
        "success" => true,
        "reports" => $mapReports,
        "total_reports" => count($allReports),
        "total_mapped" => count($mapReports),
        "unmapped_reports" => $unmappedReports,
        "last_updated" => date("Y-m-d H:i:s")
    ], JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {

    error_log("Emergency map API error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve emergency reports."
    ]);

}

?>