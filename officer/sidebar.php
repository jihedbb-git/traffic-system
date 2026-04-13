<?php
// officer/sidebar.php
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
    return;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Navigation Sidebar للعون -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="user-info">
            <div class="user-avatar">
                <?php if(!empty($_SESSION['profile_image'])): ?>
                    <img src="../uploads/officer/<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" alt="صورة العون">
                <?php else: ?>
                    <i class="fas fa-user-shield"></i>
                <?php endif; ?>
            </div>
            <h5 class="mb-1"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
            <p class="text-light mb-0">عون مرور</p>
            <p class="text-light mb-0">الرقم: <?php echo htmlspecialchars($_SESSION['badge_number']); ?></p>
            <p class="text-light mb-0">الرتبة: <?php echo htmlspecialchars($_SESSION['officer_rank']); ?></p>
        </div>
    </div>
    
    <div class="sidebar-menu">
        <div class="nav-item">
            <a href="officer_dashboard.php" class="nav-link <?php echo $current_page == 'officer_dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>لوحة التحكم</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="add_violation.php" class="nav-link <?php echo $current_page == 'add_violation.php' ? 'active' : ''; ?>">
                <i class="fas fa-plus-circle"></i>
                <span>إضافة مخالفة</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="my_violations.php" class="nav-link <?php echo $current_page == 'my_violations.php' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i>
                <span>مخالفاتي المسجلة</span>
            </a>
        </div>
        <div class="nav-item">
            <a href="profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-cog"></i>
                <span>الملف الشخصي</span>
            </a>
        </div>
        <div class="nav-item mt-4">
            <a href="../logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt"></i>
                <span>تسجيل الخروج</span>
            </a>
        </div>
    </div>
</div>

<style>
/* الأساسيات */
.sidebar {
    width: 280px;
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    height: 100vh;
    position: fixed;
    right: -280px;
    top: 0;
    overflow-y: auto;
    box-shadow: -2px 0 10px rgba(0,0,0,0.1);
    z-index: 1000;
    transition: all 0.3s ease;
    border-left: 5px solid #28a745;
}

.sidebar:hover,
.sidebar.expanded {
    right: 0;
}

.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
    text-align: center;
    background: rgba(0,0,0,0.1);
}

.user-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    overflow: hidden;
    border: 3px solid white;
    transition: all 0.3s ease;
}

.user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.user-avatar i {
    font-size: 2rem;
    color: white;
}

.sidebar-menu {
    padding: 20px 0;
}

.nav-item {
    margin-bottom: 5px;
}

.nav-link {
    color: white !important;
    padding: 12px 25px;
    text-decoration: none;
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    border-right: 3px solid transparent;
    white-space: nowrap;
}

.nav-link:hover {
    background: rgba(255,255,255,0.1);
    border-right-color: white;
    color: white !important;
    transform: translateX(-5px);
}

.nav-link.active {
    background: rgba(255,255,255,0.2);
    border-right-color: #ffc107;
}

.nav-link i {
    margin-left: 10px;
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
}

/* المحتوى الرئيسي المتحرك */
.main-content {
    margin-right: 0;
    transition: all 0.3s ease;
    min-height: 100vh;
    background: #f8f9fa;
    width: 100%;
}


.sidebar:hover ~ .main-content,
.sidebar.expanded ~ .main-content {
    transform: translateX(-280px);
    margin-right: 0;
}

/* منطقة تفعيل الشريط الجانبي */
.sidebar-activator {
    position: fixed;
    right: 0;
    top: 0;
    width: 50px;
    height: 100vh;
    z-index: 999;
    cursor: pointer;
    background: transparent;
}

/* للشاشات الصغيرة */
@media (max-width: 768px) {
    .sidebar {
        right: -100%;
        width: 280px;
    }
    
    .sidebar.mobile-open {
        right: 0;
    }
    
    .main-content {
        margin-right: 0 !important;
        transform: none !important;
    }
    
    .mobile-menu-toggle {
        position: fixed;
        top: 20px;
        right: 20px;
        background: #28a745;
        color: white;
        border: none;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 1002;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    
    .sidebar-activator {
        display: none;
    }
}

/* تحسينات للعرض */
.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255,255,255,0.1);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.3);
    border-radius: 10px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255,255,255,0.5);
}

/* منع التداخل مع المحتوى */
body {
    overflow-x: hidden;
    margin: 0;
    padding: 0;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    // إنشاء منطقة تفعيل الشريط الجانبي
    const activator = document.createElement('div');
    activator.className = 'sidebar-activator';
    document.body.appendChild(activator);
    
    // تفعيل عند الاقتراب (لأجهزة الكمبيوتر)
    activator.addEventListener('mouseenter', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.add('expanded');
        }
    });
    
    // إلغاء التفعيل عند الابتعاد
    sidebar.addEventListener('mouseleave', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('expanded');
        }
    });
    
    // زر القائمة للهواتف
    if (window.innerWidth <= 768) {
        const menuToggle = document.createElement('button');
        menuToggle.className = 'mobile-menu-toggle';
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
        document.body.appendChild(menuToggle);
        
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('mobile-open');
        });
        
        // إغلاق الشريط عند النقر على رابط
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                sidebar.classList.remove('mobile-open');
            });
        });
        
        // إغلاق الشريط عند النقر خارجيه
        document.addEventListener('click', function(event) {
            if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        });
    }
    
    // تحديث عند تغيير حجم النافذة
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
        }
    });
});
</script> 