<?php
// =============================================
// FILE: classes/User.php
// Model untuk User
// =============================================

require_once __DIR__ . '/../config.php';

class User {
    private $db;
    private $table = 'users';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Get all users with filters
    public function getAll($filters = [], $limit = null, $offset = 0) {
        $sql = "SELECT user_id, username, email, role, first_name, last_name, 
                       affiliation, is_active, created_at, updated_at
                FROM {$this->table}
                WHERE 1=1";
        $params = [];
        
        if (isset($filters['role'])) {
            $sql .= " AND role = ?";
            $params[] = $filters['role'];
        }
        
        if (isset($filters['is_active'])) {
            $sql .= " AND is_active = ?";
            $params[] = $filters['is_active'];
        }
        
        if (isset($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $sql .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    // Get user by ID
    public function getById($id) {
        $sql = "SELECT user_id, username, email, role, first_name, last_name, 
                       affiliation, bio, avatar, is_active, created_at, updated_at
                FROM {$this->table}
                WHERE user_id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    // Get user by username or email
    public function getByUsername($username) {
        $sql = "SELECT * FROM {$this->table} WHERE username = ? OR email = ?";
        return $this->db->fetchOne($sql, [$username, $username]);
    }
    
    // Get user with full details (including password)
    public function getWithPassword($username) {
        return findOne($this->table, 'username = ? OR email = ?', [$username, $username]);
    }
    
    // Create user
    public function create($data) {
        // Validate
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'Username, Email, dan Password wajib diisi'];
        }
        
        // Check duplicate
        $existing = findOne($this->table, 'username = ? OR email = ?', [$data['username'], $data['email']]);
        if ($existing) {
            return ['success' => false, 'message' => 'Username atau email sudah digunakan'];
        }
        
        // Hash password
        $data['password'] = hashPassword($data['password']);
        
        // Set default role
        if (!isset($data['role'])) {
            $data['role'] = 'reader';
        }
        
        // Set default status
        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }
        
        $userId = create($this->table, $data);
        if ($userId) {
            logActivity($_SESSION['user_id'] ?? 0, 'register', "New user registered: {$data['username']}");
            return ['success' => true, 'user_id' => $userId];
        }
        
        return ['success' => false, 'message' => 'Gagal membuat user'];
    }
    
    // Update user
    public function update($id, $data) {
        // If password is set, hash it
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = hashPassword($data['password']);
        } else {
            unset($data['password']);
        }
        
        return update($this->table, $data, 'user_id = ?', [$id]);
    }
    
    // Delete user
    public function delete($id) {
        // Check if user has submissions
        $submissions = findAll('submissions', 'user_id = ?', [$id]);
        if ($submissions) {
            return ['success' => false, 'message' => 'Tidak bisa menghapus user yang memiliki submission'];
        }
        
        $deleted = delete($this->table, 'user_id = ?', [$id]);
        return ['success' => $deleted > 0];
    }
    
    // Change password
    public function changePassword($id, $oldPassword, $newPassword) {
        $user = findOne($this->table, 'user_id = ?', [$id]);
        if (!$user) {
            return ['success' => false, 'message' => 'User tidak ditemukan'];
        }
        
        if (!verifyPassword($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Password lama salah'];
        }
        
        $updated = update($this->table, ['password' => hashPassword($newPassword)], 'user_id = ?', [$id]);
        if ($updated) {
            logActivity($id, 'change_password', 'User changed password');
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Gagal mengganti password'];
    }
    
    // Get user roles list
    public function getRoles() {
        return [
            'admin' => 'Administrator',
            'editor' => 'Editor',
            'reviewer' => 'Reviewer',
            'author' => 'Author',
            'reader' => 'Reader'
        ];
    }
    
    // Get users by role
    public function getByRole($role) {
        return $this->getAll(['role' => $role]);
    }
    
    // Get active users
    public function getActive() {
        return $this->getAll(['is_active' => 1]);
    }
    
    // Get user statistics
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin,
                    SUM(CASE WHEN role = 'editor' THEN 1 ELSE 0 END) as editor,
                    SUM(CASE WHEN role = 'reviewer' THEN 1 ELSE 0 END) as reviewer,
                    SUM(CASE WHEN role = 'author' THEN 1 ELSE 0 END) as author,
                    SUM(CASE WHEN role = 'reader' THEN 1 ELSE 0 END) as reader,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
                FROM {$this->table}";
        return $this->db->fetchOne($sql);
    }
    
    // Get user activity log
    public function getActivity($userId, $limit = 20) {
        $sql = "SELECT * FROM logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
}
?>