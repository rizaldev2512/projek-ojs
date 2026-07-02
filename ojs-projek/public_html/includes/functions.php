<?php
// =============================================
// FILE: includes/functions.php
// Fungsi-fungsi helper
// =============================================

// ===== VALIDASI =====
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9+\-\s]{10,15}$/', $phone);
}

function validatePassword($password) {
    return strlen($password) >= 6;
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function sanitizeArray($array) {
    return array_map('sanitizeInput', $array);
}

// ===== FILE UPLOAD =====
function uploadFile($file, $targetDir, $allowedExts = ['pdf', 'doc', 'docx']) {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error upload file'];
    }
    
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        return ['success' => false, 'message' => 'Ekstensi tidak diizinkan'];
    }
    
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $filename = uniqid() . '.' . $ext;
    $targetPath = $targetDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename, 'path' => $targetPath];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file'];
}

// ===== FORMATTING =====
function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function formatDateTime($date) {
    return date('d M Y H:i', strtotime($date));
}

function truncateText($text, $length = 150, $append = '...') {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . $append;
}

// ===== SECURITY =====
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function encryptText($text, $key) {
    $iv = openssl_random_pseudo_bytes(16);
    $encrypted = openssl_encrypt($text, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $encrypted);
}

function decryptText($data, $key) {
    $data = base64_decode($data);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
}

// ===== URL & REDIRECT =====
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function baseUrl($path = '') {
    return SITE_URL . ltrim($path, '/');
}

function currentUrl() {
    return (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . 
           $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

// ===== NOTIFICATIONS =====
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash() {
    $flash = getFlashMessage();
    if ($flash) {
        $type = $flash['type'];
        $message = $flash['message'];
        $class = $type === 'success' ? 'alert-success' : ($type === 'error' ? 'alert-danger' : 'alert-info');
        echo "<div class='alert {$class} alert-dismissible fade show' role='alert'>
                {$message}
                <button type='button' class='close' data-dismiss='alert' aria-label='Close'>
                    <span aria-hidden='true'>&times;</span>
                </button>
              </div>";
    }
}

// ===== USER FUNCTIONS =====
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return findOne('users', 'user_id = ?', [$_SESSION['user_id']]);
}

function hasRole($roles) {
    if (!isLoggedIn()) return false;
    if (!is_array($roles)) $roles = [$roles];
    return in_array($_SESSION['user_role'], $roles);
}

function isAdmin() { return hasRole('admin'); }
function isEditor() { return hasRole(['admin', 'editor']); }
function isReviewer() { return hasRole(['admin', 'editor', 'reviewer']); }
function isAuthor() { return hasRole(['admin', 'editor', 'author']); }

// ===== JOURNAL FUNCTIONS =====
function getActiveJournal() {
    $journal = findOne('journals', 'status = ?', ['active']);
    return $journal ?: null;
}

function getJournalSettings($key = null) {
    if ($key) {
        $setting = findOne('settings', 'setting_key = ?', [$key]);
        return $setting ? $setting['setting_value'] : null;
    }
    return findAll('settings');
}

// ===== ARTICLE FUNCTIONS =====
function getPublishedArticles($limit = 10, $offset = 0) {
    return findAll('articles', 'status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?', ['published', $limit, $offset]);
}

function getArticleCount() {
    $result = Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM articles WHERE status = 'published'"
    );
    return $result ? $result['total'] : 0;
}

function incrementView($articleId) {
    return Database::getInstance()->query(
        "UPDATE articles SET views = views + 1 WHERE article_id = ?",
        [$articleId]
    );
}

// ===== PAGINATION =====
function paginate($totalItems, $currentPage = 1, $perPage = 10) {
    $totalPages = ceil($totalItems / $perPage);
    $offset = ($currentPage - 1) * $perPage;
    return [
        'total' => $totalItems,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'prev_page' => $currentPage - 1,
        'next_page' => $currentPage + 1
    ];
}

// ===== LOGGING =====
function logActivity($userId, $action, $description) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return create('logs', [
        'user_id' => $userId,
        'action' => $action,
        'description' => $description,
        'ip_address' => $ip
    ]);
}

// ===== STATUS LABELS =====
function getStatusLabel($status) {
    $labels = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'review' => 'In Review',
        'revision' => 'Revision Required',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'published' => 'Published'
    ];
    return $labels[$status] ?? ucfirst($status);
}

function getStatusBadge($status) {
    $colors = [
        'draft' => 'secondary',
        'submitted' => 'info',
        'review' => 'warning',
        'revision' => 'danger',
        'accepted' => 'success',
        'rejected' => 'dark',
        'published' => 'primary'
    ];
    $color = $colors[$status] ?? 'secondary';
    $label = getStatusLabel($status);
    return "<span class='badge badge-{$color}'>{$label}</span>";
}
?>