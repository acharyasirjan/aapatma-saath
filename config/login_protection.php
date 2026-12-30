<?php

function isLoginLocked(PDO $pdo, string $accountType, string $username): bool
{
    $stmt = $pdo->prepare("
        SELECT login_status,
               (login_time >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS recent
        FROM login_history
        WHERE account_type = ?
        AND username = ?
        ORDER BY id DESC
        LIMIT 5
    ");

    $stmt->execute([$accountType, $username]);
    $attempts = $stmt->fetchAll();

    if (count($attempts) < 5) {
        return false;
    }

    foreach ($attempts as $attempt) {
        if ($attempt["login_status"] !== "Failed") {
            return false;
        }
    }

    return (bool) $attempts[0]["recent"];
}

?>
