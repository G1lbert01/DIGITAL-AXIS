<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function check_auth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function has_role($roles) {
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], (array)$roles)) {
        header("Location: dashboard.php?error=unauthorized");
        exit;
    }
}
?>