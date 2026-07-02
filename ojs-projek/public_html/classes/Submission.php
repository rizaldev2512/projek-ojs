<?php
// =============================================
// FILE: classes/Submission.php
// Model untuk Submission
// =============================================

require_once __DIR__ . '/../config.php';

class Submission {
    private $db;
    private $table = 'submissions';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Get all submissions with filters
    public function getAll($filters = [], $limit = null, $offset = 0) {
        $sql = "SELECT s.*, u.first_name, u.last_name, u.email,
                j.title as journal_title, j.path as journal_path
                FROM {$this->table} s
                LEFT JOIN users u ON s.user_id = u.user_id
                LEFT JOIN journals j ON s.journal_id = j.journal_id
                WHERE 1=1";
        $params = [];
        
        // Apply filters
        if (isset($filters['journal_id'])) {
            $sql .= " AND s.journal_id = ?";
            $params[] = $filters['journal_id'];
        }
        
        if (isset($filters['user_id'])) {
            $sql .= " AND s.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (isset($filters['status'])) {
            if (is_array($filters['status'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
                $sql .= " AND s.status IN ($placeholders)";
                $params = array_merge($params, $filters['status']);
            } else {
                $sql .= " AND s.status = ?";
                $params[] = $filters['status'];
            }
        }
        
        if (isset($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $sql .= " AND (s.title LIKE ? OR s.abstract LIKE ? OR s.keywords LIKE ?)";
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }
        
        if (isset($filters['date_from'])) {
            $sql .= " AND DATE(s.created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to'])) {
            $sql .= " AND DATE(s.created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    // Get submission by ID
    public function getById($id) {
        $sql = "SELECT s.*, u.first_name, u.last_name, u.email, u.affiliation,
                j.title as journal_title, j.path as journal_path, j.issn
                FROM {$this->table} s
                LEFT JOIN users u ON s.user_id = u.user_id
                LEFT JOIN journals j ON s.journal_id = j.journal_id
                WHERE s.sub_id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    // Get submission with reviews
    public function getWithReviews($id) {
        $submission = $this->getById($id);
        if ($submission) {
            $reviewModel = new Review();
            $submission['reviews'] = $reviewModel->getBySubmission($id);
        }
        return $submission;
    }
    
    // Get submission with article
    public function getWithArticle($id) {
        $submission = $this->getById($id);
        if ($submission) {
            $submission['article'] = findOne('articles', 'sub_id = ?', [$id]);
        }
        return $submission;
    }
    
    // Create submission
    public function create($data) {
        // Validate
        if (empty($data['journal_id']) || empty($data['user_id']) || empty($data['title'])) {
            return ['success' => false, 'message' => 'Journal ID, User ID, dan Title wajib diisi'];
        }
        
        // Set default status jika tidak ada
        if (!isset($data['status'])) {
            $data['status'] = 'draft';
        }
        
        $subId = create($this->table, $data);
        if ($subId) {
            logActivity($data['user_id'], 'create_submission', "Created submission: {$data['title']}");
            return ['success' => true, 'sub_id' => $subId];
        }
        
        return ['success' => false, 'message' => 'Gagal membuat submission'];
    }
    
    // Update submission
    public function update($id, $data) {
        return update($this->table, $data, 'sub_id = ?', [$id]);
    }
    
    // Update status
    public function updateStatus($id, $status) {
        return update($this->table, ['status' => $status], 'sub_id = ?', [$id]);
    }
    
    // Delete submission
    public function delete($id) {
        // Check if article exists
        $article = findOne('articles', 'sub_id = ?', [$id]);
        if ($article) {
            return ['success' => false, 'message' => 'Tidak bisa menghapus submission yang sudah memiliki artikel'];
        }
        
        // Delete reviews first
        delete('reviews', 'sub_id = ?', [$id]);
        
        $deleted = delete($this->table, 'sub_id = ?', [$id]);
        return ['success' => $deleted > 0];
    }
    
    // Submit for review
    public function submit($id) {
        $submission = $this->getById($id);
        if (!$submission) {
            return ['success' => false, 'message' => 'Submission tidak ditemukan'];
        }
        
        if ($submission['status'] !== 'draft') {
            return ['success' => false, 'message' => 'Submission sudah disubmit'];
        }
        
        $updated = $this->updateStatus($id, 'submitted');
        if ($updated) {
            logActivity($_SESSION['user_id'] ?? 0, 'submit_article', "Submitted article: {$submission['title']}");
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Gagal submit artikel'];
    }
    
    // Accept submission
    public function accept($id) {
        $updated = $this->updateStatus($id, 'accepted');
        if ($updated) {
            logActivity($_SESSION['user_id'] ?? 0, 'accept_submission', "Accepted submission: $id");
            return ['success' => true];
        }
        return ['success' => false];
    }
    
    // Reject submission
    public function reject($id) {
        $updated = $this->updateStatus($id, 'rejected');
        if ($updated) {
            logActivity($_SESSION['user_id'] ?? 0, 'reject_submission', "Rejected submission: $id");
            return ['success' => true];
        }
        return ['success' => false];
    }
    
    // Get status counts
    public function getStatusCounts($journalId = null) {
        $sql = "SELECT status, COUNT(*) as count 
                FROM {$this->table}";
        $params = [];
        
        if ($journalId) {
            $sql .= " WHERE journal_id = ?";
            $params[] = $journalId;
        }
        
        $sql .= " GROUP BY status";
        return $this->db->fetchAll($sql, $params);
    }
    
    // Get total count
    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        $params = [];
        
        if (isset($filters['journal_id'])) {
            $sql .= " AND journal_id = ?";
            $params[] = $filters['journal_id'];
        }
        
        if (isset($filters['user_id'])) {
            $sql .= " AND user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (isset($filters['status'])) {
            if (is_array($filters['status'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
                $sql .= " AND status IN ($placeholders)";
                $params = array_merge($params, $filters['status']);
            } else {
                $sql .= " AND status = ?";
                $params[] = $filters['status'];
            }
        }
        
        $result = $this->db->fetchOne($sql, $params);
        return $result ? $result['total'] : 0;
    }
    
    // Get submission by author
    public function getByAuthor($userId, $limit = null, $offset = 0) {
        return $this->getAll(['user_id' => $userId], $limit, $offset);
    }
    
    // Get submissions by status for editor
    public function getForEditor($journalId, $status = null, $limit = null, $offset = 0) {
        $filters = ['journal_id' => $journalId];
        if ($status) {
            $filters['status'] = $status;
        }
        return $this->getAll($filters, $limit, $offset);
    }
    
    // Get recent submissions
    public function getRecent($journalId = null, $limit = 10) {
        $filters = [];
        if ($journalId) {
            $filters['journal_id'] = $journalId;
        }
        return $this->getAll($filters, $limit);
    }
}
?>