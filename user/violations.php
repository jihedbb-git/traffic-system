<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

// تحقق من تسجيل الدخول
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isUser()) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_cin = $_SESSION['user_cin'];

// جلب بيانات المستخدم مع الصورة
$user_data = getUserData($user_cin);

// معالجة البحث والتصفية
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// بناء استعلام البحث
$query = "SELECT v.*, vt.name as violation_type_name, vt.base_amount, vt.doubling_days 
          FROM violations v 
          JOIN violation_types vt ON v.violation_type_id = vt.id 
          WHERE v.user_cin = :user_cin";

$params = [':user_cin' => $user_cin];

if (!empty($search)) {
    $query .= " AND (v.violation_number LIKE :search OR v.vehicle_plate LIKE :search OR vt.name LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND v.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($date_from)) {
    $query .= " AND v.violation_date >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND v.violation_date <= :date_to";
    $params[':date_to'] = $date_to;
}

$query .= " ORDER BY v.violation_date DESC";

// تنفيذ الاستعلام
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$violations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب تفاصيل مخالفة محددة إذا كان هناك معرف في الرابط
$show_details = false;
$selected_violation = null;

if (isset($_GET['id'])) {
    $show_details = true;
    $violation_id = $_GET['id'];
    
    // جلب تفاصيل المخالفة المحددة
    $details_query = "SELECT v.*, vt.name as violation_type_name, vt.description as type_description, vt.base_amount, vt.doubling_days,
                             u.name as user_name, u.cin, u.num_driving, u.phone, u.profile_photo,
                             o.name as officer_name, o.badge_number
                      FROM violations v 
                      JOIN violation_types vt ON v.violation_type_id = vt.id 
                      JOIN users u ON v.user_cin = u.cin 
                      JOIN officers o ON v.officer_id = o.id
                      WHERE v.id = :id AND v.user_cin = :user_cin";

    $details_stmt = $db->prepare($details_query);
    $details_stmt->bindParam(":id", $violation_id);
    $details_stmt->bindParam(":user_cin", $user_cin);
    $details_stmt->execute();
    $selected_violation = $details_stmt->fetch(PDO::FETCH_ASSOC);

    if ($selected_violation) {
        // حساب الأيام المتبقية
        $today = new DateTime();
        $due_date = new DateTime($selected_violation['due_date']);
        $days_remaining = $due_date->diff($today)->days;
        $is_urgent = $days_remaining < 3 && $selected_violation['status'] == 'pending';
        $is_overdue = $days_remaining < 0 && $selected_violation['status'] == 'pending';

        // حساب نسبة التقدم للوقت المتبقي
        $violation_date = new DateTime($selected_violation['violation_date']);
        $total_days = $due_date->diff($violation_date)->days;
        $days_passed = $today->diff($violation_date)->days;
        $progress_percentage = min(100, max(0, ($days_passed / $total_days) * 100));
    }
}

// إحصائيات
$total_violations = count($violations);
$pending_count = 0;
$paid_count = 0;
$total_amount = 0;
$pending_amount = 0;
$urgent_count = 0;

foreach ($violations as $violation) {
    if ($violation['status'] == 'pending') {
        $pending_count++;
        $pending_amount += $violation['final_amount'];
        
        // التحقق إذا كانت المخالفة مستعجلة (أقل من 3 أيام متبقية)
        if (strtotime($violation['due_date']) < strtotime('+3 days')) {
            $urgent_count++;
        }
    } elseif ($violation['status'] == 'paid') {
        $paid_count++;
    }
    $total_amount += $violation['final_amount'];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مخالفاتي - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* جميع الأنماط السابقة من violations.php */
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: #2c3e50;
            color: white;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar.hidden {
            right: -280px;
        }

        .sidebar-header {
            padding: 25px 20px;
            background: #34495e;
            border-bottom: 1px solid #4a6572;
        }

        .user-info {
            text-align: center;
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.8rem;
            color: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            background-size: cover;
            background-position: center;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: #bdc3c7;
            padding: 12px 25px;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover, .nav-link.active {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.1) 0%, rgba(52, 152, 219, 0.2) 100%);
            color: white;
            border-right: 3px solid #3498db;
            transform: translateX(-5px);
        }

        .nav-link::before {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: #3498db;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .nav-link.active::before {
            opacity: 1;
        }

        .nav-link i {
            margin-left: 10px;
            width: 20px;
            text-align: center;
            transition: transform 0.3s ease;
        }

        .nav-link:hover i {
            transform: scale(1.1);
        }

        .main-content {
            margin-right: 280px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .main-content.expanded {
            margin-right: 0;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                right: -100%;
            }
            .sidebar.open {
                right: 0;
            }
            .main-content {
                margin-right: 0;
            }
        }

        .main-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .menu-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #2c3e50;
            cursor: pointer;
            display: flex !important;
            align-items: center;
            transition: color 0.3s ease;
        }

        .menu-toggle:hover {
            color: #3498db;
        }

        .dashboard-content {
            padding: 30px;
        }

        .welcome-section {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .welcome-content {
            position: relative;
            z-index: 2;
        }

        .welcome-badge {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2980b9);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .stat-card i {
            font-size: 2.2rem;
            margin-bottom: 15px;
            color: #3498db;
            background: linear-gradient(135deg, #3498db, #2980b9);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 5px;
            background: linear-gradient(135deg, #2c3e50, #34495e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .card {
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .card-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            padding: 20px 25px;
            font-weight: 700;
            color: #2c3e50;
            border-radius: 12px 12px 0 0 !important;
        }

        .violation-item {
            padding: 18px 20px;
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.3s ease;
        }

        .violation-item:hover {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.05) 0%, rgba(52, 152, 219, 0.02) 100%);
            transform: translateX(-5px);
        }

        .violation-item:last-child {
            border-bottom: none;
        }

        .badge-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            border: 2px solid transparent;
        }

        .badge-pending { 
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            color: #856404;
            border-color: #ffeaa7;
        }
        .badge-paid { 
            background: linear-gradient(135deg, #d1ecf1, #a8e6cf);
            color: #0c5460;
            border-color: #a8e6cf;
        }
        .badge-contested { 
            background: linear-gradient(135deg, #d4edda, #c8e6c9);
            color: #155724;
            border-color: #c8e6c9;
        }
        .badge-urgent { 
            background: linear-gradient(135deg, #f8d7da, #ffcdd2);
            color: #721c24;
            border-color: #ffcdd2;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .action-btn {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2980b9);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-btn:hover {
            border-color: #3498db;
            transform: translateY(-5px);
            text-decoration: none;
            color: #2c3e50;
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.15);
        }

        .action-btn:hover::before {
            transform: scaleX(1);
        }

        .action-btn i {
            font-size: 2rem;
            background: linear-gradient(135deg, #3498db, #2980b9);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 12px;
            transition: transform 0.3s ease;
        }

        .action-btn:hover i {
            transform: scale(1.1);
        }

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .amount-badge {
            font-size: 1.1em;
            font-weight: bold;
            padding: 8px 15px;
        }

        /* أنماط نافذة تفاصيل المخالفة */
        .violation-details-container {
            position: fixed;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1050;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .violation-details-container.show {
            opacity: 1;
            visibility: visible;
        }

        .violation-details-modal {
            background: white;
            border-radius: 15px;
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        .violation-details-container.show .violation-details-modal {
            transform: translateY(0);
        }

        .violation-header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 25px;
            position: relative;
            overflow: hidden;
        }

        .violation-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        .detail-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .detail-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2c3e50);
        }

        .detail-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f1f1;
            transition: all 0.3s ease;
        }

        .info-item:hover {
            background: rgba(52, 152, 219, 0.05);
            padding-right: 10px;
            border-radius: 8px;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #2c3e50;
        }

        .info-value {
            color: #555;
            text-align: left;
        }

        .amount-highlight {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            margin: 15px 0;
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.3);
            position: relative;
            overflow: hidden;
        }

        .amount-highlight::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.2), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        .amount-text {
            font-size: 2.2em;
            font-weight: 800;
            margin-bottom: 5px;
            position: relative;
            z-index: 2;
        }

        .amount-label {
            font-size: 1em;
            opacity: 0.9;
            position: relative;
            z-index: 2;
        }

        .urgent-alert {
            animation: pulse 2s infinite;
            border: 2px solid #e74c3c;
            background: linear-gradient(135deg, #f8d7da, #ffcdd2);
            color: #721c24;
        }

        .overdue-alert {
            animation: shake 0.5s infinite;
            background: linear-gradient(135deg, #f8d7da, #ffcdd2);
            color: #721c24;
            border: 2px solid #e74c3c;
        }

        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7); }
            70% { transform: scale(1.02); box-shadow: 0 0 0 10px rgba(231, 76, 60, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(231, 76, 60, 0); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .progress-container {
            background: #ecf0f1;
            border-radius: 10px;
            height: 10px;
            margin: 12px 0;
            overflow: hidden;
            position: relative;
        }

        .progress-bar {
            background: linear-gradient(90deg, #3498db, #2c3e50);
            height: 100%;
            border-radius: 10px;
            transition: width 0.8s ease;
            position: relative;
        }

        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 20px;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            animation: progressShine 2s infinite;
        }

        @keyframes progressShine {
            0% { transform: translateX(0); }
            100% { transform: translateX(100px); }
        }

        .progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.8em;
            color: #7f8c8d;
            margin-top: 5px;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 20px;
        }

        .action-btn-modal {
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 2px solid transparent;
        }

        .action-btn-modal:hover {
            transform: translateY(-2px);
            text-decoration: none;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            color: white;
        }

        .btn-primary-custom:hover {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .btn-success-custom {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }

        .btn-success-custom:hover {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
        }

        .btn-warning-custom {
            background: linear-gradient(135deg, #f39c12, #f1c40f);
            color: white;
        }

        .btn-warning-custom:hover {
            background: linear-gradient(135deg, #f1c40f, #f39c12);
            color: white;
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }

        .map-placeholder {
            height: 200px;
            border-radius: 10px;
            background: linear-gradient(135deg, #74b9ff, #0984e3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .map-placeholder::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="rgba(255,255,255,0.1)"/><path d="M20,20 L80,20 L80,80 L20,80 Z" fill="none" stroke="white" stroke-width="2"/><circle cx="50" cy="50" r="10" fill="rgba(255,255,255,0.3)"/></svg>');
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin: 0 auto 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            background-size: cover;
            background-position: center;
        }

        .close-details {
            position: absolute;
            left: 20px;
            top: 20px;
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .close-details:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
            }
            
            .amount-text {
                font-size: 1.8em;
            }
            
            .violation-details-modal {
                max-height: 95vh;
            }
        }
                /* أنماط النافذة المنبثقة للاعتراضات */
        .appeal-modal .modal-content {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .appeal-modal .modal-header {
            border-radius: 15px 15px 0 0;
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .appeal-guidelines {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            border-right: 4px solid #3498db;
        }

        .appeal-guidelines ul {
            margin-bottom: 0;
        }

        .appeal-guidelines li {
            margin-bottom: 5px;
        }

        /* أنماط التنبيهات */
        .custom-alert {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border: none;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- تضمين الشريط الجانبي -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <header class="main-header">
            <div class="d-flex justify-content-between align-items-center">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars me-2"></i>
                    <span>القائمة</span>
                </button>
                <div class="d-flex align-items-center">
                    <span class="me-3 text-muted">
                        <i class="fas fa-clock me-1"></i>
                        <?php echo date('H:i'); ?> - تونس
                    </span>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-content">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="welcome-badge">
                                <i class="fas fa-exclamation-triangle me-2"></i>إدارة المخالفات
                            </div>
                            <h1 class="display-6 fw-bold mb-3">مخالفاتي المرورية</h1>
                            <p class="lead mb-0 opacity-75">عرض وإدارة جميع مخالفاتك المرورية في مكان واحد</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex gap-3 justify-content-end">
                                <a href="pay.php" class="action-btn">
                                    <i class="fas fa-credit-card fa-2x mb-2"></i>
                                    <h6 class="mb-1 fw-bold">دفع مخالفات</h6>
                                    <small class="text-muted">سداد المخالفات المستحقة</small>
                                </a>
                                <button class="action-btn" onclick="window.print()">
                                    <i class="fas fa-print fa-2x mb-2"></i>
                                    <h6 class="mb-1 fw-bold">طباعة</h6>
                                    <small class="text-muted">طباعة كشف المخالفات</small>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-list"></i>
                        <div class="stat-number"><?php echo $total_violations; ?></div>
                        <div class="stat-label">إجمالي المخالفات</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <div class="stat-number"><?php echo $pending_count; ?></div>
                        <div class="stat-label">قيد الانتظار</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-check-circle"></i>
                        <div class="stat-number"><?php echo $paid_count; ?></div>
                        <div class="stat-label">مدفوعة</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave"></i>
                        <div class="stat-number"><?php echo number_format($pending_amount, 2); ?> د.ت</div>
                        <div class="stat-label">المبلغ المستحق</div>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <h5 class="mb-3 fw-bold"><i class="fas fa-filter me-2"></i>تصفية المخالفات</h5>
                <form method="GET" action="violations.php">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" placeholder="بحث برقم المخالفة أو لوحة المركبة..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="">جميع الحالات</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>قيد الانتظار</option>
                                <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>مدفوعة</option>
                                <option value="contested" <?php echo $status_filter == 'contested' ? 'selected' : ''; ?>>معترض عليها</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>" placeholder="من تاريخ">
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>" placeholder="إلى تاريخ">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>تطبيق التصفية
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Violations List -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">قائمة المخالفات</h5>
                            <span class="badge bg-primary"><?php echo count($violations); ?> مخالفة</span>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($violations)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h5 class="text-success fw-bold">لا توجد مخالفات</h5>
                                    <p class="text-muted">لا توجد لديك أي مخالفات مرورية مسجلة.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($violations as $violation): 
                                    $is_urgent = ($violation['status'] == 'pending' && strtotime($violation['due_date']) < strtotime('+3 days'));
                                ?>
                                <div class="violation-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-2">
                                            <strong class="text-primary"><?php echo $violation['violation_number']; ?></strong>
                                            <div class="small text-muted"><?php echo $violation['violation_type_name']; ?></div>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge bg-secondary"><?php echo $violation['vehicle_plate']; ?></span>
                                        </div>
                                        <div class="col-md-2">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo formatArabicDate($violation['violation_date']); ?>
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php 
                                                $due_days = ceil((strtotime($violation['due_date']) - time()) / (60 * 60 * 24));
                                                if ($due_days > 0) {
                                                    echo "متبقي $due_days يوم";
                                                } else {
                                                    echo "منتهي الصلاحية";
                                                }
                                                ?>
                                            </small>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="amount-badge badge <?php echo $is_urgent ? 'bg-danger' : ($violation['final_amount'] > $violation['base_amount'] ? 'bg-warning' : 'bg-danger'); ?>">
                                                <?php echo number_format($violation['final_amount'], 2); ?> د.ت
                                                <?php if ($violation['final_amount'] > $violation['base_amount']): ?>
                                                    <small>(بشمل العقوبة)</small>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge-status badge-<?php echo $violation['status']; ?>">
                                                <?php 
                                                $status_text = [
                                                    'pending' => 'قيد الانتظار',
                                                    'paid' => 'تم الدفع',
                                                    'contested' => 'معترض عليها'
                                                ];
                                                echo $status_text[$violation['status']];
                                                ?>
                                            </span>
                                            <?php if ($is_urgent): ?>
                                                <span class="badge-status badge-urgent mt-1">مستعجل</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="d-flex gap-2">
                                                <?php if ($violation['status'] == 'pending'): ?>
                                                    <a href="pay.php?id=<?php echo $violation['id']; ?>" class="btn btn-success btn-sm">
                                                        <i class="fas fa-credit-card"></i> دفع
                                                    </a>
                                                    <button class="btn btn-warning btn-sm" onclick="contestViolation(<?php echo $violation['id']; ?>)">
    <i class="fas fa-gavel"></i> اعتراض
</button>
                                                <?php endif; ?>
                                                <button class="btn btn-info btn-sm" onclick="showViolationDetails(<?php echo $violation['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


        <!-- نافذة تقديم الاعتراض -->
    <div class="modal fade appeal-modal" id="appealModal" tabindex="-1" aria-labelledby="appealModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title" id="appealModalLabel">
                        <i class="fas fa-gavel me-2"></i>تقديم اعتراض على المخالفة
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>ملاحظة:</strong> الرجاء كتابة سبب الاعتراض بشكل واضح ومفصل. سيتم مراجعة الاعتراض من قبل الإدارة خلال 3-5 أيام عمل.
                    </div>
                    
                    <div class="mb-3">
                        <label for="appealReason" class="form-label fw-bold">سبب الاعتراض:</label>
                        <textarea class="form-control" id="appealReason" rows="6" 
                                  placeholder="الرجاء كتابة سبب الاعتراض بالتفصيل..."></textarea>
                        <div class="form-text">يجب أن يكون سبب الاعتراض واضحاً ومقنعاً (10 أحرف على الأقل)</div>
                    </div>
                    
                    <div class="appeal-guidelines">
                        <h6 class="text-primary mb-2">إرشادات تقديم الاعتراض:</h6>
                        <ul class="small text-muted">
                            <li>اذكر الأسباب الواقعية للاعتراض</li>
                            <li>قدم أي أدلة أو مستندات تدعم موقفك</li>
                            <li>كن محترماً في صياغة الاعتراض</li>
                            <li>تأكد من صحة المعلومات المقدمة</li>
                            <li>يجب أن يكون الاعتراض مبنياً على أسباب قانونية أو واقعية</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>إلغاء
                    </button>
                    <button type="button" class="btn btn-warning" id="submitAppealBtn" onclick="submitAppeal()">
                        <i class="fas fa-paper-plane me-2"></i>تقديم الاعتراض
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- نافذة عرض تفاصيل المخالفة -->
    <div class="violation-details-container" id="violationDetailsContainer">
        <div class="violation-details-modal">
            <?php if ($show_details && $selected_violation): ?>
            <!-- رأس تفاصيل المخالفة -->
            <div class="violation-header">
                <button class="close-details" onclick="hideViolationDetails()">
                    <i class="fas fa-times"></i>
                </button>
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center mb-2">
                            <h2 class="h3 mb-0 me-3 text-white">
                                <i class="fas fa-file-alt"></i>
                                تفاصيل المخالفة
                            </h2>
                            <span class="badge bg-light text-dark fs-6"><?php echo $selected_violation['violation_number']; ?></span>
                        </div>
                        <p class="lead mb-0 opacity-75">عرض كامل التفاصيل والمعلومات المتعلقة بالمخالفة المرورية</p>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <?php if ($is_urgent || $is_overdue): ?>
                <div class="alert <?php echo $is_overdue ? 'overdue-alert' : 'urgent-alert'; ?> mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-lg me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">
                                <?php echo $is_overdue ? 'مخالفة متأخرة!' : 'تنبيه مستعجل!'; ?>
                            </h5>
                            <p class="mb-0">
                                <?php 
                                if ($is_overdue) {
                                    echo "هذه المخالفة متأخرة! تجاوزت الموعد النهائي بـ " . abs($days_remaining) . " يوم.";
                                } else {
                                    echo "هذه المخالفة على وشك الانتهاء! متبقي $days_remaining يوم فقط للدفع.";
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- المعلومات الأساسية -->
                    <div class="col-lg-8">
                        <div class="detail-card">
                            <h3 class="card-title">
                                <i class="fas fa-info-circle"></i>
                                المعلومات الأساسية
                            </h3>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">رقم المخالفة:</span>
                                    <span class="info-value">
                                        <span class="badge bg-primary"><?php echo $selected_violation['violation_number']; ?></span>
                                    </span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">نوع المخالفة:</span>
                                    <span class="info-value"><?php echo $selected_violation['violation_type_name']; ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">لوحة المركبة:</span>
                                    <span class="info-value">
                                        <span class="badge bg-secondary"><?php echo $selected_violation['vehicle_plate']; ?></span>
                                    </span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">نوع المركبة:</span>
                                    <span class="info-value">
                                        <?php
                                        $vehicle_types = [
                                            'car' => 'سيارة',
                                            'motorcycle' => 'دراجة نارية',
                                            'truck' => 'شاحنة',
                                            'bus' => 'حافلة'
                                        ];
                                        echo $vehicle_types[$selected_violation['vehicle_type']] ?? $selected_violation['vehicle_type'];
                                        ?>
                                    </span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">تاريخ المخالفة:</span>
                                    <span class="info-value"><?php echo formatArabicDate($selected_violation['violation_date']); ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">آخر موعد للدفع:</span>
                                    <span class="info-value <?php echo $is_urgent || $is_overdue ? 'text-danger fw-bold' : ''; ?>">
                                        <?php echo formatArabicDate($selected_violation['due_date']); ?>
                                        <small class="d-block text-muted">(متبقي <?php echo $days_remaining; ?> يوم)</small>
                                    </span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">الحالة:</span>
                                    <span class="info-value">
                                        <?php 
                                        $status_badges = [
                                            'pending' => '<span class="status-badge badge-pending">قيد الانتظار</span>',
                                            'paid' => '<span class="status-badge badge-paid">تم الدفع</span>',
                                            'contested' => '<span class="status-badge badge-contested">معترض عليها</span>',
                                            'cancelled' => '<span class="badge bg-secondary">ملغاة</span>'
                                        ];
                                        echo $status_badges[$selected_violation['status']] ?? $selected_violation['status'];
                                        ?>
                                    </span>
                                </div>

                                <div class="info-item">
                                    <span class="info-label">العون المختص:</span>
                                    <span class="info-value">
                                        <?php echo $selected_violation['officer_name']; ?>
                                        <small class="d-block text-muted">(<?php echo $selected_violation['badge_number']; ?>)</small>
                                    </span>
                                </div>
                            </div>

                            <!-- شريط التقدم الزمني -->
                            <div class="mt-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">تاريخ المخالفة</span>
                                    <span class="text-muted">آخر موعد للدفع</span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $progress_percentage; ?>%"></div>
                                </div>
                                <div class="progress-labels">
                                    <span><?php echo date('Y-m-d', strtotime($selected_violation['violation_date'])); ?></span>
                                    <span><?php echo $selected_violation['due_date']; ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- وصف المخالفة -->
                        <div class="detail-card">
                            <h3 class="card-title">
                                <i class="fas fa-clipboard-list"></i>
                                وصف المخالفة
                            </h3>
                            
                            <div class="mb-4">
                                <h6 class="text-primary mb-2">وصف نوع المخالفة:</h6>
                                <p class="mb-0"><?php echo $selected_violation['type_description']; ?></p>
                            </div>
                            
                            <?php if (!empty($selected_violation['description'])): ?>
                            <div>
                                <h6 class="text-primary mb-2">وصف إضافي:</h6>
                                <p class="mb-0"><?php echo $selected_violation['description']; ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- الموقع -->
                        <div class="detail-card">
                            <h3 class="card-title">
                                <i class="fas fa-map-marker-alt"></i>
                                موقع المخالفة
                            </h3>
                            
                            <div class="map-placeholder mb-3">
                                <div class="text-center">
                                    <i class="fas fa-map fa-2x mb-2"></i>
                                    <h5 class="mb-2">موقع المخالفة على الخريطة</h5>
                                    <p class="mb-0"><?php echo $selected_violation['location']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- الجانب الأيمن -->
                    <div class="col-lg-4">
                        <!-- المبلغ -->
                        <div class="detail-card">
                            <h3 class="card-title">
                                <i class="fas fa-money-bill-wave"></i>
                                التفاصيل المالية
                            </h3>
                            
                            <div class="amount-highlight">
                                <div class="amount-text"><?php echo number_format($selected_violation['final_amount'], 2); ?> د.ت</div>
                                <div class="amount-label">المبلغ الإجمالي المستحق</div>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">المبلغ الأساسي:</span>
                                    <span class="info-value"><?php echo number_format($selected_violation['base_amount'], 2); ?> د.ت</span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">فترة السماح:</span>
                                    <span class="info-value"><?php echo $selected_violation['doubling_days']; ?> يوم</span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">المبلغ النهائي:</span>
                                    <span class="info-value fw-bold"><?php echo number_format($selected_violation['final_amount'], 2); ?> د.ت</span>
                                </div>
                            </div>
                            
                            <?php if ($selected_violation['final_amount'] > $selected_violation['base_amount']): ?>
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>ملاحظة:</strong> تم تطبيق عقوبة التأخير على هذه المخالفة
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($selected_violation['status'] == 'pending'): ?>
                            <div class="action-buttons">
                                <a href="pay.php?id=<?php echo $selected_violation['id']; ?>" class="action-btn-modal btn-success-custom">
                                    <i class="fas fa-credit-card"></i> دفع المخالفة الآن
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- معلومات السائق -->
                        <div class="detail-card">
                            <h3 class="card-title">
                                <i class="fas fa-user"></i>
                                معلومات السائق
                            </h3>
                            
                            <div class="text-center mb-3">
                                <div class="user-avatar" style="<?php 
                                    if (!empty($selected_violation['profile_photo'])) {
                                        echo "background-image: url('../uploads/profiles/" . $selected_violation['profile_photo'] . "')";
                                    }
                                ?>">
                                    <?php if (empty($selected_violation['profile_photo'])): ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <h5 class="mb-1"><?php echo $selected_violation['user_name']; ?></h5>
                                <p class="text-muted mb-0">مالك المركبة</p>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">رقم CIN:</span>
                                    <span class="info-value"><?php echo $selected_violation['cin']; ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">رخصة القيادة:</span>
                                    <span class="info-value"><?php echo $selected_violation['num_driving']; ?></span>
                                </div>
                                
                                <div class="info-item">
                                    <span class="info-label">الهاتف:</span>
                                    <span class="info-value"><?php echo $selected_violation['phone'] ?: 'غير محدد'; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- أزرار الإجراءات -->
                <div class="detail-card">
                    <h3 class="card-title">
                        <i class="fas fa-cogs"></i>
                        الإجراءات المتاحة
                    </h3>
                    
                    <div class="action-buttons">
                        <button class="action-btn-modal btn-primary-custom" onclick="window.print()">
                            <i class="fas fa-print"></i> طباعة التفاصيل
                        </button>
                        
                        <?php if ($selected_violation['status'] == 'pending'): ?>
                        <button class="action-btn-modal btn-warning-custom" onclick="contestViolation(<?php echo $selected_violation['id']; ?>)">
                            <i class="fas fa-gavel"></i> تقديم اعتراض
                        </button>
                        <?php endif; ?>
                        
                        <button class="action-btn-modal btn-secondary" onclick="hideViolationDetails()">
                            <i class="fas fa-times"></i> إغلاق
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let isSidebarHidden = false;
        let hideTimeout;
        let isMouseOverSidebar = false;

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            isSidebarHidden = !isSidebarHidden;
            
            if (isSidebarHidden) {
                sidebar.classList.add('hidden');
                mainContent.classList.add('expanded');
            } else {
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
            }
        }

        document.getElementById('sidebar').addEventListener('mouseenter', function() {
            isMouseOverSidebar = true;
            clearTimeout(hideTimeout);
        });

        document.getElementById('sidebar').addEventListener('mouseleave', function() {
            isMouseOverSidebar = false;
            hideTimeout = setTimeout(() => {
                if (!isMouseOverSidebar) {
                    const sidebar = document.getElementById('sidebar');
                    const mainContent = document.getElementById('mainContent');
                    sidebar.classList.add('hidden');
                    mainContent.classList.add('expanded');
                    isSidebarHidden = true;
                }
            }, 500);
        });

        document.addEventListener('mousemove', function(event) {
            if (isSidebarHidden && event.clientX > window.innerWidth - 50) {
                const sidebar = document.getElementById('sidebar');
                const mainContent = document.getElementById('mainContent');
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
                isSidebarHidden = false;
                clearTimeout(hideTimeout);
            }
        });

        // إظهار/إخفاء تفاصيل المخالفة
        function showViolationDetails(violationId) {
            window.location.href = 'violations.php?id=' + violationId;
        }

        function hideViolationDetails() {
            document.getElementById('violationDetailsContainer').classList.remove('show');
            document.body.style.overflow = 'auto';
            
            // إزالة معرف المخالفة من الرابط
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.pathname);
            }
        }

        // إذا كان هناك معرف مخالفة في الرابط، عرض التفاصيل تلقائياً
        <?php if ($show_details): ?>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('violationDetailsContainer').classList.add('show');
            document.body.style.overflow = 'hidden';
        });
        <?php endif; ?>

        // إغلاق نافذة التفاصيل بالضغط على ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideViolationDetails();
            }
        });

        // إغلاق نافذة التفاصيل بالضغط خارجها
        document.getElementById('violationDetailsContainer').addEventListener('click', function(e) {
            if (e.target === this) {
                hideViolationDetails();
            }
        });

                let currentViolationId = null;

        // دالة تقديم الاعتراض
        function contestViolation(violationId) {
            currentViolationId = violationId;
            const appealModal = new bootstrap.Modal(document.getElementById('appealModal'));
            appealModal.show();
            
            // تنظيف حقل النص عند إظهار النافذة
            document.getElementById('appealReason').value = '';
            
            // إعادة تفعيل الزر
            const submitBtn = document.getElementById('submitAppealBtn');
            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>تقديم الاعتراض';
            submitBtn.disabled = false;
        }

        // دالة إرسال الاعتراض
        function submitAppeal() {
            const reason = document.getElementById('appealReason').value.trim();
            const submitBtn = document.getElementById('submitAppealBtn');
            
            if (!reason) {
                showAlert('error', 'الرجاء إدخال سبب الاعتراض');
                return;
            }
            
            if (reason.length < 10) {
                showAlert('error', 'سبب الاعتراض يجب أن يكون مفصلاً (10 أحرف على الأقل)');
                return;
            }
            
            if (!currentViolationId) {
                showAlert('error', 'خطأ في تحديد المخالفة');
                return;
            }
            
            // إظهار مؤشر التحميل
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>جاري الإرسال...';
            submitBtn.disabled = true;
            
            // إرسال البيانات عبر AJAX
            fetch('submit_appeal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `violation_id=${currentViolationId}&reason=${encodeURIComponent(reason)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // إغلاق النافذة المنبثقة
                    const appealModal = bootstrap.Modal.getInstance(document.getElementById('appealModal'));
                    appealModal.hide();
                    
                    // إظهار رسالة النجاح
                    showAlert('success', data.message);
                    
                    // إعادة تحميل الصفحة بعد ثانيتين
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    showAlert('error', data.message);
                    // إعادة تفعيل الزر
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>تقديم الاعتراض';
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('error', 'حدث خطأ أثناء تقديم الاعتراض. الرجاء المحاولة مرة أخرى.');
                // إعادة تفعيل الزر
                submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>تقديم الاعتراض';
                submitBtn.disabled = false;
            });
        }

        // دالة لإظهار التنبيهات
        function showAlert(type, message) {
            // إزالة أي تنبيهات سابقة
            const existingAlerts = document.querySelectorAll('.custom-alert');
            existingAlerts.forEach(alert => alert.remove());
            
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            const alertHtml = `
                <div class="alert ${alertClass} custom-alert alert-dismissible fade show" role="alert">
                    <i class="fas ${iconClass} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', alertHtml);
            
            // إزالة التنبيه تلقائياً بعد 5 ثوانٍ
            setTimeout(() => {
                const alert = document.querySelector('.custom-alert');
                if (alert) {
                    alert.remove();
                }
            }, 5000);
        }

        // تنظيف حقل النص عند إغلاق النافذة
        document.getElementById('appealModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('appealReason').value = '';
            currentViolationId = null;
        });
    </script>
</body>
</html>