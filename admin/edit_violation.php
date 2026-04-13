<?php
// admin/edit_violation.php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// التحقق من معرف المخالفة
$violation_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$violation_id || $violation_id <= 0) {
    header("Location: violations.php?error=معرف مخالفة غير صالح");
    exit;
}

// جلب تفاصيل المخالفة للتعديل
$query = "SELECT v.*, u.name as user_name, u.cin as user_cin 
          FROM violations v 
          JOIN users u ON v.user_cin = u.cin 
          WHERE v.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $violation_id, PDO::PARAM_INT);
$stmt->execute();
$violation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$violation) {
    header("Location: violations.php?error=المخالفة غير موجودة");
    exit;
}

// جلب أنواع المخالفات (تم إزالة شرط status)
$types_query = "SELECT * FROM violation_types ORDER BY name";
$types_stmt = $db->query($types_query);
$violation_types = $types_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الضباط
$officers_query = "SELECT id, name, badge_number FROM officers WHERE status = 'active' ORDER BY name";
$officers_stmt = $db->query($officers_query);
$officers = $officers_stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // التحقق من البيانات المدخلة
        $violation_type_id = filter_input(INPUT_POST, 'violation_type_id', FILTER_VALIDATE_INT);
        $vehicle_plate = trim(filter_input(INPUT_POST, 'vehicle_plate', FILTER_SANITIZE_STRING));
        $location = trim(filter_input(INPUT_POST, 'location', FILTER_SANITIZE_STRING));
        $description = trim(filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING));
        $officer_id = filter_input(INPUT_POST, 'officer_id', FILTER_VALIDATE_INT);
        $violation_date = filter_input(INPUT_POST, 'violation_date', FILTER_SANITIZE_STRING);
        $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
        
        // التحقق من صحة البيانات المطلوبة
        if (!$violation_type_id || !$vehicle_plate || !$location || !$violation_date || !$status) {
            $error = "جميع الحقول المطلوبة (*) يجب ملؤها";
        } elseif (!validateVehiclePlate($vehicle_plate)) {
            $error = "صيغة لوحة السيارة غير صحيحة";
        } elseif (!validateDate($violation_date)) {
            $error = "تاريخ المخالفة غير صالح";
        } else {
            // جلب المبلغ الأساسي من نوع المخالفة
            $type_query = "SELECT base_amount FROM violation_types WHERE id = :id";
            $type_stmt = $db->prepare($type_query);
            $type_stmt->bindParam(":id", $violation_type_id, PDO::PARAM_INT);
            $type_stmt->execute();
            $violation_type = $type_stmt->fetch(PDO::FETCH_ASSOC);

            if ($violation_type) {
                $base_amount = $violation_type['base_amount'];
                $final_amount = calculateFinalAmount($base_amount, $violation_date);
                $due_date = calculateDueDate($violation_date);

                $update_query = "UPDATE violations SET 
                                violation_type_id = :violation_type_id,
                                vehicle_plate = :vehicle_plate,
                                location = :location,
                                description = :description,
                                officer_id = :officer_id,
                                violation_date = :violation_date,
                                due_date = :due_date,
                                base_amount = :base_amount,
                                final_amount = :final_amount,
                                status = :status,
                                updated_at = NOW()
                                WHERE id = :id";

                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(":violation_type_id", $violation_type_id, PDO::PARAM_INT);
                $update_stmt->bindParam(":vehicle_plate", $vehicle_plate);
                $update_stmt->bindParam(":location", $location);
                $update_stmt->bindParam(":description", $description);
                $update_stmt->bindParam(":officer_id", $officer_id, PDO::PARAM_INT);
                $update_stmt->bindParam(":violation_date", $violation_date);
                $update_stmt->bindParam(":due_date", $due_date);
                $update_stmt->bindParam(":base_amount", $base_amount);
                $update_stmt->bindParam(":final_amount", $final_amount);
                $update_stmt->bindParam(":status", $status);
                $update_stmt->bindParam(":id", $violation_id, PDO::PARAM_INT);

                if ($update_stmt->execute()) {
                    $success = "تم تحديث المخالفة بنجاح";
                    // تحديث بيانات المخالفة
                    $stmt->execute();
                    $violation = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error = "حدث خطأ أثناء تحديث المخالفة";
                }
            } else {
                $error = "نوع المخالفة غير موجود";
            }
        }
    } catch (PDOException $e) {
        error_log("Database error in edit_violation.php: " . $e->getMessage());
        $error = "حدث خطأ في النظام. يرجى المحاولة مرة أخرى لاحقاً.";
    }
}

// دالة للتحقق من صحة لوحة السيارة
function validateVehiclePlate($plate) {
    // نمط لوحة السيارة التونسية: 4 أرقام + مسافة + "تونس" + مسافة + رقم
    $pattern = '/^\d{4}\sتونس\s\d{1}$/';
    return preg_match($pattern, $plate);
}

// دالة للتحقق من صحة التاريخ
function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $date);
    return $d && $d->format('Y-m-d\TH:i') === $date;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المخالفة - <?php echo SITE_NAME; ?></title>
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

        .form-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .required-field::after {
            content: " *";
            color: red;
        }
        
        .amount-preview {
            background: #e8f4fd;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        
        .btn-action-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 576px) {
            .btn-action-group {
                flex-direction: column;
            }
            
            .btn-action-group .btn {
                width: 100%;
            }
        }
        
        .invalid-feedback {
            display: block;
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
                    <h4 class="mb-0">تعديل المخالفة</h4>
                    <small class="text-muted">رقم المخالفة: <?php echo $violation['violation_number']; ?></small>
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

            <!-- Edit Violation Form -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h5 class="mb-0 fw-bold">
                        <i class="fas fa-edit me-2"></i>
                        تعديل المخالفة - <?php echo $violation['violation_number']; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="editViolationForm" novalidate>
                        <div class="row">
                            <!-- User Information (Readonly) -->
                            <div class="col-12 mb-4">
                                <div class="form-section">
                                    <h6 class="text-primary">
                                        <i class="fas fa-user me-2"></i>معلومات المستخدم
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label">اسم المستخدم</label>
                                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($violation['user_name']); ?>" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">رقم البطاقة الوطنية</label>
                                            <input type="text" class="form-control" value="<?php echo $violation['user_cin']; ?>" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Violation Details -->
                            <div class="col-md-6 mb-3">
                                <label for="violation_type_id" class="form-label required-field">نوع المخالفة</label>
                                <select class="form-select" id="violation_type_id" name="violation_type_id" required>
                                    <option value="">اختر نوع المخالفة</option>
                                    <?php foreach ($violation_types as $type): ?>
                                        <option value="<?php echo $type['id']; ?>" 
                                            <?php echo $violation['violation_type_id'] == $type['id'] ? 'selected' : ''; ?>
                                            data-base-amount="<?php echo $type['base_amount']; ?>">
                                            <?php echo htmlspecialchars($type['name']); ?> - <?php echo $type['base_amount']; ?> د.ت
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">يرجى اختيار نوع المخالفة</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="vehicle_plate" class="form-label required-field">لوحة السيارة</label>
                                <input type="text" class="form-control" id="vehicle_plate" name="vehicle_plate"
                                       value="<?php echo $violation['vehicle_plate']; ?>" required
                                       placeholder="مثال: 1234 تونس 1">
                                <div class="invalid-feedback">يرجى إدخال لوحة سيارة صحيحة</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="violation_date" class="form-label required-field">تاريخ المخالفة</label>
                                <input type="datetime-local" class="form-control" id="violation_date" 
                                       name="violation_date" 
                                       value="<?php echo date('Y-m-d\TH:i', strtotime($violation['violation_date'])); ?>" required>
                                <div class="invalid-feedback">يرجى إدخال تاريخ المخالفة</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label required-field">حالة المخالفة</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="pending" <?php echo $violation['status'] == 'pending' ? 'selected' : ''; ?>>قيد الانتظار</option>
                                    <option value="paid" <?php echo $violation['status'] == 'paid' ? 'selected' : ''; ?>>تم الدفع</option>
                                    <option value="contested" <?php echo $violation['status'] == 'contested' ? 'selected' : ''; ?>>معترض عليها</option>
                                    <option value="cancelled" <?php echo $violation['status'] == 'cancelled' ? 'selected' : ''; ?>>ملغاة</option>
                                </select>
                                <div class="invalid-feedback">يرجى اختيار حالة المخالفة</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label required-field">موقع المخالفة</label>
                                <input type="text" class="form-control" id="location" name="location"
                                       value="<?php echo htmlspecialchars($violation['location']); ?>" required
                                       placeholder="أدخل موقع المخالفة">
                                <div class="invalid-feedback">يرجى إدخال موقع المخالفة</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="officer_id" class="form-label">العون المسجل</label>
                                <select class="form-select" id="officer_id" name="officer_id">
                                    <option value="">اختر العون</option>
                                    <?php foreach ($officers as $officer): ?>
                                        <option value="<?php echo $officer['id']; ?>"
                                            <?php echo $violation['officer_id'] == $officer['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($officer['name']); ?> - <?php echo $officer['badge_number']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 mb-3">
                                <label for="description" class="form-label">وصف المخالفة</label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="4" placeholder="أدخل وصفاً مفصلاً للمخالفة"><?php echo htmlspecialchars($violation['description']); ?></textarea>
                            </div>
                            
                            <!-- Amount Preview -->
                            <div class="col-12">
                                <div class="amount-preview" id="amountPreview">
                                    <h6 class="mb-2">معاينة المبالغ:</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>المبلغ الأساسي:</strong> 
                                            <span id="previewBaseAmount"><?php echo number_format($violation['base_amount'], 2); ?> د.ت</span>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>المبلغ النهائي:</strong> 
                                            <span id="previewFinalAmount"><?php echo number_format($violation['final_amount'], 2); ?> د.ت</span>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>تاريخ الاستحقاق:</strong> 
                                            <span id="previewDueDate"><?php echo formatArabicDate($violation['due_date']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Preview Section -->
                        <div class="row mt-4 preview-section" style="display: none;">
                            <div class="col-12">
                                <div class="admin-card bg-light">
                                    <div class="card-header bg-transparent">
                                        <h6 class="mb-0 fw-bold">
                                            <i class="fas fa-eye me-2"></i>
                                            معاينة التعديلات
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row" id="previewContent">
                                            <!-- Preview content will be inserted here by JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="btn-action-group">
                                    <button type="button" class="btn btn-info" onclick="previewChanges()">
                                        <i class="fas fa-eye me-1"></i>معاينة التعديلات
                                    </button>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save me-1"></i>حفظ التعديلات
                                    </button>
                                    <a href="violation_details.php?id=<?php echo $violation_id; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times me-1"></i>إلغاء
                                    </a>
                                    <a href="violations.php" class="btn btn-outline-primary">
                                        <i class="fas fa-list me-1"></i>العودة للقائمة
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Current Information -->
            <div class="admin-card mt-4">
                <div class="admin-card-header">
                    <h5 class="mb-0 fw-bold">
                        <i class="fas fa-info-circle me-2"></i>
                        المعلومات الحالية
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>المبلغ الأساسي:</strong>
                            <span class="text-primary"><?php echo number_format($violation['base_amount'], 2); ?> د.ت</span>
                        </div>
                        <div class="col-md-3">
                            <strong>المبلغ النهائي:</strong>
                            <span class="text-danger"><?php echo number_format($violation['final_amount'], 2); ?> د.ت</span>
                        </div>
                        <div class="col-md-3">
                            <strong>تاريخ الاستحقاق:</strong>
                            <span><?php echo formatArabicDate($violation['due_date']); ?></span>
                        </div>
                        <div class="col-md-3">
                            <strong>آخر تحديث:</strong>
                            <span><?php echo formatArabicDate($violation['updated_at']); ?></span>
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
        const sidebarElement = document.getElementById('sidebar');
        if (sidebarElement) {
            sidebarElement.addEventListener('mouseenter', function() {
                isMouseOverSidebar = true;
                clearTimeout(hideTimeout);
            });

            sidebarElement.addEventListener('mouseleave', function() {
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
        }

        // إظهار الشريط عند الاقتراب من الحافة اليمنى
        document.addEventListener('mousemove', function(event) {
            if (isSidebarHidden && event.clientX > window.innerWidth - 50) {
                const sidebar = document.getElementById('sidebar');
                const mainContent = document.getElementById('mainContent');
                if (sidebar && mainContent) {
                    sidebar.classList.remove('hidden');
                    mainContent.classList.remove('expanded');
                    isSidebarHidden = false;
                    clearTimeout(hideTimeout);
                }
            }
        });

        // التحقق من صحة النموذج
        (function() {
            'use strict';
            const form = document.getElementById('editViolationForm');
            
            if (form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    
                    form.classList.add('was-validated');
                }, false);
            }
        })();

        function previewChanges() {
            const form = document.getElementById('editViolationForm');
            if (!form) return;
            
            const formData = new FormData(form);
            
            // التحقق من صحة النموذج أولاً
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }
            
            // Show preview section
            const previewSection = document.querySelector('.preview-section');
            if (previewSection) {
                previewSection.style.display = 'block';
            }
            
            // Update preview content
            const previewContent = document.getElementById('previewContent');
            const violationTypeSelect = document.getElementById('violation_type_id');
            
            if (previewContent && violationTypeSelect) {
                const selectedOption = violationTypeSelect.options[violationTypeSelect.selectedIndex];
                
                previewContent.innerHTML = `
                    <div class="col-md-4">
                        <strong>نوع المخالفة:</strong> ${selectedOption ? selectedOption.textContent : 'غير محدد'}
                    </div>
                    <div class="col-md-4">
                        <strong>لوحة السيارة:</strong> ${formData.get('vehicle_plate')}
                    </div>
                    <div class="col-md-4">
                        <strong>الحالة:</strong> ${getStatusText(formData.get('status'))}
                    </div>
                    <div class="col-md-6">
                        <strong>التاريخ:</strong> ${formData.get('violation_date') ? new Date(formData.get('violation_date')).toLocaleString('ar-TN') : 'غير محدد'}
                    </div>
                    <div class="col-md-6">
                        <strong>الموقع:</strong> ${formData.get('location')}
                    </div>
                    <div class="col-md-6">
                        <strong>العون المسجل:</strong> ${getOfficerName(formData.get('officer_id'))}
                    </div>
                    <div class="col-12 mt-2">
                        <strong>الوصف:</strong> ${formData.get('description') || 'لا يوجد وصف'}
                    </div>
                `;
                
                // Scroll to preview
                previewSection.scrollIntoView({ behavior: 'smooth' });
            }
        }
        
        function getStatusText(status) {
            const statusMap = {
                'pending': 'قيد الانتظار',
                'paid': 'تم الدفع',
                'contested': 'معترض عليها',
                'cancelled': 'ملغاة'
            };
            return statusMap[status] || status;
        }
        
        function getOfficerName(officerId) {
            if (!officerId) return 'لم يتم التحديد';
            const select = document.getElementById('officer_id');
            if (select) {
                const selectedOption = select.options[select.selectedIndex];
                return selectedOption ? selectedOption.textContent : 'غير محدد';
            }
            return 'غير محدد';
        }

        // Auto-format vehicle plate
        const vehiclePlateInput = document.getElementById('vehicle_plate');
        if (vehiclePlateInput) {
            vehiclePlateInput.addEventListener('input', function(e) {
                let value = e.target.value.toUpperCase();
                e.target.value = value;
            });
        }

        // تحديث المبالغ عند تغيير نوع المخالفة أو التاريخ
        const violationTypeSelect = document.getElementById('violation_type_id');
        const violationDateInput = document.getElementById('violation_date');
        
        if (violationTypeSelect) {
            violationTypeSelect.addEventListener('change', updateAmounts);
        }
        if (violationDateInput) {
            violationDateInput.addEventListener('change', updateAmounts);
        }

        function updateAmounts() {
            const violationTypeSelect = document.getElementById('violation_type_id');
            const violationDateInput = document.getElementById('violation_date');
            
            if (violationTypeSelect && violationDateInput && violationTypeSelect.value && violationDateInput.value) {
                const selectedOption = violationTypeSelect.options[violationTypeSelect.selectedIndex];
                const baseAmount = selectedOption ? selectedOption.getAttribute('data-base-amount') : 0;
                const violationDate = new Date(violationDateInput.value);
                
                if (baseAmount && violationDate) {
                    // حساب المبلغ النهائي وتاريخ الاستحقاق
                    const finalAmount = calculateFinalAmount(baseAmount, violationDate);
                    const dueDate = calculateDueDate(violationDate);
                    
                    // تحديث المعاينة
                    const baseAmountElement = document.getElementById('previewBaseAmount');
                    const finalAmountElement = document.getElementById('previewFinalAmount');
                    const dueDateElement = document.getElementById('previewDueDate');
                    
                    if (baseAmountElement) {
                        baseAmountElement.textContent = parseFloat(baseAmount).toFixed(2) + ' د.ت';
                    }
                    if (finalAmountElement) {
                        finalAmountElement.textContent = finalAmount.toFixed(2) + ' د.ت';
                    }
                    if (dueDateElement) {
                        dueDateElement.textContent = formatArabicDateForJS(dueDate);
                    }
                }
            }
        }
        
        function calculateFinalAmount(baseAmount, violationDate) {
            // هنا يمكن إضافة منطق حساب المبلغ النهائي بناءً على التاريخ
            // في هذا المثال، نضيف غرامة تأخير إذا مر أكثر من 30 يوم
            const today = new Date();
            const violation = new Date(violationDate);
            const daysDiff = Math.floor((today - violation) / (1000 * 60 * 60 * 24));
            
            if (daysDiff > 30) {
                return parseFloat(baseAmount) * 1.2; // زيادة 20% كغرامة تأخير
            }
            
            return parseFloat(baseAmount);
        }
        
        function calculateDueDate(violationDate) {
            const dueDate = new Date(violationDate);
            dueDate.setDate(dueDate.getDate() + 30); // تاريخ الاستحقاق بعد 30 يوم
            return dueDate;
        }
        
        function formatArabicDateForJS(date) {
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString('ar-TN', options);
        }

        // تحديث المبالغ عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            updateAmounts();
        });
    </script>
</body>
</html>