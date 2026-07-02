<?php
// =============================================
// FILE: classes/Article.php
// Model untuk Artikel
// =============================================

require_once __DIR__ . '/../config.php';

class Article {
    private $db;
    private $table = 'articles';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // Get all published articles
    public function getPublished($limit = 10, $offset = 0) {
        $sql = "SELECT a.*, u.first_name, u.last_name, u.email, 
                j.title as journal_title, j.path as journal_path
                FROM {$this->table} a
                LEFT JOIN submissions s ON a.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                LEFT JOIN journals j ON s.journal_id = j.journal_id
                WHERE a.status = 'published'
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?";
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }
    
    // Get article by ID
    public function getById($id) {
        $sql = "SELECT a.*, u.first_name, u.last_name, u.email, u.affiliation,
                j.title as journal_title, j.path as journal_path,
                i.volume, i.number, i.year
                FROM {$this->table} a
                LEFT JOIN submissions s ON a.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                LEFT JOIN journals j ON s.journal_id = j.journal_id
                LEFT JOIN issues i ON a.issue_id = i.issue_id
                WHERE a.article_id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    // Get articles by issue
    public function getByIssue($issueId) {
        $sql = "SELECT a.*, u.first_name, u.last_name
                FROM {$this->table} a
                LEFT JOIN submissions s ON a.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                WHERE a.issue_id = ? AND a.status = 'published'
                ORDER BY a.created_at ASC";
        return $this->db->fetchAll($sql, [$issueId]);
    }
    
    // Get articles by author
    public function getByAuthor($userId) {
        $sql = "SELECT a.*, s.title, s.status as submission_status,
                i.volume, i.number, i.year
                FROM {$this->table} a
                LEFT JOIN submissions s ON a.sub_id = s.sub_id
                LEFT JOIN issues i ON a.issue_id = i.issue_id
                WHERE s.user_id = ?
                ORDER BY a.created_at DESC";
        return $this->db->fetchAll($sql, [$userId]);
    }
    
    // Create article from submission
    public function createFromSubmission($subId, $issueId = null) {
        $submission = findOne('submissions', 'sub_id = ?', [$subId]);
        if (!$submission) {
            return ['success' => false, 'message' => 'Submission tidak ditemukan'];
        }
        
        $data = [
            'sub_id' => $subId,
            'issue_id' => $issueId,
            'title' => $submission['title'],
            'abstract' => $submission['abstract'],
            'keywords' => $submission['keywords'],
            'file_path' => $submission['file_path'],
            'status' => 'published'
        ];
        
        $articleId = create($this->table, $data);
        if ($articleId) {
            // Update submission status
            update('submissions', ['status' => 'published'], 'sub_id = ?', [$subId]);
            return ['success' => true, 'article_id' => $articleId];
        }
        
        return ['success' => false, 'message' => 'Gagal membuat artikel'];
    }
    
    // Update article
    public function update($id, $data) {
        return update($this->table, $data, 'article_id = ?', [$id]);
    }
    
    // Delete article
    public function delete($id) {
        return delete($this->table, 'article_id = ?', [$id]);
    }
    
    // Increment view count
    public function incrementView($id) {
        $sql = "UPDATE {$this->table} SET views = views + 1 WHERE article_id = ?";
        return $this->db->query($sql, [$id]);
    }
    
    // Increment download count
    public function incrementDownload($id) {
        $sql = "UPDATE {$this->table} SET downloads = downloads + 1 WHERE article_id = ?";
        return $this->db->query($sql, [$id]);
    }
    
    // Get total count
    public function getCount($status = 'published') {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE status = ?";
        $result = $this->db->fetchOne($sql, [$status]);
        return $result ? $result['total'] : 0;
    }
    
    // Search articles
    public function search($keyword, $limit = 10, $offset = 0) {
        $keyword = '%' . $keyword . '%';
        $sql = "SELECT a.*, u.first_name, u.last_name,
                j.title as journal_title
                FROM {$this->table} a
                LEFT JOIN submissions s ON a.sub_id = s.sub_id
                LEFT JOIN users u ON s.user_id = u.user_id
                LEFT JOIN journals j ON s.journal_id = j.journal_id
                WHERE a.status = 'published' 
                AND (a.title LIKE ? OR a.abstract LIKE ? OR a.keywords LIKE ?)
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?";
        return $this->db->fetchAll($sql, [$keyword, $keyword, $keyword, $limit, $offset]);
    }
}
?>