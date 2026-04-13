
<?php
include 'includes/config.php';
include 'includes/database.php';
include 'includes/auth.php';
include 'includes/functions.php';

// إذا كان المستخدم مسجل دخول already, redirect إلى dashboard
if (isset($_SESSION['user_type'])) {
    $redirect_url = ($_SESSION['user_type'] == 'admin') ? 'admin/dashboard.php' : 'user/dashboard.php';
    header("Location: " . $redirect_url);
    exit;
}

$error = '';
$success = '';

// معالجة إنشاء الحساب
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // جلب البيانات من النموذج
    $cin = sanitizeInput($_POST['cin']);
    $num_driving = sanitizeInput($_POST['num_driving']);
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $password = sanitizeInput($_POST['password']);
    $confirm_password = sanitizeInput($_POST['confirm_password']);

    // التحقق من البيانات
    if (empty($cin) || empty($num_driving) || empty($name) || empty($password)) {
        $error = "جميع الحقول الإلزامية مطلوبة!";
    } elseif ($password !== $confirm_password) {
        $error = "كلمات المرور غير متطابقة!";
    } elseif (strlen($password) < 6) {
        $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل!";
    } elseif (!preg_match('/^\d{8}$/', $cin)) {
        $error = "رقم CIN يجب أن يتكون من 8 أرقام فقط!";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        // التحقق إذا كان CIN مسجل مسبقاً
        $check_query = "SELECT cin FROM users WHERE cin = :cin";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":cin", $cin);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $error = "رقم CIN مسجل مسبقاً!";
        } else {
            // التحقق إذا كان رقم الرخصة مسجل مسبقاً
            $check_driving_query = "SELECT num_driving FROM users WHERE num_driving = :num_driving";
            $check_driving_stmt = $db->prepare($check_driving_query);
            $check_driving_stmt->bindParam(":num_driving", $num_driving);
            $check_driving_stmt->execute();

            if ($check_driving_stmt->rowCount() > 0) {
                $error = "رقم رخصة القيادة مسجل مسبقاً!";
            } else {
                // إنشاء الحساب الجديد
                $auth = new Auth();
                if ($auth->register($cin, $num_driving, $name, $email, $phone, $password)) {
                    $success = "تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.";
                    
                    // إعادة توجيه إلى صفحة Login بعد 3 ثواني
                    header("refresh:3;url=login.php");
                } else {
                    $error = "حدث خطأ أثناء إنشاء الحساب!";
                }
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
    <title>إنشاء حساب جديد - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .register-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            width: 100%;
            max-width: 500px;
        }

        .register-header {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 20px 20px 0 0;
            padding: 30px;
            text-align: center;
            color: white;
        }

        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }

        .step {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            color: #6c757d;
        }

        .step.active {
            background: #667eea;
            color: white;
        }

        .step.completed {
            background: #28a745;
            color: white;
        }

        .password-strength {
            height: 5px;
            border-radius: 5px;
            margin-top: 5px;
            background: #e9ecef;
        }

        .password-strength .progress {
            height: 100%;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .strength-weak { background: #dc3545; width: 25%; }
        .strength-fair { background: #fd7e14; width: 50%; }
        .strength-good { background: #ffc107; width: 75%; }
        .strength-strong { background: #28a745; width: 100%; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card fade-in">
            <div class="register-header">
                <h3><i class="fas fa-user-plus"></i> إنشاء حساب جديد</h3>
                <p class="mb-0">انضم إلينا وتمتع بخدماتنا المميزة</p>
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
                        <div class="mt-2">
                            <small>سيتم توجيهك إلى صفحة تسجيل الدخول خلال 3 ثوان...</small>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Step Indicator -->
                <div class="step-indicator">
                    <div class="step active" data-step="1">1</div>
                    <div class="step" data-step="2">2</div>
                </div>

                <form action="register.php" method="POST" id="registerForm">
                    <!-- Step 1: Personal Information -->
                    <div class="form-step active" id="step1">
                        <h5 class="text-center mb-4 text-primary">
                            <i class="fas fa-user-circle"></i> المعلومات الشخصية
                        </h5>

                        <div class="mb-3">
                            <label for="cin" class="form-label">
                                <i class="fas fa-id-card"></i> رقم CIN <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="cin" name="cin" 
                                   placeholder="أدخل رقم CIN (8 أرقام)" 
                                   value="<?php echo isset($_POST['cin']) ? htmlspecialchars($_POST['cin']) : ''; ?>" 
                                   required maxlength="8" pattern="[0-9]{8}">
                            <div class="form-text">يجب أن يتكون رقم CIN من 8 أرقام</div>
                        </div>

                        <div class="mb-3">
                            <label for="num_driving" class="form-label">
                                <i class="fas fa-car"></i> رقم رخصة القيادة <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="num_driving" name="num_driving" 
                                   placeholder="أدخل رقم رخصة القيادة" 
                                   value="<?php echo isset($_POST['num_driving']) ? htmlspecialchars($_POST['num_driving']) : ''; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">
                                <i class="fas fa-user"></i> الاسم الكامل <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   placeholder="أدخل الاسم الكامل" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope"></i> البريد الإلكتروني
                                </label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="example@email.com" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">
                                    <i class="fas fa-phone"></i> رقم الهاتف
                                </label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       placeholder="+216 XX XXX XXX" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home"></i> الرئيسية
                            </a>
                            <button type="button" class="btn btn-primary" onclick="nextStep()">
                                التالي <i class="fas fa-arrow-left"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Account Security -->
                    <div class="form-step" id="step2">
                        <h5 class="text-center mb-4 text-primary">
                            <i class="fas fa-shield-alt"></i> أمان الحساب
                        </h5>

                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i> كلمة المرور <span class="text-danger">*</span>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="أدخل كلمة المرور (6 أحرف على الأقل)" 
                                   required minlength="6">
                            <div class="password-strength">
                                <div class="progress" id="passwordStrength"></div>
                            </div>
                            <div class="form-text" id="passwordFeedback"></div>
                        </div>

                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-lock"></i> تأكيد كلمة المرور <span class="text-danger">*</span>
                            </label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                   placeholder="أعد إدخال كلمة المرور" required>
                            <div class="form-text" id="confirmFeedback"></div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">
                                أوافق على <a href="terms.php" class="text-primary" target="_blank">شروط الاستخدام</a> 
                                و <a href="privacy.php" class="text-primary" target="_blank">سياسة الخصوصية</a>
                            </label>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-secondary" onclick="prevStep()">
                                <i class="fas fa-arrow-right"></i> السابق
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check"></i> إنشاء الحساب
                            </button>
                        </div>
                    </div>
                </form>

                <hr class="my-4">

                <div class="text-center">
                    <p class="mb-0">لديك حساب بالفعل؟ 
                        <a href="login.php" class="text-primary text-decoration-none">
                            <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentStep = 1;
        const totalSteps = 2;

        function updateStepIndicator() {
            document.querySelectorAll('.step').forEach((step, index) => {
                step.classList.remove('active', 'completed');
                if (index + 1 === currentStep) {
                    step.classList.add('active');
                } else if (index + 1 < currentStep) {
                    step.classList.add('completed');
                }
            });
        }

        function showStep(stepNumber) {
            document.querySelectorAll('.form-step').forEach(step => {
                step.classList.remove('active');
            });
            document.getElementById(`step${stepNumber}`).classList.add('active');
            currentStep = stepNumber;
            updateStepIndicator();
        }

        function nextStep() {
            // التحقق من صحة البيانات في الخطوة الحالية
            if (currentStep === 1) {
                const cin = document.getElementById('cin').value;
                const numDriving = document.getElementById('num_driving').value;
                const name = document.getElementById('name').value;

                if (!cin || !numDriving || !name) {
                    alert('الرجاء ملء جميع الحقول الإلزامية!');
                    return;
                }

                if (!/^\d{8}$/.test(cin)) {
                    alert('رقم CIN يجب أن يتكون من 8 أرقام!');
                    return;
                }
            }

            if (currentStep < totalSteps) {
                showStep(currentStep + 1);
            }
        }

        function prevStep() {
            if (currentStep > 1) {
                showStep(currentStep - 1);
            }
        }

        // تحقق من قوة كلمة المرور
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const feedback = document.getElementById('passwordFeedback');
            
            let strength = 0;
            let feedbackText = '';

            if (password.length >= 6) strength += 25;
            if (/[A-Z]/.test(password)) strength += 25;
            if (/[0-9]/.test(password)) strength += 25;
            if (/[^A-Za-z0-9]/.test(password)) strength += 25;

            strengthBar.className = 'progress';
            
            if (password.length === 0) {
                feedbackText = 'أدخل كلمة المرور';
            } else if (strength <= 25) {
                strengthBar.classList.add('strength-weak');
                feedbackText = 'ضعيفة';
            } else if (strength <= 50) {
                strengthBar.classList.add('strength-fair');
                feedbackText = 'متوسطة';
            } else if (strength <= 75) {
                strengthBar.classList.add('strength-good');
                feedbackText = 'جيدة';
            } else {
                strengthBar.classList.add('strength-strong');
                feedbackText = 'قوية';
            }

            feedback.textContent = `قوة كلمة المرور: ${feedbackText}`;
        });

        // تحقق من تطابق كلمات المرور
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const feedback = document.getElementById('confirmFeedback');

            if (confirmPassword.length === 0) {
                feedback.textContent = 'أعد إدخال كلمة المرور';
                feedback.className = 'form-text';
            } else if (password === confirmPassword) {
                feedback.textContent = 'كلمات المرور متطابقة ✓';
                feedback.className = 'form-text text-success';
            } else {
                feedback.textContent = 'كلمات المرور غير متطابقة ✗';
                feedback.className = 'form-text text-danger';
            }
        });

        // منع إرسال النموذج إذا لم يتم الموافقة على الشروط
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                e.preventDefault();
                alert('يجب الموافقة على شروط الاستخدام وسياسة الخصوصية!');
            }
        });

        // التحقق من CIN فورياً
        document.getElementById('cin').addEventListener('blur', function() {
            const cin = this.value;
            if (cin && !/^\d{8}$/.test(cin)) {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
        });
    </script>
</body>
</html>
