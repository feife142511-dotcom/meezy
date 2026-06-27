<?php
require_once 'includes/config.php';

// تسجيل الخروج
session_destroy();

// إعادة التوجيه إلى الصفحة الرئيسية
header("Location: " . SITE_URL . "/index.php");
exit();
?>
