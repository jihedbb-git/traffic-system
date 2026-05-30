

<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

// تحقق من تسجيل الدخول والصلاحيات
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// معالجة إضافة عون جديد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_officer'])) {
    $badge_number = sanitizeInput($_POST['badge_number'] ?? '');
    $name = sanitizeInput($_POST['name'] ?? '');
    $cin = sanitizeInput($_POST['cin'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $rank = sanitizeInput($_POST['rank'] ?? '');
    $department = sanitizeInput($_POST['department'] ?? '');

    // التحقق من صحة البيانات المطلوبة
    if (empty($badge_number) || empty($name) || empty($cin)) {
        $error = "رقم الشارة والاسم ورقم CIN مطلوبة";
    } elseif (!isValidCIN($cin)) {
        $error = "رقم CIN غير صالح (يجب أن يكون 8 أرقام)";
    } elseif (!empty($email) && !isValidEmail($email)) {
        $error = "صيغة البريد الإلكتروني غير صحيحة";
    } elseif (!empty($phone) && !isValidTunisianPhone($phone)) {
        $error = "رقم الهاتف غير صالح";
    } else {
    // التحقق من عدم تكرار رقم الشارة أو CIN
    $check_query = "SELECT id FROM officers WHERE badge_number = :badge_number OR cin = :cin";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":badge_number", $badge_number);
    $check_stmt->bindParam(":cin", $cin);
    $check_stmt->execute();

    if ($check_stmt->rowCount() > 0) {
        $error = "رقم الشارة أو CIN مسجل مسبقاً!";
    } else {
        $query = "INSERT INTO officers (badge_number, name, cin, email, phone, rank, department, admin_id) 
                  VALUES (:badge_number, :name, :cin, :email, :phone, :rank, :department, :admin_id)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":badge_number", $badge_number);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":cin", $cin);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":rank", $rank);
        $stmt->bindParam(":department", $department);
        $stmt->bindParam(":admin_id", $_SESSION['user_cin']);
        
        if ($stmt->execute()) {
            $success = "تم إضافة العون بنجاح!";
        } else {
            $error = "حدث خطأ أثناء إضافة العون!";
        }
    }
    }
}

// جلب جميع الأعوان التابعين للمدير
$officers_query = "SELECT o.*, 
                   COUNT(v.id) as total_violations,
                   COUNT(CASE WHEN v.status = 'pending' THEN 1 END) as pending_violations,
                   COUNT(CASE WHEN v.status = 'paid' THEN 1 END) as paid_violations
                   FROM officers o 
                   LEFT JOIN violations v ON o.id = v.officer_id
                   WHERE o.admin_id = :admin_id
                   GROUP BY o.id
                   ORDER BY o.created_at DESC";
$officers_stmt = $db->prepare($officers_query);
$officers_stmt->bindParam(":admin_id", $_SESSION['user_cin']);
$officers_stmt->execute();
$officers = $officers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة الأعوان - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .officer-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
        }
        .officer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .stats-badge {
            font-size: 0.8em;
            padding: 5px 10px;
            margin: 2px;
        }
        .pro-badge {
            background: linear-gradient(45deg, #FF6B6B, #FFD93D);
            color: #2c3e50;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7em;
            font-weight: bold;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">
                <i class="fas fa-user-shield"></i>
                إدارة الأعوان
            </h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addOfficerModal">
                <i class="fas fa-plus"></i> إضافة عون جديد
            </button>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="row">
            <?php foreach ($officers as $officer): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="officer-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1"><?php echo $officer['name']; ?></h5>
                            <p class="text-muted mb-1">
                                <i class="fas fa-id-badge"></i> <?php echo $officer['badge_number']; ?>
                            </p>
                            <p class="text-muted mb-1">
                                <i class="fas fa-star"></i> <?php echo $officer['rank']; ?>
                            </p>
                            <p class="text-muted mb-2">
                                <i class="fas fa-building"></i> <?php echo $officer['department']; ?>
                            </p>
                        </div>
                        <span class="badge bg-<?php echo $officer['status'] == 'active' ? 'success' : 'secondary'; ?>">
                            <?php echo $officer['status'] == 'active' ? 'نشط' : 'غير نشط'; ?>
                        </span>
                    </div>

                    <div class="stats mb-3">
                        <span class="badge bg-primary stats-badge">
                            <i class="fas fa-exclamation-triangle"></i> 
                            <?php echo $officer['total_violations']; ?> مخالفات
                        </span>
                        <span class="badge bg-warning stats-badge">
                            <?php echo $officer['pending_violations']; ?> قيد الانتظار
                        </span>
                        <span class="badge bg-success stats-badge">
                            <?php echo $officer['paid_violations']; ?> مدفوعة
                        </span>
                    </div>

                    <div class="btn-group w-100">
                        <a href="officer_violations.php?id=<?php echo $officer['id']; ?>" class="btn btn-sm btn-info">
                            <i class="fas fa-list"></i> المخالفات
                        </a>
                        <button class="btn btn-sm btn-warning">
                            <i class="fas fa-edit"></i> تعديل
                        </button>
                        <button class="btn btn-sm btn-danger">
                            <i class="fas fa-trash"></i> حذف
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Modal إضافة عون جديد -->
    <div class="modal fade" id="addOfficerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة عون جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">رقم الشارة *</label>
                                <input type="text" class="form-control" name="badge_number" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">CIN *</label>
                                <input type="text" class="form-control" name="cin" maxlength="8" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">الاسم الكامل *</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" name="email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">رقم الهاتف</label>
                                <input type="tel" class="form-control" name="phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الرتبة</label>
                                <input type="text" class="form-control" name="rank" placeholder="مثال: رقيب">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">القسم</label>
                                <input type="text" class="form-control" name="department" placeholder="مثال: المرور - تونس">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" name="add_officer" class="btn btn-primary">إضافة العون</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>