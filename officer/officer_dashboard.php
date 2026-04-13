<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isOfficer()) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$officer_id = $_SESSION['officer_id'];

// إحصائيات العون
$stats_query = "
    SELECT 
        COUNT(*) as total_violations,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_violations,
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_violations,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN final_amount ELSE 0 END), 0) as total_revenue
    FROM violations 
    WHERE officer_id = :officer_id
";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":officer_id", $officer_id);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// آخر المخالفات
$recent_violations_query = "
    SELECT v.*, u.name as user_name, vt.name as violation_type_name 
    FROM violations v 
    JOIN users u ON v.user_cin = u.cin 
    JOIN violation_types vt ON v.violation_type_id = vt.id 
    WHERE v.officer_id = :officer_id 
    ORDER BY v.created_at DESC 
    LIMIT 5
";

$recent_stmt = $db->prepare($recent_violations_query);
$recent_stmt->bindParam(":officer_id", $officer_id);
$recent_stmt->execute();
$recent_violations = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة العون - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="css/officer-style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* تنسيقات مخصصة للوحة التحكم */
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            transition: margin-right 0.3s ease;
        }

        body.sidebar-expanded {
            margin-right: 280px;
        }

        .main-content {
            min-height: 100vh;
            padding: 0;
            margin: 0;
            width: 100%;
            transition: all 0.3s ease;
        }

        .main-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .dashboard-content {
            padding: 30px;
            width: 100%;
            box-sizing: border-box;
        }

        .welcome-section {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            box-sizing: border-box;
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
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(255,255,255,0.2);
        }

        .welcome-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .action-btn {
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.3);
            color: white;
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            backdrop-filter: blur(10px);
        }

        .action-btn:hover {
            background: rgba(255,255,255,0.3);
            border-color: rgba(255,255,255,0.5);
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
            box-shadow: 0 5px 15px rgba(255,255,255,0.2);
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            border-top: 4px solid #28a745;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .quick-action-btn {
            background: white;
            border: none;
            border-radius: 10px;
            padding: 30px 20px;
            text-align: center;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: #333;
            display: block;
        }

        .quick-action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            color: #333;
            text-decoration: none;
        }

        .quick-action-btn i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #28a745;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .table-card .card-header {
            border-bottom: none;
            padding: 20px 25px;
        }

        .table-card .card-body {
            padding: 0;
        }

        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            width: 100%;
        }

        .table th {
            background: #28a745;
            color: white;
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table td {
            padding: 12px 15px;
            vertical-align: middle;
            border-color: #e9ecef;
        }

        @media (max-width: 768px) {
            .dashboard-content {
                padding: 20px 15px;
            }
            
            .welcome-section {
                padding: 25px 20px;
            }
            
            .welcome-section h1 {
                font-size: 1.8rem !important;
            }
            
            .welcome-actions {
                justify-content: center;
                margin-top: 20px;
            }
            
            .action-btn {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .main-header {
                padding: 15px 20px;
            }
            
            body.sidebar-expanded {
                margin-right: 0;
            }
        }

        @media (max-width: 576px) {
            .dashboard-content {
                padding: 15px 10px;
            }
            
            .welcome-section {
                padding: 20px 15px;
            }
            
            .welcome-section h1 {
                font-size: 1.5rem !important;
            }
        }
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <?php include 'sidebar.php'; ?>

    <!-- المحتوى الرئيسي -->
    <div class="main-content">
        <!-- Header -->
        <header class="main-header">
            <div class="d-flex justify-content-between align-items-center">
                <button class="btn btn-outline-success" onclick="toggleSidebar()">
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
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة تحكم العون
                            </div>
                            <h1 class="display-6 fw-bold mb-3">مرحباً بك، <?php echo $_SESSION['user_name']; ?></h1>
                            <p class="lead mb-0 opacity-75">إحصائيات وأداء المخالفات المرورية المسجلة</p>
                            <div class="mt-3">
                                <small class="opacity-75">
                                    <i class="fas fa-id-badge me-1"></i> رقم الشارة: <?php echo $_SESSION['badge_number']; ?> | 
                                    <i class="fas fa-star me-1"></i> الرتبة: <?php echo $_SESSION['officer_rank']; ?>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="welcome-actions justify-content-end">
                                <a href="add_violation.php" class="action-btn">
                                    <i class="fas fa-plus-circle"></i>
                                    إضافة مخالفة
                                </a>
                                <a href="my_violations.php" class="action-btn">
                                    <i class="fas fa-list"></i>
                                    مخالفاتي
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- الإحصائيات -->
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                        <h3 class="text-warning"><?php echo $stats['total_violations'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">إجمالي المخالفات</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-clock text-info"></i>
                        <h3 class="text-info"><?php echo $stats['pending_violations'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">قيد الانتظار</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-check-circle text-success"></i>
                        <h3 class="text-success"><?php echo $stats['paid_violations'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">مدفوعة</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave text-danger"></i>
                        <h3 class="text-danger"><?php echo number_format($stats['total_revenue'] ?? 0, 2); ?> د.ت</h3>
                        <p class="text-muted mb-0">إجمالي الإيرادات</p>
                    </div>
                </div>
            </div>

            <!-- الإجراءات السريعة -->
            <div class="quick-actions">
                <a href="add_violation.php" class="quick-action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <h4 class="mb-2">إضافة مخالفة جديدة</h4>
                    <p class="text-muted mb-0">تسجيل مخالفة مرورية جديدة</p>
                </a>
                <a href="my_violations.php" class="quick-action-btn">
                    <i class="fas fa-list"></i>
                    <h4 class="mb-2">مخالفاتي المسجلة</h4>
                    <p class="text-muted mb-0">عرض المخالفات التي سجلتها</p>
                </a>
                <a href="profile.php" class="quick-action-btn">
                    <i class="fas fa-user-cog"></i>
                    <h4 class="mb-2">الملف الشخصي</h4>
                    <p class="text-muted mb-0">تعديل بياناتك الشخصية</p>
                </a>
            </div>

            <!-- آخر المخالفات -->
            <div class="card table-card">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history me-2"></i>
                        آخر المخالفات المسجلة
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_violations)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>رقم المخالفة</th>
                                        <th>المستخدم</th>
                                        <th>نوع المخالفة</th>
                                        <th>التاريخ</th>
                                        <th>المبلغ</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_violations as $violation): ?>
                                    <tr>
                                        <td><strong><?php echo $violation['violation_number']; ?></strong></td>
                                        <td><?php echo $violation['user_name']; ?></td>
                                        <td><?php echo $violation['violation_type_name']; ?></td>
                                        <td><?php echo formatArabicDate($violation['violation_date']); ?></td>
                                        <td>
                                            <span class="badge bg-danger">
                                                <?php echo number_format($violation['final_amount'], 2); ?> د.ت
                                            </span>
                                        </td>
                                        <td><?php echo getStatusBadge($violation['status']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد مخالفات مسجلة حتى الآن</p>
                            <a href="add_violation.php" class="btn btn-success">إضافة أول مخالفة</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const body = document.body;
            
            sidebar.classList.toggle('expanded');
            body.classList.toggle('sidebar-expanded');
        }

        // إغلاق الشريط عند النقر خارجيه (للهواتف)
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuButton = document.querySelector('.btn-outline-success');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuButton.contains(event.target)) {
                    sidebar.classList.remove('expanded');
                    document.body.classList.remove('sidebar-expanded');
                }
            }
        });

        // إغلاق الشريط عند تغيير حجم النافذة
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.remove('expanded');
                document.body.classList.remove('sidebar-expanded');
            }
        });
    </script>
</body>
</html>