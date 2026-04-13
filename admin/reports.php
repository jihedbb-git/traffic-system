<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// الفترة الزمنية
$period = $_GET['period'] ?? 'monthly'; // monthly, quarterly, yearly
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// إحصائيات المخالفات
$violations_stats_query = "
    SELECT 
        COUNT(*) as total_violations,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_violations,
        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_violations,
        SUM(CASE WHEN status = 'contested' THEN 1 ELSE 0 END) as contested_violations,
        SUM(final_amount) as total_amount,
        SUM(CASE WHEN status = 'paid' THEN final_amount ELSE 0 END) as paid_amount
    FROM violations 
    WHERE violation_date BETWEEN :start_date AND :end_date
";

$violations_stats_stmt = $db->prepare($violations_stats_query);
$violations_stats_stmt->bindParam(":start_date", $start_date);
$violations_stats_stmt->bindParam(":end_date", $end_date);
$violations_stats_stmt->execute();
$violations_stats = $violations_stats_stmt->fetch(PDO::FETCH_ASSOC);

// المخالفات حسب النوع
$violations_by_type_query = "
    SELECT vt.name, COUNT(*) as count, SUM(v.final_amount) as amount
    FROM violations v
    JOIN violation_types vt ON v.violation_type_id = vt.id
    WHERE v.violation_date BETWEEN :start_date AND :end_date
    GROUP BY vt.name
    ORDER BY count DESC
";

$violations_by_type_stmt = $db->prepare($violations_by_type_query);
$violations_by_type_stmt->bindParam(":start_date", $start_date);
$violations_by_type_stmt->bindParam(":end_date", $end_date);
$violations_by_type_stmt->execute();
$violations_by_type = $violations_by_type_stmt->fetchAll(PDO::FETCH_ASSOC);

// المخالفات الشهرية للرسم البياني
$monthly_violations_query = "
    SELECT 
        DATE_FORMAT(violation_date, '%Y-%m') as month,
        COUNT(*) as count,
        SUM(final_amount) as amount
    FROM violations 
    WHERE violation_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(violation_date, '%Y-%m')
    ORDER BY month
";

$monthly_violations_stmt = $db->query($monthly_violations_query);
$monthly_violations = $monthly_violations_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير والإحصائيات - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <h4 class="mb-0">التقارير والإحصائيات</h4>
            </div>
        </header>

        <div class="dashboard-content">
            <!-- Filter Section -->
            <div class="admin-card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="period" class="form-label">الفترة</label>
                            <select name="period" id="period" class="form-select" onchange="updateDateRange()">
                                <option value="monthly" <?php echo $period == 'monthly' ? 'selected' : ''; ?>>شهري</option>
                                <option value="quarterly" <?php echo $period == 'quarterly' ? 'selected' : ''; ?>>ربع سنوي</option>
                                <option value="yearly" <?php echo $period == 'yearly' ? 'selected' : ''; ?>>سنوي</option>
                                <option value="custom">مخصص</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">من تاريخ</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" 
                                   value="<?php echo $start_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">إلى تاريخ</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" 
                                   value="<?php echo $end_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-chart-bar me-1"></i>عرض التقارير
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-md-2 col-6">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div class="admin-stat-number"><?php echo $violations_stats['total_violations'] ?? 0; ?></div>
                        <div class="admin-stat-label">إجمالي المخالفات</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-clock"></i>
                        <div class="admin-stat-number"><?php echo $violations_stats['pending_violations'] ?? 0; ?></div>
                        <div class="admin-stat-label">معلقة</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-check-circle"></i>
                        <div class="admin-stat-number"><?php echo $violations_stats['paid_violations'] ?? 0; ?></div>
                        <div class="admin-stat-label">مسددة</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-gavel"></i>
                        <div class="admin-stat-number"><?php echo $violations_stats['contested_violations'] ?? 0; ?></div>
                        <div class="admin-stat-label">معترض عليها</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-money-bill-wave"></i>
                        <div class="admin-stat-number"><?php echo number_format($violations_stats['total_amount'] ?? 0, 2); ?> د.ت</div>
                        <div class="admin-stat-label">إجمالي المبالغ</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-coins"></i>
                        <div class="admin-stat-number"><?php echo number_format($violations_stats['paid_amount'] ?? 0, 2); ?> د.ت</div>
                        <div class="admin-stat-label">المبالغ المسددة</div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row mb-4">
                <!-- Violations Status Chart -->
                <div class="col-lg-6">
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h5 class="mb-0 fw-bold">حالة المخالفات</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="violationsStatusChart" height="250"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Monthly Violations Chart -->
                <div class="col-lg-6">
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h5 class="mb-0 fw-bold">المخالفات الشهرية (12 شهر)</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyViolationsChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Violations by Type -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h5 class="mb-0 fw-bold">المخالفات حسب النوع</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>نوع المخالفة</th>
                                            <th>عدد المخالفات</th>
                                            <th>النسبة</th>
                                            <th>إجمالي المبلغ</th>
                                            <th>متوسط المبلغ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($violations_by_type as $type): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($type['name']); ?></td>
                                            <td>
                                                <span class="fw-bold"><?php echo $type['count']; ?></span>
                                            </td>
                                            <td>
                                                <?php 
                                                $percentage = $violations_stats['total_violations'] > 0 ? 
                                                    ($type['count'] / $violations_stats['total_violations'] * 100) : 0;
                                                ?>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-primary" style="width: <?php echo $percentage; ?>%">
                                                        <?php echo round($percentage, 1); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-success fw-bold"><?php echo number_format($type['amount'], 2); ?> د.ت</span>
                                            </td>
                                            <td>
                                                <span class="text-info"><?php echo number_format($type['amount'] / $type['count'], 2); ?> د.ت</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="col-lg-4">
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h5 class="mb-0 fw-bold">إحصائيات سريعة</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>معدل السداد</span>
                                    <span class="fw-bold">
                                        <?php 
                                        $payment_rate = $violations_stats['total_violations'] > 0 ? 
                                            ($violations_stats['paid_violations'] / $violations_stats['total_violations'] * 100) : 0;
                                        echo round($payment_rate, 1); ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" style="width: <?php echo $payment_rate; ?>%"></div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>معدل الاعتراض</span>
                                    <span class="fw-bold">
                                        <?php 
                                        $contest_rate = $violations_stats['total_violations'] > 0 ? 
                                            ($violations_stats['contested_violations'] / $violations_stats['total_violations'] * 100) : 0;
                                        echo round($contest_rate, 1); ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-warning" style="width: <?php echo $contest_rate; ?>%"></div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>متوسط المبلغ</span>
                                    <span class="fw-bold text-primary">
                                        <?php 
                                        $avg_amount = $violations_stats['total_violations'] > 0 ? 
                                            ($violations_stats['total_amount'] / $violations_stats['total_violations']) : 0;
                                        echo number_format($avg_amount, 2); ?> د.ت
                                    </span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>فعالية التحصيل</span>
                                    <span class="fw-bold text-info">
                                        <?php 
                                        $collection_rate = $violations_stats['total_amount'] > 0 ? 
                                            ($violations_stats['paid_amount'] / $violations_stats['total_amount'] * 100) : 0;
                                        echo round($collection_rate, 1); ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-info" style="width: <?php echo $collection_rate; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Export Options -->
                    <div class="admin-card mt-4">
                        <div class="card-body text-center">
                            <h6 class="fw-bold mb-3">تصدير التقارير</h6>
                            <div class="d-grid gap-2">
                                <a href="export_report.php?type=violations&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                                   class="btn btn-outline-primary">
                                    <i class="fas fa-file-excel me-2"></i>تصدير إلى Excel
                                </a>
                                <a href="export_report.php?type=violations&format=pdf&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                                   class="btn btn-outline-danger">
                                    <i class="fas fa-file-pdf me-2"></i>تصدير إلى PDF
                                </a>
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

        function updateDateRange() {
            const period = document.getElementById('period').value;
            const now = new Date();
            let startDate, endDate;

            if (period === 'monthly') {
                startDate = new Date(now.getFullYear(), now.getMonth(), 1);
                endDate = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            } else if (period === 'quarterly') {
                const quarter = Math.floor(now.getMonth() / 3);
                startDate = new Date(now.getFullYear(), quarter * 3, 1);
                endDate = new Date(now.getFullYear(), (quarter + 1) * 3, 0);
            } else if (period === 'yearly') {
                startDate = new Date(now.getFullYear(), 0, 1);
                endDate = new Date(now.getFullYear(), 11, 31);
            } else {
                // Custom - don't change dates
                return;
            }

            document.getElementById('start_date').value = startDate.toISOString().split('T')[0];
            document.getElementById('end_date').value = endDate.toISOString().split('T')[0];
        }

        // Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Violations Status Chart
            const statusCtx = document.getElementById('violationsStatusChart').getContext('2d');
            const statusChart = new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['مسددة', 'معلقة', 'معترض عليها'],
                    datasets: [{
                        data: [
                            <?php echo $violations_stats['paid_violations'] ?? 0; ?>,
                            <?php echo $violations_stats['pending_violations'] ?? 0; ?>,
                            <?php echo $violations_stats['contested_violations'] ?? 0; ?>
                        ],
                        backgroundColor: [
                            '#28a745',
                            '#ffc107',
                            '#17a2b8'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Monthly Violations Chart
            const monthlyCtx = document.getElementById('monthlyViolationsChart').getContext('2d');
            const monthlyChart = new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: [
                        <?php 
                        $labels = [];
                        foreach ($monthly_violations as $data) {
                            $labels[] = "'" . $data['month'] . "'";
                        }
                        echo implode(', ', $labels);
                        ?>
                    ],
                    datasets: [{
                        label: 'عدد المخالفات',
                        data: [
                            <?php 
                            $counts = [];
                            foreach ($monthly_violations as $data) {
                                $counts[] = $data['count'];
                            }
                            echo implode(', ', $counts);
                            ?>
                        ],
                        borderColor: '#3498db',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>