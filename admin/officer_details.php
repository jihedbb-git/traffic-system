<?php
// officer_details.php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود معرف العون
$officer_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$officer_id || $officer_id <= 0) {
    http_response_code(400);
    header("Location: manage_officers.php?error=معرف العون غير صالح");
    exit;
}

// جلب بيانات العون
$query = "SELECT o.*, a.name as admin_name, a.region as admin_region 
          FROM officers o 
          LEFT JOIN admins a ON o.admin_id = a.id 
          WHERE o.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $officer_id);
$stmt->execute();
$officer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$officer) {
    header("Location: manage_officers.php");
    exit;
}

// جلب إحصائيات العون
$stats_query = "SELECT 
    COUNT(v.id) as total_violations,
    COUNT(CASE WHEN v.status = 'pending' THEN 1 END) as pending_violations,
    COUNT(CASE WHEN v.status = 'paid' THEN 1 END) as paid_violations,
    COUNT(CASE WHEN v.status = 'contested' THEN 1 END) as contested_violations,
    COALESCE(SUM(CASE WHEN v.status = 'paid' THEN v.final_amount ELSE 0 END), 0) as total_revenue
    FROM violations v 
    WHERE v.officer_id = :officer_id";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":officer_id", $officer_id);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// جلب آخر المخالفات المسجلة
$violations_query = "SELECT v.*, u.name as user_name, vt.name as violation_type 
                     FROM violations v 
                     JOIN users u ON v.user_cin = u.cin 
                     JOIN violation_types vt ON v.violation_type_id = vt.id 
                     WHERE v.officer_id = :officer_id 
                     ORDER BY v.created_at DESC 
                     LIMIT 10";
$violations_stmt = $db->prepare($violations_query);
$violations_stmt->bindParam(":officer_id", $officer_id);
$violations_stmt->execute();
$recent_violations = $violations_stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

// معالجة تحديث بيانات العون
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_officer'])) {
    try {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $rank = sanitizeInput($_POST['rank']);
        $department = sanitizeInput($_POST['department']);
        $working_region = sanitizeInput($_POST['working_region']);
        $status = sanitizeInput($_POST['status']);

        $update_query = "UPDATE officers SET 
                        name = :name,
                        email = :email,
                        phone = :phone,
                        rank = :rank,
                        department = :department,
                        working_region = :working_region,
                        status = :status,
                        updated_at = NOW()
                        WHERE id = :id";
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(":name", $name);
        $update_stmt->bindParam(":email", $email);
        $update_stmt->bindParam(":phone", $phone);
        $update_stmt->bindParam(":rank", $rank);
        $update_stmt->bindParam(":department", $department);
        $update_stmt->bindParam(":working_region", $working_region);
        $update_stmt->bindParam(":status", $status);
        $update_stmt->bindParam(":id", $officer_id);
        
        if ($update_stmt->execute()) {
            $success = "تم تحديث بيانات العون بنجاح";
            // تحديث بيانات الجلسة إذا لزم الأمر
            $officer['name'] = $name;
            $officer['email'] = $email;
            $officer['phone'] = $phone;
            $officer['rank'] = $rank;
            $officer['department'] = $department;
            $officer['working_region'] = $working_region;
            $officer['status'] = $status;
        } else {
            $error = "حدث خطأ أثناء تحديث البيانات";
        }
    } catch (PDOException $e) {
        $error = "خطأ في تحديث البيانات: " . $e->getMessage();
    }
}

// معالجة تغيير كلمة المرور
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    try {
        $new_password = sanitizeInput($_POST['new_password']);
        $confirm_password = sanitizeInput($_POST['confirm_password']);
        
        if ($new_password !== $confirm_password) {
            $error = "كلمة المرور غير متطابقة";
        } else {
            $password_query = "UPDATE officers SET password = :password, updated_at = NOW() WHERE id = :id";
            $password_stmt = $db->prepare($password_query);
            $password_stmt->bindParam(":password", $new_password);
            $password_stmt->bindParam(":id", $officer_id);
            
            if ($password_stmt->execute()) {
                $success = "تم تغيير كلمة المرور بنجاح";
            } else {
                $error = "حدث خطأ أثناء تغيير كلمة المرور";
            }
        }
    } catch (PDOException $e) {
        $error = "خطأ في تغيير كلمة المرور: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل العون - <?php echo SITE_NAME; ?></title>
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

        .officer-profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .officer-profile-header::before {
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
            border: 4px solid white;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin-left: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
            background-size: cover;
            background-position: center;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #3498db;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #3498db;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .info-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .info-card .card-header {
            background: none;
            border-bottom: 2px solid #f8f9fa;
            padding: 0 0 15px 0;
            margin-bottom: 20px;
            font-weight: 700;
            color: #2c3e50;
        }

        .info-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f8f9fa;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #2c3e50;
            min-width: 150px;
        }

        .info-value {
            color: #7f8c8d;
            flex: 1;
        }

        .nav-tabs .nav-link {
            color: #7f8c8d;
            font-weight: 600;
            padding: 12px 25px;
            border: none;
            border-bottom: 3px solid transparent;
        }

        .nav-tabs .nav-link.active {
            color: #3498db;
            background: none;
            border-bottom: 3px solid #3498db;
        }

        .tab-pane {
            padding: 25px 0;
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
                <div class="d-flex align-items-center">
                    <a href="manage_officers.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-right me-1"></i>العودة للأعوان
                    </a>
                    <h4 class="mb-0">تفاصيل العون</h4>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <!-- Success/Error Messages -->
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Officer Profile Header -->
            <div class="officer-profile-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center">
                            <div class="profile-avatar">
                                <?php if (!empty($officer['profile_image'])): ?>
                                    <img src="../uploads/officer/<?php echo $officer['profile_image']; ?>" 
                                         alt="صورة العون" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                <?php else: ?>
                                    <i class="fas fa-user-shield"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($officer['name']); ?></h1>
                                <p class="lead mb-1">
                                    <i class="fas fa-id-badge me-2"></i>
                                    <?php echo $officer['badge_number']; ?>
                                </p>
                                <p class="mb-0 opacity-75">
                                    <i class="fas fa-star me-2"></i>
                                    <?php echo $officer['rank'] ?? 'غير محدد'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <?php 
                        $status_badge = [
                            'active' => 'admin-badge-success',
                            'inactive' => 'admin-badge-warning',
                            'suspended' => 'admin-badge-danger'
                        ];
                        $status_text = [
                            'active' => 'نشط',
                            'inactive' => 'غير نشط',
                            'suspended' => 'موقوف'
                        ];
                        ?>
                        <span class="admin-badge <?php echo $status_badge[$officer['status']]; ?> fs-6">
                            <?php echo $status_text[$officer['status']]; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-exclamation-triangle text-primary"></i>
                        <div class="stat-number"><?php echo $stats['total_violations'] ?? 0; ?></div>
                        <div class="stat-label">إجمالي المخالفات</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-clock text-warning"></i>
                        <div class="stat-number"><?php echo $stats['pending_violations'] ?? 0; ?></div>
                        <div class="stat-label">مخالفات معلقة</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-check-circle text-success"></i>
                        <div class="stat-number"><?php echo $stats['paid_violations'] ?? 0; ?></div>
                        <div class="stat-label">مخالفات مسددة</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave text-info"></i>
                        <div class="stat-number"><?php echo number_format($stats['total_revenue'] ?? 0, 2); ?> د.ت</div>
                        <div class="stat-label">إجمالي الإيرادات</div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="admin-card">
                <div class="card-body">
                    <ul class="nav nav-tabs" id="officerTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">
                                <i class="fas fa-info-circle me-2"></i>المعلومات الأساسية
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="edit-tab" data-bs-toggle="tab" data-bs-target="#edit" type="button" role="tab">
                                <i class="fas fa-edit me-2"></i>تعديل البيانات
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                                <i class="fas fa-key me-2"></i>كلمة المرور
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="violations-tab" data-bs-toggle="tab" data-bs-target="#violations" type="button" role="tab">
                                <i class="fas fa-list me-2"></i>المخالفات المسجلة
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="officerTabsContent">
                        <!-- معلومات الأساسية -->
                        <div class="tab-pane fade show active" id="info" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <h5 class="card-header">المعلومات الشخصية</h5>
                                        <div class="info-item">
                                            <span class="info-label">الاسم الكامل:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($officer['name']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">رقم الشارة:</span>
                                            <span class="info-value"><?php echo $officer['badge_number']; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">رقم البطاقة (CIN):</span>
                                            <span class="info-value"><?php echo $officer['cin']; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">البريد الإلكتروني:</span>
                                            <span class="info-value">
                                                <?php if (!empty($officer['email'])): ?>
                                                    <a href="mailto:<?php echo $officer['email']; ?>"><?php echo $officer['email']; ?></a>
                                                <?php else: ?>
                                                    <span class="text-muted">غير محدد</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">رقم الهاتف:</span>
                                            <span class="info-value">
                                                <?php if (!empty($officer['phone'])): ?>
                                                    <a href="tel:<?php echo $officer['phone']; ?>"><?php echo $officer['phone']; ?></a>
                                                <?php else: ?>
                                                    <span class="text-muted">غير محدد</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <h5 class="card-header">المعلومات الوظيفية</h5>
                                        <div class="info-item">
                                            <span class="info-label">الرتبة:</span>
                                            <span class="info-value"><?php echo $officer['rank'] ?? 'غير محدد'; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">القسم:</span>
                                            <span class="info-value"><?php echo $officer['department'] ?? 'غير محدد'; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">منطقة العمل:</span>
                                            <span class="info-value"><?php echo $officer['working_region'] ?? 'غير محدد'; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">الحالة:</span>
                                            <span class="info-value">
                                                <span class="admin-badge <?php echo $status_badge[$officer['status']]; ?>">
                                                    <?php echo $status_text[$officer['status']]; ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">آخر دخول:</span>
                                            <span class="info-value">
                                                <?php if (!empty($officer['last_login'])): ?>
                                                    <?php echo formatArabicDate($officer['last_login']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">لم يسجل دخول بعد</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <div class="info-card">
                                        <h5 class="card-header">معلومات النظام</h5>
                                        <div class="info-item">
                                            <span class="info-label">المدير المسؤول:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($officer['admin_name']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">منطقة المدير:</span>
                                            <span class="info-value"><?php echo $officer['admin_region']; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">تاريخ الإنشاء:</span>
                                            <span class="info-value"><?php echo formatArabicDate($officer['created_at']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">آخر تحديث:</span>
                                            <span class="info-value"><?php echo formatArabicDate($officer['updated_at']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- تعديل البيانات -->
                        <div class="tab-pane fade" id="edit" role="tabpanel">
                            <div class="row">
                                <div class="col-md-8">
                                    <form method="POST">
                                        <div class="info-card">
                                            <h5 class="card-header">تعديل بيانات العون</h5>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">الاسم الكامل *</label>
                                                    <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($officer['name']); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">البريد الإلكتروني</label>
                                                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($officer['email'] ?? ''); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">رقم الهاتف</label>
                                                    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($officer['phone'] ?? ''); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">الرتبة</label>
                                                    <input type="text" class="form-control" name="rank" value="<?php echo htmlspecialchars($officer['rank'] ?? ''); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">القسم</label>
                                                    <input type="text" class="form-control" name="department" value="<?php echo htmlspecialchars($officer['department'] ?? ''); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">منطقة العمل</label>
                                                    <input type="text" class="form-control" name="working_region" value="<?php echo htmlspecialchars($officer['working_region'] ?? ''); ?>">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">الحالة</label>
                                                    <select name="status" class="form-select">
                                                        <option value="active" <?php echo $officer['status'] == 'active' ? 'selected' : ''; ?>>نشط</option>
                                                        <option value="inactive" <?php echo $officer['status'] == 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                                                        <option value="suspended" <?php echo $officer['status'] == 'suspended' ? 'selected' : ''; ?>>موقوف</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <button type="submit" name="update_officer" class="btn btn-primary">
                                                    <i class="fas fa-save me-1"></i>حفظ التغييرات
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- كلمة المرور -->
                        <div class="tab-pane fade" id="password" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <form method="POST">
                                        <div class="info-card">
                                            <h5 class="card-header">تغيير كلمة المرور</h5>
                                            <div class="mb-3">
                                                <label class="form-label">كلمة المرور الجديدة *</label>
                                                <input type="password" class="form-control" name="new_password" required minlength="6">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">تأكيد كلمة المرور *</label>
                                                <input type="password" class="form-control" name="confirm_password" required minlength="6">
                                            </div>
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle me-2"></i>
                                                كلمة المرور يجب أن تكون على الأقل 6 أحرف
                                            </div>
                                            <div class="text-end">
                                                <button type="submit" name="change_password" class="btn btn-primary">
                                                    <i class="fas fa-key me-1"></i>تغيير كلمة المرور
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- المخالفات المسجلة -->
                        <div class="tab-pane fade" id="violations" role="tabpanel">
                            <div class="info-card">
                                <h5 class="card-header d-flex justify-content-between align-items-center">
                                    <span>آخر المخالفات المسجلة</span>
                                    <span class="badge bg-primary"><?php echo count($recent_violations); ?> مخالفة</span>
                                </h5>
                                <?php if (empty($recent_violations)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                        <h5 class="text-success fw-bold">لا توجد مخالفات</h5>
                                        <p class="text-muted">لم يسجل العون أي مخالفات حتى الآن.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="admin-table">
                                            <thead>
                                                <tr>
                                                    <th>رقم المخالفة</th>
                                                    <th>المستخدم</th>
                                                    <th>نوع المخالفة</th>
                                                    <th>المبلغ</th>
                                                    <th>الحالة</th>
                                                    <th>التاريخ</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_violations as $violation): ?>
                                                <tr>
                                                    <td>
                                                        <strong class="text-primary"><?php echo $violation['violation_number']; ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($violation['user_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($violation['violation_type']); ?></td>
                                                    <td>
                                                        <span class="badge bg-danger"><?php echo number_format($violation['final_amount'], 2); ?> د.ت</span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $status_badge = [
                                                            'pending' => 'admin-badge-warning',
                                                            'paid' => 'admin-badge-success', 
                                                            'contested' => 'admin-badge-primary'
                                                        ];
                                                        $status_text = [
                                                            'pending' => 'قيد الانتظار',
                                                            'paid' => 'تم الدفع',
                                                            'contested' => 'معترض عليها'
                                                        ];
                                                        ?>
                                                        <span class="admin-badge <?php echo $status_badge[$violation['status']]; ?>">
                                                            <?php echo $status_text[$violation['status']]; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted"><?php echo formatArabicDate($violation['violation_date']); ?></small>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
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

        // تفعيل التبويبات
        const triggerTabList = document.querySelectorAll('#officerTabs button')
        triggerTabList.forEach(triggerEl => {
            const tabTrigger = new bootstrap.Tab(triggerEl)
            triggerEl.addEventListener('click', event => {
                event.preventDefault()
                tabTrigger.show()
            })
        });
    </script>
</body>
</html>