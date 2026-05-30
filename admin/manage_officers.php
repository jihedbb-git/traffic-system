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
$status_filter = $_GET['status'] ?? 'active';

// بناء الاستعلام
$query = "SELECT o.*, a.name as admin_name, a.region as admin_region 
          FROM officers o 
          LEFT JOIN admins a ON o.admin_id = a.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (o.name LIKE :search OR o.badge_number LIKE :search OR o.cin LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND o.status = :status";
    $params[':status'] = $status_filter;
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$officers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

// معالجة تغيير الحالة
if (isset($_POST['change_status'])) {
    try {
        $officer_id = filter_input(INPUT_POST, 'officer_id', FILTER_VALIDATE_INT);
        $new_status = sanitizeInput($_POST['new_status'] ?? '');
        
        $allowed_statuses = ['active', 'inactive', 'suspended'];
        if (!$officer_id || $officer_id <= 0) {
            $error = "معرف العون غير صالح";
        } elseif (!in_array($new_status, $allowed_statuses)) {
            $error = "حالة العون غير صالحة";
        } else {
            $update_query = "UPDATE officers SET status = :status WHERE id = :id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(":status", $new_status);
            $update_stmt->bindParam(":id", $officer_id, PDO::PARAM_INT);
            
            if ($update_stmt->execute()) {
                $success = "تم تحديث حالة العون بنجاح";
                echo "<script>window.location.href = 'manage_officers.php';</script>";
            } else {
                $error = "حدث خطأ أثناء تحديث الحالة";
            }
        }
    } catch (PDOException $e) {
        $error = "خطأ في تحديث الحالة: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأعوان - <?php echo SITE_NAME; ?></title>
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
                <h4 class="mb-0">إدارة الأعوان</h4>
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

            <!-- Search and Filter Section -->
            <div class="admin-card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <div class="admin-search-box">
                                <input type="text" name="search" class="form-control admin-search-input" 
                                       placeholder="ابحث بالاسم، رقم الشارة، أو CIN..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="admin-search-btn">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select name="status" class="form-select">
                                <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>نشط</option>
                                <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                                <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>موقوف</option>
                                <option value="">جميع الحالات</option>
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

            <!-- Officers Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-user-shield"></i>
                        <div class="admin-stat-number"><?php echo count($officers); ?></div>
                        <div class="admin-stat-label">إجمالي الأعوان</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-check-circle"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($officers, function($officer) { return $officer['status'] === 'active'; })); ?>
                        </div>
                        <div class="admin-stat-label">نشطين</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-clock"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($officers, function($officer) { return $officer['status'] === 'inactive'; })); ?>
                        </div>
                        <div class="admin-stat-label">غير نشطين</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-ban"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($officers, function($officer) { return $officer['status'] === 'suspended'; })); ?>
                        </div>
                        <div class="admin-stat-label">موقوفين</div>
                    </div>
                </div>
            </div>

            <!-- Officers Table -->
            <div class="admin-card">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">الأعوان (<?php echo count($officers); ?>)</h5>
                    <a href="add_officer.php" class="btn btn-success btn-sm">
                        <i class="fas fa-plus me-1"></i>إضافة عون
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($officers)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-user-shield fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted fw-bold">لا يوجد أعوان</h5>
                            <p class="text-muted">لم يتم العثور على أعوان مطابقين لمعايير البحث.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>العون</th>
                                        <th>رقم الشارة</th>
                                        <th>الرتبة</th>
                                        <th>منطقة العمل</th>
                                        <th>البريد الإلكتروني</th>
                                        <th>آخر دخول</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($officers as $officer): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                    <?php if (!empty($officer['profile_image'])): ?>
                                                        <img src="../uploads/profiles/<?php echo $officer['profile_image']; ?>" 
                                                             alt="صورة العون" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                                    <?php else: ?>
                                                        <i class="fas fa-user-shield"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($officer['name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo $officer['cin']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong class="text-primary"><?php echo $officer['badge_number']; ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $officer['rank']; ?></span>
                                        </td>
                                        <td><?php echo $officer['working_region']; ?></td>
                                        <td>
                                            <?php if (!empty($officer['email'])): ?>
                                                <a href="mailto:<?php echo $officer['email']; ?>" class="text-decoration-none">
                                                    <?php echo $officer['email']; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($officer['last_login'])): ?>
                                                <small class="text-muted"><?php echo formatArabicDate($officer['last_login']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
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
                                            <span class="admin-badge <?php echo $status_badge[$officer['status']]; ?>">
                                                <?php echo $status_text[$officer['status']]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="officer_details.php?id=<?php echo $officer['id']; ?>" 
                                                   class="btn btn-outline-primary" title="عرض التفاصيل">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <div class="dropdown">
                                                    <button class="btn btn-outline-secondary dropdown-toggle" 
                                                            type="button" data-bs-toggle="dropdown"
                                                            title="تغيير الحالة">
                                                        <i class="fas fa-cog"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="officer_id" value="<?php echo $officer['id']; ?>">
                                                                <input type="hidden" name="new_status" value="active">
                                                                <button type="submit" name="change_status" 
                                                                        class="dropdown-item <?php echo $officer['status'] == 'active' ? 'active' : ''; ?>">
                                                                    <i class="fas fa-check me-2"></i>تفعيل
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="officer_id" value="<?php echo $officer['id']; ?>">
                                                                <input type="hidden" name="new_status" value="inactive">
                                                                <button type="submit" name="change_status" 
                                                                        class="dropdown-item <?php echo $officer['status'] == 'inactive' ? 'active' : ''; ?>">
                                                                    <i class="fas fa-pause me-2"></i>إيقاف
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="officer_id" value="<?php echo $officer['id']; ?>">
                                                                <input type="hidden" name="new_status" value="suspended">
                                                                <button type="submit" name="change_status" 
                                                                        class="dropdown-item <?php echo $officer['status'] == 'suspended' ? 'active' : ''; ?>">
                                                                    <i class="fas fa-ban me-2"></i>تعليق
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <button class="dropdown-item text-danger" 
                                                                    onclick="confirmDelete(<?php echo $officer['id']; ?>, 'officer')">
                                                                <i class="fas fa-trash me-2"></i>حذف
                                                            </button>
                                                        </li>
                                                    </ul>
                                                </div>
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
            if (confirm('هل أنت متأكد من حذف هذا العون؟ سيتم حذف جميع البيانات المرتبطة به.')) {
                window.location.href = 'delete_officer.php?id=' + id;
            }
        }
    </script>
</body>
</html>