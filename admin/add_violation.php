<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// جلب أنواع المخالفات - إصلاح الاستعلام بإزالة شرط status
$violation_types_query = "SELECT * FROM violation_types ORDER BY name";
$violation_types_stmt = $db->query($violation_types_query);
$violation_types = $violation_types_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الأعوان
$officers_query = "SELECT id, name, badge_number FROM officers WHERE status = 'active'";
$officers_stmt = $db->query($officers_query);
$officers = $officers_stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

if ($_POST) {
    try {
        $user_cin = sanitizeInput($_POST['user_cin'] ?? '');
        $violation_type_id = filter_input(INPUT_POST, 'violation_type_id', FILTER_VALIDATE_INT);
        $vehicle_plate = sanitizeInput($_POST['vehicle_plate'] ?? '');
        $location = sanitizeInput($_POST['location'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $officer_id = filter_input(INPUT_POST, 'officer_id', FILTER_VALIDATE_INT);
        $violation_date = sanitizeInput($_POST['violation_date'] ?? '');

        // التحقق من صحة البيانات المطلوبة
        if (empty($user_cin) || !$violation_type_id || empty($vehicle_plate) || empty($location) || !$officer_id || empty($violation_date)) {
            $error = "جميع الحقول المطلوبة يجب ملؤها";
        } elseif (!isValidCIN($user_cin)) {
            $error = "رقم البطاقة الوطنية غير صالح (يجب أن يكون 8 أرقام)";
        } elseif (!validateDate($violation_date)) {
            $error = "تاريخ المخالفة غير صالح";
        } elseif (!validateVehiclePlate($vehicle_plate)) {
            $error = "صيغة لوحة السيارة غير صحيحة";
        } else {
        // التحقق من وجود المستخدم
        $user_query = "SELECT * FROM users WHERE cin = :cin";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(":cin", $user_cin);
        $user_stmt->execute();

        if ($user_stmt->rowCount() == 0) {
            $error = "رقم البطاقة الوطنية غير مسجل في النظام";
        } else {
            // جلب نوع المخالفة لحساب المبلغ
            $type_query = "SELECT base_amount FROM violation_types WHERE id = :id";
            $type_stmt = $db->prepare($type_query);
            $type_stmt->bindParam(":id", $violation_type_id);
            $type_stmt->execute();
            $violation_type = $type_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$violation_type) {
                $error = "نوع المخالفة غير موجود";
            } else {
                $base_amount = $violation_type['base_amount'];
                $final_amount = calculateFinalAmount($base_amount, $violation_date);
                $due_date = calculateDueDate($violation_date);
                $violation_number = generateViolationNumber();

                $query = "INSERT INTO violations (violation_number, user_cin, violation_type_id, vehicle_plate, 
                          location, description, officer_id, violation_date, due_date, base_amount, 
                          final_amount, status, created_at) 
                          VALUES (:violation_number, :user_cin, :violation_type_id, :vehicle_plate, 
                          :location, :description, :officer_id, :violation_date, :due_date, :base_amount, 
                          :final_amount, 'pending', NOW())";

                $stmt = $db->prepare($query);
                $stmt->bindParam(":violation_number", $violation_number);
                $stmt->bindParam(":user_cin", $user_cin);
                $stmt->bindParam(":violation_type_id", $violation_type_id);
                $stmt->bindParam(":vehicle_plate", $vehicle_plate);
                $stmt->bindParam(":location", $location);
                $stmt->bindParam(":description", $description);
                $stmt->bindParam(":officer_id", $officer_id);
                $stmt->bindParam(":violation_date", $violation_date);
                $stmt->bindParam(":due_date", $due_date);
                $stmt->bindParam(":base_amount", $base_amount);
                $stmt->bindParam(":final_amount", $final_amount);

                if ($stmt->execute()) {
                    $success = "تم إضافة المخالفة بنجاح برقم: " . $violation_number;
                    // Clear form
                    $_POST = array();
                } else {
                    $error = "حدث خطأ أثناء إضافة المخالفة";
                }
            }
        }
        }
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
    <title>إضافة مخالفة - <?php echo SITE_NAME; ?></title>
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
                <div>
                    <h4 class="mb-0">إضافة مخالفة جديدة</h4>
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

            <!-- Add Violation Form -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h5 class="mb-0 fw-bold">
                        <i class="fas fa-plus-circle me-2"></i>
                        نموذج إضافة مخالفة
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="violationForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="user_cin" class="form-label">رقم البطاقة الوطنية (CIN) *</label>
                                <input type="text" class="form-control" id="user_cin" name="user_cin" 
                                       value="<?php echo $_POST['user_cin'] ?? ''; ?>" required
                                       placeholder="أدخل رقم البطاقة الوطنية">
                                <div class="form-text">سيتم التحقق من وجود المستخدم في النظام</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="violation_type_id" class="form-label">نوع المخالفة *</label>
                                <select class="form-select" id="violation_type_id" name="violation_type_id" required>
                                    <option value="">اختر نوع المخالفة</option>
                                    <?php foreach ($violation_types as $type): ?>
                                        <option value="<?php echo $type['id']; ?>" 
                                            <?php echo ($_POST['violation_type_id'] ?? '') == $type['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($type['name']); ?> - <?php echo $type['base_amount']; ?> د.ت
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="vehicle_plate" class="form-label">لوحة السيارة *</label>
                                <input type="text" class="form-control" id="vehicle_plate" name="vehicle_plate"
                                       value="<?php echo $_POST['vehicle_plate'] ?? ''; ?>" required
                                       placeholder="مثال: 1234 تونس 1">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="violation_date" class="form-label">تاريخ المخالفة *</label>
                                <input type="datetime-local" class="form-control" id="violation_date" 
                                       name="violation_date" value="<?php echo $_POST['violation_date'] ?? date('Y-m-d\TH:i'); ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">موقع المخالفة *</label>
                                <input type="text" class="form-control" id="location" name="location"
                                       value="<?php echo $_POST['location'] ?? ''; ?>" required
                                       placeholder="أدخل موقع المخالفة">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="officer_id" class="form-label">العون المسجل</label>
                                <select class="form-select" id="officer_id" name="officer_id">
                                    <option value="">اختر العون</option>
                                    <?php foreach ($officers as $officer): ?>
                                        <option value="<?php echo $officer['id']; ?>"
                                            <?php echo ($_POST['officer_id'] ?? '') == $officer['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($officer['name']); ?> - <?php echo $officer['badge_number']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 mb-3">
                                <label for="description" class="form-label">وصف المخالفة</label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="4" placeholder="أدخل وصفاً مفصلاً للمخالفة"><?php echo $_POST['description'] ?? ''; ?></textarea>
                            </div>
                        </div>

                        <!-- Preview Section -->
                        <div class="row mt-4 preview-section" style="display: none;">
                            <div class="col-12">
                                <div class="admin-card bg-light">
                                    <div class="card-header bg-transparent">
                                        <h6 class="mb-0 fw-bold">
                                            <i class="fas fa-eye me-2"></i>
                                            معاينة المخالفة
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
                                <button type="button" class="btn btn-info me-2" onclick="previewViolation()">
                                    <i class="fas fa-eye me-1"></i>معاينة
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i>حفظ المخالفة
                                </button>
                                <a href="violations.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i>إلغاء
                                </a>
                            </div>
                        </div>
                    </form>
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

        function previewViolation() {
            const form = document.getElementById('violationForm');
            const formData = new FormData(form);
            
            // Show preview section
            document.querySelector('.preview-section').style.display = 'block';
            
            // Update preview content
            const previewContent = document.getElementById('previewContent');
            previewContent.innerHTML = `
                <div class="col-md-4">
                    <strong>رقم البطاقة:</strong> ${formData.get('user_cin')}
                </div>
                <div class="col-md-4">
                    <strong>لوحة السيارة:</strong> ${formData.get('vehicle_plate')}
                </div>
                <div class="col-md-4">
                    <strong>الموقع:</strong> ${formData.get('location')}
                </div>
                <div class="col-md-6">
                    <strong>التاريخ:</strong> ${new Date(formData.get('violation_date')).toLocaleString('ar-TN')}
                </div>
                <div class="col-md-6">
                    <strong>تاريخ الاستحقاق:</strong> ${new Date(new Date(formData.get('violation_date')).getTime() + 30 * 24 * 60 * 60 * 1000).toLocaleDateString('ar-TN')}
                </div>
                <div class="col-12 mt-2">
                    <strong>الوصف:</strong> ${formData.get('description') || 'لا يوجد وصف'}
                </div>
            `;
            
            // Scroll to preview
            document.querySelector('.preview-section').scrollIntoView({ behavior: 'smooth' });
        }

        // Auto-format vehicle plate
        document.getElementById('vehicle_plate').addEventListener('input', function(e) {
            let value = e.target.value.toUpperCase();
            e.target.value = value;
        });
    </script>
</body>
</html>