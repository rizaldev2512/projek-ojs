<?php
// =============================================
// FILE: admin/get_user.php
// Ambil data user untuk AJAX
// =============================================

require_once '../config.php';
requireRole('admin');

$userId = (int)($_GET['id'] ?? 0);
$user = findOne('users', 'user_id = ?', [$userId]);

if ($user) {
    // Hapus password dari response
    unset($user['password']);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'user' => $user]);
} else {
    echo json_encode(['success' => false, 'message' => 'User tidak ditemukan']);
}
?>