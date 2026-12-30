<?php
require_once __DIR__ . "/../config/session.php";

unset(
    $_SESSION["admin_id"],
    $_SESSION["admin_name"],
    $_SESSION["admin_username"]
);

session_regenerate_id(true);

header("Location: admin_login.php");
exit;
?>

