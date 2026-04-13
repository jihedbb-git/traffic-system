<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

// هذا ملف أساسي لتصدير التقارير - يمكن تطويره ليدعم Excel و PDF
header("Location: reports.php");
exit();
?>