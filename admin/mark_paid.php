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

$violation_id = $_GET['id'] ?? 0;

if ($violation_id) {
    try {
        // Update violation status to paid
        $query = "UPDATE violations SET status = 'paid', updated_at = NOW() WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $violation_id);
        
        if ($stmt->execute()) {
            header("Location: violation_details.php?id=$violation_id&success=تم تسديد المخالفة بنجاح");
        } else {
            header("Location: violation_details.php?id=$violation_id&error=حدث خطأ أثناء التسديد");
        }
    } catch (PDOException $e) {
        header("Location: violation_details.php?id=$violation_id&error=خطأ في النظام");
    }
} else {
    header("Location: violations.php");
}
exit;
?>