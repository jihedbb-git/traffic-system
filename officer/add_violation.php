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

$error = '';
$success = '';

$violation_types_query = "SELECT * FROM violation_types ORDER BY name";
$violation_types_stmt = $db->prepare($violation_types_query);
$violation_types_stmt->execute();
$violation_types = $violation_types_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_cin = sanitizeInput($_POST['user_cin'] ?? '');
    $num_driving = sanitizeInput($_POST['num_driving'] ?? '');
    $violation_type_id = filter_input(INPUT_POST, 'violation_type_id', FILTER_VALIDATE_INT);
    $vehicle_plate = sanitizeInput($_POST['vehicle_plate'] ?? '');
    $violation_date = sanitizeInput($_POST['violation_date'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');

    // التحقق من صحة البيانات المطلوبة
    if (empty($user_cin) || empty($num_driving) || !$violation_type_id || empty($vehicle_plate) || empty($violation_date) || empty($location)) {
        $error = "جميع الحقول المطلوبة يجب ملؤها";
    } elseif (!isValidCIN($user_cin)) {
        $error = "رقم CIN غير صالح (يجب أن يكون 8 أرقام)";
    } elseif (!validateVehiclePlate($vehicle_plate)) {
        $error = "صيغة لوحة السيارة غير صحيحة";
    } elseif (!validateDate($violation_date)) {
        $error = "تاريخ المخالفة غير صالح";
    } else {
    // التحقق من المستخدم
    $user_check = "SELECT * FROM users WHERE cin = :cin AND num_driving = :num_driving";
    $user_stmt = $db->prepare($user_check);
    $user_stmt->bindParam(":cin", $user_cin);
    $user_stmt->bindParam(":num_driving", $num_driving);
    $user_stmt->execute();

    if ($user_stmt->rowCount() == 0) {
        $error = "المستخدم غير موجود! تأكد من رقم CIN ورقم الرخصة";
    } else {
        $type_query = "SELECT * FROM violation_types WHERE id = :id";
        $type_stmt = $db->prepare($type_query);
        $type_stmt->bindParam(":id", $violation_type_id);
        $type_stmt->execute();
        $violation_type = $type_stmt->fetch(PDO::FETCH_ASSOC);

        $base_amount = $violation_type['base_amount'];
        $final_amount = calculateFinalAmount($base_amount, $violation_date, $violation_type['doubling_days']);
        $due_date = date('Y-m-d', strtotime($violation_date . ' + ' . $violation_type['doubling_days'] . ' days'));
        $violation_number = generateViolationNumber();

        // استخدام بيانات العون من الجلسة
        $officer_id = $_SESSION['officer_id'];
        $admin_id = $_SESSION['admin_id'];

        $query = "INSERT INTO violations (violation_number, user_cin, num_driving, officer_id, violation_type_id, vehicle_plate, violation_date, due_date, base_amount, final_amount, location, description, admin_id) 
                  VALUES (:violation_number, :user_cin, :num_driving, :officer_id, :violation_type_id, :vehicle_plate, :violation_date, :due_date, :base_amount, :final_amount, :location, :description, :admin_id)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":violation_number", $violation_number);
        $stmt->bindParam(":user_cin", $user_cin);
        $stmt->bindParam(":num_driving", $num_driving);
        $stmt->bindParam(":officer_id", $officer_id);
        $stmt->bindParam(":violation_type_id", $violation_type_id);
        $stmt->bindParam(":vehicle_plate", $vehicle_plate);
        $stmt->bindParam(":violation_date", $violation_date);
        $stmt->bindParam(":due_date", $due_date);
        $stmt->bindParam(":base_amount", $base_amount);
        $stmt->bindParam(":final_amount", $final_amount);
        $stmt->bindParam(":location", $location);
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":admin_id", $admin_id);
        
        if ($stmt->execute()) {
            $success = "تم إضافة المخالفة بنجاح! رقم المخالفة: " . $violation_number;
            // تفريغ الحقول بعد الإضافة الناجحة
            $_POST = array();
        } else {
            $error = "حدث خطأ أثناء إضافة المخالفة!";
        }
    }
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
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="css/officer-style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .form-card {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .form-card .card-header {
            border-bottom: none;
            padding: 20px 25px;
        }

        .form-card .card-body {
            padding: 30px;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }

        .welcome-section {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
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

        .alert-custom {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        @media (max-width: 768px) {
            .form-card .card-body {
                padding: 20px;
            }
            
            .welcome-section {
                padding: 25px 20px;
            }
            
            .welcome-section h1 {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <?php include 'sidebar.php'; ?>

    <!-- المحتوى الرئيسي -->
    <div class="main-content">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="welcome-badge">
                            <i class="fas fa-plus-circle me-2"></i>إضافة مخالفة جديدة
                        </div>
                        <h1 class="display-6 fw-bold mb-3">تسجيل مخالفة مرورية</h1>
                        <p class="lead mb-0 opacity-75">قم بإضافة مخالفة مرورية جديدة للمواطنين</p>
                        <div class="mt-3">
                            <small class="opacity-75">
                                <i class="fas fa-user-shield me-1"></i> العون: <?php echo $_SESSION['user_name']; ?>
                            </small>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="welcome-actions justify-content-end">
                            <a href="officer_dashboard.php" class="action-btn">
                                <i class="fas fa-arrow-right"></i>
                                العودة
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

        <!-- نموذج إضافة المخالفة -->
        <div class="card form-card">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-edit me-2"></i>
                    بيانات المخالفة
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">رقم CIN *</label>
                            <input type="text" class="form-control" name="user_cin" 
                                   value="<?php echo $_POST['user_cin'] ?? ''; ?>"
                                   placeholder="أدخل رقم CIN (8 أرقام)" 
                                   required maxlength="8" pattern="[0-9]{8}">
                            <div class="form-text">رقم البطاقة الوطنية (8 أرقام)</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">رقم رخصة القيادة *</label>
                            <input type="text" class="form-control" name="num_driving" 
                                   value="<?php echo $_POST['num_driving'] ?? ''; ?>"
                                   placeholder="أدخل رقم الرخصة" required>
                            <div class="form-text">رقم رخصة القيادة للمخالف</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">نوع المخالفة *</label>
                            <select class="form-select" name="violation_type_id" required id="violation_type">
                                <option value="">اختر نوع المخالفة</option>
                                <?php foreach ($violation_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" 
                                            data-amount="<?php echo $type['base_amount']; ?>"
                                            <?php echo ($_POST['violation_type_id'] ?? '') == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo $type['name']; ?> - <?php echo $type['base_amount']; ?> د.ت
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">لوحة المركبة</label>
                            <input type="text" class="form-control" name="vehicle_plate" 
                                   value="<?php echo $_POST['vehicle_plate'] ?? ''; ?>"
                                   placeholder="مثال: 205TU1234">
                            <div class="form-text">لوحة أرقام المركبة (اختياري)</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">تاريخ ووقت المخالفة *</label>
                            <input type="datetime-local" class="form-control" name="violation_date" 
                                   value="<?php echo $_POST['violation_date'] ?? date('Y-m-d\TH:i'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الموقع *</label>
                            <input type="text" class="form-control" name="location" 
                                   value="<?php echo $_POST['location'] ?? ''; ?>"
                                   placeholder="أدخل موقع المخالفة" required>
                            <div class="form-text">موقع ارتكاب المخالفة</div>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">وصف المخالفة</label>
                            <textarea class="form-control" name="description" rows="4" 
                                      placeholder="وصف تفصيلي للمخالفة..."><?php echo $_POST['description'] ?? ''; ?></textarea>
                            <div class="form-text">يمكنك إضافة وصف تفصيلي للمخالفة (اختياري)</div>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        سيتم حساب المبلغ النهائي تلقائياً بناءً على تاريخ المخالفة
                                    </small>
                                </div>
                                <div>
                                    <button type="reset" class="btn btn-secondary me-2">
                                        <i class="fas fa-redo me-1"></i> إعادة تعيين
                                    </button>
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-save me-1"></i> إضافة المخالفة
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('violation_type').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const baseAmount = selectedOption.getAttribute('data-amount');
            if (baseAmount) {
                console.log('المبلغ الأساسي:', baseAmount);
            }
        });
    </script>
</body>
</html>