<?php
// includes/sidebar.php
if (!isset($_SESSION['user_cin'])) {
    return;
}

$user_data = getUserData($_SESSION['user_cin']);
if (!$user_data) {
    return;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Navigation Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="user-info">
            <div class="user-avatar" style="<?php echo !empty($user_data['profile_photo']) ? 'background-image: url(../uploads/profiles/' . $user_data['profile_photo'] . ')' : ''; ?>">
                <?php if(empty($user_data['profile_photo'])): ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            <h5 class="mb-1"><?php echo htmlspecialchars($user_data['name']); ?></h5>
            <p class="text-light mb-0" style="font-size: 0.9rem;">مواطن</p>
            <p class="text-light mb-0" style="font-size: 0.8rem;">CIN: <?php echo $user_data['cin']; ?></p>
        </div>
    </div>
    
    <div class="sidebar-menu">
        <div class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                لوحة التحكم
            </a>
        </div>
        <div class="nav-item">
            <a href="violations.php" class="nav-link <?php echo $current_page == 'violations.php' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                مخالفاتي
            </a>
        </div>
        <div class="nav-item">
            <a href="payments.php" class="nav-link <?php echo $current_page == 'payments.php' ? 'active' : ''; ?>">
                <i class="fas fa-credit-card"></i>
                المدفوعات
            </a>
        </div>
        <div class="nav-item">
            <a href="appeals.php" class="nav-link <?php echo $current_page == 'appeals.php' ? 'active' : ''; ?>">
                <i class="fas fa-gavel"></i>
                الاعتراضات
            </a>
        </div>
        <div class="nav-item">
            <a href="profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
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