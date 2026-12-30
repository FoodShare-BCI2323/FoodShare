<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined("BASE_URL")) {
    define("BASE_URL", "/FoodShare");
}

function require_login() {
    if (!isset($_SESSION["user_id"])) {
        header("Location: " . BASE_URL . "/auth/login.php");
        exit();
    }
}

function require_admin() {
    require_login();
    if ($_SESSION["role"] !== "admin") {
        http_response_code(403);
        die("Access denied. This page is for admins only.");
    }
}
?>