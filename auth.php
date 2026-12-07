<?php
session_start();

function is_logged_in() {
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}


