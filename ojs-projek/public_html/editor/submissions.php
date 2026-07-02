<?php
// =============================================
// FILE: editor/submissions.php
// Daftar submission untuk editor
// =============================================

require_once '../config.php';
requireRole('editor');

$journal = getActiveJournal();
$journalId = $journal ? $journal['journal_id'] : 0;

// Filter status
$statusFilter = $_GET['status'] ?? 'all';
$searchKeyword = $_GET['search'] ?? '';

// Build query
$params = [$journalId];
$sql = "SELECT s.*, u.first_name, u.last_name, u.email
        FROM submissions s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.journal_id = ?";

if ($statusFilter !== 'all') {
    $sql .= " AND s.status = ?";
    $params[] = $statusFilter;
}

if ($searchKeyword) {
    $keyword = '%' . $searchKeyword . '%';
    $sql .= " AND (s.title LIKE ? OR s.abstract LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

$sql .= " ORDER BY s.created_at DESC";
$submissions = Database::getInstance()->fetchAll($sql, $params);

// Status counts for filter
$statusCounts = Database::getInstance()->fetchAll(
    "SELECT status, COUNT(*) as count FROM submissions WHERE journal_id = ? GROUP BY status",
    [$journalId]
);
$counts = [];
foreach ($statusCounts as $sc) {
    $counts[$sc['status']] = $sc['count'];
}

$pageTitle = 'Manajemen Submission';
include '../templates/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-list"></i> Manajemen Submission</h4>
        <div>
            <span class="badge badge-light">Total: <?= count($submissions) ?></span>
        </div>
    </div>
    <div class="card-body">
        <!-- Filter -->
        <div class="row mb-3">
            <div class="col-md-8">
                <div class="btn-group flex-wrap">
                    <a href="?status=all" class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        All (<?= array_sum($counts) ?>)
                    </a>
                    <a href="?status=submitted" class="btn btn-sm <?= $statusFilter === 'submitted' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Submitted (<?= $counts['submitted'] ?? 0 ?>)
                    </a>
                    <a href="?status=review" class="btn btn-sm <?= $statusFilter === 'review' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Review (<?= $counts['review'] ?? 0 ?>)
                    </a>
                    <a href="?status=revision" class="btn btn-sm <?= $statusFilter === 'revision' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Revision (<?= $counts['revision'] ?? 0 ?>)
                    </a>
                    <a href="?status=accepted" class="btn btn-sm <?= $statusFilter === 'accepted' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Accepted (<?= $counts['accepted'] ?? 0 ?>)
                    </a>
                    <a href="?status=rejected" class="btn btn-sm <?= $statusFilter === 'rejected' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Rejected (<?= $counts['rejected'] ?? 0 ?>)
                    </a>
                    <a href="?status=published" class="btn btn-sm <?= $statusFilter === 'published' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        Published (<?= $counts['published'] ?? 0 ?>)
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <form method="GET" action="">
                    <div class="input-group">
                        <input type="text" class="form-control form-control-sm" name="search" 
                               placeholder="Cari submission..." value="<?= htmlspecialchars($searchKeyword) ?>">
                        <div class="input-group-append">
                            <button class="btn btn-sm btn-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Table -->
        <?php if ($submissions): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Judul</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $sub): ?>
                            <tr>
                                <td>#<?= $sub['sub_id'] ?></td>
                                <td><?= htmlspecialchars(truncateText($sub['title'], 50)) ?></td>
                                <td><?= htmlspecialchars(($sub['first_name'] ?? '') . ' ' . ($sub['last_name'] ?? '')) ?></td>
                                <td><?= getStatusBadge($sub['status']) ?></td>
                                <td><?= formatDate($sub['created_at']) ?></td>
                                <td>
                                    <a href="<?= baseUrl('editor/review.php?id=' . $sub['sub_id']) ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($sub['status'] === 'submitted' || $sub['status'] === 'review'): ?>
                                        <a href="<?= baseUrl('editor/assign.php?sub_id=' . $sub['sub_id']) ?>" 
                                           class="btn btn-sm btn-warning">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">Tidak ada submission</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include '../templates/footer.php';
?>