<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - نظام إدارة المخالفات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f8f9fa;
            --card-shadow: 0 5px 20px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            overflow-x: hidden;
        }
        
        .admin-body {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles - FIXED */
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 300px;
            height: 100vh;
            background: linear-gradient(135deg, var(--secondary-color) 0%, #34495e 100%);
            color: white;
            transition: var(--transition);
            z-index: 1000;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            transform: translateX(0);
        }
        
        .sidebar.hidden {
            transform: translateX(100%);
        }
        
        .sidebar-header {
            padding: 25px 20px;
            background: rgba(52, 73, 94, 0.9);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-info {
            text-align: center;
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2rem;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            background-size: cover;
            background-position: center;
            position: relative;
            transition: var(--transition);
            border: 3px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-menu {
            padding: 20px 0;
            height: calc(100vh - 200px);
            overflow-y: auto;
        }
        
        .nav-item {
            margin-bottom: 3px;
        }
        
        .nav-link {
            color: #bdc3c7;
            padding: 12px 25px;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: var(--transition);
            position: relative;
        }
        
        .nav-link:hover, .nav-link.active {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.1) 0%, rgba(52, 152, 219, 0.2) 100%);
            color: white;
            border-right: 3px solid var(--primary-color);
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
            margin-right: 300px;
            min-height: 100vh;
            transition: var(--transition);
            width: calc(100% - 300px);
        }
        
        .main-content.expanded {
            margin-right: 0;
            width: 100%;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 300px;
                transform: translateX(100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-right: 0;
                width: 100%;
            }
        }
        
        .main-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .menu-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--secondary-color);
            cursor: pointer;
            display: flex !important;
            align-items: center;
            transition: color 0.3s ease;
            padding: 5px 10px;
            border-radius: 5px;
        }
        
        .menu-toggle:hover {
            background-color: #f8f9fa;
            color: var(--primary-color);
        }
        
        .dashboard-content {
            padding: 30px;
            min-height: calc(100vh - 80px);
        }
        
        /* Profile Specific Styles */
        .welcome-section {
            background: linear-gradient(135deg, var(--secondary-color), #34495e);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--card-shadow);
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
            background: linear-gradient(135deg, var(--danger-color), #c0392b);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
        }
        
        .profile-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            border-left: 4px solid var(--primary-color);
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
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
            transition: var(--transition);
            border: 4px solid white;
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
        }
        
        .profile-avatar-edit {
            position: absolute;
            bottom: 10px;
            left: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            opacity: 0;
            transition: var(--transition);
        }
        
        .profile-avatar:hover .profile-avatar-edit {
            opacity: 1;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .info-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-right: 4px solid var(--primary-color);
            transition: var(--transition);
        }
        
        .info-item:hover {
            background: #e9ecef;
        }
        
        .info-label {
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #7f8c8d;
        }
        
        .nav-pills .nav-link {
            color: var(--secondary-color);
            padding: 12px 20px;
            margin-bottom: 5px;
            border-radius: 8px;
            transition: var(--transition);
            border: 1px solid transparent;
        }
        
        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
            border-color: var(--primary-color);
        }
        
        .nav-pills .nav-link:hover:not(.active) {
            background: #f8f9fa;
            color: var(--primary-color);
            border-color: #e9ecef;
        }
        
        .tab-pane {
            padding: 25px 0;
        }
        
        .password-strength {
            height: 5px;
            border-radius: 5px;
            margin-top: 5px;
            transition: var(--transition);
        }
        
        .strength-weak { background: var(--danger-color); width: 25%; }
        .strength-fair { background: var(--warning-color); width: 50%; }
        .strength-good { background: var(--primary-color); width: 75%; }
        .strength-strong { background: var(--success-color); width: 100%; }
        
        .action-btn {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            text-decoration: none;
            color: var(--secondary-color);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            display: block;
        }
        
        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), #2980b9);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .action-btn:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            text-decoration: none;
            color: var(--secondary-color);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.15);
        }
        
        .action-btn:hover::before {
            transform: scaleX(1);
        }
        
        .action-btn i {
            font-size: 2rem;
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 12px;
            transition: transform 0.3s ease;
        }
        
        .action-btn:hover i {
            transform: scale(1.1);
        }
        
        .progress-container {
            background: #ecf0f1;
            border-radius: 10px;
            height: 8px;
            margin: 12px 0;
            overflow: hidden;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, var(--primary-color), #2980b9);
            height: 100%;
            border-radius: 10px;
            transition: width 0.8s ease;
            position: relative;
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 20px;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            animation: progressShine 2s infinite;
        }
        
        @keyframes progressShine {
            0% { transform: translateX(0); }
            100% { transform: translateX(100px); }
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color), #e67e22);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.3);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .alert-success {
            background: linear-gradient(135deg, var(--success-color), #229954);
            color: white;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, var(--danger-color), #c0392b);
            color: white;
        }
        
        .fade-in {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Sidebar scrollbar styling */
        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }
        
        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(52, 152, 219, 0.5);
            border-radius: 5px;
        }
        
        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(52, 152, 219, 0.7);
        }
    </style>
</head>
<body class="admin-body">
    <?php include 'sidebar_admin.php'; ?>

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
                        <span id="headerTime">14:30</span> - تونس
                    </span>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-1"></i>
                            أحمد محمد
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-cog me-2"></i>الملف الشخصي</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>الإعدادات</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج</a></li>
                        </ul>
                    </div>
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
                                <i class="fas fa-user-cog me-2"></i>الملف الشخصي للمدير
                            </div>
                            <h1 class="display-6 fw-bold mb-3">إدارة الملف الشخصي</h1>
                            <p class="lead mb-0 opacity-75">تعديل معلوماتك الشخصية وإعدادات الحساب</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-flex gap-3 justify-content-end">
                                <div class="action-btn" onclick="document.getElementById('profilePhoto').click()">
                                    <i class="fas fa-camera"></i>
                                    <h6 class="mb-1 fw-bold">تغيير الصورة</h6>
                                    <small class="text-muted">رفع صورة شخصية</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div class="alert alert-success alert-dismissible fade show" role="alert" id="successAlert" style="display: none;">
                <i class="fas fa-check-circle me-2"></i>
                <span id="successMessage"></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>

            <div class="alert alert-danger alert-dismissible fade show" role="alert" id="errorAlert" style="display: none;">
                <i class="fas fa-exclamation-circle me-2"></i>
                <span id="errorMessage"></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>

            <div class="row">
                <!-- Sidebar Profile -->
                <div class="col-lg-4">
                    <!-- Profile Card -->
                    <div class="profile-section text-center">
                        <div class="profile-avatar" id="profileAvatar" style="background-image: url('https://via.placeholder.com/150')" onclick="document.getElementById('profilePhoto').click()">
                            <i class="fas fa-user-shield" id="avatarIcon"></i>
                            <div class="profile-avatar-edit">
                                <i class="fas fa-camera"></i>
                            </div>
                        </div>
                        
                        <h4 class="fw-bold mb-2">أحمد محمد</h4>
                        <p class="text-muted mb-3">مدير النظام</p>
                        
                        <div class="row text-start">
                            <div class="col-12 mb-2">
                                <div class="info-item">
                                    <div class="info-label">رقم المدير</div>
                                    <div class="info-value">ADM-001</div>
                                </div>
                            </div>
                            <div class="col-12 mb-2">
                                <div class="info-item">
                                    <div class="info-label">البريد الإلكتروني</div>
                                    <div class="info-value">ahmed.mohamed@example.com</div>
                                </div>
                            </div>
                            <div class="col-12 mb-2">
                                <div class="info-item">
                                    <div class="info-label">منطقة العمل</div>
                                    <div class="info-value">تونس العاصمة</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="info-item">
                                    <div class="info-label">تاريخ التسجيل</div>
                                    <div class="info-value">15 يناير 2023</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                </div>

                <!-- Main Content -->
                <div class="col-lg-8">
                    <div class="profile-section">
                        <ul class="nav nav-pills mb-4" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="personal-tab" data-bs-toggle="tab" data-bs-target="#personal" type="button" role="tab">
                                    <i class="fas fa-user-edit me-2"></i>البيانات الشخصية
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                                    <i class="fas fa-lock me-2"></i>تغيير كلمة المرور
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                                    <i class="fas fa-shield-alt me-2"></i>الأمان
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content" id="profileTabsContent">
                            <!-- Personal Information Tab -->
                            <div class="tab-pane fade show active" id="personal" role="tabpanel">
                                <form id="personalForm">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الاسم الكامل *</label>
                                            <input type="text" class="form-control" name="name" value="أحمد محمد" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">البريد الإلكتروني *</label>
                                            <input type="email" class="form-control" name="email" value="ahmed.mohamed@example.com" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">رقم الهاتف</label>
                                            <input type="tel" class="form-control" name="phone" value="+216 12 345 678">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">منطقة العمل</label>
                                            <input type="text" class="form-control" value="تونس العاصمة" readonly>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label class="form-label">رقم المدير</label>
                                            <input type="text" class="form-control" value="ADM-001" readonly>
                                        </div>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>حفظ التغييرات
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Change Password Tab -->
                            <div class="tab-pane fade" id="password" role="tabpanel">
                                <form id="passwordForm">
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            <label class="form-label">كلمة المرور الحالية *</label>
                                            <input type="password" class="form-control" name="current_password" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">كلمة المرور الجديدة *</label>
                                            <input type="password" class="form-control" name="new_password" id="newPassword" required onkeyup="checkPasswordStrength()">
                                            <div class="password-strength" id="passwordStrength"></div>
                                            <small class="form-text text-muted">يجب أن تكون كلمة المرور 6 أحرف على الأقل</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">تأكيد كلمة المرور *</label>
                                            <input type="password" class="form-control" name="confirm_password" id="confirmPassword" required onkeyup="checkPasswordMatch()">
                                            <div class="form-text" id="passwordMatch"></div>
                                        </div>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-key me-2"></i>تغيير كلمة المرور
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Security Tab -->
                            <div class="tab-pane fade" id="security" role="tabpanel">
                                <div class="row">
                                    <div class="col-12 mb-4">
                                        <h6 class="fw-bold mb-3">نشاط الحساب</h6>
                                        <div class="info-item">
                                            <div class="info-label">آخر تسجيل دخول</div>
                                            <div class="info-value">15 فبراير 2023 - 14:20</div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">حالة الحساب</div>
                                            <div class="info-value">
                                                <span class="badge bg-success">نشط</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12">
                                        <h6 class="fw-bold mb-3">إجراءات الأمان</h6>
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-outline-primary" onclick="showSessionInfo()">
                                                <i class="fas fa-info-circle me-2"></i>معلومات الجلسة
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="exportMyData()">
                                                <i class="fas fa-download me-2"></i>تصدير بياناتي
                                            </button>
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

    <!-- Photo Upload Form (Hidden) -->
    <form id="photoForm" style="display: none;">
        <input type="file" id="profilePhoto" name="profile_photo" accept="image/*">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar functionality - FIXED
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
                if (!isMouseOverSidebar && window.innerWidth > 768) {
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
            if (isSidebarHidden && event.clientX > window.innerWidth - 50 && window.innerWidth > 768) {
                const sidebar = document.getElementById('sidebar');
                const mainContent = document.getElementById('mainContent');
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
                isSidebarHidden = false;
                clearTimeout(hideTimeout);
            }
        });

        // Update time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('ar-TN', { hour: '2-digit', minute: '2-digit' });
            document.getElementById('headerTime').textContent = timeString;
        }
        
        setInterval(updateTime, 1000);
        updateTime();

        // Form handling
        document.getElementById('personalForm').addEventListener('submit', function(e) {
            e.preventDefault();
            showMessage('تم تحديث البيانات الشخصية بنجاح', 'success');
        });

        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            showMessage('تم تغيير كلمة المرور بنجاح', 'success');
        });

        // Photo upload
        document.getElementById('profilePhoto').addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                
                // التحقق من حجم الملف (2MB كحد أقصى)
                if (file.size > 2 * 1024 * 1024) {
                    showMessage('حجم الملف كبير جداً. الحد الأقصى المسموح به هو 2MB', 'error');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profileAvatar').style.backgroundImage = 'url(' + e.target.result + ')';
                    document.getElementById('avatarIcon').style.display = 'none';
                    showMessage('تم تحديث الصورة بنجاح', 'success');
                }
                reader.readAsDataURL(file);
            }
        });

        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('newPassword').value;
            const strengthBar = document.getElementById('passwordStrength');
            
            let strength = 0;
            if (password.length >= 6) strength += 25;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
            if (password.match(/\d/)) strength += 25;
            if (password.match(/[^a-zA-Z\d]/)) strength += 25;
            
            strengthBar.className = 'password-strength ';
            if (strength <= 25) {
                strengthBar.classList.add('strength-weak');
            } else if (strength <= 50) {
                strengthBar.classList.add('strength-fair');
            } else if (strength <= 75) {
                strengthBar.classList.add('strength-good');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        }

        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (confirmPassword === '') {
                matchText.textContent = '';
                matchText.className = 'form-text';
            } else if (password === confirmPassword) {
                matchText.textContent = 'كلمتا المرور متطابقتان';
                matchText.className = 'form-text text-success';
            } else {
                matchText.textContent = 'كلمتا المرور غير متطابقتان';
                matchText.className = 'form-text text-danger';
            }
        }

        // Show message function
        function showMessage(message, type) {
            if (type === 'success') {
                document.getElementById('successMessage').textContent = message;
                document.getElementById('successAlert').style.display = 'block';
                document.getElementById('errorAlert').style.display = 'none';
            } else {
                document.getElementById('errorMessage').textContent = message;
                document.getElementById('errorAlert').style.display = 'block';
                document.getElementById('successAlert').style.display = 'none';
            }
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                document.getElementById('successAlert').style.display = 'none';
                document.getElementById('errorAlert').style.display = 'none';
            }, 5000);
        }

        // Security functions
        function showSessionInfo() {
            const sessionInfo = `
                <strong>معلومات الجلسة:</strong><br>
                - معرف المستخدم: ADM-001<br>
                - نوع المستخدم: مدير النظام<br>
                - منطقة العمل: تونس العاصمة<br>
                - وقت البدء: ${new Date().toLocaleString('ar-TN')}
            `;
            alert(sessionInfo);
        }

        function exportMyData() {
            if (confirm('هل تريد تصدير بياناتك الشخصية؟')) {
                showMessage('سيتم تحضير بياناتك للتصدير...', 'success');
                // في تطبيق حقيقي، هنا سيتم إنشاء ملف PDF أو Excel
                // window.location.href = 'export_profile.php';
            }
        }

        // Add fade-in animation to elements
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.profile-section, .stat-card, .action-btn');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in');
            });
            
            // Initialize sidebar state
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('hidden');
                document.getElementById('mainContent').classList.add('expanded');
                isSidebarHidden = true;
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('hidden');
                document.getElementById('mainContent').classList.add('expanded');
                isSidebarHidden = true;
            } else {
                document.getElementById('sidebar').classList.remove('hidden');
                document.getElementById('mainContent').classList.remove('expanded');
                isSidebarHidden = false;
            }
        });
    </script>
</body>
</html>
