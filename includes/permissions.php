<?php
class Permissions {
    
    // من يمكنه إضافة مخالفات؟
    public static function canAddViolation($user_type) {
        return in_array($user_type, ['officer', 'admin']);
    }
    
    // من يمكنه إدارة الأعوان؟
    public static function canManageOfficers($user_type) {
        return $user_type == 'admin';
    }
    
    // من يمكنه رؤية جميع المخالفات؟
    public static function canViewAllViolations($user_type) {
        return $user_type == 'admin';
    }
    
    // من يمكنه رؤية الإحصائيات الكاملة؟
    public static function canViewFullStats($user_type) {
        return $user_type == 'admin';
    }
    
    // من يمكنه إدارة المستخدمين؟
    public static function canManageUsers($user_type) {
        return $user_type == 'admin';
    }
}
?>