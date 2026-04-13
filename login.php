<?php
session_start();
include 'includes/config.php';
include 'includes/database.php';
include 'includes/auth.php';
include 'includes/functions.php';


if (isset($_SESSION['user_type'])) {
    switch ($_SESSION['user_type']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            exit;
        case 'officer':
            header("Location: officer/officer_dashboard.php");
            exit;
        case 'user':
            header("Location: user/dashboard.php");
            exit;
        default:
            header("Location: index.php");
            exit;
    }
}

$error = '';
$success = '';


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $identifier = sanitizeInput($_POST['identifier']);
    $password = sanitizeInput($_POST['password']);
    $user_type = sanitizeInput($_POST['user_type']);


    if (empty($identifier) || empty($password) || empty($user_type)) {
        $error = "جميع الحقول مطلوبة!";
    } else {
        $auth = new Auth();
        
        if ($auth->login($identifier, $password)) {
            $success = "تم تسجيل الدخول بنجاح!";
            
            // إعادة توجيه فورية بعد تسجيل الدخول الناجح
            switch ($_SESSION['user_type']) {
                case 'admin':
                    header("Location: admin/dashboard.php");
                    exit;
                case 'officer':
                    header("Location: officer/officer_dashboard.php");
                    exit;
                case 'user':
                    header("Location: user/dashboard.php");
                    exit;
                default:
                    header("Location: index.php");
                    exit;
            }
        } else {
            $error = "بيانات الدخول غير صحيحة!";
        }
    }
}


$default_user_type = isset($_POST['user_type']) ? $_POST['user_type'] : 'user';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }

        .login-header {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 20px 20px 0 0;
            padding: 30px;
            text-align: center;
            color: white;
        }

        .user-type-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-user {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .badge-officer {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .badge-admin {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        .user-type-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 20px 0;
        }

        .user-type-option {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .user-type-option:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .user-type-option.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }

        .user-type-icon {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .btn-loading {
            position: relative;
        }

        .btn-loading .btn-text {
            opacity: 0;
        }

        .btn-loading .loading-spinner {
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h3><i class="fas fa-traffic-light"></i> نظام المخالفات المرورية</h3>
                <p class="mb-0">تسجيل الدخول إلى النظام</p>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" id="loginForm">
                    <!-- اختيار نوع المستخدم -->
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3">
                            <i class="fas fa-users"></i> اختر نوع المستخدم
                        </label>
                        
                        <div class="user-type-options">
                            <div class="user-type-option <?php echo $default_user_type == 'user' ? 'selected' : ''; ?>" onclick="selectUserType('user')">
                                <div class="user-type-icon text-primary">
                                    <i class="fas fa-user"></i>
                                </div>
                                <h6 class="fw-bold mb-1">مواطن</h6>
                                <input type="radio" name="user_type" value="user" class="d-none" <?php echo $default_user_type == 'user' ? 'checked' : ''; ?> required>
                            </div>

                            <div class="user-type-option <?php echo $default_user_type == 'officer' ? 'selected' : ''; ?>" onclick="selectUserType('officer')">
                                <div class="user-type-icon text-success">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <h6 class="fw-bold mb-1">عون</h6>
                                <input type="radio" name="user_type" value="officer" class="d-none" <?php echo $default_user_type == 'officer' ? 'checked' : ''; ?>>
                            </div>

                            <div class="user-type-option <?php echo $default_user_type == 'admin' ? 'selected' : ''; ?>" onclick="selectUserType('admin')">
                                <div class="user-type-icon text-danger">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <h6 class="fw-bold mb-1">مدير</h6>
                                <input type="radio" name="user_type" value="admin" class="d-none" <?php echo $default_user_type == 'admin' ? 'checked' : ''; ?>>
                            </div>
                        </div>
                    </div>

                    <!-- حقل المعرف -->
                    <div class="mb-3">
                        <label for="identifier" class="form-label fw-bold">
                            <i class="fas fa-id-card"></i> 
                            <span id="identifierLabel">
                                <?php 
                                if ($default_user_type == 'user') echo 'رقم البطاقة الوطنية (CIN)';
                                elseif ($default_user_type == 'officer') echo 'رقم الشارة';
                                else echo 'المعرف (CIN أو البريد)';
                                ?>
                            </span>
                        </label>
                        <input type="text" class="form-control" id="identifier" name="identifier" 
                               placeholder="<?php 
                               if ($default_user_type == 'user') echo 'أدخل رقم CIN (8 أرقام)';
                               elseif ($default_user_type == 'officer') echo 'أدخل رقم الشارة';
                               else echo 'أدخل CIN أو البريد الإلكتروني';
                               ?>" 
                               required 
                               value="<?php echo isset($_POST['identifier']) ? htmlspecialchars($_POST['identifier']) : ''; ?>"
                               <?php if ($default_user_type == 'user') echo 'pattern="[0-9]{8}" maxlength="8"'; ?>>
                        <div class="form-text" id="identifierHelp">
                            <?php 
                            if ($default_user_type == 'user') echo 'يجب أن يتكون رقم CIN من 8 أرقام فقط';
                            elseif ($default_user_type == 'officer') echo 'أدخل رقم الشارة الخاص بك';
                            else echo 'أدخل رقم CIN أو البريد الإلكتروني';
                            ?>
                        </div>
                    </div>

                    <!-- كلمة المرور -->
                    <div class="mb-4">
                        <label for="password" class="form-label fw-bold">
                            <i class="fas fa-lock"></i> كلمة المرور
                        </label>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="أدخل كلمة المرور" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3 mb-3" id="loginBtn">
                        <span class="btn-text">
                            <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                        </span>
                        <div class="loading-spinner"></div>
                    </button>
                </form>

                <div class="text-center">
                    <p class="mb-2">ليس لديك حساب؟ 
                        <a href="register.php" class="text-decoration-none fw-bold">
                            <i class="fas fa-user-plus"></i> إنشاء حساب جديد
                        </a>
                    </p>
                    <a href="index.php" class="text-decoration-none">
                        <i class="fas fa-home"></i> العودة للصفحة الرئيسية
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectUserType(userType) {
            // إزالة التحديد من جميع الخيارات
            document.querySelectorAll('.user-type-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // إضافة التحديد للخيار المختار
            event.currentTarget.classList.add('selected');
            
            // تحديد الراديو
            const radio = event.currentTarget.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // تحديث النص حسب نوع المستخدم
            updateIdentifierField(userType);
        }

        function updateIdentifierField(userType) {
            const identifierLabel = document.getElementById('identifierLabel');
            const identifierInput = document.getElementById('identifier');
            const identifierHelp = document.getElementById('identifierHelp');
            
            // إزالة جميع السمات أولاً
            identifierInput.removeAttribute('pattern');
            identifierInput.removeAttribute('maxlength');
            identifierInput.removeAttribute('minlength');
            
            switch(userType) {
                case 'user':
                    identifierLabel.innerHTML = 'رقم البطاقة الوطنية (CIN)';
                    identifierInput.placeholder = 'أدخل رقم CIN (8 أرقام)';
                    identifierHelp.innerHTML = 'يجب أن يتكون رقم CIN من 8 أرقام فقط';
                    identifierInput.setAttribute('pattern', '[0-9]{8}');
                    identifierInput.setAttribute('maxlength', '8');
                    break;
                case 'officer':
                    identifierLabel.innerHTML = 'رقم الشارة';
                    identifierInput.placeholder = 'أدخل رقم الشارة';
                    identifierHelp.innerHTML = 'أدخل رقم الشارة الخاص بك';
                    // لا توجد قيود للشارة
                    break;
                case 'admin':
                    identifierLabel.innerHTML = 'المعرف (CIN أو البريد)';
                    identifierInput.placeholder = 'أدخل CIN أو البريد الإلكتروني';
                    identifierHelp.innerHTML = 'أدخل رقم CIN أو البريد الإلكتروني';
                    // لا توجد قيود للمدير
                    break;
            }
        }

        // تهيئة الحقل حسب النوع المختار عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            const selectedType = document.querySelector('input[name="user_type"]:checked').value;
            updateIdentifierField(selectedType);
        });

        // إضافة مؤشر التحميل عند الضغط على زر التسجيل
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loginBtn = document.getElementById('loginBtn');
            loginBtn.classList.add('btn-loading');
            loginBtn.disabled = true;
        });

        // إظهار رسالة الخطأ إذا كانت موجودة
        <?php if ($error): ?>
            setTimeout(() => {
                const alert = document.querySelector('.alert-danger');
                if (alert) {
                    alert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        <?php endif; ?>
    </script>
</body>
</html>