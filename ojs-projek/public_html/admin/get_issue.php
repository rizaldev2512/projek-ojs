<?php
// =============================================
// FILE: admin/get_issue.php
// Ambil data issue untuk AJAX
// =============================================

require_once '../config.php';
requireRole('admin');

$issueId = (int)($_GET['id'] ?? 0);
$issue = findOne('issues', 'issue_id = ?', [$issueId]);

if ($issue) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'issue' => $issue]);
} else {
    echo json_encode(['success' => false, 'message' => 'Issue tidak ditemukan']);
}
?>