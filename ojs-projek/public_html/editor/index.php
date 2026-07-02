<?php
// =============================================
// FILE: editor/index.php
// Dashboard Editor
// =============================================

require_once '../config.php';
requireRole('editor');

$journal = getActiveJournal();
$journalId = $journal ? $journal['journal_id'] : 0;

// Statistik
$stats = [
    'total' => Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ?",
        [$journalId]
    )['total'] ?? 0,
    
    'pending' => Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ? AND status IN ('submitted', 'review')",
        [$journalId]
    )['total'] ?? 0,
    
    'review' => Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ? AND status = 'review'",
        [$journalId]
    )['total'] ?? 0,
    
    'accepted' => Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ? AND status = 'accepted'",
        [$journalId]
    )['total'] ?? 0,
    
    'rejected' => Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ? AND status = 'rejected'",
        [$journalId]
    )['total'] ?? 0,
    
    'published' => Database::getInstance()->fetchOne(
        "SELECT COUNT(*) as total FROM submissions WHERE journal_id = ? AND status = 'published'",
        [$journalId]
    )['total'] ?? 0,
];

// Ambil submissions terbaru
$recentSubmissions = findAll('submissions', 'journal_id = ? ORDER BY created_at DESC LIMIT 10', [$journalId]);

// Ambil pending reviews
$pendingReviews = Database::getInstance()->fetchAll("
    SELECT r.*, s.title, u.first_name, u.last_name
    FROM reviews r
    JOIN submissions s ON r.sub_id = s.sub_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.journal_id = ? AND r.status = 'pending'
    ORDER BY r.created_at ASC
    LIMIT 10
", [$journalId]);

$pageTitle = 'Dashboard Editor';
include '../templates/header.php';
?>

<div class="row">
    <!-- Statistik -->
    <div class="col-md-6 col-xl-2 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h2 class="mb-0"><?= $stats['total'] ?></h2>
                <p class="mb-0">Total Submission</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-2 mb-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <h2 class="mb-0"><?= $stats['pending'] ?></h2>
                <p class="mb-0">Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-2 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h2 class="mb-0"><?= $stats['review'] ?></h2>
                <p class="mb-0">In Review</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-2 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h2 class="mb-0"><?= $stats['accepted'] ?></h2>
                <p class="mb-0">Accepted</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-2 mb-3">
        <div class="card bg-danger text-white">
            <div class="card-body text-center">
                <h2 class="mb-0"><?= $stats['rejected'] ?></h2>
                <p class="mb-0">Rejected</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-2 mb-3">
        <div class="card bg-dark text-white">
            <div class="card-body text-center">
                <h2 class="mb-0"><?= $stats['published'] ?></h2>
                <p class="mb-0">Published</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Submissions -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-list"></i> Submission Terbaru
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentSubmissions): ?>
                            <?php foreach ($recentSubmissions as $sub): ?>
                                <tr>
                                    <td><?= htmlspecialchars(truncateText($sub['title'], 30)) ?></td>
                                    <td><?= getStatusBadge($sub['status']) ?></td>
                                    <td>
                                        <a href="<?= baseUrl('editor/review.php?id=' . $sub['sub_id']) ?>" 
                                           class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada submission</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <a href="<?= baseUrl('editor/submissions.php') ?>" class="btn btn-sm btn-primary">
                    Lihat Semua
                </a>
            </div>
        </div>
    </div>
    
    <!-- Pending Reviews -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <i class="fas fa-clock"></i> Review Pending
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Artikel</th>
                            <th>Reviewer</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pendingReviews): ?>
                            <?php foreach ($pendingReviews as $review): ?>
                                <tr>
                                    <td><?= htmlspecialchars(truncateText($review['title'], 25)) ?></td>
                                    <td><?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?></td>
                                    <td>
                                        <a href="<?= baseUrl('editor/review.php?id=' . $review['sub_id']) ?>" 
                                           class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center text-muted">Tidak ada review pending</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <i class="fas fa-bolt"></i> Aksi Cepat
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3 mb-2">
                        <a href="<?= baseUrl('editor/submissions.php?status=submitted') ?>" class="btn btn-outline-primary btn-block">
                            <i class="fas fa-inbox"></i> New Submissions
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="<?= baseUrl('editor/submissions.php?status=review') ?>" class="btn btn-outline-warning btn-block">
                            <i class="fas fa-search"></i> In Review
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="<?= baseUrl('editor/submissions.php?status=accepted') ?>" class="btn btn-outline-success btn-block">
                            <i class="fas fa-check"></i> Accepted
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="<?= baseUrl('admin/issues.php') ?>" class="btn btn-outline-info btn-block">
                            <i class="fas fa-calendar"></i> Manage Issues
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>