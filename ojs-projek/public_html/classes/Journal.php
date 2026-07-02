<?php
// =============================================
// FILE: classes/Journal.php
// Model untuk Journal
// =============================================

require_once __DIR__ . '/../config.php';

class Journal {
    private $db;
    private $table = 'journals';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Get all journals
    public function getAll($status = null) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        
        if ($status) {
            $sql .= " WHERE status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY created_at DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    // Get active journal
    public function getActive() {
        $sql = "SELECT * FROM {$this->table} WHERE status = 'active' LIMIT 1";
        return $this->db->fetchOne($sql);
    }
    
    // Get journal by ID
    public function getById($id) {
        return findOne($this->table, 'journal_id = ?', [$id]);
    }
    
    // Get journal by path
    public function getByPath($path) {
        return findOne($this->table, 'path = ?', [$path]);
    }
    
    // Create journal
    public function create($data) {
        // Validate
        if (empty($data['path']) || empty($data['title'])) {
            return ['success' => false, 'message' => 'Path dan Title wajib diisi'];
        }
        
        // Check duplicate path
        $existing = findOne($this->table, 'path = ?', [$data['path']]);
        if ($existing) {
            return ['success' => false, 'message' => 'Path jurnal sudah digunakan'];
        }
        
        $journalId = create($this->table, $data);
        if ($journalId) {
            return ['success' => true, 'journal_id' => $journalId];
        }
        
        return ['success' => false, 'message' => 'Gagal membuat jurnal'];
    }
    
    // Update journal
    public function update($id, $data) {
        return update($this->table, $data, 'journal_id = ?', [$id]);
    }
    
    // Delete journal
    public function delete($id) {
        // Check if has submissions
        $submissions = findAll('submissions', 'journal_id = ?', [$id]);
        if ($submissions) {
            return ['success' => false, 'message' => 'Tidak bisa menghapus jurnal yang memiliki submission'];
        }
        
        $deleted = delete($this->table, 'journal_id = ?', [$id]);
        return ['success' => $deleted > 0];
    }
    
    // Get stats
    public function getStats($id) {
        $stats = [
            'articles' => 0,
            'issues' => 0,
            'submissions' => 0,
            'users' => 0
        ];
        
        // Articles
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM articles a
             LEFT JOIN submissions s ON a.sub_id = s.sub_id
             WHERE s.journal_id = ? AND a.status = 'published'",
            [$id]
        );
        $stats['articles'] = $result ? $result['total'] : 0;
        
        // Issues
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM issues WHERE journal_id = ? AND status = 'published'",
            [$id]
        );
        $stats['issues'] = $result ? $result['total'] : 0;
        
        // Submissions
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ?",
            [$id]
        );
        $stats['submissions'] = $result ? $result['total'] : 0;
        
        // Users
        $result = $this->db->fetchOne(
            "SELECT COUNT(DISTINCT user_id) as total FROM submissions WHERE journal_id = ?",
            [$id]
        );
        $stats['users'] = $result ? $result['total'] : 0;
        
        return $stats;
    }
    
    // Get submissions by status
    public function getSubmissionsByStatus($id) {
        $sql = "SELECT status, COUNT(*) as count 
                FROM submissions 
                WHERE journal_id = ? 
                GROUP BY status";
        return $this->db->fetchAll($sql, [$id]);
    }
    
    // Get recent submissions
    public function getRecentSubmissions($id, $limit = 10) {
        $sql = "SELECT s.*, u.first_name, u.last_name, u.email
                FROM submissions s
                LEFT JOIN users u ON s.user_id = u.user_id
                WHERE s.journal_id = ?
                ORDER BY s.created_at DESC
                LIMIT ?";
        return $this->db->fetchAll($sql, [$id, $limit]);
    }
}
?>