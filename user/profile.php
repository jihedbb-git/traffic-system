<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

// تحقق من تسجيل الدخول
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isUser()) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_cin = $_SESSION['user_cin'];
$success_message = '';
$error_message = '';

// جلب بيانات المستخدم الحالية
$user_query = "SELECT * FROM users WHERE cin = :cin";
$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(":cin", $user_cin);
$user_stmt->execute();
$user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);

// معالجة تحديث البيانات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    // تحقق من صحة البيانات
    if (empty($email)) {
        $error_message = 'البريد الإلكتروني مطلوب';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'صيغة البريد الإلكتروني غير صحيحة';
    } else {
        try {
            // تحديث البيانات في قاعدة البيانات
            $update_query = "UPDATE users SET email = :email, phone = :phone, address = :address WHERE cin = :cin";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(":email", $email);
            $update_stmt->bindParam(":phone", $phone);
            $update_stmt->bindParam(":address", $address);
            $update_stmt->bindParam(":cin", $user_cin);
            
            if ($update_stmt->execute()) {
                $success_message = 'تم تحديث البيانات بنجاح';
                // تحديث بيانات الجلسة إذا لزم الأمر
                $_SESSION['user_email'] = $email;
                // إعادة جلب البيانات المحدثة
                $user_stmt->execute();
                $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error_message = 'حدث خطأ أثناء تحديث البيانات';
            }
        } catch (PDOException $e) {
            $error_message = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    }
}

// معالجة رفع الصورة
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $file_type = $_FILES['profile_photo']['type'];
    $file_size = $_FILES['profile_photo']['size'];
    
    if (in_array($file_type, $allowed_types)) {
        // التحقق من حجم الملف (2MB كحد أقصى)
        if ($file_size > 2 * 1024 * 1024) {
            $error_message = 'حجم الملف كبير جداً. الحد الأقصى المسموح به هو 2MB';
        } else {
            $upload_dir = '../uploads/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $new_filename = 'profile_' . $user_cin . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                try {
                    // أولاً: التحقق إذا كان العمود profile_photo موجوداً
                    $check_column = $db->query("SHOW COLUMNS FROM users LIKE 'profile_photo'");
                    if ($check_column->rowCount() == 0) {
                        // إذا العمود غير موجود، ننشئه
                        $alter_query = "ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) NULL";
                        $db->exec($alter_query);
                    }
                    
                    // تحديث مسار الصورة في قاعدة البيانات
                    $photo_query = "UPDATE users SET profile_photo = :photo WHERE cin = :cin";
                    $photo_stmt = $db->prepare($photo_query);
                    $photo_stmt->bindParam(":photo", $new_filename);
                    $photo_stmt->bindParam(":cin", $user_cin);
                    
                    if ($photo_stmt->execute()) {
                        $success_message = $success_message ? $success_message . ' وتم تحديث الصورة' : 'تم تحديث الصورة بنجاح';
                        $user_data['profile_photo'] = $new_filename;
                    } else {
                        $error_message = 'حدث خطأ أثناء حفظ الصورة في قاعدة البيانات';
                    }
                } catch (PDOException $e) {
                    $error_message = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
                }
            } else {
                $error_message = 'حدث خطأ أثناء رفع الصورة';
            }
        }
    } else {
        $error_message = 'نوع الملف غير مسموح به. المسموح: JPG, JPEG, PNG, GIF';
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        /* Navigation */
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

        .nav-link::before {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: #3498db;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .nav-link.active::before {
            opacity: 1;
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

        /* Header */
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

        /* Dashboard Content */
        .dashboard-content {
            padding: 30px;
        }

        .welcome-section {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .welcome-content {
            position: relative;
            z-index: 2;
        }

        .welcome-badge {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }

        .profile-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            background-size: cover;
            background-position: center;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-avatar:hover {
            transform: scale(1.05);
        }

        .profile-avatar-edit {
            position: absolute;
            bottom: 5px;
            left: 5px;
            background: rgba(0,0,0,0.7);
            color: white;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .info-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-right: 4px solid #3498db;
        }

        .info-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .info-value {
            color: #7f8c8d;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .btn-save {
            background: linear-gradient(135deg, #3498db, #2980b9);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .alert-custom {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .action-btn {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2980b9);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-btn:hover {
            border-color: #3498db;
            transform: translateY(-2px);
            text-decoration: none;
            color: #2c3e50;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.15);
        }

        .action-btn:hover::before {
            transform: scaleX(1);
        }
    </style>
</head>
<body>
    <!-- Navigation Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="user-info">
                <div class="user-avatar" style="<?php echo !empty($user_data['profile_photo']) ? 'background-image: url(../uploads/profiles/' . $user_data['profile_photo'] . ')' : ''; ?>">
                    <?php if(empty($user_data['profile_photo'])): ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <h5 class="mb-1"><?php echo $user_data['name']; ?></h5>
                <p class="text-light mb-0" style="font-size: 0.9rem;">مواطن</p>
                <p class="text-light mb-0" style="font-size: 0.8rem;">CIN: <?php echo $user_data['cin']; ?></p>
            </div>
        </div>
        
        <div class="sidebar-menu">
            <div class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt"></i>
                    لوحة التحكم
                </a>
            </div>
            <div class="nav-item">
                <a href="violations.php" class="nav-link">
                    <i class="fas fa-exclamation-triangle"></i>
                    مخالفاتي
                </a>
            </div>
            <div class="nav-item">
                <a href="payments.php" class="nav-link">
                    <i class="fas fa-credit-card"></i>
                    المدفوعات
                </a>
            </div>
            <div class="nav-item">
                <a href="appeals.php" class="nav-link">
                    <i class="fas fa-gavel"></i>
                    الاعتراضات
                </a>
            </div>
            <div class="nav-item">
                <a href="profile.php" class="nav-link active">
                    <i class="fas fa-user-cog"></i>
                    الملف الشخصي
                </a>
            </div>
            <div class="nav-item mt-4">
                <a href="../logout.php" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    تسجيل الخروج
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <header class="main-header">
            <div class="d-flex justify-content-between align-items-center">
                <button class="menu-toggle" onclick="toggleSidebar()">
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
                                <i class="fas fa-user-cog me-2"></i>الملف الشخصي
                            </div>
                            <h1 class="display-6 fw-bold mb-3">إدارة الملف الشخصي</h1>
                            <p class="lead mb-0 opacity-75">تعديل معلوماتك الشخصية وصورة الحساب</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex gap-3 justify-content-end">
                                <button class="action-btn" onclick="document.getElementById('profilePhoto').click()">
                                    <i class="fas fa-camera fa-2x mb-2"></i>
                                    <h6 class="mb-1 fw-bold">تغيير الصورة</h6>
                                    <small class="text-muted">رفع صورة شخصية</small>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-custom alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- المعلومات الشخصية -->
                <div class="col-lg-6">
                    <div class="profile-card">
                        <h4 class="fw-bold mb-4 text-primary">
                            <i class="fas fa-id-card me-2"></i>
                            المعلومات الشخصية
                        </h4>
                        
                        <div class="info-item">
                            <div class="info-label">الاسم الكامل</div>
                            <div class="info-value"><?php echo htmlspecialchars($user_data['name']); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">رقم البطاقة (CIN)</div>
                            <div class="info-value"><?php echo $user_data['cin']; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">رقم رخصة القيادة</div>
                            <div class="info-value"><?php echo $user_data['num_driving']; ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">البريد الإلكتروني</div>
                            <div class="info-value"><?php echo htmlspecialchars($user_data['email']); ?></div>
                        </div>

                        <?php if(!empty($user_data['phone'])): ?>
                        <div class="info-item">
                            <div class="info-label">رقم الهاتف</div>
                            <div class="info-value"><?php echo htmlspecialchars($user_data['phone']); ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if(!empty($user_data['address'])): ?>
                        <div class="info-item">
                            <div class="info-label">العنوان</div>
                            <div class="info-value"><?php echo htmlspecialchars($user_data['address']); ?></div>
                        </div>
                        <?php endif; ?>

                        <div class="info-item">
                            <div class="info-label">تاريخ التسجيل</div>
                            <div class="info-value"><?php echo formatArabicDate($user_data['created_at']); ?></div>
                        </div>
                    </div>
                </div>

                <!-- تعديل المعلومات -->
                <div class="col-lg-6">
                    <div class="profile-card">
                        <h4 class="fw-bold mb-4 text-primary">
                            <i class="fas fa-edit me-2"></i>
                            تعديل المعلومات
                        </h4>

                        <form method="POST" action="profile.php" enctype="multipart/form-data">
                            <!-- حقل رفع الصورة مخفي -->
                            <input type="file" id="profilePhoto" name="profile_photo" accept="image/*" style="display: none;" onchange="this.form.submit()">

                            <div class="form-group">
                                <label class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">رقم الهاتف</label>
                                <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>" placeholder="أدخل رقم هاتفك">
                            </div>

                            <div class="form-group">
                                <label class="form-label">العنوان</label>
                                <textarea class="form-control" name="address" rows="3" placeholder="أدخل عنوانك"><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-save">
                                    <i class="fas fa-save me-2"></i>
                                    حفظ التغييرات
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- صورة الملف الشخصي -->
            <div class="row">
                <div class="col-12">
                    <div class="profile-card text-center">
                        <h4 class="fw-bold mb-4 text-primary">
                            <i class="fas fa-camera me-2"></i>
                            صورة الملف الشخصي
                        </h4>
                        
                        <div class="profile-avatar mx-auto" style="<?php echo !empty($user_data['profile_photo']) ? 'background-image: url(../uploads/profiles/' . $user_data['profile_photo'] . ')' : ''; ?>" onclick="document.getElementById('profilePhoto').click()">
                            <?php if(empty($user_data['profile_photo'])): ?>
                                <i class="fas fa-user"></i>
                            <?php endif; ?>
                            <div class="profile-avatar-edit">
                                <i class="fas fa-camera"></i>
                            </div>
                        </div>
                        
                        <p class="text-muted mt-3">انقر على الصورة لتغييرها</p>
                        <small class="text-muted">الأنواع المسموحة: JPG, JPEG, PNG, GIF - الحجم الأقصى: 2MB</small>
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

        // إظهار معاينة الصورة قبل الرفع
        document.getElementById('profilePhoto').addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                
                // التحقق من حجم الملف (2MB كحد أقصى)
                if (file.size > 2 * 1024 * 1024) {
                    alert('حجم الملف كبير جداً. الحد الأقصى المسموح به هو 2MB');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.querySelector('.profile-avatar').style.backgroundImage = 'url(' + e.target.result + ')';
                    const icon = document.querySelector('.profile-avatar i');
                    if (icon) {
                        icon.style.display = 'none';
                    }
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>