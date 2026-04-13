<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// البحث والتصفية
$search = $_GET['search'] ?? '';
$user_type = $_GET['user_type'] ?? '';

// بناء الاستعلام
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE :search OR cin LIKE :search OR email LIKE :search OR phone LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($user_type)) {
    $query .= " AND user_type = :user_type";
    $params[':user_type'] = $user_type;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - <?php echo SITE_NAME; ?></title>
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
                <h4 class="mb-0">إدارة المستخدمين</h4>
            </div>
        </header>

        <div class="dashboard-content">
            <!-- Search and Filter Section -->
            <div class="admin-card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <div class="admin-search-box">
                                <input type="text" name="search" class="form-control admin-search-input" 
                                       placeholder="ابحث بالاسم، CIN، البريد الإلكتروني، أو الهاتف..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="admin-search-btn">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select name="user_type" class="form-select">
                                <option value="">جميع الأنواع</option>
                                <option value="citizen" <?php echo $user_type == 'citizen' ? 'selected' : ''; ?>>مواطن</option>
                                <option value="driver" <?php echo $user_type == 'driver' ? 'selected' : ''; ?>>سائق</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i>تصفية
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Users Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-users"></i>
                        <div class="admin-stat-number"><?php echo count($users); ?></div>
                        <div class="admin-stat-label">إجمالي المستخدمين</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-user-tie"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($users, function($user) { return $user['user_type'] === 'driver'; })); ?>
                        </div>
                        <div class="admin-stat-label">سائقين</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-user"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($users, function($user) { return $user['user_type'] === 'citizen'; })); ?>
                        </div>
                        <div class="admin-stat-label">مواطنين</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-calendar-check"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($users, function($user) { 
                                return strtotime($user['created_at']) >= strtotime('-30 days'); 
                            })); ?>
                        </div>
                        <div class="admin-stat-label">مستخدمين جدد (30 يوم)</div>
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="admin-card">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">المستخدمين (<?php echo count($users); ?>)</h5>
                    <div>
                        <a href="export_users.php" class="btn btn-outline-info btn-sm me-2">
                            <i class="fas fa-download me-1"></i>تصدير
                        </a>
                        
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted fw-bold">لا يوجد مستخدمين</h5>
                            <p class="text-muted">لم يتم العثور على مستخدمين مطابقين لمعايير البحث.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>المستخدم</th>
                                        <th>رقم البطاقة</th>
                                        <th>رخصة القيادة</th>
                                        <th>البريد الإلكتروني</th>
                                        <th>الهاتف</th>
                                        <th>النوع</th>
                                        <th>تاريخ التسجيل</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                    <?php if (!empty($user['profile_image'])): ?>
                                                        <img src="../uploads/profiles/<?php echo $user['profile_image']; ?>" 
                                                             alt="صورة المستخدم" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                                    <?php else: ?>
                                                        <i class="fas fa-user"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $user['cin']; ?></td>
                                        <td>
                                            <?php if (!empty($user['num_driving'])): ?>
                                                <span class="badge bg-info"><?php echo $user['num_driving']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($user['email'])): ?>
                                                <a href="mailto:<?php echo $user['email']; ?>" class="text-decoration-none">
                                                    <?php echo $user['email']; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($user['phone'])): ?>
                                                <a href="tel:<?php echo $user['phone']; ?>" class="text-decoration-none">
                                                    <?php echo $user['phone']; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="admin-badge <?php echo $user['user_type'] === 'driver' ? 'admin-badge-primary' : 'admin-badge-success'; ?>">
                                                <?php echo $user['user_type'] === 'driver' ? 'سائق' : 'مواطن'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo formatArabicDate($user['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <span class="admin-badge admin-badge-success">
                                                <i class="fas fa-check me-1"></i>نشط
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="user_details.php?id=<?php echo $user['cin']; ?>" 
                                                   class="btn btn-outline-primary" title="عرض التفاصيل">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <button class="btn btn-outline-danger" 
                                                        onclick="confirmDelete('<?php echo $user['cin']; ?>', 'user')" 
                                                        title="حذف">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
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

        function confirmDelete(id, type) {
            if (confirm('هل أنت متأكد من حذف هذا المستخدم؟ سيتم حذف جميع البيانات المرتبطة به.')) {
                window.location.href = 'delete_user.php?id=' + id;
            }
        }
    </script>
</body>
</html>