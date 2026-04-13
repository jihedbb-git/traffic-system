<?php
require_once 'config.php';
require_once 'database.php';

class Auth {
    private $db;
    
    public function __construct() {
        // Start session if not already started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function login($identifier, $password) {
        try {
            error_log("=== LOGIN ATTEMPT ===");
            error_log("Identifier: $identifier");
            error_log("Password: $password");
            
            // البحث في جدول المديرين أولاً
            $admin_query = "SELECT id, admin_code, cin, name, email, password, region, permissions, profile_image 
                           FROM admins 
                           WHERE (cin = :identifier OR email = :identifier OR admin_code = :identifier) 
                           AND status = 'active'";
            
            $admin_stmt = $this->db->prepare($admin_query);
            $admin_stmt->bindParam(":identifier", $identifier);
            $admin_stmt->execute();
            
            if($admin_stmt->rowCount() == 1) {
                $admin = $admin_stmt->fetch(PDO::FETCH_ASSOC);
                error_log("Admin found: " . $admin['name']);
                error_log("Admin password in DB: " . $admin['password']);
                error_log("Password match: " . ($password === $admin['password'] ? 'YES' : 'NO'));
                
                if ($password === $admin['password']) {
                    $_SESSION['user_type'] = 'admin';
                    $_SESSION['user_name'] = $admin['name'];
                    $_SESSION['user_email'] = $admin['email'];
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_cin'] = $admin['cin'];
                    $_SESSION['admin_code'] = $admin['admin_code'];
                    $_SESSION['admin_region'] = $admin['region'];
                    $_SESSION['permissions'] = json_decode($admin['permissions'], true);
                    $_SESSION['profile_image'] = $admin['profile_image'];
                    error_log("ADMIN LOGIN SUCCESS");
                    return true;
                }
            } else {
                error_log("No admin found with identifier: $identifier");
            }
            
            // البحث في جدول العونين
            $officer_query = "SELECT id, badge_number, name, cin, email, password, admin_id, rank, working_region, profile_image 
                             FROM officers 
                             WHERE badge_number = :identifier 
                             AND status = 'active'";
            
            $officer_stmt = $this->db->prepare($officer_query);
            $officer_stmt->bindParam(":identifier", $identifier);
            $officer_stmt->execute();
            
            if($officer_stmt->rowCount() == 1) {
                $officer = $officer_stmt->fetch(PDO::FETCH_ASSOC);
                error_log("Officer found: " . $officer['name']);
                error_log("Officer password in DB: " . $officer['password']);
                error_log("Password match: " . ($password === $officer['password'] ? 'YES' : 'NO'));
                
                if ($password === $officer['password']) {
                    $_SESSION['user_type'] = 'officer';
                    $_SESSION['user_name'] = $officer['name'];
                    $_SESSION['user_email'] = $officer['email'];
                    $_SESSION['officer_id'] = $officer['id'];
                    $_SESSION['officer_cin'] = $officer['cin'];
                    $_SESSION['badge_number'] = $officer['badge_number'];
                    $_SESSION['admin_id'] = $officer['admin_id'];
                    $_SESSION['officer_rank'] = $officer['rank'] ?? 'غير محدد';
                    $_SESSION['working_region'] = $officer['working_region'] ?? 'غير محدد';
                    $_SESSION['profile_image'] = $officer['profile_image'];
                    
                    $this->updateOfficerLastLogin($officer['id']);
                    error_log("OFFICER LOGIN SUCCESS");
                    return true;
                }
            } else {
                error_log("No officer found with identifier: $identifier");
            }
            
            // البحث في جدول المستخدمين (المواطنين)
            $user_query = "SELECT cin, num_driving, name, password, user_type, email, admin_id, profile_image FROM users 
                          WHERE cin = :identifier";
            
            $user_stmt = $this->db->prepare($user_query);
            $user_stmt->bindParam(":identifier", $identifier);
            $user_stmt->execute();
            
            if($user_stmt->rowCount() == 1) {
                $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
                error_log("User found: " . $user['name']);
                error_log("User password in DB: " . $user['password']);
                error_log("Password match: " . ($password === $user['password'] ? 'YES' : 'NO'));
                
                if ($password === $user['password']) {
                    $_SESSION['user_cin'] = $user['cin'];
                    $_SESSION['num_driving'] = $user['num_driving'];
                    $_SESSION['user_type'] = 'user';
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['admin_id'] = $user['admin_id'];
                    $_SESSION['profile_image'] = $user['profile_image'];
                    error_log("USER LOGIN SUCCESS");
                    return true;
                }
            } else {
                error_log("No user found with identifier: $identifier");
            }
            
            error_log("LOGIN FAILED - No matching credentials found");
            return false;
            
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }

    // في دالة register - إزالة تشفير كلمة المرور
    public function register($cin, $num_driving, $name, $email, $phone, $password) {
        try {
            // إزالة تشفير كلمة المرور - تخزينها كنص عادي
            // $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (cin, num_driving, name, email, phone, password, admin_id, created_at) 
                      VALUES (:cin, :num_driving, :name, :email, :phone, :password, 1, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":cin", $cin);
            $stmt->bindParam(":num_driving", $num_driving);
            $stmt->bindParam(":name", $name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":phone", $phone);
            $stmt->bindParam(":password", $password); // تخزين كلمة المرور كنص عادي
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Register error: " . $e->getMessage());
            return false;
        }
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_type']);
    }

    public function isAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
    }

    public function isOfficer() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'officer';
    }

    public function isUser() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
    }

    public function getUserType() {
        return $_SESSION['user_type'] ?? null;
    }

    public function logout() {
        session_destroy();
        header("Location: ../index.php");
        exit;
    }

    public function getUserData($cin) {
        $query = "SELECT * FROM users WHERE cin = :cin";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(":cin", $cin);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateOfficerLastLogin($officer_id) {
        $query = "UPDATE officers SET last_login = NOW(), updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(":id", $officer_id);
        return $stmt->execute();
    }

    // دوال إضافية للتحقق من الصلاحيات
    public function redirectIfNotLoggedIn() {
        if (!$this->isLoggedIn()) {
            header("Location: ../login.php");
            exit();
        }
    }
    
    public function redirectIfNotAdmin() {
        $this->redirectIfNotLoggedIn();
        if (!$this->isAdmin()) {
            header("Location: ../unauthorized.php");
            exit();
        }
    }
    
    public function redirectIfNotOfficer() {
        $this->redirectIfNotLoggedIn();
        if (!$this->isOfficer()) {
            header("Location: ../unauthorized.php");
            exit();
        }
    }
    
    public function redirectIfNotUser() {
        $this->redirectIfNotLoggedIn();
        if (!$this->isUser()) {
            header("Location: ../unauthorized.php");
            exit();
        }
    }
    
    public function getUserInfo() {
        if ($this->isLoggedIn()) {
            return [
                'type' => $_SESSION['user_type'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'profile_image' => $_SESSION['profile_image'] ?? null
            ];
        }
        return null;
    }

    // دوال جديدة للتحقق من الصلاحيات المحددة
    public function canManageViolations() {
        if (!$this->isLoggedIn()) return false;
        
        if ($this->isAdmin()) {
            $permissions = $_SESSION['permissions'] ?? [];
            return isset($permissions['all']) || isset($permissions['violations']);
        }
        
        return $this->isOfficer() || $this->isAdmin();
    }

    public function canManageUsers() {
        if (!$this->isLoggedIn()) return false;
        
        if ($this->isAdmin()) {
            $permissions = $_SESSION['permissions'] ?? [];
            return isset($permissions['all']) || isset($permissions['users']);
        }
        
        return false;
    }

    public function canManageOfficers() {
        if (!$this->isLoggedIn()) return false;
        
        if ($this->isAdmin()) {
            $permissions = $_SESSION['permissions'] ?? [];
            return isset($permissions['all']) || isset($permissions['officers']);
        }
        
        return false;
    }

    public function canViewReports() {
        if (!$this->isLoggedIn()) return false;
        return $this->isAdmin() || $this->isOfficer();
    }

    // دالة للتحقق من صلاحيات المدير على منطقة معينة
    public function hasRegionAccess($region) {
        if (!$this->isAdmin()) return false;
        
        $admin_region = $_SESSION['admin_region'] ?? '';
        return $admin_region === $region || $admin_region === 'تونس الكبرى';
    }

    // دالة لتحديث بيانات المستخدم
    public function updateProfile($data) {
        try {
            $user_type = $this->getUserType();
            $table = '';
            $id_field = '';
            
            switch ($user_type) {
                case 'admin':
                    $table = 'admins';
                    $id_field = 'id';
                    $id_value = $_SESSION['admin_id'];
                    break;
                case 'officer':
                    $table = 'officers';
                    $id_field = 'id';
                    $id_value = $_SESSION['officer_id'];
                    break;
                case 'user':
                    $table = 'users';
                    $id_field = 'cin';
                    $id_value = $_SESSION['user_cin'];
                    break;
                default:
                    return false;
            }
            
            $updates = [];
            $params = [];
            
            foreach ($data as $field => $value) {
                if ($value !== null) {
                    $updates[] = "$field = :$field";
                    $params[":$field"] = $value;
                }
            }
            
            if (empty($updates)) {
                return false;
            }
            
            $query = "UPDATE $table SET " . implode(', ', $updates) . " WHERE $id_field = :id";
            $params[':id'] = $id_value;
            
            $stmt = $this->db->prepare($query);
            $result = $stmt->execute($params);
            
            // تحديث الجلسة إذا تم تحديث الاسم
            if ($result && isset($data['name'])) {
                $_SESSION['user_name'] = $data['name'];
            }
            
            return $result;
            
        } catch (PDOException $e) {
            error_log("Update profile error: " . $e->getMessage());
            return false;
        }
    }

    // دالة لتغيير كلمة المرور
    public function changePassword($current_password, $new_password) {
        try {
            $user_type = $this->getUserType();
            $table = '';
            $id_field = '';
            $id_value = '';
            
            switch ($user_type) {
                case 'admin':
                    $table = 'admins';
                    $id_field = 'id';
                    $id_value = $_SESSION['admin_id'];
                    break;
                case 'officer':
                    $table = 'officers';
                    $id_field = 'id';
                    $id_value = $_SESSION['officer_id'];
                    break;
                case 'user':
                    $table = 'users';
                    $id_field = 'cin';
                    $id_value = $_SESSION['user_cin'];
                    break;
                default:
                    return false;
            }
            
            // جلب كلمة المرور الحالية
            $query = "SELECT password FROM $table WHERE $id_field = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":id", $id_value);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return false;
            }
            
            // التحقق من كلمة المرور الحالية
            if ($current_password !== $user['password']) {
                return false;
            }
            
            // تحديث كلمة المرور الجديدة
            $update_query = "UPDATE $table SET password = :new_password WHERE $id_field = :id";
            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->bindParam(":new_password", $new_password);
            $update_stmt->bindParam(":id", $id_value);
            
            return $update_stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Change password error: " . $e->getMessage());
            return false;
        }
    }

    // دالة للتحقق من وجود المستخدم
    public function userExists($identifier, $user_type = null) {
        try {
            $queries = [];
            $params = [':identifier' => $identifier];
            
            if ($user_type === 'admin' || $user_type === null) {
                $queries[] = "SELECT 'admin' as type FROM admins WHERE (cin = :identifier OR email = :identifier OR admin_code = :identifier)";
            }
            
            if ($user_type === 'officer' || $user_type === null) {
                $queries[] = "SELECT 'officer' as type FROM officers WHERE badge_number = :identifier";
            }
            
            if ($user_type === 'user' || $user_type === null) {
                $queries[] = "SELECT 'user' as type FROM users WHERE cin = :identifier";
            }
            
            $query = implode(" UNION ", $queries);
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);
            
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            error_log("User exists check error: " . $e->getMessage());
            return false;
        }
    }

    // دالة لجلب بيانات المدير
    public function getAdminData($admin_id) {
        try {
            $query = "SELECT * FROM admins WHERE id = :admin_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":admin_id", $admin_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get admin data error: " . $e->getMessage());
            return null;
        }
    }

    // دالة لجلب بيانات العون
    public function getOfficerData($officer_id) {
        try {
            $query = "SELECT o.*, a.name as admin_name, a.region as admin_region 
                      FROM officers o 
                      LEFT JOIN admins a ON o.admin_id = a.id 
                      WHERE o.id = :officer_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":officer_id", $officer_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get officer data error: " . $e->getMessage());
            return null;
        }
    }

    // دالة للتحقق من صلاحيات المدير على العون
    public function canManageThisOfficer($officer_id) {
        if (!$this->isAdmin()) return false;
        
        try {
            $query = "SELECT admin_id FROM officers WHERE id = :officer_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":officer_id", $officer_id);
            $stmt->execute();
            
            $officer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $officer && $officer['admin_id'] == $_SESSION['admin_id'];
        } catch (PDOException $e) {
            error_log("Can manage officer check error: " . $e->getMessage());
            return false;
        }
    }

    // دالة للتحقق من صلاحيات المدير على المستخدم
    public function canManageThisUser($user_cin) {
        if (!$this->isAdmin()) return false;
        
        try {
            $query = "SELECT admin_id FROM users WHERE cin = :user_cin";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":user_cin", $user_cin);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $user && $user['admin_id'] == $_SESSION['admin_id'];
        } catch (PDOException $e) {
            error_log("Can manage user check error: " . $e->getMessage());
            return false;
        }
    }

    // دالة لتحديث صورة المدير
    public function updateAdminProfilePhoto($admin_id, $photo_filename) {
        try {
            $query = "UPDATE admins SET profile_image = :photo, updated_at = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":photo", $photo_filename);
            $stmt->bindParam(":id", $admin_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update admin photo error: " . $e->getMessage());
            return false;
        }
    }

    // دالة لجلب إحصائيات المدير
    public function getAdminStatistics($admin_id) {
        try {
            $query = "
                SELECT 
                    (SELECT COUNT(*) FROM users WHERE admin_id = :admin_id) as total_users,
                    (SELECT COUNT(*) FROM officers WHERE admin_id = :admin_id) as total_officers,
                    (SELECT COUNT(*) FROM violations WHERE admin_id = :admin_id) as total_violations,
                    (SELECT COUNT(*) FROM violations WHERE admin_id = :admin_id AND status = 'pending') as pending_violations,
                    (SELECT COALESCE(SUM(final_amount), 0) FROM violations WHERE admin_id = :admin_id AND status = 'paid') as total_revenue
            ";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":admin_id", $admin_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Get admin statistics error: " . $e->getMessage());
            return null;
        }
    }

    // دالة للتحقق من توفر البريد الإلكتروني للمدير
    public function isAdminEmailAvailable($email, $exclude_admin_id = null) {
        try {
            $query = "SELECT id FROM admins WHERE email = :email";
            if ($exclude_admin_id) {
                $query .= " AND id != :exclude_id";
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":email", $email);
            if ($exclude_admin_id) {
                $stmt->bindParam(":exclude_id", $exclude_admin_id);
            }
            $stmt->execute();
            
            return $stmt->rowCount() === 0;
        } catch (PDOException $e) {
            error_log("Check admin email availability error: " . $e->getMessage());
            return false;
        }
    }

    // دالة جديدة: تحديث آخر نشاط للمدير
    public function updateAdminLastActivity($admin_id) {
        try {
            $query = "UPDATE admins SET updated_at = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":id", $admin_id);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update admin last activity error: " . $e->getMessage());
            return false;
        }
    }

    // دالة جديدة: التحقق من صلاحية الصلاحيات المحددة
    public function hasPermission($permission) {
        if (!$this->isAdmin()) return false;
        
        $permissions = $_SESSION['permissions'] ?? [];
        return isset($permissions['all']) || isset($permissions[$permission]);
    }

    // دالة جديدة: جلب جميع بيانات الجلسة (لأغراض التصحيح)
    public function getSessionInfo() {
        return [
            'user_type' => $_SESSION['user_type'] ?? null,
            'user_name' => $_SESSION['user_name'] ?? null,
            'user_email' => $_SESSION['user_email'] ?? null,
            'admin_id' => $_SESSION['admin_id'] ?? null,
            'admin_region' => $_SESSION['admin_region'] ?? null,
            'permissions' => $_SESSION['permissions'] ?? null,
            'profile_image' => $_SESSION['profile_image'] ?? null
        ];
    }
}
?>