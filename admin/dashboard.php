<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// إحصائيات النظام
$stats = [];

// عدد المستخدمين
$users_query = "SELECT COUNT(*) as count FROM users";
$users_stmt = $db->query($users_query);
$stats['total_users'] = $users_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// عدد الأعوان
$officers_query = "SELECT COUNT(*) as count FROM officers WHERE status = 'active'";
$officers_stmt = $db->query($officers_query);
$stats['total_officers'] = $officers_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// عدد المخالفات
$violations_query = "SELECT COUNT(*) as count FROM violations";
$violations_stmt = $db->query($violations_query);
$stats['total_violations'] = $violations_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// المخالفات المعلقة
$pending_query = "SELECT COUNT(*) as count FROM violations WHERE status = 'pending'";
$pending_stmt = $db->query($pending_query);
$stats['pending_violations'] = $pending_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// إجمالي المبالغ المحصلة
$revenue_query = "SELECT SUM(final_amount) as total FROM violations WHERE status = 'paid'";
$revenue_stmt = $db->query($revenue_query);
$stats['total_revenue'] = $revenue_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// المخالفات الحديثة
$recent_violations_query = "SELECT v.*, u.name as user_name, vt.name as violation_type 
                           FROM violations v 
                           JOIN users u ON v.user_cin = u.cin 
                           JOIN violation_types vt ON v.violation_type_id = vt.id 
                           ORDER BY v.created_at DESC LIMIT 5";
$recent_violations_stmt = $db->query($recent_violations_query);
$recent_violations = $recent_violations_stmt->fetchAll(PDO::FETCH_ASSOC);

// المستخدمين الجدد
$new_users_query = "SELECT * FROM users ORDER BY created_at DESC LIMIT 5";
$new_users_stmt = $db->query($new_users_query);
$new_users = $new_users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
   <style>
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
            background: #2A9D8F;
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
            background: #264653;
            border-bottom: 1px solid #1D7874;
        }

        .user-info {
            text-align: center;
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #E76F51, #F4A261);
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
            color: #E9C46A;
            padding: 12px 25px;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover, .nav-link.active {
            background: linear-gradient(90deg, rgba(231, 111, 81, 0.1) 0%, rgba(244, 162, 97, 0.2) 100%);
            color: white;
            border-right: 3px solid #E76F51;
            transform: translateX(-5px);
        }

        .nav-link::before {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: #E76F51;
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
            color: #264653;
            cursor: pointer;
            display: flex !important;
            align-items: center;
            transition: color 0.3s ease;
        }

        .menu-toggle:hover {
            color: #E76F51;
        }

        .dashboard-content {
            padding: 30px;
            min-height: calc(100vh - 80px);
        }

        .welcome-section {
            background: linear-gradient(135deg, #264653, #2A9D8F);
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
            background: linear-gradient(135deg, #E76F51, #F4A261);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(231, 111, 81, 0.3);
        }

        .license-card {
            background: rgba(255,255,255,0.95);
            color: #264653;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
        }

        .license-icon {
            font-size: 2rem;
            color: #2A9D8F;
            margin-bottom: 10px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 4px solid #2A9D8F;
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
            background: linear-gradient(90deg, #2A9D8F, #1D7874);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .stat-card i {
            font-size: 2.2rem;
            margin-bottom: 15px;
            color: #2A9D8F;
            background: linear-gradient(135deg, #2A9D8F, #1D7874);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: #264653;
            margin-bottom: 5px;
            background: linear-gradient(135deg, #264653, #2A9D8F);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-label {
            color: #6c757d;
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
            color: #264653;
            border-radius: 12px 12px 0 0 !important;
        }

        .violation-item {
            padding: 18px 20px;
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.3s ease;
        }

        .violation-item:hover {
            background: linear-gradient(90deg, rgba(42, 157, 143, 0.05) 0%, rgba(231, 111, 81, 0.02) 100%);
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
            background: linear-gradient(135deg, #FFE8D6, #FEC89A);
            color: #E76F51;
            border-color: #FEC89A;
        }
        .badge-paid { 
            background: linear-gradient(135deg, #D8F3DC, #95D5B2);
            color: #1B4332;
            border-color: #95D5B2;
        }
        .badge-contested { 
            background: linear-gradient(135deg, #E2EAFC, #ABC4FF);
            color: #2A6F97;
            border-color: #ABC4FF;
        }
        .badge-urgent { 
            background: linear-gradient(135deg, #FFCCD5, #FF8FA3);
            color: #A4133C;
            border-color: #FF8FA3;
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
            color: #264653;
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
            background: linear-gradient(90deg, #2A9D8F, #E76F51);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-btn:hover {
            border-color: #2A9D8F;
            transform: translateY(-5px);
            text-decoration: none;
            color: #264653;
            box-shadow: 0 10px 25px rgba(42, 157, 143, 0.15);
        }

        .action-btn:hover::before {
            transform: scaleX(1);
        }

        .action-btn i {
            font-size: 2rem;
            background: linear-gradient(135deg, #2A9D8F, #E76F51);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 12px;
            transition: transform 0.3s ease;
        }

        .action-btn:hover i {
            transform: scale(1.1);
        }

        .progress-container {
            background: #e9ecef;
            border-radius: 10px;
            height: 8px;
            margin: 12px 0;
            overflow: hidden;
        }

        .progress-bar {
            background: linear-gradient(90deg, #2A9D8F, #E76F51);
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
    </style></head>
<body class="admin-body">
    <?php include 'sidebar_admin.php'; ?>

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
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-1"></i>
                            <?php echo $_SESSION['user_name']; ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-cog me-2"></i>الملف الشخصي</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>الإعدادات</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج</a></li>
                        </ul>
                    </div>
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
                                <i class="fas fa-shield-alt me-2"></i>لوحة تحكم المدير
                            </div>
                            <h1 class="display-6 fw-bold mb-3">مرحباً، <?php echo $_SESSION['user_name']; ?></h1>
                            <p class="lead mb-0 opacity-75">نظرة شاملة على إحصائيات النظام وأدائه</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="license-card">
                                <div class="license-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <h6 class="fw-bold mb-1">منطقة العمل</h6>
                                <h4 class="text-primary fw-bold mb-0"><?php echo $_SESSION['admin_region']; ?></h4>
                                <small class="text-muted">المنطقة المسؤول عنها</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="violations.php" class="action-btn">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h6 class="mb-1 fw-bold">إدارة المخالفات</h6>
                    <small class="text-muted">عرض وإدارة جميع المخالفات</small>
                </a>
                <a href="add_violation.php" class="action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <h6 class="mb-1 fw-bold">إضافة مخالفة</h6>
                    <small class="text-muted">تسجيل مخالفة جديدة</small>
                </a>
                <a href="users.php" class="action-btn">
                    <i class="fas fa-users"></i>
                    <h6 class="mb-1 fw-bold">إدارة المستخدمين</h6>
                    <small class="text-muted">عرض وإدارة المستخدمين</small>
                </a>
                <a href="manage_officers.php" class="action-btn">
                    <i class="fas fa-user-shield"></i>
                    <h6 class="mb-1 fw-bold">إدارة الأعوان</h6>
                    <small class="text-muted">إدارة أعوان المرور</small>
                </a>
            </div>

            <!-- Statistics -->
            <div class="row">
                <div class="col-md-2 col-6">
                    <div class="stat-card">
                        <i class="fas fa-users"></i>
                        <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stat-label">إجمالي المستخدمين</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stat-card">
                        <i class="fas fa-user-shield"></i>
                        <div class="stat-number"><?php echo $stats['total_officers']; ?></div>
                        <div class="stat-label">الأعوان النشطين</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stat-card">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div class="stat-number"><?php echo $stats['total_violations']; ?></div>
                        <div class="stat-label">إجمالي المخالفات</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <div class="stat-number"><?php echo $stats['pending_violations']; ?></div>
                        <div class="stat-label">مخالفات معلقة</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave"></i>
                        <div class="stat-number"><?php echo number_format($stats['total_revenue'], 2); ?> د.ت</div>
                        <div class="stat-label">إجمالي الإيرادات</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stat-card">
                        <i class="fas fa-chart-line"></i>
                        <div class="stat-number"><?php echo $stats['total_violations'] > 0 ? round(($stats['pending_violations'] / $stats['total_violations']) * 100, 1) : 0; ?>%</div>
                        <div class="stat-label">نسبة المعلقة</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Recent Violations -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">أحدث المخالفات</h5>
                            <a href="violations.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-list me-1"></i>عرض الكل
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recent_violations)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h5 class="text-success fw-bold">لا توجد مخالفات</h5>
                                    <p class="text-muted">لا توجد أي مخالفات مسجلة في النظام.</p>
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

                <!-- Recent Users & Stats -->
                <div class="col-lg-4">
                    <!-- Recent Users -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">المستخدمين الجدد</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($new_users)): ?>
                                <div class="text-center py-3">
                                    <p class="text-muted">لا يوجد مستخدمين جدد</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($new_users as $user): ?>
                                <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                                    <div class="user-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($user['name']); ?></h6>
                                        <small class="text-muted"><?php echo $user['cin']; ?></small>
                                    </div>
                                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></small>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- System Status -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">حالة النظام</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>المخالفات المعلقة</span>
                                    <span class="fw-bold"><?php echo $stats['pending_violations']; ?></span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $stats['total_violations'] > 0 ? ($stats['pending_violations'] / $stats['total_violations'] * 100) : 0; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>المخالفات المسددة</span>
                                    <span class="fw-bold"><?php echo $stats['total_violations'] - $stats['pending_violations']; ?></span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $stats['total_violations'] > 0 ? (($stats['total_violations'] - $stats['pending_violations']) / $stats['total_violations'] * 100) : 0; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="text-center pt-3 border-top">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="text-primary fw-bold fs-5"><?php echo $stats['total_users']; ?></div>
                                        <small class="text-muted">مستخدم</small>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-success fw-bold fs-5"><?php echo $stats['total_officers']; ?></div>
                                        <small class="text-muted">عون</small>
                                    </div>
                                </div>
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

        // Smooth scrolling for the entire page
        document.addEventListener('DOMContentLoaded', function() {
            // Enable smooth scrolling
            document.documentElement.style.scrollBehavior = 'smooth';
            
            // Add loading animations
            const cards = document.querySelectorAll('.stat-card, .action-btn');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in');
            });
        });

        // Add fade-in animation
        const style = document.createElement('style');
        style.textContent = `
            .fade-in {
                animation: fadeInUp 0.6s ease-out forwards;
                opacity: 0;
            }
            
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>