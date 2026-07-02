<?php
// =============================================
// FILE: classes/Review.php
// Model untuk Review
// =============================================

require_once __DIR__ . '/../config.php';

class Review {
    private $db;
    private $table = 'reviews';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Get all reviews for a submission
    public function getBySubmission($subId) {
        $sql = "SELECT r.*, u.first_name, u.last_name, u.email, u.affiliation
                FROM {$this->table} r
                LEFT JOIN users u ON r.reviewer_id = u.user_id
                WHERE r.sub_id = ?
                ORDER BY r.created_at DESC";
        return $this->db->fetchAll($sql, [$subId]);
    }
    
    // Get reviews by reviewer
    public function getByReviewer($reviewerId, $status = null) {
        $sql = "SELECT r.*, s.title, s.abstract, u.first_name as author_first, u.last_name as author_last
                FROM {$this->table} r
                LEFT JOIN submissions s ON r.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                WHERE r.reviewer_id = ?";
        $params = [$reviewerId];
        
        if ($status) {
            $sql .= " AND r.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY r.created_at DESC";
        return $this->db->fetchAll($sql, $params);
    }
    
    // Get review by ID
    public function getById($id) {
        $sql = "SELECT r.*, s.title, s.abstract, s.file_path,
                u.first_name as author_first, u.last_name as author_last, u.email as author_email,
                rv.first_name as reviewer_first, rv.last_name as reviewer_last
                FROM {$this->table} r
                LEFT JOIN submissions s ON r.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                LEFT JOIN users rv ON r.reviewer_id = rv.user_id
                WHERE r.review_id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    // Create review assignment
    public function assign($subId, $reviewerId, $dueDate = null) {
        // Check if already assigned
        $existing = $this->db->fetchOne(
            "SELECT * FROM {$this->table} WHERE sub_id = ? AND reviewer_id = ?",
            [$subId, $reviewerId]
        );
        
        if ($existing) {
            return ['success' => false, 'message' => 'Reviewer sudah diassign untuk submission ini'];
        }
        
        // Check reviewer role
        $reviewer = findOne('users', 'user_id = ? AND role IN (?, ?)', [$reviewerId, 'reviewer', 'editor']);
        if (!$reviewer) {
            return ['success' => false, 'message' => 'User bukan reviewer atau editor'];
        }
        
        $data = [
            'sub_id' => $subId,
            'reviewer_id' => $reviewerId,
            'status' => 'pending',
            'due_date' => $dueDate ?: date('Y-m-d', strtotime('+14 days'))
        ];
        
        $reviewId = create($this->table, $data);
        if ($reviewId) {
            // Update submission status
            update('submissions', ['status' => 'review'], 'sub_id = ?', [$subId]);
            
            // Log activity
            logActivity($_SESSION['user_id'] ?? 0, 'assign_reviewer', "Assigned reviewer ID: $reviewerId to submission: $subId");
            
            return ['success' => true, 'review_id' => $reviewId];
        }
        
        return ['success' => false, 'message' => 'Gagal assign reviewer'];
    }
    
    // Submit review
    public function submit($reviewId, $rating, $comment, $recommendation, $filePath = null) {
        $data = [
            'rating' => $rating,
            'comment' => $comment,
            'recommendation' => $recommendation,
            'status' => 'completed'
        ];
        
        if ($filePath) {
            $data['file_path'] = $filePath;
        }
        
        $updated = update($this->table, $data, 'review_id = ?', [$reviewId]);
        
        if ($updated) {
            // Get review data
            $review = $this->getById($reviewId);
            if ($review) {
                // Update submission status based on recommendation
                if ($recommendation === 'accept') {
                    update('submissions', ['status' => 'accepted'], 'sub_id = ?', [$review['sub_id']]);
                } elseif ($recommendation === 'revision') {
                    update('submissions', ['status' => 'revision'], 'sub_id = ?', [$review['sub_id']]);
                } elseif ($recommendation === 'reject') {
                    update('submissions', ['status' => 'rejected'], 'sub_id = ?', [$review['sub_id']]);
                }
                
                logActivity($_SESSION['user_id'] ?? 0, 'submit_review', "Submitted review for submission: {$review['sub_id']}");
            }
            
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Gagal submit review'];
    }
    
    // Update review status
    public function updateStatus($reviewId, $status) {
        return update($this->table, ['status' => $status], 'review_id = ?', [$reviewId]);
    }
    
    // Delete review
    public function delete($reviewId) {
        return delete($this->table, 'review_id = ?', [$reviewId]);
    }
    
    // Get pending reviews count for reviewer
    public function getPendingCount($reviewerId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE reviewer_id = ? AND status = 'pending'";
        $result = $this->db->fetchOne($sql, [$reviewerId]);
        return $result ? $result['total'] : 0;
    }
    
    // Get completed reviews count for reviewer
    public function getCompletedCount($reviewerId) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE reviewer_id = ? AND status = 'completed'";
        $result = $this->db->fetchOne($sql, [$reviewerId]);
        return $result ? $result['total'] : 0;
    }
    
    // Get average rating for reviewer
    public function getAverageRating($reviewerId) {
        $sql = "SELECT AVG(rating) as avg_rating FROM {$this->table} 
                WHERE reviewer_id = ? AND status = 'completed' AND rating IS NOT NULL";
        $result = $this->db->fetchOne($sql, [$reviewerId]);
        return $result ? round($result['avg_rating'], 1) : 0;
    }
    
    // Get reviews by status
    public function getByStatus($status, $limit = null, $offset = 0) {
        $sql = "SELECT r.*, s.title, u.first_name, u.last_name
                FROM {$this->table} r
                LEFT JOIN submissions s ON r.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                WHERE r.status = ?
                ORDER BY r.created_at DESC";
        $params = [$status];
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        return $this->db->fetchAll($sql, $params);
    }
    
    // Get review statistics
    public function getStats($journalId = null) {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    AVG(CASE WHEN status = 'completed' THEN rating ELSE NULL END) as avg_rating
                FROM {$this->table} r
                LEFT JOIN submissions s ON r.sub_id = s.sub_id";
        
        $params = [];
        if ($journalId) {
            $sql .= " WHERE s.journal_id = ?";
            $params[] = $journalId;
        }
        
        return $this->db->fetchOne($sql, $params);
    }
}
?>