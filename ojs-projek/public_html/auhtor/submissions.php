<?php
// =============================================
// FILE: author/submissions.php
// Daftar submission author
// =============================================

require_once '../config.php';
requireRole('author');

$userId = $_SESSION['user_id'];
$submissions = findAll('submissions', 'user_id = ? ORDER BY created_at DESC', [$userId]);

$pageTitle = 'Submissions Saya';
include '../templates/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-list"></i> Submissions Saya</h4>
        <a href="<?= baseUrl('author/submit.php') ?>" class="btn btn-light btn-sm">
            <i class="fas fa-plus"></i> Submit Baru
        </a>
    </div>
    <div class="card-body">
        <?php if ($submissions): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Section</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $sub): ?>
                            <tr>
                                <td><?= htmlspecialchars(truncateText($sub['title'], 50)) ?></td>
                                <td><?= htmlspecialchars($sub['section']) ?></td>
                                <td><?= getStatusBadge($sub['status']) ?></td>
                                <td><?= formatDate($sub['created_at']) ?></td>
                                <td>
                                    <a href="<?= baseUrl('author/edit.php?id=' . $sub['sub_id']) ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">Belum ada submission. <a href="<?= baseUrl('author/submit.php') ?>">Submit artikel sekarang</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include '../templates/footer.php';
?>