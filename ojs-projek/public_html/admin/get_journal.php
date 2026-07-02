<?php
// =============================================
// FILE: admin/get_journal.php
// Ambil data jurnal untuk AJAX
// =============================================

require_once '../config.php';
requireRole('admin');

$journalId = (int)($_GET['id'] ?? 0);
$journal = findOne('journals', 'journal_id = ?', [$journalId]);

if ($journal) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'journal' => $journal]);
} else {
    echo json_encode(['success' => false, 'message' => 'Jurnal tidak ditemukan']);
}
?>