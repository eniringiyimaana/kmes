<?php
/**
 * Authentication System
 * Handles login, logout, session management, and RBAC
 */

class Auth {
    private $db;
    private $user = null;
    private $permissions = [];
    private $isSuperAdmin = null;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->initSession();
        $this->loadUser();
    }

    /**
     * Super Admin always has full access.
     * A user with a system role named super_admin (or role id 1) bypasses
     * the permission check so the admin can never be locked out, even when
     * a page references a permission key that doesn't exist in the DB.
     */
    public function isSuperAdmin() {
        if ($this->isSuperAdmin !== null) {
            return $this->isSuperAdmin;
        }
        $this->isSuperAdmin = false;
        if ($this->user && isset($this->user['id'])) {
            $sql = "SELECT r.id, r.role_name FROM user_roles ur
                    INNER JOIN roles r ON ur.role_id = r.id
                    WHERE ur.user_id = ?
                      AND (r.id = 1 OR LOWER(REPLACE(r.role_name, ' ', '_')) IN ('super_admin', 'superadmin'))";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("i", $this->user['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                $this->isSuperAdmin = true;
            }
        }
        return $this->isSuperAdmin;
    }
    
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    private function loadUser() {
        if (isset($_SESSION['user_id'])) {
            $user_id = (int)$_SESSION['user_id'];
            $this->user = $this->getUserById($user_id);
            if ($this->user) {
                $this->loadPermissions($user_id);
            }
        }
    }
    
    private function getUserById($user_id) {
        $sql = "SELECT u.*, m.member_number, m.photo, 
                       CONCAT(u.first_name, ' ', u.last_name) as full_name
                FROM users u
                LEFT JOIN members m ON u.member_id = m.id
                WHERE u.id = ? AND u.status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    private function loadPermissions($user_id) {
        $sql = "SELECT DISTINCT p.permission_key 
                FROM user_roles ur
                INNER JOIN role_permissions rp ON ur.role_id = rp.role_id
                INNER JOIN permissions p ON rp.permission_id = p.id
                WHERE ur.user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $this->permissions[] = $row['permission_key'];
        }
    }
    
    public function login($username, $password, $ip_address = null) {
        $sql = "SELECT id, username, email, password_hash, status, login_attempts, 
                       is_locked, locked_until
                FROM users 
                WHERE username = ? OR email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!$user) {
            $this->logFailedAttempt($username, $ip_address);
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Check if account is locked
        if ($user['is_locked'] && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
            return ['success' => false, 'message' => 'Account is temporarily locked. Please try again later.'];
        }
        
        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'Account is not active. Contact administrator.'];
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            $this->incrementLoginAttempts($user['id']);
            $this->logFailedAttempt($username, $ip_address);
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        // Reset login attempts on successful login
        $this->resetLoginAttempts($user['id']);
        
        // FIX: Store CSRF token before regenerating session
        $csrf_token = $_SESSION['csrf_token'] ?? null;
        
        // Regenerate session ID but keep session data
        session_regenerate_id(true);
        
        // Restore CSRF token if it existed
        if ($csrf_token) {
            $_SESSION['csrf_token'] = $csrf_token;
        } else {
            // Generate a new CSRF token if none existed
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['login_time'] = time();
        
        // Update last login
        $this->updateLastLogin($user['id']);
        
        // Log audit
        $this->logAudit($user['id'], 'login', 'auth', null, null, null, $ip_address);
        
        return ['success' => true, 'user' => $user];
    }
    
    public function logout() {
        $user_id = $this->getUserId();
        if ($user_id) {
            $this->logAudit($user_id, 'logout', 'auth', null, null, null, $_SERVER['REMOTE_ADDR']);
        }
        $_SESSION = array();
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        if (!$this->user) return false;
        
        // Check session timeout
        if (isset($_SESSION['login_time'])) {
            $elapsed = time() - $_SESSION['login_time'];
            if ($elapsed > SESSION_TIMEOUT) {
                $this->logout();
                return false;
            }
            // Refresh session time
            $_SESSION['login_time'] = time();
        }
        return true;
    }
    
    public function hasPermission($permission) {
        if ($this->isSuperAdmin()) {
            return true;
        }
        return in_array($permission, $this->permissions);
    }
    
    public function hasAnyPermission($permissions) {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }
    
    public function hasAllPermissions($permissions) {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }
    
    public function getCurrentUser() {
        return $this->user;
    }

    /**
     * Alias for getCurrentUser() — legacy code calls $auth->user()['id'].
     * Returns current user array or null.
     */
    public function user() {
        return $this->user;
    }
    
    public function getUserId() {
        return $this->user ? $this->user['id'] : null;
    }
    
    public function getUserRoles($user_id = null) {
        $user_id = $user_id ?: $this->getUserId();
        $sql = "SELECT r.id, r.role_name, r.role_description 
                FROM user_roles ur
                INNER JOIN roles r ON ur.role_id = r.id
                WHERE ur.user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $roles = [];
        while ($row = $result->fetch_assoc()) {
            $roles[] = $row;
        }
        return $roles;
    }
    
    private function incrementLoginAttempts($user_id) {
        $sql = "UPDATE users 
                SET login_attempts = login_attempts + 1,
                    last_login_attempt = NOW()
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        // Lock account if attempts exceed limit
        $this->checkLockout($user_id);
    }
    
    private function checkLockout($user_id) {
        $sql = "SELECT login_attempts FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user['login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
            $sql = "UPDATE users 
                    SET is_locked = 1,
                        locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ii", LOGIN_LOCKOUT_MINUTES, $user_id);
            $stmt->execute();
        }
    }
    
    private function resetLoginAttempts($user_id) {
        $sql = "UPDATE users 
                SET login_attempts = 0, 
                    is_locked = 0, 
                    locked_until = NULL 
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }
    
    private function updateLastLogin($user_id) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }
    
    private function logFailedAttempt($username, $ip_address) {
        $this->logAudit(null, 'failed_login', 'auth', null, null, "Username: $username", $ip_address);
    }
    
    private function logAudit($user_id, $action, $module, $record_id, $old_values, $new_values, $ip_address) {
        $sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, new_values, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $stmt->bind_param("ississss", $user_id, $action, $module, $record_id, $old_values, $new_values, $ip_address, $user_agent);
        $stmt->execute();
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
    }
    
    public function requirePermission($permission) {
        $this->requireLogin();
        if (!$this->hasPermission($permission)) {
            header('HTTP/1.0 403 Forbidden');
            include BASE_PATH . '/errors/403.php';
            exit;
        }
    }
}