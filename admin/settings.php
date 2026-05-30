<?php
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

// Default settings array as fallback
$settings = [
    'admin_email' => 'admin@example.com',
    'support_phone' => '+21612345678',
    'doubling_period' => 30,
    'due_days' => 30,
    'late_penalty' => 10,
    'max_contest_days' => 15,
    'auto_double' => 1,
    'send_reminders' => 1,
    'email_violation_added' => 1,
    'email_payment_received' => 1,
    'email_contest_submitted' => 1,
    'notify_new_users' => 1,
    'notify_pending_violations' => 1,
    'notify_system_errors' => 1,
    'session_timeout' => 60,
    'max_login_attempts' => 5,
    'password_min_length' => 8,
    'password_expiry_days' => 90,
    'require_strong_password' => 1,
    'two_factor_auth' => 0,
    'ip_whitelist' => 0
];

// محاولة جلب إعدادات النظام مع معالجة الأخطاء
try {
    // التحقق من وجود الجدول أولاً
    $table_check = $db->query("SHOW TABLES LIKE 'system_settings'");
    
    if ($table_check->rowCount() > 0) {
        // الجدول موجود، جلب الإعدادات
        $settings_query = "SELECT * FROM system_settings";
        $settings_stmt = $db->query($settings_query);
        $db_settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // دمج الإعدادات من قاعدة البيانات مع الإعدادات الافتراضية
        $settings = array_merge($settings, $db_settings);
    } else {
        // الجدول غير موجود، عرض رسالة إعلامية
        $error = "جدول إعدادات النظام غير موجود. يتم استخدام الإعدادات الافتراضية.";
    }
} catch (PDOException $e) {
    $error = "خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage();
}

// تحديث إعدادات النظام
if ($_POST && isset($_POST['update_settings'])) {
    try {
        // التحقق من وجود الجدول أولاً
        $table_check = $db->query("SHOW TABLES LIKE 'system_settings'");
        
        if ($table_check->rowCount() == 0) {
            // إنشاء الجدول إذا لم يكن موجوداً
            $create_table_query = "
                CREATE TABLE system_settings (
                    setting_key VARCHAR(100) PRIMARY KEY,
                    setting_value TEXT,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ";
            $db->exec($create_table_query);
            $success .= "تم إنشاء جدول الإعدادات بنجاح. ";
        }
        
        // تحديث الإعدادات
        $allowed_settings_keys = array_keys($settings);
        foreach ($_POST as $key => $value) {
            if ($key !== 'update_settings' && in_array($key, $allowed_settings_keys)) {
                // تنظيف القيمة
                $key = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
                $value = is_array($value) ? implode(',', array_map('sanitizeInput', $value)) : sanitizeInput($value);
                
                $upsert_query = "
                    INSERT INTO system_settings (setting_key, setting_value) 
                    VALUES (:key, :value) 
                    ON DUPLICATE KEY UPDATE setting_value = :value, updated_at = NOW()
                ";
                
                $stmt = $db->prepare($upsert_query);
                $stmt->bindParam(":key", $key);
                $stmt->bindParam(":value", $value);
                $stmt->execute();
            }
        }
        
        $success .= "تم تحديث الإعدادات بنجاح";
        
        // تحديث مصفوفة الإعدادات المحلية
        foreach ($_POST as $key => $value) {
            if ($key !== 'update_settings') {
                $settings[$key] = $value;
            }
        }
        
    } catch (PDOException $e) {
        $error = "خطأ في تحديث الإعدادات: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات - <?php echo SITE_NAME; ?></title>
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
                <h4 class="mb-0">الإعدادات</h4>
            </div>
        </header>

        <div class="dashboard-content">
          

            <div class="row">
                <!-- Sidebar Menu -->
                <div class="col-lg-3 mb-4">
                    <div class="admin-card">
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <a href="#general" class="list-group-item list-group-item-action active" 
                                   data-bs-toggle="list">
                                    <i class="fas fa-cog me-2"></i>الإعدادات العامة
                                </a>
                                <a href="#violations" class="list-group-item list-group-item-action" 
                                   data-bs-toggle="list">
                                    <i class="fas fa-exclamation-triangle me-2"></i>إعدادات المخالفات
                                </a>
                                <a href="#notifications" class="list-group-item list-group-item-action" 
                                   data-bs-toggle="list">
                                    <i class="fas fa-bell me-2"></i>الإشعارات
                                </a>
                                <a href="#security" class="list-group-item list-group-item-action" 
                                   data-bs-toggle="list">
                                    <i class="fas fa-shield-alt me-2"></i>الأمان
                                </a>
                                <a href="#backup" class="list-group-item list-group-item-action" 
                                   data-bs-toggle="list">
                                    <i class="fas fa-database me-2"></i>النسخ الاحتياطي
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Settings Content -->
                <div class="col-lg-9">
                    <div class="tab-content">
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="general">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="fas fa-cog me-2"></i>
                                        الإعدادات العامة
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="site_name" class="form-label">اسم الموقع</label>
                                                <input type="text" class="form-control" id="site_name" 
                                                       name="site_name" value="<?php echo SITE_NAME; ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="site_url" class="form-label">رابط الموقع</label>
                                                <input type="url" class="form-control" id="site_url" 
                                                       name="site_url" value="<?php echo SITE_URL; ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="admin_email" class="form-label">البريد الإلكتروني للإدارة</label>
                                                <input type="email" class="form-control" id="admin_email" 
                                                       name="admin_email" value="<?php echo $settings['admin_email']; ?>" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="support_phone" class="form-label">هاتف الدعم</label>
                                                <input type="tel" class="form-control" id="support_phone" 
                                                       name="support_phone" value="<?php echo $settings['support_phone']; ?>">
                                            </div>
                                            <div class="col-12 mb-3">
                                                <label for="site_description" class="form-label">وصف الموقع</label>
                                                <textarea class="form-control" id="site_description" 
                                                          name="site_description" rows="3">نظام إدارة المخالفات المرورية - تونس</textarea>
                                            </div>
                                            <div class="col-12">
                                                <button type="submit" name="update_settings" class="btn btn-success">
                                                    <i class="fas fa-save me-1"></i>حفظ الإعدادات
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Violations Settings -->
                        <div class="tab-pane fade" id="violations">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        إعدادات المخالفات
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="doubling_period" class="form-label">فترة مضاعفة المخالفات (أيام)</label>
                                                <input type="number" class="form-control" id="doubling_period" 
                                                       name="doubling_period" value="<?php echo $settings['doubling_period']; ?>" min="1" required>
                                                <div class="form-text">عدد الأيام اللازمة لمضاعفة قيمة المخالفة</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="due_days" class="form-label">فترة السداد (أيام)</label>
                                                <input type="number" class="form-control" id="due_days" 
                                                       name="due_days" value="<?php echo $settings['due_days']; ?>" min="1" required>
                                                <div class="form-text">عدد الأيام المسموح بها لسداد المخالفة</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="late_penalty" class="form-label">غرامة التأخير (د.ت)</label>
                                                <input type="number" class="form-control" id="late_penalty" 
                                                       name="late_penalty" value="<?php echo $settings['late_penalty']; ?>" min="0" step="0.01" required>
                                                <div class="form-text">قيمة الغرامة المضافة لكل فترة تأخير</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="max_contest_days" class="form-label">أقصى مدة للاعتراض (أيام)</label>
                                                <input type="number" class="form-control" id="max_contest_days" 
                                                       name="max_contest_days" value="<?php echo $settings['max_contest_days']; ?>" min="1" required>
                                                <div class="form-text">عدد الأيام المسموح بها لتقديم الاعتراض</div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="auto_double" 
                                                           name="auto_double" <?php echo $settings['auto_double'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="auto_double">
                                                        المضاعفة التلقائية للمخالفات المتأخرة
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="send_reminders" 
                                                           name="send_reminders" <?php echo $settings['send_reminders'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="send_reminders">
                                                        إرسال تذكير بمواعيد الاستحقاق
                                                    </label>
                                                </div>
                                                <button type="submit" name="update_settings" class="btn btn-success">
                                                    <i class="fas fa-save me-1"></i>حفظ الإعدادات
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Notifications Settings -->
                        <div class="tab-pane fade" id="notifications">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="fas fa-bell me-2"></i>
                                        إعدادات الإشعارات
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <h6 class="fw-bold mb-3">إشعارات البريد الإلكتروني</h6>
                                        <div class="row mb-4">
                                            <div class="col-12">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="email_violation_added" 
                                                           name="email_violation_added" <?php echo $settings['email_violation_added'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="email_violation_added">
                                                        إشعار عند إضافة مخالفة جديدة
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="email_payment_received" 
                                                           name="email_payment_received" <?php echo $settings['email_payment_received'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="email_payment_received">
                                                        إشعار عند استلام دفعة
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="email_contest_submitted" 
                                                           name="email_contest_submitted" <?php echo $settings['email_contest_submitted'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="email_contest_submitted">
                                                        إشعار عند تقديم اعتراض
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold mb-3">إشعارات النظام</h6>
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="notify_new_users" 
                                                           name="notify_new_users" <?php echo $settings['notify_new_users'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="notify_new_users">
                                                        إشعار بالمستخدمين الجدد
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="notify_pending_violations" 
                                                           name="notify_pending_violations" <?php echo $settings['notify_pending_violations'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="notify_pending_violations">
                                                        إشعار بالمخالفات المعلقة
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="notify_system_errors" 
                                                           name="notify_system_errors" <?php echo $settings['notify_system_errors'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="notify_system_errors">
                                                        إشعار بأخطاء النظام
                                                    </label>
                                                </div>
                                                <button type="submit" name="update_settings" class="btn btn-success">
                                                    <i class="fas fa-save me-1"></i>حفظ الإعدادات
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Security Settings -->
                        <div class="tab-pane fade" id="security">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="fas fa-shield-alt me-2"></i>
                                        إعدادات الأمان
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="session_timeout" class="form-label">مدة انتهاء الجلسة (دقائق)</label>
                                                <input type="number" class="form-control" id="session_timeout" 
                                                       name="session_timeout" value="<?php echo $settings['session_timeout']; ?>" min="5" required>
                                                <div class="form-text">مدة الجلسة قبل انتهاء صلاحيتها</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="max_login_attempts" class="form-label">أقصى عدد لمحاولات الدخول</label>
                                                <input type="number" class="form-control" id="max_login_attempts" 
                                                       name="max_login_attempts" value="<?php echo $settings['max_login_attempts']; ?>" min="1" required>
                                                <div class="form-text">عدد المحاولات المسموح بها قبل قفل الحساب</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="password_min_length" class="form-label">الحد الأدنى لكلمة المرور</label>
                                                <input type="number" class="form-control" id="password_min_length" 
                                                       name="password_min_length" value="<?php echo $settings['password_min_length']; ?>" min="6" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="password_expiry_days" class="form-label">انتهاء صلاحية كلمة المرور (أيام)</label>
                                                <input type="number" class="form-control" id="password_expiry_days" 
                                                       name="password_expiry_days" value="<?php echo $settings['password_expiry_days']; ?>" min="1">
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="require_strong_password" 
                                                           name="require_strong_password" <?php echo $settings['require_strong_password'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="require_strong_password">
                                                        اشتراط كلمة مرور قوية
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="two_factor_auth" 
                                                           name="two_factor_auth" <?php echo $settings['two_factor_auth'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="two_factor_auth">
                                                        المصادقة الثنائية للمديرين
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="ip_whitelist" 
                                                           name="ip_whitelist" <?php echo $settings['ip_whitelist'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="ip_whitelist">
                                                        قائمة IP المسموح بها
                                                    </label>
                                                </div>
                                                <button type="submit" name="update_settings" class="btn btn-success">
                                                    <i class="fas fa-save me-1"></i>حفظ الإعدادات
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Backup Settings -->
                        <div class="tab-pane fade" id="backup">
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="fas fa-database me-2"></i>
                                        النسخ الاحتياطي
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <div class="admin-card bg-light">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-download fa-3x text-primary mb-3"></i>
                                                    <h5 class="fw-bold">نسخ احتياطي يدوي</h5>
                                                    <p class="text-muted">إنشاء نسخة احتياطية كاملة لقاعدة البيانات</p>
                                                    <a href="backup_database.php" class="btn btn-primary">
                                                        <i class="fas fa-download me-1"></i>إنشاء نسخة احتياطية
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-4">
                                            <div class="admin-card bg-light">
                                                <div class="card-body text-center">
                                                    <i class="fas fa-history fa-3x text-success mb-3"></i>
                                                    <h5 class="fw-bold">النسخ التلقائي</h5>
                                                    <p class="text-muted">تحديث إعدادات النسخ الاحتياطي التلقائي</p>
                                                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#autoBackupModal">
                                                        <i class="fas fa-cog me-1"></i>تكوين النسخ التلقائي
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="admin-card">
                                        <div class="card-header bg-transparent">
                                            <h6 class="mb-0 fw-bold">النسخ الاحتياطية السابقة</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table class="admin-table">
                                                    <thead>
                                                        <tr>
                                                            <th>اسم الملف</th>
                                                            <th>الحجم</th>
                                                            <th>التاريخ</th>
                                                            <th>الإجراءات</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted py-4">
                                                                <i class="fas fa-database fa-2x mb-2"></i>
                                                                <br>لا توجد نسخ احتياطية
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Auto Backup Modal -->
    <div class="modal fade" id="autoBackupModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">النسخ الاحتياطي التلقائي</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="backup_frequency" class="form-label">معدل النسخ الاحتياطي</label>
                            <select class="form-select" id="backup_frequency" name="backup_frequency">
                                <option value="daily">يومي</option>
                                <option value="weekly" selected>أسبوعي</option>
                                <option value="monthly">شهري</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="backup_time" class="form-label">وقت النسخ الاحتياطي</label>
                            <input type="time" class="form-control" id="backup_time" name="backup_time" value="02:00">
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="auto_backup_enabled" name="auto_backup_enabled" checked>
                            <label class="form-check-label" for="auto_backup_enabled">تفعيل النسخ الاحتياطي التلقائي</label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-primary">حفظ الإعدادات</button>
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

        // Initialize tab functionality
        document.addEventListener('DOMContentLoaded', function() {
            const triggerTabList = [].slice.call(document.querySelectorAll('a[data-bs-toggle="list"]'));
            triggerTabList.forEach(function (triggerEl) {
                const tabTrigger = new bootstrap.Tab(triggerEl);
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault();
                    tabTrigger.show();
                });
            });
        });
    </script>
</body>
</html>