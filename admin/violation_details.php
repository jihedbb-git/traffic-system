<?php
// admin/violation_details.php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// Get violation ID from URL
$violation_id = $_GET['id'] ?? 0;

if (!$violation_id) {
    header("Location: violations.php");
    exit;
}

// Fetch violation details
$query = "SELECT v.*, 
                 u.name as user_name, u.cin as user_cin, u.email as user_email, u.phone as user_phone, u.address as user_address,
                 vt.name as violation_type_name, vt.description as violation_description, vt.category as violation_category,
                 o.name as officer_name, o.badge_number, o.rank as officer_rank,
                 a.name as admin_name, a.region as admin_region
          FROM violations v 
          JOIN users u ON v.user_cin = u.cin 
          JOIN violation_types vt ON v.violation_type_id = vt.id
          LEFT JOIN officers o ON v.officer_id = o.id
          LEFT JOIN admins a ON v.admin_id = a.id
          WHERE v.id = :id";

$stmt = $db->prepare($query);
$stmt->bindParam(":id", $violation_id);
$stmt->execute();
$violation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$violation) {
    header("Location: violations.php?error=المخالفة غير موجودة");
    exit;
}

// Fetch payment history if exists
$payment_query = "SELECT * FROM payments WHERE violation_id = :violation_id ORDER BY payment_date DESC";
$payment_stmt = $db->prepare($payment_query);
$payment_stmt->bindParam(":violation_id", $violation_id);
$payment_stmt->execute();
$payments = $payment_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch appeal if exists
$appeal_query = "SELECT a.*, ad.name as resolved_by_name 
                 FROM appeals a 
                 LEFT JOIN admins ad ON a.resolved_by = ad.id 
                 WHERE a.violation_id = :violation_id";
$appeal_stmt = $db->prepare($appeal_query);
$appeal_stmt->bindParam(":violation_id", $violation_id);
$appeal_stmt->execute();
$appeal = $appeal_stmt->fetch(PDO::FETCH_ASSOC);

// Calculate days remaining
$days_remaining = getDaysRemaining($violation['due_date']);
$urgency = getUrgencyStatus($violation['due_date']);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل المخالفة - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
    <style>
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

        .violation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .detail-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: transform 0.2s ease;
        }

        .detail-card:hover {
            transform: translateY(-2px);
        }

        .detail-card .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 2px solid #3498db;
            border-radius: 12px 12px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }

        .detail-item {
            padding: 12px 0;
            border-bottom: 1px solid #f8f9fa;
            display: flex;
            justify-content: between;
        }

        .detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #555;
            min-width: 140px;
        }

        .detail-value {
            color: #333;
            flex: 1;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .bg-pending { background: linear-gradient(135deg, #ffd166, #ffb347); color: #856404; }
        .bg-paid { background: linear-gradient(135deg, #06d6a0, #1b9aaa); color: white; }
        .bg-contested { background: linear-gradient(135deg, #ef476f, #ff6b6b); color: white; }

        .urgency-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .bg-urgent { background: #dc3545; color: white; }
        .bg-warning { background: #ffc107; color: #856404; }
        .bg-normal { background: #28a745; color: white; }

        .amount-display {
            font-size: 1.5rem;
            font-weight: 700;
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            margin: 10px 0;
        }

        .amount-final {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
        }

        .amount-base {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            color: white;
        }

        .action-btn {
            border-radius: 25px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .info-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
        }

        .timeline {
            position: relative;
            padding: 20px 0;
        }

        .timeline-item {
            position: relative;
            padding: 15px 0 15px 30px;
            border-left: 3px solid #3498db;
            margin-left: 20px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -10px;
            top: 20px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #3498db;
        }

        .stats-card {
            text-align: center;
            padding: 20px;
            border-radius: 12px;
            background: white;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .stats-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stats-number {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 10px 0;
        }

        .stats-label {
            color: #666;
            font-size: 0.9rem;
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
                    <h4 class="mb-0">تفاصيل المخالفة</h4>
                    <small class="text-muted">رقم المخالفة: <?php echo $violation['violation_number']; ?></small>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <!-- Navigation -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <a href="violations.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-right me-1"></i>العودة إلى قائمة المخالفات
                </a>
                <div class="d-flex gap-2">
                    <span class="info-badge">
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo formatArabicDate($violation['violation_date']); ?>
                    </span>
                    <span class="urgency-badge bg-<?php echo $urgency['class']; ?>">
                        <i class="fas fa-clock me-1"></i>
                        <?php echo $urgency['text']; ?>
                    </span>
                </div>
            </div>

            <!-- Violation Header -->
            <div class="violation-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2"><?php echo $violation['violation_type_name']; ?></h2>
                        <p class="mb-0 opacity-75">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <?php echo $violation['location']; ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="amount-display amount-final">
                            <?php echo number_format($violation['final_amount'], 2); ?> د.ت
                        </div>
                        <small class="opacity-75">المبلغ النهائي</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Left Column - Main Information -->
                <div class="col-lg-8">
                    <!-- Violation Details -->
                    <div class="detail-card card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>
                                <i class="fas fa-info-circle me-2"></i>
                                معلومات المخالفة
                            </span>
                            <span class="status-badge bg-<?php echo $violation['status']; ?>">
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
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">رقم المخالفة:</span>
                                    <span class="detail-value text-primary fw-bold"><?php echo $violation['violation_number']; ?></span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">نوع المخالفة:</span>
                                    <span class="detail-value"><?php echo $violation['violation_type_name']; ?></span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">لوحة السيارة:</span>
                                    <span class="detail-value">
                                        <span class="badge bg-dark"><?php echo $violation['vehicle_plate']; ?></span>
                                    </span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">نوع المركبة:</span>
                                    <span class="detail-value">
                                        <?php
                                        $vehicle_types = [
                                            'car' => 'سيارة',
                                            'motorcycle' => 'دراجة نارية', 
                                            'truck' => 'شاحنة',
                                            'bus' => 'حافلة'
                                        ];
                                        echo $vehicle_types[$violation['vehicle_type']] ?? $violation['vehicle_type'];
                                        ?>
                                    </span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">تاريخ المخالفة:</span>
                                    <span class="detail-value"><?php echo formatArabicDate($violation['violation_date']); ?></span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">تاريخ الاستحقاق:</span>
                                    <span class="detail-value">
                                        <?php echo formatArabicDate($violation['due_date']); ?>
                                        <span class="badge bg-<?php echo $urgency['class']; ?> ms-2">
                                            <?php echo $days_remaining > 0 ? $days_remaining . ' يوم' : 'منتهي'; ?>
                                        </span>
                                    </span>
                                </div>
                                <div class="col-12 detail-item">
                                    <span class="detail-label">الموقع:</span>
                                    <span class="detail-value">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                        <?php echo $violation['location']; ?>
                                    </span>
                                </div>
                                <div class="col-12 detail-item">
                                    <span class="detail-label">وصف المخالفة:</span>
                                    <span class="detail-value">
                                        <?php echo $violation['description'] ?: '<span class="text-muted">لا يوجد وصف</span>'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Information -->
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-user me-2"></i>
                            معلومات المستخدم
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">الاسم الكامل:</span>
                                    <span class="detail-value"><?php echo $violation['user_name']; ?></span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">رقم البطاقة:</span>
                                    <span class="detail-value"><?php echo $violation['user_cin']; ?></span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">البريد الإلكتروني:</span>
                                    <span class="detail-value">
                                        <?php if ($violation['user_email']): ?>
                                            <i class="fas fa-envelope me-1 text-primary"></i>
                                            <?php echo $violation['user_email']; ?>
                                        <?php else: ?>
                                            <span class="text-muted">غير متوفر</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="col-md-6 detail-item">
                                    <span class="detail-label">رقم الهاتف:</span>
                                    <span class="detail-value">
                                        <?php if ($violation['user_phone']): ?>
                                            <i class="fas fa-phone me-1 text-success"></i>
                                            <?php echo $violation['user_phone']; ?>
                                        <?php else: ?>
                                            <span class="text-muted">غير متوفر</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php if ($violation['user_address']): ?>
                                <div class="col-12 detail-item">
                                    <span class="detail-label">العنوان:</span>
                                    <span class="detail-value">
                                        <i class="fas fa-home me-1 text-info"></i>
                                        <?php echo $violation['user_address']; ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Sidebar Information -->
                <div class="col-lg-4">
                    <!-- Quick Actions -->
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-bolt me-2"></i>
                            الإجراءات السريعة
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="edit_violation.php?id=<?php echo $violation_id; ?>" class="btn btn-warning action-btn">
                                    <i class="fas fa-edit me-1"></i>تعديل المخالفة
                                </a>
                                
                                <?php if ($violation['status'] == 'pending'): ?>
                                    <a href="mark_paid.php?id=<?php echo $violation_id; ?>" class="btn btn-success action-btn">
                                        <i class="fas fa-check-circle me-1"></i>تسديد المخالفة
                                    </a>
                                <?php endif; ?>
                                
                                <button class="btn btn-info action-btn" onclick="printViolation()">
                                    <i class="fas fa-print me-1"></i>طباعة المخالفة
                                </button>
                                
                                <a href="delete_violation.php?delete_id=<?php echo $violation_id; ?>" 
                                   class="btn btn-danger action-btn" 
                                   onclick="return confirm('⚠️ هل أنت متأكد من حذف هذه المخالفة؟ هذا الإجراء لا يمكن التراجع عنه!')">
                                    <i class="fas fa-trash me-1"></i>حذف المخالفة
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Information -->
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-money-bill-wave me-2"></i>
                            المعلومات المالية
                        </div>
                        <div class="card-body">
                            <div class="detail-item">
                                <span class="detail-label">المبلغ الأساسي:</span>
                                <span class="detail-value text-success"><?php echo number_format($violation['base_amount'], 2); ?> د.ت</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">المبلغ النهائي:</span>
                                <span class="detail-value text-danger fw-bold"><?php echo number_format($violation['final_amount'], 2); ?> د.ت</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">حالة الدفع:</span>
                                <span class="detail-value">
                                    <?php if ($violation['status'] == 'paid'): ?>
                                        <span class="badge bg-success">تم السداد</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">قيد الانتظار</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Officer Information -->
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-user-shield me-2"></i>
                            معلومات العون
                        </div>
                        <div class="card-body">
                            <?php if ($violation['officer_name']): ?>
                                <div class="detail-item">
                                    <span class="detail-label">الاسم:</span>
                                    <span class="detail-value"><?php echo $violation['officer_name']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">رقم الشارة:</span>
                                    <span class="detail-value"><?php echo $violation['badge_number']; ?></span>
                                </div>
                                <?php if ($violation['officer_rank']): ?>
                                <div class="detail-item">
                                    <span class="detail-label">الرتبة:</span>
                                    <span class="detail-value"><?php echo $violation['officer_rank']; ?></span>
                                </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="text-muted text-center mb-0">
                                    <i class="fas fa-user-slash fa-2x mb-2"></i><br>
                                    لم يتم تسجيل العون
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-history me-2"></i>
                            السجل الزمني
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <div class="timeline-item">
                                    <strong>إنشاء المخالفة</strong>
                                    <div class="text-muted small">
                                        <?php echo formatArabicDate($violation['created_at']); ?>
                                    </div>
                                </div>
                                <?php if ($violation['updated_at'] != $violation['created_at']): ?>
                                <div class="timeline-item">
                                    <strong>آخر تحديث</strong>
                                    <div class="text-muted small">
                                        <?php echo formatArabicDate($violation['updated_at']); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if ($violation['status'] == 'paid' && !empty($payments)): ?>
                                <div class="timeline-item">
                                    <strong>تم السداد</strong>
                                    <div class="text-muted small">
                                        <?php echo formatArabicDate($payments[0]['payment_date']); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Sections -->
            <div class="row mt-4">
                <!-- Payment History -->
                <?php if (!empty($payments)): ?>
                <div class="col-12">
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-receipt me-2"></i>
                            سجل الدفعات
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>رقم الإيصال</th>
                                            <th>المبلغ</th>
                                            <th>طريقة الدفع</th>
                                            <th>رقم المعاملة</th>
                                            <th>تاريخ الدفع</th>
                                            <th>الحالة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-primary"><?php echo $payment['receipt_number']; ?></strong>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success"><?php echo number_format($payment['amount'], 2); ?> د.ت</span>
                                            </td>
                                            <td>
                                                <?php
                                                $payment_methods = [
                                                    'credit_card' => 'بطاقة ائتمان',
                                                    'debit_card' => 'بطاقة خصم',
                                                    'bank_transfer' => 'تحويل بنكي',
                                                    'cash' => 'نقدي'
                                                ];
                                                echo $payment_methods[$payment['payment_method']] ?? $payment['payment_method'];
                                                ?>
                                            </td>
                                            <td>
                                                <code><?php echo $payment['transaction_id']; ?></code>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo formatArabicDate($payment['payment_date']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $payment['status'] == 'completed' ? 'success' : 'warning'; ?>">
                                                    <?php echo $payment['status'] == 'completed' ? 'مكتمل' : 'قيد المعالجة'; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Appeal Information -->
                <?php if ($appeal): ?>
                <div class="col-12 mt-4">
                    <div class="detail-card card">
                        <div class="card-header">
                            <i class="fas fa-gavel me-2"></i>
                            معلومات الاعتراض
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">سبب الاعتراض:</span>
                                        <span class="detail-value"><?php echo $appeal['appeal_reason']; ?></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">حالة الاعتراض:</span>
                                        <span class="detail-value">
                                            <?php
                                            $appeal_status = [
                                                'pending' => '<span class="badge bg-warning text-dark">قيد المراجعة</span>',
                                                'approved' => '<span class="badge bg-success">مقبول</span>',
                                                'rejected' => '<span class="badge bg-danger">مرفوض</span>'
                                            ];
                                            echo $appeal_status[$appeal['status']];
                                            ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($appeal['admin_notes']): ?>
                                <div class="col-12">
                                    <div class="detail-item">
                                        <span class="detail-label">ملاحظات المدير:</span>
                                        <span class="detail-value"><?php echo $appeal['admin_notes']; ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if ($appeal['resolved_by_name']): ?>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">تم الحل بواسطة:</span>
                                        <span class="detail-value"><?php echo $appeal['resolved_by_name']; ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if ($appeal['resolved_at']): ?>
                                <div class="col-md-6">
                                    <div class="detail-item">
                                        <span class="detail-label">تاريخ الحل:</span>
                                        <span class="detail-value"><?php echo formatArabicDate($appeal['resolved_at']); ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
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

        function printViolation() {
            window.print();
        }

        // Add smooth scrolling for better UX
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading animation
            const cards = document.querySelectorAll('.detail-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>