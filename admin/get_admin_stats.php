<?php
header('Content-Type: application/json');

include 'config.php';
include 'database.php';
include 'auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$admin_id = $_SESSION['admin_id'];

try {
    $stats_query = "
        SELECT 
            (SELECT COUNT(*) FROM users WHERE admin_id = :admin_id) as total_users,
            (SELECT COUNT(*) FROM officers WHERE admin_id = :admin_id AND status = 'active') as total_officers,
            (SELECT COUNT(*) FROM violations WHERE admin_id = :admin_id) as total_violations,
            (SELECT COUNT(*) FROM violations WHERE admin_id = :admin_id AND status = 'pending') as pending_violations
    ";
    
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->bindParam(":admin_id", $admin_id);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'total_users' => $stats['total_users'],
        'total_officers' => $stats['total_officers'],
        'total_violations' => $stats['total_violations'],
        'pending_violations' => $stats['pending_violations']
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطأ في النظام']);
}
?>