<?php
// appeals.php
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

// جلب الاعتراضات من قاعدة البيانات
try {
    $query = "
        SELECT 
            a.*,
            v.violation_number,
            v.final_amount,
            v.violation_date,
            vt.name as violation_type_name,
            admin.name as admin_name
        FROM appeals a 
        JOIN violations v ON a.violation_id = v.id 
        JOIN violation_types vt ON v.violation_type_id = vt.id
        LEFT JOIN admins admin ON a.admin_id = admin.id
        WHERE a.user_cin = :user_cin 
        ORDER BY a.created_at DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':user_cin', $user_cin);
    $stmt->execute();
    $appeals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $appeals = [];
    error_log("Appeals error: " . $e->getMessage());
}

// إحصائيات الاعتراضات
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;
$total_amount = 0;

foreach ($appeals as $appeal) {
    if ($appeal['status'] == 'pending') $pending_count++;
    if ($appeal['status'] == 'approved') $approved_count++;
    if ($appeal['status'] == 'rejected') $rejected_count++;
    $total_amount += $appeal['final_amount'];
}

// تحويل حالة الاعتراض إلى العربية
function getAppealStatusArabic($status) {
    switch($status) {
        case 'pending': return 'قيد المراجعة';
        case 'approved': return 'مقبول';
        case 'rejected': return 'مرفوض';
        default: return $status;
    }
}

// تحويل حالة الاعتراض إلى كلاس CSS
function getAppealStatusClass($status) {
    switch($status) {
        case 'pending': return 'warning';
        case 'approved': return 'success';
        case 'rejected': return 'danger';
        default: return 'secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاعتراضات - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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

        .appeal-item {
            padding: 18px 20px;
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.3s ease;
        }

        .appeal-item:hover {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.05) 0%, rgba(52, 152, 219, 0.02) 100%);
            transform: translateX(-5px);
        }

        .appeal-item:last-child {
            border-bottom: none;
        }

        .appeal-reason {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .no-data i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #bdc3c7;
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
                                <i class="fas fa-gavel me-2"></i>إدارة الاعتراضات
                            </div>
                            <h1 class="display-6 fw-bold mb-3">اعتراضاتي على المخالفات</h1>
                            <p class="lead mb-0 opacity-75">عرض وتتبع جميع اعتراضاتك على المخالفات المرورية</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex gap-3 justify-content-end">
                                <a href="violations.php" class="action-btn">
                                    <i class="fas fa-list fa-2x mb-2"></i>
                                    <h6 class="mb-1 fw-bold">المخالفات</h6>
                                    <small class="text-muted">عرض جميع المخالفات</small>
                                </a>
                                <button class="action-btn" onclick="window.print()">
                                    <i class="fas fa-print fa-2x mb-2"></i>
                                    <h6 class="mb-1 fw-bold">طباعة</h6>
                                    <small class="text-muted">طباعة كشف الاعتراضات</small>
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
                        <div class="stat-number"><?php echo count($appeals); ?></div>
                        <div class="stat-label">إجمالي الاعتراضات</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <div class="stat-number"><?php echo $pending_count; ?></div>
                        <div class="stat-label">قيد المراجعة</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-check-circle"></i>
                        <div class="stat-number"><?php echo $approved_count; ?></div>
                        <div class="stat-label">مقبولة</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-times-circle"></i>
                        <div class="stat-number"><?php echo $rejected_count; ?></div>
                        <div class="stat-label">مرفوضة</div>
                    </div>
                </div>
            </div>

            <!-- Appeals List -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">قائمة الاعتراضات</h5>
                            <span class="badge bg-primary"><?php echo count($appeals); ?> اعتراض</span>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($appeals)): ?>
                                <div class="no-data">
                                    <i class="fas fa-inbox"></i>
                                    <h5 class="fw-bold">لا توجد اعتراضات</h5>
                                    <p class="text-muted">لم تقم بتقديم أي اعتراضات على المخالفات حتى الآن.</p>
                                    <a href="violations.php" class="btn btn-primary mt-3">
                                        <i class="fas fa-list me-2"></i>عرض المخالفات
                                    </a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($appeals as $appeal): ?>
                                <div class="appeal-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-2">
                                            <strong class="text-primary"><?php echo $appeal['violation_number']; ?></strong>
                                            <div class="small text-muted"><?php echo $appeal['violation_type_name']; ?></div>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge bg-secondary">د.ت <?php echo number_format($appeal['final_amount'], 2); ?></span>
                                        </div>
                                        <div class="col-md-2">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('Y-m-d', strtotime($appeal['violation_date'])); ?>
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('Y-m-d', strtotime($appeal['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-3">
                                            <span class="appeal-reason" title="<?php echo htmlspecialchars($appeal['appeal_reason']); ?>">
                                                <?php echo htmlspecialchars($appeal['appeal_reason']); ?>
                                            </span>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge bg-<?php echo getAppealStatusClass($appeal['status']); ?>">
                                                <?php echo getAppealStatusArabic($appeal['status']); ?>
                                            </span>
                                            <?php if ($appeal['admin_notes']): ?>
                                                <br>
                                                <small class="text-muted mt-1 d-block" title="<?php echo htmlspecialchars($appeal['admin_notes']); ?>">
                                                    <?php echo substr($appeal['admin_notes'], 0, 30) . '...'; ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-1">
                                            <div class="d-flex gap-1">
                                                <button class="btn btn-info btn-sm" onclick="viewAppeal(<?php echo $appeal['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($appeal['status'] == 'pending'): ?>
                                                    <button class="btn btn-warning btn-sm" onclick="editAppeal(<?php echo $appeal['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                <?php endif; ?>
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

        function viewAppeal(appealId) {
            alert('عرض تفاصيل الاعتراض رقم: ' + appealId);
            // window.open('appeal_details.php?id=' + appealId, '_blank', 'width=1000,height=700');
        }

        function editAppeal(appealId) {
            const reason = prompt('الرجاء إدخال سبب الاعتراض الجديد:');
            if (reason) {
                alert('تم تحديث الاعتراض بنجاح!');
            }
        }
    </script>
</body>
</html>