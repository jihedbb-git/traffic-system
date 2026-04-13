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

$error = '';
$success = '';

// معالجة تحديث المخالفة
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_violation'])) {
    $violation_id = sanitizeInput($_POST['violation_id']);
    $description = sanitizeInput($_POST['description'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $vehicle_plate = sanitizeInput($_POST['vehicle_plate'] ?? '');

    // التحقق من أن المخالفة تخص هذا العون
    $check_query = "SELECT id FROM violations WHERE id = :id AND officer_id = :officer_id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":id", $violation_id);
    $check_stmt->bindParam(":officer_id", $officer_id);
    $check_stmt->execute();

    if ($check_stmt->rowCount() > 0) {
        $update_query = "UPDATE violations SET description = :description, location = :location, vehicle_plate = :vehicle_plate WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(":description", $description);
        $update_stmt->bindParam(":location", $location);
        $update_stmt->bindParam(":vehicle_plate", $vehicle_plate);
        $update_stmt->bindParam(":id", $violation_id);

        if ($update_stmt->execute()) {
            $success = "تم تحديث المخالفة بنجاح";
            logOfficerActivity($officer_id, 'update_violation', 'تحديث المخالفة رقم: ' . $violation_id);
        } else {
            $error = "حدث خطأ أثناء تحديث المخالفة";
        }
    } else {
        $error = "غير مسموح بتعديل هذه المخالفة";
    }
}

// جلب مخالفات العون
$violations_query = "SELECT v.*, u.name as user_name, u.phone as user_phone, u.email as user_email,
                            vt.name as violation_type_name, vt.description as violation_type_desc,
                            o.name as officer_name, o.badge_number
                     FROM violations v 
                     JOIN users u ON v.user_cin = u.cin 
                     JOIN violation_types vt ON v.violation_type_id = vt.id 
                     JOIN officers o ON v.officer_id = o.id
                     WHERE v.officer_id = :officer_id 
                     ORDER BY v.created_at DESC";

$violations_stmt = $db->prepare($violations_query);
$violations_stmt->bindParam(":officer_id", $officer_id);
$violations_stmt->execute();
$violations = $violations_stmt->fetchAll(PDO::FETCH_ASSOC);

// إحصائيات
$total_violations = count($violations);
$pending_violations = count(array_filter($violations, function($v) { return $v['status'] == 'pending'; }));
$paid_violations = count(array_filter($violations, function($v) { return $v['status'] == 'paid'; }));
$contested_violations = count(array_filter($violations, function($v) { return $v['status'] == 'contested'; }));
$total_revenue = array_sum(array_column(array_filter($violations, function($v) { return $v['status'] == 'paid'; }), 'final_amount'));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مخالفاتي المسجلة - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="css/officer-style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .table-card {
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

        .table-card .table {
            margin-bottom: 0;
        }

        .table-card .table th {
            border-top: none;
            padding: 15px 20px;
            background: #f8f9fa;
            font-weight: 600;
        }

        .table-card .table td {
            padding: 15px 20px;
            vertical-align: middle;
        }

        .action-buttons .btn {
            margin-left: 5px;
            border-radius: 6px;
        }

        .welcome-section {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            width: 100%;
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
        }

        .action-btn {
            background: white;
            color: #28a745;
            border: 2px solid white;
            border-radius: 8px;
            padding: 10px 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            margin-left: 10px;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: rgba(255,255,255,0.1);
            color: white;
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

        .violation-details p {
            margin-bottom: 8px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f1f1;
        }

        .violation-details p:last-child {
            border-bottom: none;
        }

        .modal-content {
            border-radius: 12px;
            overflow: hidden;
        }

        /* إصلاحات المحتوى المتحرك */
        .main-content {
            transition: all 0.3s ease;
        }

        .dashboard-content {
            padding: 30px;
            width: 100%;
        }

        .main-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            width: 100%;
        }

        @media (max-width: 768px) {
            .table-card .table th,
            .table-card .table td {
                padding: 10px 15px;
                font-size: 0.9rem;
            }
            
            .welcome-section {
                padding: 25px 20px;
            }
            
            .welcome-section h1 {
                font-size: 1.8rem;
            }
            
            .action-buttons .btn {
                margin-bottom: 5px;
            }
            
            .dashboard-content {
                padding: 20px 15px;
            }
            
            .main-header {
                padding: 15px 20px;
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
                                <i class="fas fa-list me-2"></i>المخالفات المسجلة
                            </div>
                            <h1 class="display-6 fw-bold mb-3">مخالفاتي المسجلة</h1>
                            <p class="lead mb-0 opacity-75">عرض وتدقيق جميع المخالفات التي قمت بتسجيلها</p>
                            <div class="mt-3">
                                <small class="opacity-75">
                                    <i class="fas fa-chart-bar me-1"></i> 
                                    إجمالي المخالفات: <?php echo $total_violations; ?> | 
                                    قيد الانتظار: <?php echo $pending_violations; ?>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="welcome-actions justify-content-end">
                                <a href="officer_dashboard.php" class="action-btn">
                                    <i class="fas fa-arrow-right"></i>
                                    العودة
                                </a>
                                <a href="add_violation.php" class="action-btn">
                                    <i class="fas fa-plus-circle"></i>
                                    إضافة مخالفة
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-custom alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- الإحصائيات -->
            <div class="row mb-4">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-exclamation-triangle text-warning fa-2x mb-2"></i>
                        <h4 class="text-warning"><?php echo $total_violations; ?></h4>
                        <p class="text-muted mb-0">إجمالي المخالفات</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-clock text-info fa-2x mb-2"></i>
                        <h4 class="text-info"><?php echo $pending_violations; ?></h4>
                        <p class="text-muted mb-0">قيد الانتظار</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                        <h4 class="text-success"><?php echo $paid_violations; ?></h4>
                        <p class="text-muted mb-0">مدفوعة</p>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <i class="fas fa-gavel text-danger fa-2x mb-2"></i>
                        <h4 class="text-danger"><?php echo $contested_violations; ?></h4>
                        <p class="text-muted mb-0">معترض عليها</p>
                    </div>
                </div>
            </div>

            <!-- جدول المخالفات -->
            <div class="card table-card">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-table me-2"></i>
                        قائمة المخالفات - التدقيق والتعديل
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($violations)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">لا توجد مخالفات مسجلة</h5>
                            <p class="text-muted mb-4">لم تقم بتسجيل أي مخالفات حتى الآن</p>
                            <a href="add_violation.php" class="btn btn-success">
                                <i class="fas fa-plus-circle me-1"></i> إضافة أول مخالفة
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>رقم المخالفة</th>
                                        <th>المستخدم</th>
                                        <th>نوع المخالفة</th>
                                        <th>التاريخ</th>
                                        <th>المبلغ</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($violations as $violation): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-primary"><?php echo $violation['violation_number']; ?></strong>
                                            <?php if($violation['vehicle_plate']): ?>
                                                <br>
                                                <small class="text-muted">لوحة: <?php echo $violation['vehicle_plate']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo $violation['user_name']; ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo $violation['user_cin']; ?></small>
                                                <?php if($violation['user_phone']): ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo $violation['user_phone']; ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?php echo $violation['violation_type_name']; ?></td>
                                        <td>
                                            <div>
                                                <small><?php echo formatArabicDate($violation['violation_date']); ?></small>
                                                <br>
                                                <small class="text-muted">الاستحقاق: <?php echo formatArabicDate($violation['due_date']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-danger fs-6">
                                                <?php echo number_format($violation['final_amount'], 2); ?> د.ت
                                            </span>
                                        </td>
                                        <td><?php echo getStatusBadge($violation['status']); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="btn btn-sm btn-warning" 
                                                        data-bs-toggle="modal" data-bs-target="#editModal<?php echo $violation['id']; ?>" title="تعديل">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo $violation['id']; ?>" title="عرض التفاصيل">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal لعرض التفاصيل -->
                                    <div class="modal fade" id="detailsModal<?php echo $violation['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-info text-white">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        تفاصيل المخالفة - <?php echo $violation['violation_number']; ?>
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6 class="text-success">معلومات المستخدم:</h6>
                                                            <div class="violation-details">
                                                                <p><strong>الاسم:</strong> <?php echo $violation['user_name']; ?></p>
                                                                <p><strong>رقم CIN:</strong> <?php echo $violation['user_cin']; ?></p>
                                                                <p><strong>رقم الرخصة:</strong> <?php echo $violation['num_driving']; ?></p>
                                                                <?php if($violation['user_phone']): ?>
                                                                    <p><strong>الهاتف:</strong> <?php echo $violation['user_phone']; ?></p>
                                                                <?php endif; ?>
                                                                <?php if($violation['user_email']): ?>
                                                                    <p><strong>البريد الإلكتروني:</strong> <?php echo $violation['user_email']; ?></p>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6 class="text-success">معلومات المخالفة:</h6>
                                                            <div class="violation-details">
                                                                <p><strong>نوع المخالفة:</strong> <?php echo $violation['violation_type_name']; ?></p>
                                                                <p><strong>الموقع:</strong> <?php echo $violation['location']; ?></p>
                                                                <?php if($violation['vehicle_plate']): ?>
                                                                    <p><strong>لوحة المركبة:</strong> <?php echo $violation['vehicle_plate']; ?></p>
                                                                <?php endif; ?>
                                                                <p><strong>التاريخ:</strong> <?php echo formatArabicDate($violation['violation_date']); ?></p>
                                                                <p><strong>تاريخ الاستحقاق:</strong> <?php echo formatArabicDate($violation['due_date']); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mt-3">
                                                        <div class="col-md-6">
                                                            <h6 class="text-success">المعلومات المالية:</h6>
                                                            <div class="violation-details">
                                                                <p><strong>المبلغ الأساسي:</strong> <?php echo number_format($violation['base_amount'], 2); ?> د.ت</p>
                                                                <p><strong>المبلغ النهائي:</strong> <?php echo number_format($violation['final_amount'], 2); ?> د.ت</p>
                                                                <p><strong>الحالة:</strong> <?php echo getStatusBadge($violation['status']); ?></p>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6 class="text-success">معلومات العون:</h6>
                                                            <div class="violation-details">
                                                                <p><strong>اسم العون:</strong> <?php echo $violation['officer_name']; ?></p>
                                                                <p><strong>رقم الشارة:</strong> <?php echo $violation['badge_number']; ?></p>
                                                                <p><strong>تاريخ التسجيل:</strong> <?php echo formatArabicDate($violation['created_at']); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <?php if($violation['description']): ?>
                                                    <div class="row mt-3">
                                                        <div class="col-12">
                                                            <h6 class="text-success">وصف المخالفة:</h6>
                                                            <div class="violation-details">
                                                                <p><?php echo nl2br(htmlspecialchars($violation['description'])); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal للتعديل -->
                                    <div class="modal fade" id="editModal<?php echo $violation['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-warning text-dark">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-edit me-2"></i>
                                                        تعديل المخالفة - <?php echo $violation['violation_number']; ?>
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="update_violation" value="1">
                                                        <input type="hidden" name="violation_id" value="<?php echo $violation['id']; ?>">
                                                        
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">رقم المخالفة</label>
                                                                <input type="text" class="form-control" value="<?php echo $violation['violation_number']; ?>" readonly>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">المستخدم</label>
                                                                <input type="text" class="form-control" value="<?php echo $violation['user_name']; ?>" readonly>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">نوع المخالفة</label>
                                                                <input type="text" class="form-control" value="<?php echo $violation['violation_type_name']; ?>" readonly>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">لوحة المركبة</label>
                                                                <input type="text" class="form-control" name="vehicle_plate" 
                                                                       value="<?php echo $violation['vehicle_plate'] ?? ''; ?>"
                                                                       placeholder="أدخل لوحة المركبة">
                                                            </div>
                                                            <div class="col-12 mb-3">
                                                                <label class="form-label">الموقع *</label>
                                                                <input type="text" class="form-control" name="location" 
                                                                       value="<?php echo $violation['location']; ?>" required>
                                                            </div>
                                                            <div class="col-12 mb-3">
                                                                <label class="form-label">وصف المخالفة</label>
                                                                <textarea class="form-control" name="description" rows="4" 
                                                                          placeholder="وصف تفصيلي للمخالفة..."><?php echo $violation['description'] ?? ''; ?></textarea>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">المبلغ الأساسي</label>
                                                                <input type="text" class="form-control" value="<?php echo $violation['base_amount']; ?> د.ت" readonly>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">المبلغ النهائي</label>
                                                                <input type="text" class="form-control" value="<?php echo $violation['final_amount']; ?> د.ت" readonly>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                        <button type="submit" class="btn btn-warning">حفظ التغييرات</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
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
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('expanded');
        }
    </script>
</body>
</html>