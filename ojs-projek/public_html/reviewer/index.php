<?php
// =============================================
// FILE: reviewer/index.php
// Dashboard reviewer
// =============================================

require_once '../config.php';
requireRole('reviewer');

$userId = $_SESSION['user_id'];

// Submission yang perlu direview
$pendingReviews = Database::getInstance()->fetchAll("
    SELECT r.*, s.title, u.first_name, u.last_name 
    FROM reviews r
    JOIN submissions s ON r.sub_id = s.sub_id
    JOIN users u ON s.user_id = u.user_id
    WHERE r.reviewer_id = ? AND r.status = 'pending'
    ORDER BY r.created_at ASC
", [$userId]);

// Review yang sudah selesai
$completedReviews = Database::getInstance()->fetchAll("
    SELECT r.*, s.title, u.first_name, u.last_name 
    FROM reviews r
    JOIN submissions s ON r.sub_id = s.sub_id
    JOIN users u ON s.user_id = u.user_id
    WHERE r.reviewer_id = ? AND r.status = 'completed'
    ORDER BY r.updated_at DESC
    LIMIT 10
", [$userId]);

$pageTitle = 'Dashboard Reviewer';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0"><i class="fas fa-clock"></i> Pending Reviews</h5>
            </div>
            <div class="card-body">
                <?php if ($pendingReviews): ?>
                    <?php foreach ($pendingReviews as $review): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <h6><?= htmlspecialchars($review['title']) ?></h6>
                            <p class="text-muted small">
                                Author: <?= htmlspecialchars($review['first_name'] . ' ' . $review['last_name']) ?>
                                <br>
                                Diberikan: <?= formatDate($review['created_at']) ?>
                            </p>
                            <a href="<?= baseUrl('reviewer/review.php?id=' . $review['review_id']) ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="fas fa-check"></i> Review
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Tidak ada review tertunda</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-check-circle"></i> Completed Reviews</h5>
            </div>
            <div class="card-body">
                <?php if ($completedReviews): ?>
                    <?php foreach ($completedReviews as $review): ?>
                        <div class="border-bottom pb-2 mb-2 small">
                            <strong><?= htmlspecialchars(truncateText($review['title'], 50)) ?></strong>
                            <span class="badge badge-success float-right">Selesai</span>
                            <br>
                            <span class="text-muted">Rating: <?= str_repeat('⭐', $review['rating'] ?? 0) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Belum ada review selesai</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h4><?= count($pendingReviews) ?></h4>
                <p class="mb-0">Review Pending</p>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>