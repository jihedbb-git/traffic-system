<?php

function getUserData($cin) {
    global $db;
    
    try {
        $query = "SELECT * FROM users WHERE cin = :cin";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":cin", $cin);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error in getUserData: " . $e->getMessage());
        return null;
    }
}

/**
 * تنسيق التاريخ بالعربية
 */
function formatArabicDate($date) {
    if (empty($date)) return '';
    
    $months = [
        'January' => 'يناير',
        'February' => 'فبراير', 
        'March' => 'مارس',
        'April' => 'أبريل',
        'May' => 'مايو',
        'June' => 'يونيو',
        'July' => 'يوليو',
        'August' => 'أغسطس',
        'September' => 'سبتمبر',
        'October' => 'أكتوبر',
        'November' => 'نوفمبر',
        'December' => 'ديسمبر'
    ];
    
    $english_date = date('d F Y', strtotime($date));
    return str_replace(array_keys($months), array_values($months), $english_date);
}

/**
 * إنشاء badge للحالة
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning">قيد الانتظار</span>',
        'paid' => '<span class="badge bg-success">تم الدفع</span>',
        'contested' => '<span class="badge bg-danger">معترض عليها</span>',
        'approved' => '<span class="badge bg-success">مقبول</span>',
        'rejected' => '<span class="badge bg-danger">مرفوض</span>',
        'cancelled' => '<span class="badge bg-secondary">ملغاة</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">' . $status . '</span>';
}

/**
 * تحويل المبلغ إلى تنسيق العملة
 */
function formatCurrency($amount) {
    return number_format($amount, 2) . ' ' . CURRENCY;
}

/**
 * التحقق من صحة البريد الإلكتروني
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * التحقق من صحة رقم الهاتف التونسي
 */
function isValidTunisianPhone($phone) {
    return preg_match('/^(\+216|00216)?[2459][0-9]{7}$/', $phone);
}

/**
 * إنشاء رمز عشوائي
 */
function generateRandomCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

/**
 * حساب الأيام المتبقية حتى تاريخ الاستحقاق
 */
function getDaysRemaining($due_date) {
    $now = time();
    $due = strtotime($due_date);
    $diff = $due - $now;
    $days = ceil($diff / (60 * 60 * 24));
    
    return $days;
}

/**
 * الحصول على حالة الاستعجال بناءً على الأيام المتبقية
 */
function getUrgencyStatus($due_date) {
    $days = getDaysRemaining($due_date);
    
    if ($days < 0) {
        return ['status' => 'expired', 'class' => 'danger', 'text' => 'منتهي الصلاحية'];
    } elseif ($days <= 3) {
        return ['status' => 'urgent', 'class' => 'danger', 'text' => 'مستعجل'];
    } elseif ($days <= 7) {
        return ['status' => 'warning', 'class' => 'warning', 'text' => 'قريب من الانتهاء'];
    } else {
        return ['status' => 'normal', 'class' => 'success', 'text' => 'عادي'];
    }
}

/**
 * تسجيل نشاط المستخدم
 */
function logUserActivity($user_cin, $activity, $details = '') {
    global $db;
    
    try {
        $query = "INSERT INTO user_activities (user_cin, activity, details, ip_address, user_agent) 
                  VALUES (:user_cin, :activity, :details, :ip_address, :user_agent)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":user_cin", $user_cin);
        $stmt->bindParam(":activity", $activity);
        $stmt->bindParam(":details", $details);
        $stmt->bindParam(":ip_address", $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(":user_agent", $_SERVER['HTTP_USER_AGENT']);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}

/**
 * إعادة توجيه مع رسالة
 */
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
    header("Location: $url");
    exit;
}

/**
 * عرض رسالة الفلاش
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $alert_class = '';
        
        switch ($message['type']) {
            case 'success':
                $alert_class = 'alert-success';
                $icon = 'fa-check-circle';
                break;
            case 'error':
                $alert_class = 'alert-danger';
                $icon = 'fa-exclamation-circle';
                break;
            case 'warning':
                $alert_class = 'alert-warning';
                $icon = 'fa-exclamation-triangle';
                break;
            case 'info':
                $alert_class = 'alert-info';
                $icon = 'fa-info-circle';
                break;
            default:
                $alert_class = 'alert-info';
                $icon = 'fa-info-circle';
        }
        
        echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">
                <i class="fas ' . $icon . ' me-2"></i>
                ' . $message['message'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
        
        unset($_SESSION['flash_message']);
    }
}

/**
 * التحقق من صلاحية الملف المرفوع
 */
function validateUploadedFile($file, $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'], $max_size = 2097152) {
    $errors = [];
    
    // التحقق من وجود الملف
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'حدث خطأ أثناء رفع الملف';
        return $errors;
    }
    
    // التحقق من نوع الملف
    if (!in_array($file['type'], $allowed_types)) {
        $errors[] = 'نوع الملف غير مسموح به. المسموح: ' . implode(', ', $allowed_types);
    }
    
    // التحقق من حجم الملف
    if ($file['size'] > $max_size) {
        $errors[] = 'حجم الملف كبير جداً. الحد الأقصى: ' . ($max_size / 1024 / 1024) . ' MB';
    }
    
    // التحقق من امتداد الملف
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, $allowed_extensions)) {
        $errors[] = 'امتداد الملف غير مسموح به. المسموح: ' . implode(', ', $allowed_extensions);
    }
    
    return $errors;
}

/**
 * رفع صورة المستخدم
 */
function uploadUserProfilePhoto($file, $user_cin) {
    $upload_dir = '../uploads/profiles/';
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // إنشاء اسم فريد للملف
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = 'profile_' . $user_cin . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return $new_filename;
    }
    
    return false;
}

/**
 * رفع صورة العون
 */
function uploadOfficerProfilePhoto($file, $officer_id) {
    $upload_dir = '../uploads/officer/';
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // التحقق من نوع الملف
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
    $file_type = $file['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        return false;
    }
    
    // التحقق من حجم الملف (2MB كحد أقصى)
    if ($file['size'] > 2 * 1024 * 1024) {
        return false;
    }
    
    // إنشاء اسم فريد للملف
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = 'officer_' . $officer_id . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return $new_filename;
    }
    
    return false;
}

/**
 * تسجيل نشاط العون
 */
function logOfficerActivity($officer_id, $activity, $details = '') {
    global $db;
    
    try {
        // إنشاء جدول أنشطة العون إذا لم يكن موجوداً
        $create_table_query = "
            CREATE TABLE IF NOT EXISTS officer_activities (
                id INT AUTO_INCREMENT PRIMARY KEY,
                officer_id INT NOT NULL,
                activity VARCHAR(255) NOT NULL,
                details TEXT,
                ip_address VARCHAR(45),
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (officer_id) REFERENCES officers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $db->exec($create_table_query);
        
        $query = "INSERT INTO officer_activities (officer_id, activity, details, ip_address, user_agent) 
                  VALUES (:officer_id, :activity, :details, :ip_address, :user_agent)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":officer_id", $officer_id);
        $stmt->bindParam(":activity", $activity);
        $stmt->bindParam(":details", $details);
        $stmt->bindParam(":ip_address", $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(":user_agent", $_SERVER['HTTP_USER_AGENT']);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error logging officer activity: " . $e->getMessage());
        return false;
    }
}

/**
 * جلب إحصائيات المستخدم
 */
function getUserStatistics($user_cin) {
    global $db;
    
    $stats = [
        'total_violations' => 0,
        'pending_violations' => 0,
        'paid_violations' => 0,
        'total_amount' => 0,
        'pending_amount' => 0,
        'urgent_violations' => 0
    ];
    
    try {
        // جلب المخالفات
        $query = "SELECT status, final_amount, due_date FROM violations WHERE user_cin = :user_cin";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_cin", $user_cin);
        $stmt->execute();
        $violations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($violations as $violation) {
            $stats['total_violations']++;
            $stats['total_amount'] += $violation['final_amount'];
            
            if ($violation['status'] == 'pending') {
                $stats['pending_violations']++;
                $stats['pending_amount'] += $violation['final_amount'];
                
                // التحقق إذا كانت المخالفة مستعجلة
                if (getDaysRemaining($violation['due_date']) <= 3) {
                    $stats['urgent_violations']++;
                }
            } elseif ($violation['status'] == 'paid') {
                $stats['paid_violations']++;
            }
        }
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Error getting user statistics: " . $e->getMessage());
        return $stats;
    }
}

/**
 * تنظيف بيانات الإدخال
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * التحقق من صلاحية CIN
 */
function isValidCIN($cin) {
    return preg_match('/^[0-9]{8}$/', $cin);
}

/**
 * التحقق من صلاحية رقم رخصة القيادة
 */
function isValidDrivingLicense($license) {
    return preg_match('/^[A-Z0-9]{6,12}$/', $license);
}

/**
 * إنشاء كلمة مرور قوية
 */
function generateStrongPassword($length = 12) {
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $numbers = '0123456789';
    $symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    
    $all = $uppercase . $lowercase . $numbers . $symbols;
    $password = '';
    
    // التأكد من وجود حرف كبير، حرف صغير، رقم، ورمز على الأقل
    $password .= $uppercase[rand(0, strlen($uppercase) - 1)];
    $password .= $lowercase[rand(0, strlen($lowercase) - 1)];
    $password .= $numbers[rand(0, strlen($numbers) - 1)];
    $password .= $symbols[rand(0, strlen($symbols) - 1)];
    
    // إكمال الباقي
    for ($i = 4; $i < $length; $i++) {
        $password .= $all[rand(0, strlen($all) - 1)];
    }
    
    return str_shuffle($password);
}

/**
 * إرسال بريد إلكتروني
 */
function sendEmail($to, $subject, $message, $headers = '') {
    if (empty($headers)) {
        $headers = "From: " . SITE_NAME . " <noreply@" . $_SERVER['HTTP_HOST'] . ">\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    return mail($to, $subject, $message, $headers);
}

/**
 * تسجيل الخطأ
 */
function logError($error, $context = []) {
    $log_message = "[" . date('Y-m-d H:i:s') . "] " . $error;
    
    if (!empty($context)) {
        $log_message .= " Context: " . json_encode($context);
    }
    
    error_log($log_message);
}

/**
 * التحقق من صلاحية الصلاحيات
 */
function checkPermission($required_permission) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $user_role = $_SESSION['user_role'];
    
    // تعريف الصلاحيات لكل دور
    $permissions = [
        'user' => ['view_profile', 'view_violations', 'pay_violations', 'appeal_violations'],
        'officer' => ['view_profile', 'add_violations', 'view_violations', 'update_violations'],
        'admin' => ['view_profile', 'view_violations', 'pay_violations', 'appeal_violations', 'manage_users', 'manage_violations', 'view_reports', 'manage_officers']
    ];
    
    return isset($permissions[$user_role]) && in_array($required_permission, $permissions[$user_role]);
}

/**
 * تنسيق الوقت المنقضي - الإصدار المصحح
 */
function timeElapsedString($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    // حساب الأسابيع من الأيام
    $weeks = floor($diff->d / 7);
    $days = $diff->d % 7;

    $string = array();
    
    // إعداد القيم
    if ($diff->y > 0) {
        $string[] = $diff->y . ' سنة' . ($diff->y > 1 ? '' : '');
    }
    if ($diff->m > 0) {
        $string[] = $diff->m . ' شهر' . ($diff->m > 1 ? '' : '');
    }
    if ($weeks > 0) {
        $string[] = $weeks . ' أسبوع' . ($weeks > 1 ? '' : '');
    }
    if ($days > 0) {
        $string[] = $days . ' يوم' . ($days > 1 ? '' : '');
    }
    if ($diff->h > 0) {
        $string[] = $diff->h . ' ساعة' . ($diff->h > 1 ? '' : '');
    }
    if ($diff->i > 0) {
        $string[] = $diff->i . ' دقيقة' . ($diff->i > 1 ? '' : '');
    }
    if ($diff->s > 0) {
        $string[] = $diff->s . ' ثانية' . ($diff->s > 1 ? '' : '');
    }

    if (!$full && !empty($string)) {
        $string = array_slice($string, 0, 1);
    }
    
    return !empty($string) ? 'منذ ' . implode(', ', $string) : 'الآن';
}

/**
 * التحقق من وجود عمود في الجدول
 */
function columnExists($table, $column) {
    global $db;
    
    try {
        $query = "SHOW COLUMNS FROM $table LIKE :column";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":column", $column);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Error checking column existence: " . $e->getMessage());
        return false;
    }
}

/**
 * إضافة عمود إذا لم يكن موجوداً
 */
function addColumnIfNotExists($table, $column, $definition) {
    if (!columnExists($table, $column)) {
        global $db;
        
        try {
            $query = "ALTER TABLE $table ADD COLUMN $column $definition";
            $db->exec($query);
            return true;
        } catch (PDOException $e) {
            error_log("Error adding column: " . $e->getMessage());
            return false;
        }
    }
    
    return true;
}

/**
 * جلب إعدادات الموقع
 */
function getSiteSettings() {
    global $db;
    
    try {
        $query = "SELECT * FROM site_settings";
        $stmt = $db->query($query);
        $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $result = [];
        foreach ($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }
        
        return $result;
    } catch (PDOException $e) {
        error_log("Error getting site settings: " . $e->getMessage());
        return [];
    }
}

/**
 * تحديث إعدادات الموقع
 */
function updateSiteSetting($key, $value) {
    global $db;
    
    try {
        $query = "INSERT INTO site_settings (setting_key, setting_value) 
                  VALUES (:key, :value) 
                  ON DUPLICATE KEY UPDATE setting_value = :value";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":key", $key);
        $stmt->bindParam(":value", $value);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updating site setting: " . $e->getMessage());
        return false;
    }
}

/**
 * حساب المبلغ النهائي مع المضاعفة والغرامات
 */
function calculateFinalAmount($base_amount, $violation_date, $doubling_days = 15) {
    $current_date = time();
    $violation_timestamp = strtotime($violation_date);
    
    // حساب الأيام المنقضية منذ المخالفة
    $days_passed = floor(($current_date - $violation_timestamp) / (60 * 60 * 24));
    
    // إذا لم تتجاوز فترة المضاعفة، المبلغ يبقى كما هو
    if ($days_passed <= $doubling_days) {
        return $base_amount;
    }
    
    // حساب عدد فترات المضاعفة
    $doubling_periods = floor(($days_passed - $doubling_days) / $doubling_days) + 1;
    
    // حساب المبلغ بعد المضاعفة
    $final_amount = $base_amount * pow(2, $doubling_periods);
    
    return $final_amount;
}

/**
 * إنشاء رقم مخالفة فريد
 */
function generateViolationNumber() {
    $prefix = 'TUN';
    $year = date('Y');
    $random = mt_rand(1000, 9999);
    $timestamp = time();
    
    return $prefix . $year . $timestamp . $random;
}

/**
 * جلب أنواع المخالفات من قاعدة البيانات
 */
function getViolationTypes() {
    global $db;
    
    try {
        $query = "SELECT * FROM violation_types ORDER BY name";
        $stmt = $db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting violation types: " . $e->getMessage());
        return [];
    }
}

/**
 * جلب بيانات المستخدم باستخدام CIN
 */
function getUserByCIN($cin) {
    global $db;
    
    try {
        $query = "SELECT * FROM users WHERE cin = :cin";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":cin", $cin);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user by CIN: " . $e->getMessage());
        return null;
    }
}

/**
 * إضافة مخالفة جديدة
 */
function addViolation($violation_data) {
    global $db;
    
    try {
        $query = "INSERT INTO violations (violation_number, user_cin, num_driving, officer_id, violation_type_id, vehicle_plate, 
                  violation_date, due_date, base_amount, final_amount, location, description, admin_id) 
                  VALUES (:violation_number, :user_cin, :num_driving, :officer_id, :violation_type_id, :vehicle_plate, 
                  :violation_date, :due_date, :base_amount, :final_amount, :location, :description, :admin_id)";
        
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":violation_number", $violation_data['violation_number']);
        $stmt->bindParam(":user_cin", $violation_data['user_cin']);
        $stmt->bindParam(":num_driving", $violation_data['num_driving']);
        $stmt->bindParam(":officer_id", $violation_data['officer_id']);
        $stmt->bindParam(":violation_type_id", $violation_data['violation_type_id']);
        $stmt->bindParam(":vehicle_plate", $violation_data['vehicle_plate']);
        $stmt->bindParam(":violation_date", $violation_data['violation_date']);
        $stmt->bindParam(":due_date", $violation_data['due_date']);
        $stmt->bindParam(":base_amount", $violation_data['base_amount']);
        $stmt->bindParam(":final_amount", $violation_data['final_amount']);
        $stmt->bindParam(":location", $violation_data['location']);
        $stmt->bindParam(":description", $violation_data['description']);
        $stmt->bindParam(":admin_id", $violation_data['admin_id']);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error adding violation: " . $e->getMessage());
        return false;
    }
}

/**
 * حساب تاريخ الاستحقاق
 */
function calculateDueDate($violation_date, $doubling_days = 15) {
    $due_date = date('Y-m-d', strtotime($violation_date . ' + ' . $doubling_days . ' days'));
    return $due_date;
}

/**
 * التحقق من وجود مخالفات للمستخدم
 */
function userHasViolations($user_cin) {
    global $db;
    
    try {
        $query = "SELECT COUNT(*) as count FROM violations WHERE user_cin = :user_cin";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_cin", $user_cin);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    } catch (PDOException $e) {
        error_log("Error checking user violations: " . $e->getMessage());
        return false;
    }
}

/**
 * جلب مخالفات المستخدم
 */
function getUserViolations($user_cin, $status = null) {
    global $db;
    
    try {
        $query = "SELECT v.*, vt.name as violation_type_name 
                  FROM violations v 
                  JOIN violation_types vt ON v.violation_type_id = vt.id 
                  WHERE v.user_cin = :user_cin";
        
        if ($status) {
            $query .= " AND v.status = :status";
        }
        
        $query .= " ORDER BY v.violation_date DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_cin", $user_cin);
        
        if ($status) {
            $stmt->bindParam(":status", $status);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user violations: " . $e->getMessage());
        return [];
    }
}

/**
 * تحديث حالة المخالفة
 */
function updateViolationStatus($violation_id, $status) {
    global $db;
    
    try {
        $query = "UPDATE violations SET status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $violation_id);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updating violation status: " . $e->getMessage());
        return false;
    }
}

/**
 * جلب بيانات المخالفة
 */
function getViolationById($violation_id) {
    global $db;
    
    try {
        $query = "SELECT v.*, vt.name as violation_type_name, vt.base_amount as type_base_amount,
                         u.name as user_name, u.cin as user_cin, u.phone as user_phone,
                         o.name as officer_name, o.badge_number
                  FROM violations v 
                  JOIN violation_types vt ON v.violation_type_id = vt.id 
                  JOIN users u ON v.user_cin = u.cin
                  JOIN officers o ON v.officer_id = o.id
                  WHERE v.id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $violation_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting violation by ID: " . $e->getMessage());
        return null;
    }
}

/**
 * حذف مخالفة
 */
function deleteViolation($violation_id) {
    global $db;
    
    try {
        $query = "DELETE FROM violations WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":id", $violation_id);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error deleting violation: " . $e->getMessage());
        return false;
    }
}

/**
 * البحث عن المخالفات
 */
function searchViolations($search_term, $filters = []) {
    global $db;
    
    try {
        $query = "SELECT v.*, vt.name as violation_type_name, u.name as user_name 
                  FROM violations v 
                  JOIN violation_types vt ON v.violation_type_id = vt.id 
                  JOIN users u ON v.user_cin = u.cin 
                  WHERE (v.violation_number LIKE :search 
                         OR v.vehicle_plate LIKE :search 
                         OR u.name LIKE :search 
                         OR u.cin LIKE :search)";
        
        $params = [':search' => "%$search_term%"];
        
        // إضافة الفلاتر
        if (!empty($filters['status'])) {
            $query .= " AND v.status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['date_from'])) {
            $query .= " AND v.violation_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $query .= " AND v.violation_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        $query .= " ORDER BY v.violation_date DESC";
        
        $stmt = $db->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error searching violations: " . $e->getMessage());
        return [];
    }
}

/**
 * جلب جميع المستخدمين
 */
function getAllUsers($limit = null) {
    global $db;
    
    try {
        $query = "SELECT * FROM users ORDER BY created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit";
        }
        
        $stmt = $db->prepare($query);
        
        if ($limit) {
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting all users: " . $e->getMessage());
        return [];
    }
}

/**
 * تحديث بيانات المستخدم
 */
function updateUser($cin, $user_data) {
    global $db;
    
    try {
        $query = "UPDATE users SET name = :name, email = :email, phone = :phone, 
                  address = :address, city = :city 
                  WHERE cin = :cin";
        
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":name", $user_data['name']);
        $stmt->bindParam(":email", $user_data['email']);
        $stmt->bindParam(":phone", $user_data['phone']);
        $stmt->bindParam(":address", $user_data['address']);
        $stmt->bindParam(":city", $user_data['city']);
        $stmt->bindParam(":cin", $cin);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updating user: " . $e->getMessage());
        return false;
    }
}

/**
 * حذف المستخدم
 */
function deleteUser($cin) {
    global $db;
    
    try {
        // حذف مخالفات المستخدم أولاً
        $query1 = "DELETE FROM violations WHERE user_cin = :cin";
        $stmt1 = $db->prepare($query1);
        $stmt1->bindParam(":cin", $cin);
        $stmt1->execute();
        
        // ثم حذف المستخدم
        $query2 = "DELETE FROM users WHERE cin = :cin";
        $stmt2 = $db->prepare($query2);
        $stmt2->bindParam(":cin", $cin);
        
        return $stmt2->execute();
    } catch (PDOException $e) {
        error_log("Error deleting user: " . $e->getMessage());
        return false;
    }
}

/**
 * إنشاء مستخدم جديد
 */
function createUser($user_data) {
    global $db;
    
    try {
        $query = "INSERT INTO users (cin, num_driving, name, email, phone, address, city, password, admin_id) 
                  VALUES (:cin, :num_driving, :name, :email, :phone, :address, :city, :password, :admin_id)";
        
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(":cin", $user_data['cin']);
        $stmt->bindParam(":num_driving", $user_data['num_driving']);
        $stmt->bindParam(":name", $user_data['name']);
        $stmt->bindParam(":email", $user_data['email']);
        $stmt->bindParam(":phone", $user_data['phone']);
        $stmt->bindParam(":address", $user_data['address']);
        $stmt->bindParam(":city", $user_data['city']);
        $stmt->bindParam(":password", $user_data['password']);
        $stmt->bindParam(":admin_id", $user_data['admin_id']);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error creating user: " . $e->getMessage());
        return false;
    }
}

/**
 * التحقق من كلمة المرور
 */
function verifyPassword($password, $hashed_password) {
    return password_verify($password, $hashed_password);
}

/**
 * تشفير كلمة المرور
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * التحقق من تسجيل الدخول
 */
function isLoggedIn() {
    return isset($_SESSION['user_type']) && !empty($_SESSION['user_type']);
}

/**
 * التحقق من دور المستخدم
 */
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

/**
 * التحقق من دور العون
 */
function isOfficer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'officer';
}


function isUser() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
}


function logout() {
    session_destroy();
    header("Location: ../index.php");
    exit;
}

// تعريف الثوابت إذا لم تكن محددة
if (!defined('CURRENCY')) {
    define('CURRENCY', 'د.ت');
}

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'نظام المخالفات المرورية');
}

/**
 * التحقق من صحة لوحة السيارة التونسية
 */
if (!function_exists('validateVehiclePlate')) {
    function validateVehiclePlate($plate) {
        $pattern = '/^\d{1,4}\s?تونس\s?\d{1,3}$/';
        return preg_match($pattern, $plate);
    }
}

/**
 * التحقق من صحة التاريخ
 */
if (!function_exists('validateDate')) {
    function validateDate($date) {
        // يقبل التنسيقات: Y-m-d أو Y-m-dTH:i
        $d = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        if ($d && $d->format('Y-m-d\TH:i') === $date) {
            return true;
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}

/**
 * تنسيق التاريخ
 */
if (!function_exists('formatDate')) {
    function formatDate($date) {
        if (empty($date)) return '';
        return date('Y-m-d', strtotime($date));
    }
}
?>