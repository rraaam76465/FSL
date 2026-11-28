<?php

/**
 * Authentication and Authorization System
 * Handles user login, sessions, and role-based permissions
 */
class Auth 
{
    private $db;
    private $session_timeout = 7200; // 2 hours
    
    // Role hierarchy (higher number = more permissions)
    private $role_hierarchy = [
        'cashier'          => 1,
        'technician'       => 1,
        'encoder'          => 2,
        'reader'           => 2,
        'meter_reader'     => 2,
        'accounting'       => 3,
        'billing'          => 3,
        'customer_service' => 3,
        'office_manager'   => 4,
        'manager'          => 4,
        'admin'            => 5,
        'system_admin'     => 5
    ];

    // Permission mapping
    private $permissions = [
        'cashier' => [
            'payments.view',
            'payments.create',
            'payments.print_receipt',
            'customers.view',
            'customers.search'
        ],
        'reader' => [
            'readings.create',
            'readings.update',
            'billing.prepare',
            'customers.view',
            'customers.search',
            'customers.update_status'
        ],
        'meter_reader' => [
            'readings.create',
            'readings.update',
            'billing.prepare',
            'customers.view',
            'customers.search',
            'customers.update_status'
        ],
        'accounting' => [
            'customers.view',
            'customers.search',
            'bills.view',
            'payments.view',
            'reports.*',
            'inquiries.*'
        ],
        'customer_service' => [
            'customers.view',
            'customers.create',
            'customers.update',
            'customers.search',
            'payments.view',
            'payments.create',
            'bills.view',
            'reports.basic'
        ],
        'billing' => [
            'customers.view',
            'customers.search',
            'bills.*',
            'billing.prepare',
            'billing.manage',
            'payments.view',
            'payments.print_receipt',
            'reports.*',
            'inquiries.*',
            'disconnections.manage',
        ],
        'encoder' => [
            'customers.view',
            'customers.search',
            'readings.create',
            'readings.update',
            'billing.prepare',
        ],
        'technician' => [
            'customers.view',
            'customers.search',
            'inquiries.*',
        ],
        'office_manager' => [
            'customers.*',
            'bills.*',
            'payments.*',
            'reports.*',
            'billing.manage',
            'disconnections.manage'
        ],
        'manager' => [
            '*' // Full operational access — same as admin for permissions
        ],
        'admin' => [
            '*' // All permissions
        ],
        'system_admin' => [
            '*' // All permissions
        ]
    ];
    
    public function __construct($database) 
    {
        $this->db = $database;
        $this->startSession();
    }
    
    /**
     * Start secure session
     */
    private function startSession() 
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Only configure session settings if headers haven't been sent
            if (!headers_sent()) {
                // Configure secure session
                ini_set('session.cookie_httponly', 1);
                ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
                ini_set('session.use_strict_mode', 1);
            }
            
            // Start session if headers haven't been sent
            if (!headers_sent()) {
                session_start();
            }
            
            // Regenerate session ID periodically
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } elseif (time() - $_SESSION['created'] > 1800) {
                if (!headers_sent()) {
                    session_regenerate_id(true);
                }
                $_SESSION['created'] = time();
            }
        }
    }
    
    /**
     * Authenticate user with username and password
     * 
     * @param string $username Username
     * @param string $password Password
     * @return bool True if authentication successful
     */
    public function login($username, $password) 
    {
        try {
            // Get user from database
            $user = $this->db->selectOne(
                "SELECT id, username, password, full_name, role, is_active 
                 FROM users 
                 WHERE username = ? AND is_active = 1",
                [$username]
            );
            
            if (!$user) {
                error_log("Login attempt for non-existent user: {$username}");
                return false;
            }
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                error_log("Invalid password for user: {$username}");
                return false;
            }
            
            // Set session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            $_SESSION['last_activity'] = time();
            
            // Update last login - use direct PDO to avoid Database class issues
            try {
                $stmt = $this->db->getConnection()->prepare("UPDATE users SET last_login = ? WHERE id = ?");
                $stmt->execute([date('Y-m-d H:i:s'), $user['id']]);
            } catch (Exception $updateError) {
                // Don't fail login if last_login update fails
                error_log("Last login update failed: " . $updateError->getMessage());
            }
            
            error_log("Successful login for user: {$username} (Role: {$user['role']})");
            return true;
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Logout user
     */
    public function logout() 
    {
        $username = $_SESSION['username'] ?? 'unknown';
        
        // Clear session data
        session_unset();
        session_destroy();
        
        // Start new session
        $this->startSession();
        
        error_log("User logged out: {$username}");
    }
    
    /**
     * Check if user is authenticated
     * 
     * @return bool True if authenticated
     */
    public function isAuthenticated() 
    {
        if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity']) > $this->session_timeout) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Require authentication (redirect if not authenticated)
     * 
     * @param string $redirect_url URL to redirect to after login
     */
    public function requireAuth($redirect_url = '/login') 
    {
        if (!$this->isAuthenticated()) {
            header("Location: {$redirect_url}");
            exit;
        }
    }
    
    /**
     * Check if user has permission
     * 
     * @param string $permission Permission to check (e.g., 'customers.create')
     * @return bool True if has permission
     */
    public function hasPermission($permission) 
    {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        $role = $_SESSION['role'];
        
        // Admin has all permissions
        if ($role === 'system_admin' || $role === 'admin') {
            return true;
        }
        
        // Check role permissions
        if (!isset($this->permissions[$role])) {
            return false;
        }
        
        $rolePermissions = $this->permissions[$role];
        
        // Check for wildcard permissions
        foreach ($rolePermissions as $rolePermission) {
            if ($rolePermission === '*') {
                return true;
            }
            
            // Check for module wildcard (e.g., 'customers.*')
            if (strpos($rolePermission, '*') !== false) {
                $module = str_replace('.*', '', $rolePermission);
                if (strpos($permission, $module . '.') === 0) {
                    return true;
                }
            }
            
            // Exact permission match
            if ($rolePermission === $permission) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Require specific permission (throw exception if not authorized)
     * 
     * @param string $permission Permission required
     * @throws Exception If not authorized
     */
    public function requirePermission($permission) 
    {
        if (!$this->hasPermission($permission)) {
            $role = $_SESSION['role'] ?? 'guest';
            error_log("Access denied for role '{$role}' to permission '{$permission}'");
            throw new Exception("Access denied", 403);
        }
    }
    
    /**
     * Check if user has role (exact match)
     * 
     * @param string $role Role to check
     * @return bool True if user has role
     */
    public function hasRole($role) 
    {
        return $this->isAuthenticated() && $_SESSION['role'] === $role;
    }
    
    /**
     * Check if user has role level or higher
     * 
     * @param string $min_role Minimum role required
     * @return bool True if user role is equal or higher
     */
    public function hasMinRole($min_role) 
    {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        $user_role = $_SESSION['role'];
        $user_level = $this->role_hierarchy[$user_role] ?? 0;
        $min_level = $this->role_hierarchy[$min_role] ?? 999;
        
        return $user_level >= $min_level;
    }
    
    /**
     * Get current user information
     * 
     * @return array User information
     */
    public function getUser() 
    {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'role' => $_SESSION['role'],
            'login_time' => $_SESSION['login_time'],
            'last_activity' => $_SESSION['last_activity']
        ];
    }
    
    /**
     * Get user's role display name
     * 
     * @return string Role display name
     */
    public function getRoleDisplayName() 
    {
        if (!$this->isAuthenticated()) {
            return 'Guest';
        }
        
        $role_names = [
            'admin'            => 'System Administrator',
            'system_admin'     => 'System Administrator',
            'manager'          => 'Office Manager',
            'office_manager'   => 'Office Manager',
            'billing'          => 'Billing Staff',
            'encoder'          => 'Encoder',
            'technician'       => 'Field Technician',
            'accounting'       => 'Accounting Staff',
            'customer_service' => 'Customer Service Representative',
            'reader'           => 'Meter Reader/Encoder',
            'meter_reader'     => 'Meter Reader/Encoder',
            'cashier'          => 'Cashier/Teller'
        ];
        
        return $role_names[$_SESSION['role']] ?? $_SESSION['role'];
    }
    
    /**
     * Get all available permissions for current user
     * 
     * @return array List of permissions
     */
    public function getUserPermissions() 
    {
        if (!$this->isAuthenticated()) {
            return [];
        }
        
        $role = $_SESSION['role'];
        return $this->permissions[$role] ?? [];
    }
    
    /**
     * Create password hash
     * 
     * @param string $password Plain text password
     * @return string Hashed password
     */
    public static function hashPassword($password) 
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Generate secure session token
     * 
     * @return string Session token
     */
    public function generateSessionToken() 
    {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }
    
    /**
     * Verify session token (CSRF protection)
     * 
     * @param string $token Token to verify
     * @return bool True if valid
     */
    public function verifySessionToken($token) 
    {
        return isset($_SESSION['csrf_token']) && 
               hash_equals($_SESSION['csrf_token'], $token);
    }
}