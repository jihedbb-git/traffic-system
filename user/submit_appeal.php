<?php
// user/submit_appeal.php - معالجة تقديم الاعتراضات
session_start();
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// تحقق من تسجيل الدخول
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isUser()) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'غير مصرح بالدخول']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_cin = $_SESSION['user_cin'];

// معالجة تقديم الاعتراض
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $violation_id = $_POST['violation_id'] ?? 0;
    $appeal_reason = $_POST['reason'] ?? '';
    
    // التحقق من صحة البيانات
    $violation_id = filter_var($violation_id, FILTER_VALIDATE_INT);
    if (!$violation_id || $violation_id <= 0) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'معرف المخالفة غير صالح']);
        exit;
    }
    if (empty($appeal_reason) || strlen(trim($appeal_reason)) < 10) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'سبب الاعتراض مطلوب (10 أحرف على الأقل)']);
        exit;
    }
    
    try {
        // التحقق من وجود المخالفة وأنها للمستخدم الحالي
        $check_query = "SELECT id, status, admin_id FROM violations 
                       WHERE id = :violation_id AND user_cin = :user_cin AND status = 'pending'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindValue(':violation_id', $violation_id, PDO::PARAM_INT);
        $check_stmt->bindValue(':user_cin', $user_cin);
        $check_stmt->execute();
        
        $violation = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$violation) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'المخالفة غير موجودة أو غير قابلة للاعتراض']);
            exit;
        }
        
        // التحقق من عدم وجود اعتراض سابق على نفس المخالفة
        $existing_appeal_query = "SELECT id FROM appeals WHERE violation_id = :violation_id AND user_cin = :user_cin";
        $existing_appeal_stmt = $db->prepare($existing_appeal_query);
        $existing_appeal_stmt->bindValue(':violation_id', $violation_id, PDO::PARAM_INT);
        $existing_appeal_stmt->bindValue(':user_cin', $user_cin);
        $existing_appeal_stmt->execute();
        
        if ($existing_appeal_stmt->rowCount() > 0) {
            http_response_code(409);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'تم تقديم اعتراض على هذه المخالفة مسبقاً']);
            exit;
        }
        
        // بدء transaction
        $db->beginTransaction();
        
        // إضافة الاعتراض إلى قاعدة البيانات
        $insert_query = "INSERT INTO appeals (violation_id, user_cin, appeal_reason, status, admin_id, created_at, updated_at) 
                        VALUES (:violation_id, :user_cin, :appeal_reason, 'pending', :admin_id, NOW(), NOW())";
        
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindValue(':violation_id', $violation_id, PDO::PARAM_INT);
        $insert_stmt->bindValue(':user_cin', $user_cin);
        $insert_stmt->bindValue(':appeal_reason', $appeal_reason);
        $insert_stmt->bindValue(':admin_id', $violation['admin_id'], PDO::PARAM_INT);
        
        if ($insert_stmt->execute()) {
            // تحديث حالة المخالفة إلى "معترض عليها"
            $update_violation_query = "UPDATE violations SET status = 'contested' WHERE id = :violation_id";
            $update_violation_stmt = $db->prepare($update_violation_query);
            $update_violation_stmt->bindValue(':violation_id', $violation_id, PDO::PARAM_INT);
            $update_violation_stmt->execute();
            
            // تأكيد transaction
            $db->commit();
            
            echo json_encode(['success' => true, 'message' => 'تم تقديم الاعتراض بنجاح! سيتم مراجعته من قبل الإدارة.']);
        } else {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء تقديم الاعتراض']);
        }
        
    } catch (PDOException $e) {
        $db->rollBack();
        http_response_code(500);
        header('Content-Type: application/json');
        error_log("Appeal submission error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
    }
} else {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'طريقة غير صالحة']);
}
?>