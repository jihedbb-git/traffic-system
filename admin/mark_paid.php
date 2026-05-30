<?php
// admin/mark_paid.php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

$violation_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$violation_id || $violation_id <= 0) {
    http_response_code(400);
    header("Location: violations.php?error=معرف المخالفة غير صالح");
    exit;
}

try {
    // التحقق من وجود المخالفة وأنها في حالة قابلة للتسديد
    $check_query = "SELECT id, status FROM violations WHERE id = :id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":id", $violation_id, PDO::PARAM_INT);
    $check_stmt->execute();
    $violation = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$violation) {
        http_response_code(404);
        header("Location: violations.php?error=المخالفة غير موجودة");
        exit;
    }

    if ($violation['status'] === 'paid') {
        header("Location: violation_details.php?id=$violation_id&error=المخالفة مسددة مسبقاً");
        exit;
    }

    // Update violation status to paid
    $query = "UPDATE violations SET status = 'paid', updated_at = NOW() WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $violation_id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        header("Location: violation_details.php?id=$violation_id&success=تم تسديد المخالفة بنجاح");
    } else {
        http_response_code(500);
        header("Location: violation_details.php?id=$violation_id&error=حدث خطأ أثناء التسديد");
    }
} catch (PDOException $e) {
    http_response_code(500);
    header("Location: violation_details.php?id=$violation_id&error=خطأ في النظام");
}
exit;
?>