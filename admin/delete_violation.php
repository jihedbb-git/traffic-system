<?php
// file: delete_violation.php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle individual violation deletion
if (isset($_GET['delete_id'])) {
    $violation_id = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    
    if (!$violation_id || $violation_id <= 0) {
        $error = "معرف المخالفة غير صالح";
    } else {
    try {
        // First, get violation details for confirmation message
        $violation_query = "SELECT v.*, u.name as user_name, vt.name as violation_type 
                           FROM violations v 
                           JOIN users u ON v.user_cin = u.cin 
                           JOIN violation_types vt ON v.violation_type_id = vt.id 
                           WHERE v.id = :id";
        $violation_stmt = $db->prepare($violation_query);
        $violation_stmt->bindParam(":id", $violation_id);
        $violation_stmt->execute();
        $violation = $violation_stmt->fetch(PDO::FETCH_ASSOC);

        if ($violation) {
            $delete_query = "DELETE FROM violations WHERE id = :id";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->bindParam(":id", $violation_id);
            
            if ($delete_stmt->execute()) {
                $success = "تم حذف المخالفة رقم " . $violation['violation_number'] . " للمستخدم " . $violation['user_name'] . " بنجاح";
            } else {
                $error = "حدث خطأ أثناء حذف المخالفة";
            }
        } else {
            $error = "المخالفة غير موجودة";
        }
    } catch (PDOException $e) {
        $error = "خطأ في النظام: " . $e->getMessage();
    }
    }
}

// Handle bulk deletion
if ($_POST && isset($_POST['bulk_delete'])) {
    $selected_violations = $_POST['selected_violations'] ?? [];
    
    if (empty($selected_violations) || !is_array($selected_violations)) {
        $error = "لم يتم اختيار أي مخالفات للحذف";
    } else {
        $deleted_count = 0;
        $errors = [];
        
        // التحقق من أن جميع المعرفات أرقام صحيحة
        $selected_violations = array_filter($selected_violations, function($id) {
            return filter_var($id, FILTER_VALIDATE_INT) && $id > 0;
        });
        
        if (empty($selected_violations)) {
            $error = "المعرفات المختارة غير صالحة";
        }
        
        foreach ($selected_violations as $violation_id) {
            try {
                $query = "DELETE FROM violations WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":id", $violation_id);
                
                if ($stmt->execute()) {
                    $deleted_count++;
                } else {
                    $errors[] = "فشل حذف المخالفة رقم: " . $violation_id;
                }
            } catch (PDOException $e) {
                $errors[] = "خطأ في حذف المخالفة رقم: " . $violation_id . " - " . $e->getMessage();
            }
        }
        
        if ($deleted_count > 0) {
            $success = "تم حذف " . $deleted_count . " مخالفة بنجاح";
        }
        
        if (!empty($errors)) {
            $error .= implode("<br>", $errors);
        }
    }
}

// Get all violations for display
$violations_query = "SELECT v.*, u.name as user_name, vt.name as violation_type, 
                     o.name as officer_name, o.badge_number
                     FROM violations v 
                     JOIN users u ON v.user_cin = u.cin 
                     JOIN violation_types vt ON v.violation_type_id = vt.id
                     LEFT JOIN officers o ON v.officer_id = o.id
                     ORDER BY v.created_at DESC";
$violations_stmt = $db->query($violations_query);
$violations = $violations_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حذف المخالفات - <?php echo SITE_NAME; ?></title>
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

        /* Custom styles for delete page */
        .danger-zone {
            border-left: 4px solid #dc3545;
            background: #f8f9fa;
        }

        .violation-item {
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .violation-item:hover {
            border-left-color: #dc3545;
            background-color: #fff5f5;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .bg-pending { background: #fff3cd; color: #856404; }
        .bg-paid { background: #d1edff; color: #0c5460; }
        .bg-contested { background: #f8d7da; color: #721c24; }

        .bulk-actions {
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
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
                    <h4 class="mb-0">إدارة حذف المخالفات</h4>
                    <small class="text-muted">إدارة وإزالة المخالفات من النظام</small>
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

            <!-- Warning Card -->
            <div class="admin-card danger-zone mb-4">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                        <div>
                            <h5 class="text-danger mb-2">منطقة الخطر</h5>
                            <p class="mb-0 text-muted">
                                <strong>تحذير:</strong> عملية حذف المخالفات لا يمكن التراجع عنها. 
                                يرجى التأكد من المخالفات المحددة قبل المتابعة.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm" onsubmit="return confirmBulkDelete()">
                <div class="bulk-actions">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h6 class="mb-0">الإجراءات الجماعية</h6>
                            <small class="text-muted">اختر مخالفات متعددة لتطبيق الإجراء عليها</small>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <button type="submit" name="bulk_delete" class="btn btn-danger">
                                <i class="fas fa-trash-alt me-1"></i>حذف المحدد
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="selectAllViolations()">
                                <i class="fas fa-check-square me-1"></i>تحديد الكل
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Violations Table -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-list me-2"></i>
                            قائمة المخالفات
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($violations)): ?>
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
                                            <th width="50">
                                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                            </th>
                                            <th>رقم المخالفة</th>
                                            <th>المستخدم</th>
                                            <th>نوع المخالفة</th>
                                            <th>المبلغ</th>
                                            <th>الحالة</th>
                                            <th>التاريخ</th>
                                            <th width="120">الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($violations as $violation): ?>
                                        <tr class="violation-item">
                                            <td>
                                                <input type="checkbox" name="selected_violations[]" 
                                                       value="<?php echo $violation['id']; ?>" 
                                                       class="violation-checkbox">
                                            </td>
                                            <td>
                                                <strong class="text-primary"><?php echo $violation['violation_number']; ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($violation['user_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo $violation['user_cin']; ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($violation['violation_type']); ?></td>
                                            <td>
                                                <span class="badge bg-danger"><?php echo number_format($violation['final_amount'], 2); ?> د.ت</span>
                                            </td>
                                            <td>
                                                <?php 
                                                $status_badge = [
                                                    'pending' => 'bg-pending',
                                                    'paid' => 'bg-paid', 
                                                    'contested' => 'bg-contested'
                                                ];
                                                $status_text = [
                                                    'pending' => 'قيد الانتظار',
                                                    'paid' => 'تم الدفع',
                                                    'contested' => 'معترض عليها'
                                                ];
                                                ?>
                                                <span class="status-badge <?php echo $status_badge[$violation['status']]; ?>">
                                                    <?php echo $status_text[$violation['status']]; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo formatArabicDate($violation['violation_date']); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="violation_details.php?id=<?php echo $violation['id']; ?>" 
                                                       class="btn btn-info" title="عرض التفاصيل">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="?delete_id=<?php echo $violation['id']; ?>" 
                                                       class="btn btn-danger" 
                                                       title="حذف المخالفة"
                                                       onclick="return confirmDelete('<?php echo $violation['violation_number']; ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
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
            </form>

            <!-- Statistics -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div class="admin-stat-number"><?php echo count($violations); ?></div>
                        <div class="admin-stat-label">إجمالي المخالفات</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-clock"></i>
                        <div class="admin-stat-number">
                            <?php 
                            $pending_count = array_filter($violations, function($v) { 
                                return $v['status'] == 'pending'; 
                            });
                            echo count($pending_count);
                            ?>
                        </div>
                        <div class="admin-stat-label">معلقة</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-check-circle"></i>
                        <div class="admin-stat-number">
                            <?php 
                            $paid_count = array_filter($violations, function($v) { 
                                return $v['status'] == 'paid'; 
                            });
                            echo count($paid_count);
                            ?>
                        </div>
                        <div class="admin-stat-label">مسددة</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-gavel"></i>
                        <div class="admin-stat-number">
                            <?php 
                            $contested_count = array_filter($violations, function($v) { 
                                return $v['status'] == 'contested'; 
                            });
                            echo count($contested_count);
                            ?>
                        </div>
                        <div class="admin-stat-label">معترض عليها</div>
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

        // Delete confirmation functions
        function confirmDelete(violationNumber) {
            return confirm(`⚠️ هل أنت متأكد من حذف المخالفة رقم ${violationNumber}؟\n\nهذا الإجراء لا يمكن التراجع عنه!`);
        }

        function confirmBulkDelete() {
            const selectedCount = document.querySelectorAll('input[name="selected_violations[]"]:checked').length;
            if (selectedCount === 0) {
                alert('⚠️ يرجى اختيار مخالفات للحذف');
                return false;
            }
            return confirm(`⚠️ هل أنت متأكد من حذف ${selectedCount} مخالفة؟\n\nهذا الإجراء لا يمكن التراجع عنه!`);
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.violation-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        }

        function selectAllViolations() {
            const checkboxes = document.querySelectorAll('.violation-checkbox');
            const allChecked = Array.from(checkboxes).every(checkbox => checkbox.checked);
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = !allChecked;
            });
            
            document.getElementById('selectAll').checked = !allChecked;
        }

        // Update select all checkbox when individual checkboxes change
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('.violation-checkbox');
            const selectAll = document.getElementById('selectAll');
            
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                    selectAll.checked = allChecked;
                });
            });
        });
    </script>
</body>
</html>