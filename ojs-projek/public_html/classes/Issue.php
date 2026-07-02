<?php
// =============================================
// FILE: classes/Issue.php
// Model untuk Issue
// =============================================

require_once __DIR__ . '/../config.php';

class Issue {
    private $db;
    private $table = 'issues';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Get all issues
    public function getAll($journalId, $limit = null, $offset = 0) {
        $sql = "SELECT i.*, 
                (SELECT COUNT(*) FROM articles a 
                 WHERE a.issue_id = i.issue_id AND a.status = 'published') as article_count
                FROM {$this->table} i
                WHERE i.journal_id = ?
                ORDER BY i.year DESC, i.volume DESC, i.number DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            return $this->db->fetchAll($sql, [$journalId, $limit, $offset]);
        }
        
        return $this->db->fetchAll($sql, [$journalId]);
    }
    
    // Get published issues
    public function getPublished($journalId, $limit = null) {
        $sql = "SELECT i.*, 
                (SELECT COUNT(*) FROM articles a 
                 WHERE a.issue_id = i.issue_id AND a.status = 'published') as article_count
                FROM {$this->table} i
                WHERE i.journal_id = ? AND i.status = 'published'
                ORDER BY i.year DESC, i.volume DESC, i.number DESC";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            return $this->db->fetchAll($sql, [$journalId, $limit]);
        }
        
        return $this->db->fetchAll($sql, [$journalId]);
    }
    
    // Get latest issue
    public function getLatest($journalId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE journal_id = ? AND status = 'published'
                ORDER BY year DESC, volume DESC, number DESC
                LIMIT 1";
        return $this->db->fetchOne($sql, [$journalId]);
    }
    
    // Get issue by ID
    public function getById($id) {
        $sql = "SELECT i.*, j.title as journal_title, j.path as journal_path
                FROM {$this->table} i
                LEFT JOIN journals j ON i.journal_id = j.journal_id
                WHERE i.issue_id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    // Create issue
    public function create($data) {
        // Validate
        if (empty($data['journal_id']) || empty($data['volume']) || empty($data['number'])) {
            return ['success' => false, 'message' => 'Journal ID, Volume, dan Number wajib diisi'];
        }
        
        // Check duplicate
        $existing = $this->db->fetchOne(
            "SELECT * FROM {$this->table} 
             WHERE journal_id = ? AND volume = ? AND number = ?",
            [$data['journal_id'], $data['volume'], $data['number']]
        );
        
        if ($existing) {
            return ['success' => false, 'message' => 'Volume dan nomor sudah ada'];
        }
        
        $issueId = create($this->table, $data);
        if ($issueId) {
            return ['success' => true, 'issue_id' => $issueId];
        }
        
        return ['success' => false, 'message' => 'Gagal membuat issue'];
    }
    
    // Update issue
    public function update($id, $data) {
        return update($this->table, $data, 'issue_id = ?', [$id]);
    }
    
    // Delete issue
    public function delete($id) {
        // Check if has articles
        $articles = findAll('articles', 'issue_id = ?', [$id]);
        if ($articles) {
            return ['success' => false, 'message' => 'Tidak bisa menghapus issue yang memiliki artikel'];
        }
        
        $deleted = delete($this->table, 'issue_id = ?', [$id]);
        return ['success' => $deleted > 0, 'message' => $deleted > 0 ? 'Issue berhasil dihapus' : 'Gagal menghapus issue'];
    }
    
    // Publish issue
    public function publish($id) {
        $updated = update($this->table, ['status' => 'published'], 'issue_id = ?', [$id]);
        return ['success' => $updated > 0];
    }
    
    // Unpublish issue
    public function unpublish($id) {
        $updated = update($this->table, ['status' => 'unpublished'], 'issue_id = ?', [$id]);
        return ['success' => $updated > 0];
    }
    
    // Get total count
    public function getCount($journalId, $status = null) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE journal_id = ?";
        $params = [$journalId];
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $result = $this->db->fetchOne($sql, $params);
        return $result ? $result['total'] : 0;
    }
    
    // Get articles in issue
    public function getArticles($issueId) {
        $sql = "SELECT a.*, u.first_name, u.last_name
                FROM articles a
                LEFT JOIN submissions s ON a.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                WHERE a.issue_id = ? AND a.status = 'published'
                ORDER BY a.created_at ASC";
        return $this->db->fetchAll($sql, [$issueId]);
    }
}
?>