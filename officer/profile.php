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

// جلب بيانات العون
try {
    $officer_query = "SELECT * FROM officers WHERE id = :id";
    $officer_stmt = $db->prepare($officer_query);
    $officer_stmt->bindParam(":id", $officer_id);
    $officer_stmt->execute();
    $officer_data = $officer_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$officer_data) {
        throw new Exception("لم يتم العثور على بيانات العون");
    }
    
} catch (Exception $e) {
    die("خطأ: " . $e->getMessage());
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // معالجة رفع الصورة بشكل منفصل
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadOfficerProfilePhoto($_FILES['profile_photo'], $officer_id);
        if ($upload_result) {
            try {
                $update_query = "UPDATE officers SET profile_image = :profile_image, updated_at = NOW() WHERE id = :id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(":profile_image", $upload_result);
                $update_stmt->bindParam(":id", $officer_id);

                if ($update_stmt->execute()) {
                    // حذف الصورة القديمة إذا كانت موجودة
                    if (!empty($officer_data['profile_image']) && file_exists('../uploads/officer/' . $officer_data['profile_image'])) {
                        unlink('../uploads/officer/' . $officer_data['profile_image']);
                    }
                    
                    // تحديث بيانات الجلسة
                    $_SESSION['profile_image'] = $upload_result;
                    
                    $success = "تم تحديث الصورة الشخصية بنجاح";
                    
                    // إعادة جلب البيانات المحدثة
                    $officer_stmt->execute();
                    $officer_data = $officer_stmt->fetch(PDO::FETCH_ASSOC);
                    
                } else {
                    $error = "حدث خطأ أثناء حفظ الصورة في قاعدة البيانات";
                }
            } catch (Exception $e) {
                $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
            }
        } else {
            $error = "حدث خطأ أثناء رفع الصورة. تأكد أن الصورة من نوع JPG, JPEG, أو PNG وحجمها أقل من 2MB";
        }
    }
    
    if (isset($_POST['update_profile'])) {
        // تحديث البيانات القابلة للتعديل فقط
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');

        try {
            $update_query = "UPDATE officers SET 
                            email = :email, 
                            phone = :phone,
                            updated_at = NOW()
                            WHERE id = :id";
            
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(":email", $email);
            $update_stmt->bindParam(":phone", $phone);
            $update_stmt->bindParam(":id", $officer_id);

            if ($update_stmt->execute()) {
                // تحديث بيانات الجلسة
                $_SESSION['user_email'] = $email;
                
                $success = "تم تحديث البيانات الشخصية بنجاح";
                
                // إعادة جلب البيانات المحدثة
                $officer_stmt->execute();
                $officer_data = $officer_stmt->fetch(PDO::FETCH_ASSOC);
                
            } else {
                $error = "حدث خطأ أثناء تحديث البيانات";
            }
        } catch (Exception $e) {
            $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    }
}

// دالة مساعدة للعرض الآمن
function safeDisplay($value, $default = 'غير محدد') {
    if ($value === null || $value === '' || trim($value) === '') {
        return $default;
    }
    return htmlspecialchars(trim($value));
}

// تحديث بيانات الجلسة من قاعدة البيانات
$_SESSION['user_name'] = $officer_data['name'] ?? $_SESSION['user_name'];
$_SESSION['profile_image'] = $officer_data['profile_image'] ?? $_SESSION['profile_image'];
$_SESSION['officer_rank'] = $officer_data['rank'] ?? $_SESSION['officer_rank'] ?? 'غير محدد';
$_SESSION['department'] = $officer_data['department'] ?? $_SESSION['department'] ?? 'غير محدد';
$_SESSION['working_region'] = $officer_data['working_region'] ?? $_SESSION['working_region'] ?? 'غير محدد';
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
        overflow-x: hidden;
    }

    .main-content {
        margin-right: 0;
        transition: all 0.3s ease;
        min-height: 100vh;
        background: #f8f9fa;
        width: 100%;
        position: relative;
        left: 0;
    }

    /* إصلاح الحركة - مثل الداشبورد */
    .sidebar:hover ~ .main-content,
    .sidebar.expanded ~ .main-content {
        transform: translateX(-280px);
        margin-right: 0;
    }

    /* Header */
    .main-header {
        background: white;
        padding: 20px 30px;
        border-bottom: 1px solid #e9ecef;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        width: 100%;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    /* Dashboard Content */
    .dashboard-content {
        padding: 30px;
        width: 100%;
    }

    .welcome-section {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        padding: 40px;
        border-radius: 15px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        width: 100%;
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
        background: rgba(255,255,255,0.2);
        color: white;
        padding: 8px 20px;
        border-radius: 25px;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-block;
        margin-bottom: 15px;
        box-shadow: 0 4px 15px rgba(255,255,255,0.2);
    }

    .profile-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 25px;
        transition: all 0.3s ease;
        border-right: 4px solid #28a745;
        width: 100%;
    }

    .profile-card:hover {
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }

    .profile-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .profile-avatar {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        margin: 0 auto 20px;
        background: linear-gradient(135deg, #28a745, #20c997);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: white;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        background-size: cover;
        background-position: center;
        position: relative;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 4px solid white;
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
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .info-item {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 15px;
        border-right: 4px solid #28a745;
        width: 100%;
    }

    .info-label {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 5px;
        font-size: 0.9rem;
    }

    .info-value {
        color: #28a745;
        font-weight: 500;
    }

    .info-value.readonly {
        color: #6c757d;
        background: #e9ecef;
        padding: 8px 12px;
        border-radius: 5px;
        border: 1px solid #dee2e6;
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
        background: linear-gradient(135deg, #28a745, #20c997);
        border: none;
        padding: 12px 30px;
        font-weight: 600;
        transition: all 0.3s ease;
        border-radius: 8px;
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
    }

    .alert-custom {
        border-radius: 10px;
        border: none;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        width: 100%;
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
        background: linear-gradient(90deg, #28a745, #20c997);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }

    .action-btn:hover {
        border-color: #28a745;
        transform: translateY(-2px);
        text-decoration: none;
        color: #2c3e50;
        box-shadow: 0 5px 15px rgba(40, 167, 69, 0.15);
    }

    .action-btn:hover::before {
        transform: scaleX(1);
    }

    .section-title {
        color: #28a745;
        border-bottom: 2px solid #28a745;
        padding-bottom: 10px;
        margin-bottom: 20px;
        font-weight: 600;
    }

    /* تحسينات للاستجابة */
    @media (max-width: 768px) {
        .dashboard-content {
            padding: 20px 15px;
        }
        
        .welcome-section {
            padding: 25px 20px;
        }
        
        .welcome-section h1 {
            font-size: 1.8rem;
        }
        
        .profile-card {
            padding: 20px;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
        }
        
        .main-header {
            padding: 15px 20px;
        }
        
        /* إصلاح الحركة للهواتف */
        .sidebar:hover ~ .main-content,
        .sidebar.expanded ~ .main-content {
            transform: none;
            margin-right: 0;
        }
    }

    @media (max-width: 576px) {
        .dashboard-content {
            padding: 15px 10px;
        }
        
        .welcome-section {
            padding: 20px 15px;
        }
        
        .welcome-section h1 {
            font-size: 1.5rem;
        }
        
        .profile-card {
            padding: 15px;
        }
        
        .info-item {
            padding: 12px;
        }
    }

    /* ضمان ملء الشاشة بالكامل */
    .container-fluid {
        padding: 0;
        margin: 0;
        max-width: 100%;
    }

    .row {
        margin-right: 0;
        margin-left: 0;
    }

    .col-lg-6, .col-md-6, .col-12 {
        padding-right: 15px;
        padding-left: 15px;
    }
</style>
</head>
<body>
    <!-- Navigation Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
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
                                <i class="fas fa-user-shield me-2"></i>الملف الشخصي - عون مرور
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
            <?php if ($success): ?>
                <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-custom alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="container-fluid">
                <div class="row">
                    <!-- المعلومات الشخصية -->
                    <div class="col-lg-6">
                        <div class="profile-card">
                            <h4 class="section-title">
                                <i class="fas fa-id-card me-2"></i>
                                المعلومات الشخصية
                            </h4>
                            
                            <!-- نموذج منفصل لرفع الصورة -->
                            <form method="POST" enctype="multipart/form-data" style="display: none;">
                                <input type="file" id="profilePhoto" name="profile_photo" accept="image/jpeg,image/jpg,image/png" onchange="this.form.submit()">
                            </form>

                            <div class="info-item">
                                <div class="info-label">الاسم الكامل</div>
                                <div class="info-value readonly"><?php echo safeDisplay($officer_data['name']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">رقم الشارة</div>
                                <div class="info-value readonly"><?php echo safeDisplay($officer_data['badge_number']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">رقم البطاقة (CIN)</div>
                                <div class="info-value readonly"><?php echo safeDisplay($officer_data['cin']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">البريد الإلكتروني</div>
                                <div class="info-value"><?php echo safeDisplay($officer_data['email']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">رقم الهاتف</div>
                                <div class="info-value"><?php echo safeDisplay($officer_data['phone']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">تاريخ التسجيل</div>
                                <div class="info-value readonly"><?php echo formatArabicDate($officer_data['created_at']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">آخر تسجيل دخول</div>
                                <div class="info-value readonly">
                                    <?php 
                                        if (!empty($officer_data['last_login'])) {
                                            echo formatArabicDate($officer_data['last_login']) . ' - ' . date('H:i', strtotime($officer_data['last_login']));
                                        } else {
                                            echo 'لم يسجل من قبل';
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- المعلومات الوظيفية -->
                    <div class="col-lg-6">
                        <div class="profile-card">
                            <h4 class="section-title">
                                <i class="fas fa-briefcase me-2"></i>
                                المعلومات الوظيفية
                            </h4>

                            <div class="info-item">
                                <div class="info-label">الرتبة</div>
                                <div class="info-value readonly"><?php echo safeDisplay($officer_data['rank']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">القسم (Department)</div>
                                <div class="info-value readonly"><?php echo safeDisplay($officer_data['department']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">منطقة العمل (Working Region)</div>
                                <div class="info-value readonly"><?php echo safeDisplay($officer_data['working_region']); ?></div>
                            </div>

                            <div class="info-item">
                                <div class="info-label">الحالة</div>
                                <div class="info-value readonly">
                                    <?php 
                                        $status = $officer_data['status'] ?? 'active';
                                        $status_badges = [
                                            'active' => '<span class="badge bg-success">نشط</span>',
                                            'inactive' => '<span class="badge bg-secondary">غير نشط</span>',
                                            'suspended' => '<span class="badge bg-danger">موقوف</span>'
                                        ];
                                        echo $status_badges[$status] ?? $status_badges['active'];
                                    ?>
                                </div>
                            </div>
                        </div>

                        <!-- تعديل المعلومات -->
                        <div class="profile-card">
                            <h4 class="section-title">
                                <i class="fas fa-edit me-2"></i>
                                تعديل المعلومات
                            </h4>

                            <form method="POST" action="profile.php">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="form-group">
                                    <label class="form-label">البريد الإلكتروني</label>
                                    <input type="email" class="form-control" name="email" value="<?php echo safeDisplay($officer_data['email']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">رقم الهاتف</label>
                                    <input type="tel" class="form-control" name="phone" value="<?php echo safeDisplay($officer_data['phone']); ?>" placeholder="أدخل رقم هاتفك">
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success btn-save">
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
                            <h4 class="section-title">
                                <i class="fas fa-camera me-2"></i>
                                صورة الملف الشخصي
                            </h4>
                            
                            <div class="profile-avatar mx-auto" style="<?php 
                                if(!empty($officer_data['profile_image'])) { 
                                    echo 'background-image: url(../uploads/officer/' . htmlspecialchars($officer_data['profile_image']) . ')'; 
                                } 
                            ?>" onclick="document.getElementById('profilePhoto').click()">
                                <?php if(empty($officer_data['profile_image'])): ?>
                                    <i class="fas fa-user-shield"></i>
                                <?php endif; ?>
                                <div class="profile-avatar-edit">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                            
                            <p class="text-muted mt-3">انقر على الصورة لتغييرها</p>
                            <small class="text-muted">الأنواع المسموحة: JPG, JPEG, PNG - الحجم الأقصى: 2MB</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('expanded');
    }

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
                
                // تحديث الصورة في الشريط الجانبي أيضاً
                const sidebarAvatar = document.querySelector('.sidebar .user-avatar');
                if (sidebarAvatar) {
                    sidebarAvatar.style.backgroundImage = 'url(' + e.target.result + ')';
                    const sidebarIcon = sidebarAvatar.querySelector('i');
                    if (sidebarIcon) {
                        sidebarIcon.style.display = 'none';
                    }
                }
            }
            reader.readAsDataURL(file);
            
            // إرسال النموذج تلقائياً بعد المعاينة
            setTimeout(() => {
                this.form.submit();
            }, 500);
        }
    });

    // إغلاق الشريط عند النقر خارجيه (للهواتف)
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const menuButton = document.querySelector('.btn-outline-success');
        
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(event.target) && !menuButton.contains(event.target)) {
                sidebar.classList.remove('expanded');
            }
        }
    });

    // إغلاق الشريط عند تغيير حجم النافذة
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.remove('expanded');
        }
    });
</script>
</body>
</html>