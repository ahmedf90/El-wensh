<?php
// صفحة تسجيل الخروج - نسخة آمنة
// المسار: logout.php

session_start();

// تسجيل الخروج
error_log("Logout: User " . ($_SESSION['username'] ?? 'unknown') . " from " . $_SERVER['REMOTE_ADDR']);

// مسح جميع متغيرات الجلسة
$_SESSION = array();

// حذف كوكي الجلسة
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// تدمير الجلسة
session_destroy();

// التوجيه لصفحة الدخول
header("Location: login.php");
exit();
?>