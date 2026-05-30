<?php
// admin/appeals.php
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

// البحث والتصفية
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// بناء الاستعلام
$query = "SELECT a.*, v.violation_number, v.final_amount, v.violation_date,
                 u.name as user_name, u.cin as user_cin,
                 vt.name as violation_type_name,
                 admin.name as admin_name
          FROM appeals a 
          JOIN violations v ON a.violation_id = v.id 
          JOIN users u ON a.user_cin = u.cin 
          JOIN violation_types vt ON v.violation_type_id = vt.id 
          LEFT JOIN admins admin ON a.resolved_by = admin.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.name LIKE :search OR u.cin LIKE :search OR v.violation_number LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND a.status = :status";
    $params[':status'] = $status_filter;
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$appeals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة الرد على الاعتراض
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['resolve_appeal'])) {
    try {
        $appeal_id = filter_input(INPUT_POST, 'appeal_id', FILTER_VALIDATE_INT);
        $status = sanitizeInput($_POST['status'] ?? '');
        $admin_notes = sanitizeInput($_POST['admin_notes'] ?? '');
        
        $allowed_statuses = ['approved', 'rejected'];
        if (!$appeal_id || $appeal_id <= 0) {
            $error = "معرف الاعتراض غير صالح";
            throw new \InvalidArgumentException($error);
        }
        if (!in_array($status, $allowed_statuses)) {
            $error = "حالة الاعتراض غير صالحة";
            throw new \InvalidArgumentException($error);
        }
        
        $update_query = "UPDATE appeals SET 
                        status = :status,
                        admin_notes = :admin_notes,
                        resolved_by = :resolved_by,
                        resolved_at = NOW(),
                        updated_at = NOW()
                        WHERE id = :id";
        
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(":status", $status);
        $update_stmt->bindParam(":admin_notes", $admin_notes);
        $update_stmt->bindParam(":resolved_by", $_SESSION['admin_id']);
        $update_stmt->bindParam(":id", $appeal_id);
        
        if ($update_stmt->execute()) {
            // تحديث حالة المخالفة بناءً على قرار الاعتراض
            $violation_id_query = "SELECT violation_id FROM appeals WHERE id = :id";
            $violation_id_stmt = $db->prepare($violation_id_query);
            $violation_id_stmt->bindParam(":id", $appeal_id);
            $violation_id_stmt->execute();
            $appeal_data = $violation_id_stmt->fetch(PDO::FETCH_ASSOC);
            
            $violation_status = ($status == 'approved') ? 'paid' : 'pending';
            $update_violation_query = "UPDATE violations SET status = :status WHERE id = :id";
            $update_violation_stmt = $db->prepare($update_violation_query);
            $update_violation_stmt->bindParam(":status", $violation_status);
            $update_violation_stmt->bindParam(":id", $appeal_data['violation_id']);
            $update_violation_stmt->execute();
            
            $success = "تم معالجة الاعتراض بنجاح";
            // Refresh page to show changes
            echo "<script>window.location.href = 'appeals.php';</script>";
        } else {
            $error = "حدث خطأ أثناء معالجة الاعتراض";
        }
    } catch (\InvalidArgumentException $e) {
        // $error already set above
    } catch (PDOException $e) {
        $error = "خطأ في النظام: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الاعتراضات - <?php echo SITE_NAME; ?></title>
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

        .appeal-reason-truncated {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
                <h4 class="mb-0">إدارة الاعتراضات</h4>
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
                                       placeholder="ابحث باسم المستخدم، CIN، أو رقم المخالفة..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="admin-search-btn">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select name="status" class="form-select">
                                <option value="">جميع الحالات</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>قيد المراجعة</option>
                                <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>مقبول</option>
                                <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>مرفوض</option>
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

            <!-- Appeals Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-gavel"></i>
                        <div class="admin-stat-number"><?php echo count($appeals); ?></div>
                        <div class="admin-stat-label">إجمالي الاعتراضات</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-clock"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($appeals, function($appeal) { return $appeal['status'] === 'pending'; })); ?>
                        </div>
                        <div class="admin-stat-label">قيد المراجعة</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-check-circle"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($appeals, function($appeal) { return $appeal['status'] === 'approved'; })); ?>
                        </div>
                        <div class="admin-stat-label">مقبولة</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="admin-stat-card text-center">
                        <i class="fas fa-times-circle"></i>
                        <div class="admin-stat-number">
                            <?php echo count(array_filter($appeals, function($appeal) { return $appeal['status'] === 'rejected'; })); ?>
                        </div>
                        <div class="admin-stat-label">مرفوضة</div>
                    </div>
                </div>
            </div>

            <!-- Appeals Table -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h5 class="mb-0 fw-bold">الاعتراضات (<?php echo count($appeals); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($appeals)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-gavel fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted fw-bold">لا توجد اعتراضات</h5>
                            <p class="text-muted">لم يتم العثور على اعتراضات مطابقة لمعايير البحث.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>المستخدم</th>
                                        <th>المخالفة</th>
                                        <th>سبب الاعتراض</th>
                                        <th>الحالة</th>
                                        <th>تاريخ التقديم</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appeals as $appeal): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($appeal['user_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo $appeal['user_cin']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <strong class="text-primary"><?php echo $appeal['violation_number']; ?></strong>
                                                <br>
                                                <small><?php echo $appeal['violation_type_name']; ?></small>
                                                <br>
                                                <small class="text-danger"><?php echo number_format($appeal['final_amount'], 2); ?> د.ت</small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="appeal-reason-truncated" title="<?php echo htmlspecialchars($appeal['appeal_reason']); ?>">
                                                <?php echo substr($appeal['appeal_reason'], 0, 100); ?>
                                                <?php if (strlen($appeal['appeal_reason']) > 100): ?>...<?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $status_badge = [
                                                'pending' => 'admin-badge-warning',
                                                'approved' => 'admin-badge-success',
                                                'rejected' => 'admin-badge-danger'
                                            ];
                                            $status_text = [
                                                'pending' => 'قيد المراجعة',
                                                'approved' => 'مقبول',
                                                'rejected' => 'مرفوض'
                                            ];
                                            ?>
                                            <span class="admin-badge <?php echo $status_badge[$appeal['status']]; ?>">
                                                <?php echo $status_text[$appeal['status']]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo formatArabicDate($appeal['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-info" 
                                                        data-bs-toggle="modal" data-bs-target="#viewAppealModal<?php echo $appeal['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($appeal['status'] == 'pending'): ?>
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            data-bs-toggle="modal" data-bs-target="#resolveAppealModal<?php echo $appeal['id']; ?>">
                                                        <i class="fas fa-reply"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal لعرض تفاصيل الاعتراض -->
                                    <div class="modal fade" id="viewAppealModal<?php echo $appeal['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">تفاصيل الاعتراض</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6>معلومات المستخدم:</h6>
                                                            <p><strong>الاسم:</strong> <?php echo htmlspecialchars($appeal['user_name']); ?></p>
                                                            <p><strong>CIN:</strong> <?php echo $appeal['user_cin']; ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6>معلومات المخالفة:</h6>
                                                            <p><strong>رقم المخالفة:</strong> <?php echo $appeal['violation_number']; ?></p>
                                                            <p><strong>نوع المخالفة:</strong> <?php echo $appeal['violation_type_name']; ?></p>
                                                            <p><strong>المبلغ:</strong> <?php echo number_format($appeal['final_amount'], 2); ?> د.ت</p>
                                                            <p><strong>تاريخ المخالفة:</strong> <?php echo formatArabicDate($appeal['violation_date']); ?></p>
                                                        </div>
                                                    </div>
                                                    <div class="mt-3">
                                                        <h6>سبب الاعتراض:</h6>
                                                        <div class="alert alert-light">
                                                            <?php echo nl2br(htmlspecialchars($appeal['appeal_reason'])); ?>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($appeal['admin_notes'])): ?>
                                                        <div class="mt-3">
                                                            <h6>ملاحظات المدير:</h6>
                                                            <div class="alert alert-info">
                                                                <?php echo nl2br(htmlspecialchars($appeal['admin_notes'])); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($appeal['resolved_at'])): ?>
                                                        <div class="mt-3">
                                                            <h6>معلومات المعالجة:</h6>
                                                            <p><strong>تمت المعالجة بواسطة:</strong> <?php echo $appeal['admin_name']; ?></p>
                                                            <p><strong>تاريخ المعالجة:</strong> <?php echo formatArabicDate($appeal['resolved_at']); ?></p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal للرد على الاعتراض -->
                                    <?php if ($appeal['status'] == 'pending'): ?>
                                    <div class="modal fade" id="resolveAppealModal<?php echo $appeal['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">الرد على الاعتراض</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="appeal_id" value="<?php echo $appeal['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">القرار</label>
                                                            <select name="status" class="form-select" required>
                                                                <option value="approved">قبول الاعتراض</option>
                                                                <option value="rejected">رفض الاعتراض</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">ملاحظات المدير</label>
                                                            <textarea name="admin_notes" class="form-control" rows="4" 
                                                                      placeholder="يرجى كتابة ملاحظاتك حول الاعتراض..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                        <button type="submit" name="resolve_appeal" class="btn btn-primary">حفظ القرار</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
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

        // دالة لتحديث عدد الاعتراضات المعلقة في الـ sidebar
        function updatePendingAppealsCount() {
            const pendingCount = <?php echo count(array_filter($appeals, function($appeal) { return $appeal['status'] === 'pending'; })); ?>;
            const badge = document.getElementById('pendingAppealsBadge');
            if (badge) {
                if (pendingCount > 0) {
                    badge.textContent = pendingCount;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            updatePendingAppealsCount();
            
            // تحديث عدد الاعتراضات كل 30 ثانية
            setInterval(updatePendingAppealsCount, 30000);
        });
    </script>
</body>
</html>