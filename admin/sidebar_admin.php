<?php
$current_page = basename($_SERVER['PHP_SELF']);
$admin_id = $_SESSION['admin_id'] ?? '';

// جلب أحدث بيانات المدير للتحديث الفوري
if (!empty($admin_id)) {
    $database = new Database();
    $db = $database->getConnection();
    
    $admin_query = "SELECT name, profile_image, admin_code, region FROM admins WHERE id = :id";
    $admin_stmt = $db->prepare($admin_query);
    $admin_stmt->bindParam(":id", $admin_id);
    $admin_stmt->execute();
    $current_admin_data = $admin_stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $current_admin_data = [
        'name' => $_SESSION['user_name'] ?? 'مدير النظام',
        'profile_image' => $_SESSION['profile_image'] ?? '',
        'admin_code' => $_SESSION['admin_code'] ?? '',
        'region' => $_SESSION['admin_region'] ?? ''
    ];
}
?>

<!-- الشريط الجانبي للمدير - النسخة المحسنة -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="user-info">
            <!-- صورة البروفايل مع رابط سريع للتعديل -->
            <a href="profile.php" class="profile-link">
                <div class="user-avatar" style="<?php echo !empty($current_admin_data['profile_image']) ? 'background-image: url(../uploads/profiles/' . $current_admin_data['profile_image'] . ')' : ''; ?>">
                    <?php if(empty($current_admin_data['profile_image'])): ?>
                        <i class="fas fa-user-shield"></i>
                    <?php endif; ?>
                    <div class="avatar-overlay">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
            </a>
            
            <h5 class="mb-1 text-white"><?php echo htmlspecialchars($current_admin_data['name']); ?></h5>
            <p class="text-light mb-1">مدير النظام</p>
            <small class="text-light"><?php echo $current_admin_data['admin_code']; ?> | <?php echo $current_admin_data['region']; ?></small>
            
            <!-- حالة النظام السريعة -->
            <div class="system-status mt-3">
                <div class="status-item">
                    <i class="fas fa-circle text-success"></i>
                    <small class="text-light">النظام نشط</small>
                </div>
                <div class="status-item">
                    <i class="fas fa-clock text-warning"></i>
                    <small class="text-light"><?php echo date('H:i'); ?></small>
                </div>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-menu">
        <!-- القسم الرئيسي -->
        <div class="menu-section">
            <small class="section-title">الرئيسية</small>
            
            <div class="nav-item">
                <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <div class="nav-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <span class="nav-text">لوحة التحكم</span>
                    <span class="nav-badge" id="dashboardBadge"></span>
                </a>
            </div>
        </div>

<!-- file: sidebar_admin.php - Add this to the إدارة المحتوى section -->
<div class="menu-section">
    <small class="section-title">إدارة المحتوى</small>

    <div class="nav-item">
        <a href="violations.php" class="nav-link <?php echo $current_page == 'violations.php' ? 'active' : ''; ?>">
            <div class="nav-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <span class="nav-text">إدارة المخالفات</span>
            <span class="nav-badge badge-warning" id="pendingViolationsBadge"></span>
        </a>
    </div>
    
    <div class="nav-item">
        <a href="add_violation.php" class="nav-link <?php echo $current_page == 'add_violation.php' ? 'active' : ''; ?>">
            <div class="nav-icon">
                <i class="fas fa-plus-circle"></i>
            </div>
            <span class="nav-text">إضافة مخالفة</span>
            <span class="nav-badge badge-success">جديد</span>
        </a>
    </div>

    <!-- Appeals Management -->
    <div class="nav-item">
        <a href="appeals.php" class="nav-link <?php echo $current_page == 'appeals.php' ? 'active' : ''; ?>">
            <div class="nav-icon">
                <i class="fas fa-gavel"></i>
            </div>
            <span class="nav-text">إدارة الاعتراضات</span>
            <span class="nav-badge badge-danger" id="pendingAppealsBadge"></span>
        </a>
    </div>

    <!-- Delete Violation Menu Item -->
    <div class="nav-item">
        <a href="delete_violation.php" class="nav-link <?php echo $current_page == 'delete_violation.php' ? 'active' : ''; ?>">
            <div class="nav-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
            <span class="nav-text">حذف المخالفات</span>
            <span class="nav-badge badge-danger">⚠️</span>
        </a>
    </div>
</div>

        <!-- قسم إدارة المستخدمين -->
        <div class="menu-section">
            <small class="section-title">إدارة المستخدمين</small>

            <div class="nav-item">
                <a href="users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                    <div class="nav-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="nav-text">إدارة المستخدمين</span>
                    <span class="nav-badge badge-info" id="usersBadge"></span>
                </a>
            </div>

            <div class="nav-item">
                <a href="manage_officers.php" class="nav-link <?php echo $current_page == 'manage_officers.php' ? 'active' : ''; ?>">
                    <div class="nav-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <span class="nav-text">إدارة الأعوان</span>
                    <span class="nav-badge badge-primary" id="officersBadge"></span>
                </a>
            </div>
        </div>

        <!-- قسم التقارير والإحصائيات -->
        <div class="menu-section">
            <small class="section-title">التقارير والتحليلات</small>

            <div class="nav-item">
                <a href="reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <div class="nav-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <span class="nav-text">التقارير والإحصائيات</span>
                    <span class="nav-badge badge-secondary">📊</span>
                </a>
            </div>
        </div>

        <!-- قسم الإعدادات -->
        <div class="menu-section">
            <small class="section-title">الحساب والإعدادات</small>

            <div class="nav-item">
                <a href="profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                    <div class="nav-icon">
                        <i class="fas fa-user-cog"></i>
                    </div>
                    <span class="nav-text">الملف الشخصي</span>
                    <span class="nav-badge badge-success" id="profileBadge">
                        <i class="fas fa-edit"></i>
                    </span>
                </a>
            </div>

            <div class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                    <div class="nav-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <span class="nav-text">إعدادات النظام</span>
                </a>
            </div>
        </div>

        <!-- قسم الخروج -->
        <div class="menu-section logout-section">
            <div class="nav-item">
                <a href="../logout.php" class="nav-link text-danger logout-link">
                    <div class="nav-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <span class="nav-text">تسجيل الخروج</span>
                    <small class="logout-time"><?php echo date('H:i'); ?></small>
                </a>
            </div>
        </div>
    </nav>

    <!-- Footer مع إحصائيات سريعة -->
    <div class="sidebar-footer">
        <div class="quick-stats">
            <div class="stat">
                <small>المستخدمين</small>
                <span id="quickUsersCount">0</span>
            </div>
            <div class="stat">
                <small>المخالفات</small>
                <span id="quickViolationsCount">0</span>
            </div>
            <div class="stat">
                <small>النشط</small>
                <span id="quickActiveCount">0</span>
            </div>
        </div>
    </div>
</aside>

<style>
    .sidebar {
        position: fixed;
        right: 0;
        top: 0;
        width: 300px;
        height: 100vh;
        background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
        color: white;
        transition: all 0.3s ease;
        z-index: 1000;
        box-shadow: -2px 0 15px rgba(0,0,0,0.1);
        display: flex;
        flex-direction: column;
    }

    .sidebar.hidden {
        right: -300px;
    }

    .sidebar-header {
        padding: 25px 20px;
        background: rgba(52, 73, 94, 0.9);
        border-bottom: 1px solid rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
    }

    .user-info {
        text-align: center;
    }

    .profile-link {
        text-decoration: none;
        display: block;
        margin-bottom: 15px;
    }

    .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3498db, #2980b9);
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
        transition: all 0.3s ease;
        border: 3px solid rgba(255,255,255,0.2);
    }

    .user-avatar:hover {
        transform: scale(1.05);
        border-color: rgba(52, 152, 219, 0.8);
    }

    .avatar-overlay {
        position: absolute;
        bottom: 5px;
        left: 5px;
        background: rgba(0,0,0,0.7);
        color: white;
        border-radius: 50%;
        width: 25px;
        height: 25px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .user-avatar:hover .avatar-overlay {
        opacity: 1;
    }

    .system-status {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-top: 15px;
    }

    .status-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .status-item i {
        font-size: 0.7rem;
    }

    .sidebar-menu {
        flex: 1;
        padding: 20px 0;
        overflow-y: auto;
    }

    .menu-section {
        margin-bottom: 25px;
        padding: 0 15px;
    }

    .section-title {
        color: #bdc3c7;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 10px;
        display: block;
        padding: 0 10px;
    }

    .nav-item {
        margin-bottom: 3px;
    }

    .nav-link {
        color: #bdc3c7;
        padding: 12px 15px;
        text-decoration: none;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
        position: relative;
        border-radius: 8px;
        margin: 2px 5px;
    }

    .nav-link:hover, .nav-link.active {
        background: linear-gradient(90deg, rgba(52, 152, 219, 0.15) 0%, rgba(52, 152, 219, 0.05) 100%);
        color: white;
        transform: translateX(-3px);
    }

    .nav-link.active {
        border-right: 3px solid #3498db;
    }

    .nav-icon {
        width: 40px;
        text-align: center;
        margin-left: 10px;
        font-size: 1.1rem;
        transition: transform 0.3s ease;
    }

    .nav-link:hover .nav-icon {
        transform: scale(1.1);
    }

    .nav-text {
        flex: 1;
        font-weight: 500;
    }

    .nav-badge {
        background: #e74c3c;
        color: white;
        border-radius: 12px;
        padding: 2px 8px;
        font-size: 0.7rem;
        font-weight: 600;
        min-width: 20px;
        text-align: center;
    }

    .badge-warning { background: #f39c12; }
    .badge-success { background: #27ae60; }
    .badge-info { background: #3498db; }
    .badge-primary { background: #9b59b6; }
    .badge-secondary { background: #7f8c8d; }

    .logout-section {
        margin-top: auto;
        border-top: 1px solid rgba(255,255,255,0.1);
        padding-top: 15px;
    }

    .logout-link {
        border: 1px solid rgba(231, 76, 60, 0.3) !important;
    }

    .logout-link:hover {
        background: rgba(231, 76, 60, 0.1) !important;
        border-color: rgba(231, 76, 60, 0.5) !important;
    }

    .logout-time {
        color: #e74c3c;
        font-size: 0.8rem;
    }

    .sidebar-footer {
        padding: 15px 20px;
        background: rgba(44, 62, 80, 0.9);
        border-top: 1px solid rgba(255,255,255,0.1);
    }

    .quick-stats {
        display: flex;
        justify-content: space-between;
        text-align: center;
    }

    .stat {
        flex: 1;
    }

    .stat small {
        display: block;
        color: #bdc3c7;
        font-size: 0.7rem;
        margin-bottom: 2px;
    }

    .stat span {
        font-weight: 700;
        font-size: 0.9rem;
        color: white;
    }

    /* Scrollbar styling */
    .sidebar-menu::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar-menu::-webkit-scrollbar-track {
        background: rgba(255,255,255,0.1);
    }

    .sidebar-menu::-webkit-scrollbar-thumb {
        background: rgba(52, 152, 219, 0.5);
        border-radius: 2px;
    }

    .sidebar-menu::-webkit-scrollbar-thumb:hover {
        background: rgba(52, 152, 219, 0.7);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .sidebar {
            width: 100%;
            right: -100%;
        }
        .sidebar.open {
            right: 0;
        }
    }
</style>

<script>
// دالة لجلب الإحصائيات الحية
function loadLiveStats() {
    fetch('../includes/get_admin_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // تحديث الـ badges
                if (data.pending_violations > 0) {
                    document.getElementById('pendingViolationsBadge').textContent = data.pending_violations;
                }
                
                document.getElementById('usersBadge').textContent = data.total_users;
                document.getElementById('officersBadge').textContent = data.total_officers;
                
                // تحديث الإحصائيات السريعة
                document.getElementById('quickUsersCount').textContent = data.total_users;
                document.getElementById('quickViolationsCount').textContent = data.total_violations;
                document.getElementById('quickActiveCount').textContent = data.total_officers;
            }
        })
        .catch(error => console.error('Error loading stats:', error));
}

// تحميل الإحصائيات عند فتح الصفحة
document.addEventListener('DOMContentLoaded', function() {
    loadLiveStats();
    
    // تحديث الإحصائيات كل 30 ثانية
    setInterval(loadLiveStats, 30000);
    
    // إضافة تأثيرات تفاعلية
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            navLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
});
</script>