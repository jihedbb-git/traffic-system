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

// جلب بيانات المستخدم
$user_data = getUserData($user_cin);

// جلب مخالفات المستخدم
$violations_query = "SELECT v.*, vt.name as violation_type_name 
                     FROM violations v 
                     JOIN violation_types vt ON v.violation_type_id = vt.id 
                     WHERE v.user_cin = :user_cin 
                     ORDER BY v.violation_date DESC";
$violations_stmt = $db->prepare($violations_query);
$violations_stmt->bindParam(":user_cin", $user_cin);
$violations_stmt->execute();
$violations = $violations_stmt->fetchAll(PDO::FETCH_ASSOC);

// إحصائيات
$total_violations = count($violations);
$pending_count = 0;
$paid_count = 0;
$contested_count = 0;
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
    } elseif ($violation['status'] == 'contested') {
        $contested_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* جميع الأنماط من الكود السابق تبقى كما هي */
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
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }

        .license-card {
            background: rgba(255,255,255,0.95);
            color: #2c3e50;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
        }

        .license-icon {
            font-size: 2rem;
            color: #3498db;
            margin-bottom: 10px;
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

        .progress-container {
            background: #ecf0f1;
            border-radius: 10px;
            height: 8px;
            margin: 12px 0;
            overflow: hidden;
        }

        .progress-bar {
            background: linear-gradient(90deg, #3498db, #2980b9);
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
                                <i class="fas fa-star me-2"></i>مرحباً بعودتك
                            </div>
                            <h1 class="display-6 fw-bold mb-3"><?php echo $user_data['name']; ?></h1>
                            <p class="lead mb-0 opacity-75">نظرة شاملة على مخالفاتك المرورية وحالتها الحالية</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="license-card">
                                <div class="license-icon">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <h6 class="fw-bold mb-1">رخصة القيادة</h6>
                                <h4 class="text-primary fw-bold mb-0"><?php echo $user_data['num_driving']; ?></h4>
                                <small class="text-muted">رقم الرخصة</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="violations.php" class="action-btn">
                    <i class="fas fa-list"></i>
                    <h6 class="mb-1 fw-bold">عرض المخالفات</h6>
                    <small class="text-muted">جميع المخالفات المسجلة</small>
                </a>
                <a href="pay.php" class="action-btn">
                    <i class="fas fa-credit-card"></i>
                    <h6 class="mb-1 fw-bold">دفع مخالفات</h6>
                    <small class="text-muted">سداد المخالفات المستحقة</small>
                </a>
                <a href="appeals.php" class="action-btn">
                    <i class="fas fa-gavel"></i>
                    <h6 class="mb-1 fw-bold">تقديم اعتراض</h6>
                    <small class="text-muted">الاعتراض على المخالفات</small>
                </a>
                <a href="profile.php" class="action-btn">
                    <i class="fas fa-user-edit"></i>
                    <h6 class="mb-1 fw-bold">الملف الشخصي</h6>
                    <small class="text-muted">تعديل البيانات الشخصية</small>
                </a>
            </div>

            <!-- Statistics -->
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-exclamation-triangle"></i>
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
                            <?php if (empty($violations)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h5 class="text-success fw-bold">لا توجد مخالفات</h5>
                                    <p class="text-muted">لا توجد لديك أي مخالفات مرورية مسجلة.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach (array_slice($violations, 0, 5) as $violation): 
                                    $is_urgent = ($violation['status'] == 'pending' && strtotime($violation['due_date']) < strtotime('+3 days'));
                                ?>
                                <div class="violation-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-3">
                                            <strong class="text-primary"><?php echo $violation['violation_number']; ?></strong>
                                            <div class="small text-muted"><?php echo $violation['violation_type_name']; ?></div>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge bg-secondary"><?php echo $violation['vehicle_plate']; ?></span>
                                        </div>
                                        <div class="col-md-2">
                                            <small class="text-muted"><?php echo formatArabicDate($violation['violation_date']); ?></small>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge bg-danger"><?php echo number_format($violation['final_amount'], 2); ?> د.ت</span>
                                        </div>
                                        <div class="col-md-3">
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
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistics Summary -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0 fw-bold">ملخص الإحصائيات</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-bold">مخالفات قيد الانتظار</span>
                                    <span class="text-primary fw-bold"><?php echo $pending_count; ?></span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $total_violations > 0 ? ($pending_count / $total_violations * 100) : 0; ?>%"></div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-bold">مخالفات مدفوعة</span>
                                    <span class="text-success fw-bold"><?php echo $paid_count; ?></span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $total_violations > 0 ? ($paid_count / $total_violations * 100) : 0; ?>%"></div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-bold">معترض عليها</span>
                                    <span class="text-info fw-bold"><?php echo $contested_count; ?></span>
                                </div>
                                <div class="progress-container">
                                    <div class="progress-bar" style="width: <?php echo $total_violations > 0 ? ($contested_count / $total_violations * 100) : 0; ?>%"></div>
                                </div>
                            </div>

                            <div class="text-center pt-3 border-top">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="text-warning fw-bold fs-5"><?php echo $urgent_count; ?></div>
                                        <small class="text-muted">مستعجلة</small>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-info fw-bold fs-5"><?php echo $total_violations > 0 ? number_format(($paid_count / $total_violations) * 100, 1) : 0; ?>%</div>
                                        <small class="text-muted">نسبة الدفع</small>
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
    </script>
</body>
</html>