<?php
include 'includes/config.php';
include 'includes/database.php';
include 'includes/auth.php';
include 'includes/functions.php';

// Initialize database connection
$pdo = null;
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // If connection fails, we'll use default values
    error_log("Database connection failed: " . $e->getMessage());
}

// Dynamic content functions
function getHeroTitle() {
    if (isset($_SESSION['user_cin'])) {
        $hour = date('H');
        if ($hour < 12) {
            return "صباح الخير، " . $_SESSION['user_name'];
        } elseif ($hour < 18) {
            return "مساء الخير، " . $_SESSION['user_name'];
        } else {
            return "مساء الخير، " . $_SESSION['user_name'];
        }
    }
    return "نظام المخالفات المرورية الذكي";
}

function getHeroSubtitle() {
    if (isset($_SESSION['user_cin'])) {
        return "نظام متكامل لإدارة مخالفاتك المرورية ودفعها إلكترونياً";
    }
    return "خدمة إلكترونية متكاملة للاستعلام عن المخالفات المرورية ودفعها إلكترونياً بأسهل الطرق وأسرعها";
}

function getSystemStats() {
    global $pdo;
    $stats = [
        'total_violations' => 0,
        'total_paid' => 0,
        'active_users' => 0
    ];
    
    if ($pdo) {
        try {
            error_log("Database connection is active");
            
            // إجمالي المخالفات
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM violations");
            if ($stmt) {
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $stats['total_violations'] = $result['count'] ?? 0;
                error_log("Total violations: " . $stats['total_violations']);
            } else {
                error_log("Violations query failed");
            }
            
            // المخالفات المدفوعة
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM violations WHERE status = 'paid'");
            if ($stmt) {
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $stats['total_paid'] = $result['count'] ?? 0;
                error_log("Paid violations: " . $stats['total_paid']);
            } else {
                error_log("Paid violations query failed");
            }
            
            // إجمالي المستخدمين
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
            if ($stmt) {
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $stats['active_users'] = $result['count'] ?? 0;
                error_log("Total users: " . $stats['active_users']);
            } else {
                error_log("Users query failed");
            }
            
        } catch (PDOException $e) {
            error_log("Stats query failed: " . $e->getMessage());
            error_log("Error Code: " . $e->getCode());
        }
    } else {
        error_log("No database connection");
    }
    
    return $stats;
}




$stats = getSystemStats();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - نظام إدارة المخالفات المرورية</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #f093fb;
            --dark-color: #2d3748;
            --light-color: #f7fafc;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.05)" points="0,1000 1000,0 1000,1000"/></svg>');
        }

        /* Navigation Styles */
        .side-nav {
            position: fixed;
            right: -300px;
            top: 0;
            width: 300px;
            height: 100vh;
            background: linear-gradient(180deg, var(--dark-color), #1a202c);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            box-shadow: -5px 0 25px rgba(0,0,0,0.3);
            padding: 20px;
        }

        .side-nav:hover {
            right: 0;
        }

        .side-nav .nav-handle {
            position: absolute;
            left: -60px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--dark-color);
            color: white;
            padding: 20px 15px;
            border-radius: 15px 0 0 15px;
            cursor: pointer;
            box-shadow: -5px 0 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .side-nav .nav-handle:hover {
            background: var(--primary-color);
            transform: translateY(-50%) scale(1.1);
        }

        .side-nav .nav-links {
            margin-top: 50px;
        }

        .side-nav .nav-item {
            margin-bottom: 10px;
            opacity: 0;
            transform: translateX(50px);
            transition: all 0.4s ease;
        }

        .side-nav:hover .nav-item {
            opacity: 1;
            transform: translateX(0);
        }

        .side-nav .nav-item:nth-child(1) { transition-delay: 0.1s; }
        .side-nav .nav-item:nth-child(2) { transition-delay: 0.2s; }
        .side-nav .nav-item:nth-child(3) { transition-delay: 0.3s; }
        .side-nav .nav-item:nth-child(4) { transition-delay: 0.4s; }
        .side-nav .nav-item:nth-child(5) { transition-delay: 0.5s; }

        .side-nav .nav-link {
            color: #cbd5e0;
            padding: 15px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            font-weight: 500;
        }

        .side-nav .nav-link:hover {
            background: rgba(102, 126, 234, 0.2);
            color: white;
            transform: translateX(-10px);
        }

        .side-nav .nav-link i {
            margin-left: 10px;
            font-size: 1.2em;
            width: 25px;
        }

        /* Main Content */
        .main-content {
            margin-right: 0;
            transition: margin-right 0.4s ease;
        }

        .side-nav:hover ~ .main-content {
            margin-right: 300px;
        }

        /* Hero Content */
        .hero-content {
            position: relative;
            z-index: 2;
            color: white;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(45deg, #fff, #e2e8f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        /* Search Card */
        .search-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
        }

        .search-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0,0,0,0.15);
        }

        /* Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 50px;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            color: white;
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .feature-card:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-5px);
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            background: linear-gradient(45deg, var(--accent-color), var(--primary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* News Section */
        .news-section {
            background: var(--light-color);
            padding: 80px 0;
        }

        .news-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }

        .news-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .news-date {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Footer */
        .main-footer {
            background: var(--dark-color);
            color: white;
            padding: 40px 0 20px;
        }

        .footer-links a {
            color: #cbd5e0;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--primary-color);
        }

        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 50px 0;
        }

        .stat-item {
            text-align: center;
            color: white;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(45deg, #fff, #e2e8f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        
        .welcome-card {
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }

        .action-btn {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .action-btn:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-3px);
            color: white;
        }

        
        .system-stats {
            background: rgba(0,0,0,0.2);
            border-radius: 15px;
            padding: 20px;
            margin: 30px 0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .side-nav {
                display: none;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .side-nav:hover ~ .main-content {
                margin-right: 0;
            }
        }

        
        .user-status {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            padding: 10px 20px;
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
        }

        
        .dynamic-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, 
                rgba(102, 126, 234, 0.8) 0%, 
                rgba(118, 75, 162, 0.8) 50%, 
                rgba(240, 147, 251, 0.8) 100%);
            animation: gradientShift 10s ease infinite;
            background-size: 400% 400%;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
    </style>
</head>
<body>
    <!-- Side Navigation -->
    <nav class="side-nav">
        <div class="nav-handle">
            <i class="fas fa-bars fa-2x"></i>
        </div>
        
        <div class="text-center mb-4">
            <h5 class="text-white mb-2">
                <i class="fas fa-traffic-light"></i><br>
                القائمة
            </h5>
        </div>

        <div class="nav-links">
            <div class="nav-item">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    الصفحة الرئيسية
                </a>
            </div>
            
            <div class="nav-item">
                <a href="search.php" class="nav-link">
                    <i class="fas fa-search"></i>
                    البحث عن المخالفات
                </a>
            </div>
            
            <?php if (isset($_SESSION['user_cin'])): ?>
                <div class="nav-item">
                    <a href="<?php echo $_SESSION['user_type'] == 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        لوحة التحكم
                    </a>
                </div>
                
                <?php if ($_SESSION['user_type'] == 'admin'): ?>
                <div class="nav-item">
                    <a href="admin/violations.php" class="nav-link">
                        <i class="fas fa-exclamation-triangle"></i>
                        إدارة المخالفات
                    </a>
                </div>
                <?php endif; ?>
                
                <div class="nav-item">
                    <a href="logout.php" class="nav-link text-danger">
                        <i class="fas fa-sign-out-alt"></i>
                        تسجيل الخروج
                    </a>
                </div>
            <?php else: ?>
                <div class="nav-item">
                    <a href="login.php" class="nav-link">
                        <i class="fas fa-sign-in-alt"></i>
                        تسجيل الدخول
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="register.php" class="nav-link">
                        <i class="fas fa-user-plus"></i>
                        إنشاء حساب
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Stats in Sidebar -->
        <div class="mt-5 p-3 bg-dark rounded">
            <h6 class="text-white mb-3">إحصائيات النظام</h6>
            <div class="text-white small">
                <div class="d-flex justify-content-between mb-2">
                    <span>المخالفات:</span>
                    <span class="text-warning"><?php echo number_format($stats['total_violations']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>المدفوعة:</span>
                    <span class="text-success"><?php echo number_format($stats['total_paid']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>المستخدمون:</span>
                    <span class="text-info"><?php echo number_format($stats['active_users']); ?></span>
                </div>
            </div>
            <hr class="my-2">
            <div class="text-center">
                <small class="text-muted d-block">
                    <i class="fas fa-clock"></i>
                    <?php echo date('H:i'); ?> 
                </small>
                <small class="text-muted">
                    <?php echo date('Y/m/d'); ?>
                </small>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="hero-section">
            <div class="dynamic-bg"></div>
            <div class="container">
                <nav class="navbar navbar-dark py-4">
                    <div class="container">
                        <a class="navbar-brand" href="index.php">
                            <h3 class="mb-0">
                                <i class="fas fa-traffic-light floating"></i>
                                <?php echo SITE_NAME; ?>
                            </h3>
                        </a>
                        
                        <?php if (isset($_SESSION['user_cin'])): ?>
                            <div class="user-status">
                                <i class="fas fa-user"></i>
                                مرحباً، <?php echo $_SESSION['user_name']; ?>
                                <small class="d-block">
                                    <?php echo $_SESSION['user_type'] == 'admin' ? ' مدير النظام' : ' مستخدم'; ?>
                                </small>
                            </div>
                        <?php else: ?>
                            <div>
                                <a href="login.php" class="btn btn-outline-light me-2">
                                    <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                                </a>
                                <a href="register.php" class="btn btn-light">
                                    <i class="fas fa-user-plus"></i> إنشاء حساب
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </nav>

                <!-- Hero Content -->
                <div class="hero-content">
                    <div class="row align-items-center min-vh-75">
                        <div class="col-lg-6">
                            <h1 class="hero-title">
                                <?php echo getHeroTitle(); ?>
                            </h1>
                            <p class="hero-subtitle">
                                <?php echo getHeroSubtitle(); ?>
                            </p>
                            
                            <!-- Dynamic Welcome Message -->
                            <?php if (isset($_SESSION['user_cin'])): ?>
                                <div class="welcome-card mb-4">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6 class="text-white mb-3">حالة حسابك</h6>
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-check-circle text-success me-2"></i>
                                                <span class="text-white">مسجل في النظام</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-clock text-warning me-2"></i>
                                                <span class="text-white">آخر دخول: <?php echo date('H:i'); ?></span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="text-white mb-3">إجراءات سريعة</h6>
                                            <div class="quick-actions">
                                                <a href="search.php" class="action-btn">
                                                    <i class="fas fa-search"></i>
                                                    بحث
                                                </a>
                                                <a href="<?php echo $_SESSION['user_type'] == 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>" class="action-btn">
                                                    <i class="fas fa-tachometer-alt"></i>
                                                    لوحة التحكم
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- System Statistics -->
                            <div class="system-stats">
                                <h5 class="text-white mb-3">إحصائيات النظام</h5>
                                <div class="stats-grid">
                                    <div class="stat-item">
                                        <div class="stat-number" data-count="<?php echo $stats['total_violations']; ?>">0</div>
                                        <div>إجمالي المخالفات</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number" data-count="<?php echo $stats['total_paid']; ?>">0</div>
                                        <div>مخالفات مدفوعة</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-number" data-count="<?php echo $stats['active_users']; ?>">0</div>
                                        <div>مستخدم نشط</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6">
                            <div class="search-card p-4">
                                <div class="text-center mb-4">
                                    <h4 class="text-primary">
                                        <i class="fas fa-search"></i>
                                        البحث عن المخالفات
                                    </h4>
                                    <p class="text-muted">ادخل بياناتك للاستعلام عن المخالفات</p>
                                </div>
                                
                                <form action="search.php" method="POST">
                                    <div class="mb-3">
                                        <label for="cin" class="form-label">
                                            <i class="fas fa-id-card"></i> رقم CIN
                                        </label>
                                        <input type="text" class="form-control form-control-lg" 
                                               id="cin" name="cin" 
                                               placeholder="مثال: CIN123456" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="num_driving" class="form-label">
                                            <i class="fas fa-car"></i> رقم رخصة القيادة
                                        </label>
                                        <input type="text" class="form-control form-control-lg" 
                                               id="num_driving" name="num_driving" 
                                               placeholder="رقم رخصة القيادة" required>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg w-100 py-3">
                                        <i class="fas fa-search"></i> بحث عن المخالفات
                                    </button>
                                </form>
                                
                                <div class="text-center mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt"></i>
                                        بياناتك محمية وآمنة بنسبة 100%
                                    </small>
                                </div>

                                <!-- Quick Tips -->
                                <div class="mt-4 p-3 bg-light rounded">
                                    <h6 class="text-dark mb-2">
                                        <i class="fas fa-lightbulb text-warning"></i>
                                        نصائح سريعة
                                    </h6>
                                    <small class="text-muted d-block">
                                        • تأكد من صحة البيانات المدخلة
                                    </small>
                                    <small class="text-muted d-block">
                                        • يمكنك إنشاء حساب لمتابعة مخالفاتك
                                    </small>
                                    <small class="text-muted">
                                        • الدفع الإلكتروني متاح 24/7
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Features Section -->
        <section class="features-section py-5">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="text-dark mb-3">خدماتنا المميزة</h2>
                    <p class="text-muted">نوفر لك مجموعة متكاملة من الخدمات الإلكترونية</p>
                </div>
                
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h5>استعلام فوري</h5>
                        <p>استعلم عن مخالفاتك في ثوانٍ معدودة</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h5>دفع إلكتروني</h5>
                        <p>ادفع مخالفاتك بأمان وسهولة</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h5>إشعارات فورية</h5>
                        <p>احصل على إشعارات بالمخالفات الجديدة</p>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h5>تقارير مفصلة</h5>
                        <p>تقارير وإحصائيات عن مخالفاتك</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- News Section -->
        <section class="news-section">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="text-dark mb-3">آخر الأخبار والتحديثات</h2>
                    <p class="text-muted">كن على اطلاع بآخر المستجدات</p>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="news-card">
                            <div class="news-date">
                                <i class="fas fa-calendar"></i> 15 فبراير 2024
                            </div>
                            <h5>إطلاق النظام الجديد</h5>
                            <p class="text-muted">
                                تم إطلاق النسخة الجديدة من نظام المخالفات المرورية بتصميم محسن وميزات جديدة.
                            </p>
                            <a href="#" class="btn btn-sm btn-outline-primary">قراءة المزيد</a>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-4">
                        <div class="news-card">
                            <div class="news-date">
                                <i class="fas fa-calendar"></i> 10 فبراير 2024
                            </div>
                            <h5>خدمة الدفع الإلكتروني</h5>
                            <p class="text-muted">
                                أضفنا طرق دفع جديدة متوافقة مع البنوك المحلية للتسهيل على المستخدمين.
                            </p>
                            <a href="#" class="btn btn-sm btn-outline-primary">قراءة المزيد</a>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-4">
                        <div class="news-card">
                            <div class="news-date">
                                <i class="fas fa-calendar"></i> 1 فبراير 2024
                            </div>
                            <h5>تطبيق الجوال</h5>
                            <p class="text-muted">
                                قريباً: تطبيق جوال لنظام المخالفات لمزيد من السهولة والمرونة.
                            </p>
                            <a href="#" class="btn btn-sm btn-outline-primary">قراءة المزيد</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="main-footer">
            <div class="container">
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <h5>
                            <i class="fas fa-traffic-light"></i>
                            نظام المخالفات المرورية
                        </h5>
                        <p class="text-muted mt-3">
                            نظام إلكتروني متكامل لإدارة المخالفات المرورية والمدفوعات 
                            بطريقة آمنة وسهلة.
                        </p>
                    </div>
                    
                    <div class="col-md-2 mb-4">
                        <h6>روابط سريعة</h6>
                        <div class="footer-links">
                            <a href="index.php" class="d-block mb-2">الرئيسية</a>
                            <a href="search.php" class="d-block mb-2">بحث عن المخالفات</a>
                            <a href="login.php" class="d-block mb-2">تسجيل الدخول</a>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <h6>خدماتنا</h6>
                        <div class="footer-links">
                            <a href="#" class="d-block mb-2">استعلام عن المخالفات</a>
                            <a href="#" class="d-block mb-2">دفع إلكتروني</a>
                            <a href="#" class="d-block mb-2">التقارير والإحصائيات</a>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-4">
                        <h6>معلومات الاتصال</h6>
                        <div class="text-muted">
                            <p class="mb-2">
                                <i class="fas fa-phone"></i> +216 12 345 678
                            </p>
                            <p class="mb-2">
                                <i class="fas fa-envelope"></i> info@traffic-system.tn
                            </p>
                            <p class="mb-2">
                                <i class="fas fa-map-marker-alt"></i> تونس، تونس
                            </p>
                        </div>
                    </div>
                </div>
                
                <hr class="my-4" style="border-color: #4a5568;">
                
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <p class="text-muted mb-0">
                            &copy; 2024 نظام المخالفات المرورية. جميع الحقوق محفوظة.
                        </p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="time-footer">
                            <small class="tunisia-time">
                                <i class="fas fa-clock"></i> تونس: <?php echo date('H:i'); ?> 
                            </small>
                            <small class="arabic-date">
                                - <?php echo date('Y/m/d'); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Add floating animation to feature cards on hover
            const featureCards = document.querySelectorAll('.feature-card');
            featureCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add click handler for mobile menu
            const navHandle = document.querySelector('.nav-handle');
            const sideNav = document.querySelector('.side-nav');
            
            navHandle.addEventListener('click', function() {
                sideNav.classList.toggle('nav-open');
            });

            // Animate stats counter
            function animateStats() {
                const stats = document.querySelectorAll('.stat-number');
                stats.forEach(stat => {
                    const target = parseInt(stat.getAttribute('data-count'));
                    let current = 0;
                    const increment = target / 50;
                    const duration = 2000;
                    const stepTime = duration / 50;
                    
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            stat.textContent = target.toLocaleString();
                            clearInterval(timer);
                        } else {
                            stat.textContent = Math.floor(current).toLocaleString();
                        }
                    }, stepTime);
                });
            }

            // Start animation when in viewport
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateStats();
                        observer.unobserve(entry.target);
                    }
                });
            });

            observer.observe(document.querySelector('.system-stats'));

            // Dynamic greeting based on time
            function updateGreeting() {
                const hour = new Date().getHours();
                const greetingElement = document.querySelector('.hero-title');
                if (greetingElement && <?php echo isset($_SESSION['user_cin']) ? 'true' : 'false'; ?>) {
                    let greeting = '';
                    if (hour < 12) {
                        greeting = 'صباح الخير';
                    } else if (hour < 18) {
                        greeting = 'مساء الخير';
                    } else {
                        greeting = 'مساء الخير';
                    }
                    const userName = '<?php echo isset($_SESSION['user_name']) ? $_SESSION['user_name'] : ''; ?>';
                    greetingElement.textContent = greeting + '، ' + userName;
                }
            }

            
            setInterval(updateGreeting, 60000);
        });
    </script>
</body>
</html>