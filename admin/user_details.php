<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// جلب معرف المستخدم من الرابط
$user_cin = sanitizeInput($_GET['id'] ?? '');

if (empty($user_cin) || !isValidCIN($user_cin)) {
    http_response_code(400);
    header("Location: users.php?error=معرف المستخدم غير صالح");
    exit();
}

// جلب بيانات المستخدم
$user_query = "SELECT * FROM users WHERE cin = :cin";
$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(":cin", $user_cin);
$user_stmt->execute();
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: users.php");
    exit();
}

// جلب مخالفات المستخدم
$violations_query = "SELECT v.*, vt.name as violation_type_name 
                     FROM violations v 
                     JOIN violation_types vt ON v.violation_type_id = vt.id 
                     WHERE v.user_cin = :cin 
                     ORDER BY v.violation_date DESC";
$violations_stmt = $db->prepare($violations_query);
$violations_stmt->bindParam(":cin", $user_cin);
$violations_stmt->execute();
$violations = $violations_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب إحصائيات المستخدم
$stats_query = "SELECT 
                COUNT(*) as total_violations,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_violations,
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_violations,
                SUM(CASE WHEN status = 'contested' THEN 1 ELSE 0 END) as contested_violations,
                SUM(CASE WHEN status = 'paid' THEN final_amount ELSE 0 END) as total_paid,
                SUM(CASE WHEN status = 'pending' THEN final_amount ELSE 0 END) as pending_amount
                FROM violations WHERE user_cin = :cin";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":cin", $user_cin);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// جلب المدفوعات
$payments_query = "SELECT p.*, v.violation_number 
                   FROM payments p 
                   JOIN violations v ON p.violation_id = v.id 
                   WHERE v.user_cin = :cin 
                   ORDER BY p.payment_date DESC";
$payments_stmt = $db->prepare($payments_query);
$payments_stmt->bindParam(":cin", $user_cin);
$payments_stmt->execute();
$payments = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل المستخدم - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
    <style>
        /* Sidebar Styles */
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
            min-height: calc(100vh - 80px);
        }

        /* Custom Styles for User Details */
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.1);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 5px solid rgba(255,255,255,0.3);
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin-bottom: 20px;
            background-size: cover;
            background-position: center;
        }

        .info-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            margin-bottom: 20px;
        }

        .info-card:hover {
            transform: translateY(-5px);
        }

        .info-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
            padding: 15px 20px;
            font-weight: bold;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f1f1f1;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #555;
        }

        .info-value {
            color: #333;
        }

        .stats-card {
            text-align: center;
            padding: 20px;
            border-radius: 15px;
            color: white;
            margin-bottom: 20px;
        }

        .stats-card.total {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stats-card.pending {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stats-card.paid {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stats-card.contested {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .violation-item {
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .violation-item:hover {
            background: #e9ecef;
            transform: translateX(-5px);
        }

        .violation-item.pending {
            border-left-color: #f39c12;
        }

        .violation-item.paid {
            border-left-color: #27ae60;
        }

        .violation-item.contested {
            border-left-color: #e74c3c;
        }

        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-paid {
            background: #d1edff;
            color: #0c5460;
        }

        .badge-contested {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .back-button {
            background: #6c757d;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
            transform: translateX(-3px);
        }
    </style>
</head>
<body class="admin-body">
    <?php include 'sidebar_admin.php'; ?>

    <div class="main-content" id="mainContent">
        <header class="main-header">
            <div class="d-flex justify-content-between align-items-center">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars me-2"></i>
                    <span>القائمة</span>
                </button>
                <div>
                    <h4 class="mb-0">تفاصيل المستخدم</h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                            <li class="breadcrumb-item"><a href="users.php">المستخدمين</a></li>
                            <li class="breadcrumb-item active">تفاصيل المستخدم</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center">
                            <div class="profile-avatar me-4">
                                <?php if (!empty($user['profile_image'])): ?>
                                    <img src="../uploads/profiles/<?php echo $user['profile_image']; ?>" 
                                         alt="صورة المستخدم" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h2 class="mb-2"><?php echo htmlspecialchars($user['name']); ?></h2>
                                <p class="mb-1">
                                    <i class="fas fa-id-card me-2"></i>
                                    رقم البطاقة: <?php echo $user['cin']; ?>
                                </p>
                                <p class="mb-0">
                                    <i class="fas fa-calendar me-2"></i>
                                    مسجل منذ: <?php echo timeElapsedString($user['created_at']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="action-buttons">
                            <a href="users.php" class="back-button">
                                <i class="fas fa-arrow-right me-2"></i>العودة
                            </a>
                            <button class="btn btn-light" onclick="printUserDetails()">
                                <i class="fas fa-print me-2"></i>طباعة
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- User Information -->
                <div class="col-md-4">
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-user-circle me-2"></i>المعلومات الشخصية
                        </div>
                        <div class="card-body">
                            <div class="info-item">
                                <span class="info-label">الاسم الكامل:</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">رقم البطاقة (CIN):</span>
                                <span class="info-value"><?php echo $user['cin']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">رخصة القيادة:</span>
                                <span class="info-value">
                                    <?php echo !empty($user['num_driving']) ? $user['num_driving'] : '<span class="text-muted">غير محدد</span>'; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">البريد الإلكتروني:</span>
                                <span class="info-value">
                                    <?php echo !empty($user['email']) ? $user['email'] : '<span class="text-muted">غير محدد</span>'; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">رقم الهاتف:</span>
                                <span class="info-value">
                                    <?php echo !empty($user['phone']) ? $user['phone'] : '<span class="text-muted">غير محدد</span>'; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">العنوان:</span>
                                <span class="info-value">
                                    <?php echo !empty($user['address']) ? $user['address'] : '<span class="text-muted">غير محدد</span>'; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">المدينة:</span>
                                <span class="info-value">
                                    <?php echo !empty($user['city']) ? $user['city'] : '<span class="text-muted">غير محدد</span>'; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">نوع المستخدم:</span>
                                <span class="info-value">
                                    <span class="badge bg-primary"><?php echo $user['user_type'] === 'driver' ? 'سائق' : 'مواطن'; ?></span>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">تاريخ التسجيل:</span>
                                <span class="info-value"><?php echo formatArabicDate($user['created_at']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-chart-bar me-2"></i>الإحصائيات
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <div class="stats-card total">
                                        <div class="stats-number"><?php echo $stats['total_violations'] ?? 0; ?></div>
                                        <div class="stats-label">إجمالي المخالفات</div>
                                    </div>
                                </div>
                                <div class="col-6 mb-3">
                                    <div class="stats-card pending">
                                        <div class="stats-number"><?php echo $stats['pending_violations'] ?? 0; ?></div>
                                        <div class="stats-label">مخالفات معلقة</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stats-card paid">
                                        <div class="stats-number"><?php echo $stats['paid_violations'] ?? 0; ?></div>
                                        <div class="stats-label">مخالفات مدفوعة</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="stats-card contested">
                                        <div class="stats-number"><?php echo $stats['contested_violations'] ?? 0; ?></div>
                                        <div class="stats-label">معترض عليها</div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 p-3 bg-light rounded">
                                <div class="info-item">
                                    <span class="info-label">إجمالي المدفوع:</span>
                                    <span class="info-value text-success fw-bold">
                                        <?php echo number_format($stats['total_paid'] ?? 0, 2); ?> د.ت
                                    </span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">المبلغ المعلق:</span>
                                    <span class="info-value text-danger fw-bold">
                                        <?php echo number_format($stats['pending_amount'] ?? 0, 2); ?> د.ت
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Violations and Payments -->
                <div class="col-md-8">
                    <!-- Recent Violations -->
                    <div class="info-card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-exclamation-triangle me-2"></i>المخالفات الحديثة
                            </div>
                            <span class="badge bg-primary"><?php echo count($violations); ?> مخالفة</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($violations)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h5 class="text-muted">لا توجد مخالفات</h5>
                                    <p class="text-muted">لم يتم تسجيل أي مخالفات لهذا المستخدم.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach (array_slice($violations, 0, 5) as $violation): ?>
                                    <div class="violation-item <?php echo $violation['status']; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($violation['violation_type_name']); ?></h6>
                                                <p class="mb-1 text-muted">
                                                    <small>
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo formatArabicDate($violation['violation_date']); ?>
                                                    </small>
                                                </p>
                                                <p class="mb-0">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($violation['location']); ?>
                                                </p>
                                            </div>
                                            <div class="text-end">
                                                <div class="mb-2">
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
                                                </div>
                                                <div class="fw-bold text-danger">
                                                    <?php echo number_format($violation['final_amount'], 2); ?> د.ت
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                رقم المخالفة: <?php echo $violation['violation_number']; ?>
                                            </small>
                                            <a href="violation_details.php?id=<?php echo $violation['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>عرض
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if (count($violations) > 5): ?>
                                    <div class="text-center mt-3">
                                        <a href="violations.php?search=<?php echo $user['cin']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            عرض جميع المخالفات (<?php echo count($violations); ?>)
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Payments -->
                    <div class="info-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-credit-card me-2"></i>المدفوعات الحديثة
                            </div>
                            <span class="badge bg-success"><?php echo count($payments); ?> عملية دفع</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($payments)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">لا توجد مدفوعات</h5>
                                    <p class="text-muted">لم يتم تسجيل أي مدفوعات لهذا المستخدم.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>رقم العملية</th>
                                                <th>رقم المخالفة</th>
                                                <th>المبلغ</th>
                                                <th>طريقة الدفع</th>
                                                <th>التاريخ</th>
                                                <th>الحالة</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($payments, 0, 5) as $payment): ?>
                                                <tr>
                                                    <td>
                                                        <small class="text-muted"><?php echo $payment['transaction_id']; ?></small>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo $payment['violation_number']; ?></strong>
                                                    </td>
                                                    <td class="text-success fw-bold">
                                                        <?php echo number_format($payment['amount'], 2); ?> د.ت
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $payment_methods = [
                                                            'credit_card' => 'بطاقة ائتمان',
                                                            'debit_card' => 'بطاقة مدى',
                                                            'bank_transfer' => 'تحويل بنكي',
                                                            'cash' => 'نقدي'
                                                        ];
                                                        echo $payment_methods[$payment['payment_method']] ?? $payment['payment_method'];
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <small><?php echo formatArabicDate($payment['payment_date']); ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success">
                                                            <?php echo $payment['status'] === 'completed' ? 'مكتمل' : $payment['status']; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <?php if (count($payments) > 5): ?>
                                    <div class="text-center mt-3">
                                        <a href="reports.php?user_cin=<?php echo $user['cin']; ?>" 
                                           class="btn btn-outline-success btn-sm">
                                            عرض جميع المدفوعات (<?php echo count($payments); ?>)
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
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

        // تتبع إذا كان المؤشر فوق الشريط
        document.getElementById('sidebar').addEventListener('mouseenter', function() {
            isMouseOverSidebar = true;
            clearTimeout(hideTimeout);
        });

        document.getElementById('sidebar').addEventListener('mouseleave', function() {
            isMouseOverSidebar = false;
            // بدء المؤقت لإخفاء الشريط بعد مغادرة المؤشر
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

        // إظهار الشريط عند الاقتراب من الحافة اليمنى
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

        function printUserDetails() {
            window.print();
        }

        // إضافة تأثيرات تفاعلية
        document.addEventListener('DOMContentLoaded', function() {
            // إضافة تأثيرات للبطاقات
            const cards = document.querySelectorAll('.info-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // إضافة تأثيرات لعناصر المخالفات
            const violationItems = document.querySelectorAll('.violation-item');
            violationItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(-5px)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>