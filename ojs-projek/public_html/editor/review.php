<?php
// =============================================
// FILE: editor/review.php
// Detail submission dan review untuk editor
// =============================================

require_once '../config.php';
requireRole('editor');

$subId = (int)($_GET['id'] ?? 0);
$submission = findOne('submissions', 'sub_id = ?', [$subId]);

if (!$submission) {
    setFlashMessage('error', 'Submission tidak ditemukan');
    redirect(baseUrl('editor/submissions.php'));
}

// Ambil data lengkap
$author = findOne('users', 'user_id = ?', [$submission['user_id']]);
$reviews = findAll('reviews', 'sub_id = ? ORDER BY created_at DESC', [$subId]);
$article = findOne('articles', 'sub_id = ?', [$subId]);

// Proses aksi editor (accept, reject, publish)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'accept') {
        $updated = update('submissions', ['status' => 'accepted'], 'sub_id = ?', [$subId]);
        if ($updated) {
            logActivity($_SESSION['user_id'], 'accept_submission', "Accepted submission: $subId");
            setFlashMessage('success', 'Submission diterima');
        }
    } 
    elseif ($action === 'reject') {
        $updated = update('submissions', ['status' => 'rejected'], 'sub_id = ?', [$subId]);
        if ($updated) {
            logActivity($_SESSION['user_id'], 'reject_submission', "Rejected submission: $subId");
            setFlashMessage('success', 'Submission ditolak');
        }
    }
    elseif ($action === 'publish') {
        // Cek apakah ada reviewer yang completed
        $completedReviews = array_filter($reviews, function($r) {
            return $r['status'] === 'completed';
        });
        
        if (empty($completedReviews) && $submission['status'] !== 'accepted') {
            setFlashMessage('error', 'Submission harus di-accept terlebih dahulu atau memiliki review');
        } else {
            // Update submission status
            update('submissions', ['status' => 'published'], 'sub_id = ?', [$subId]);
            
            // Create article if not exists
            if (!$article) {
                $articleModel = new Article();
                $result = $articleModel->createFromSubmission($subId);
                if ($result['success']) {
                    logActivity($_SESSION['user_id'], 'publish_article', "Published article from submission: $subId");
                    setFlashMessage('success', 'Artikel berhasil dipublikasikan');
                } else {
                    setFlashMessage('error', $result['message']);
                }
            } else {
                update('articles', ['status' => 'published'], 'article_id = ?', [$article['article_id']]);
                setFlashMessage('success', 'Artikel berhasil dipublikasikan');
            }
        }
    }
    elseif ($action === 'unpublish') {
        if ($article) {
            update('articles', ['status' => 'draft'], 'article_id = ?', [$article['article_id']]);
            update('submissions', ['status' => 'accepted'], 'sub_id = ?', [$subId]);
            logActivity($_SESSION['user_id'], 'unpublish_article', "Unpublished article from submission: $subId");
            setFlashMessage('success', 'Artikel berhasil di-unpublish');
        }
    }
    
    redirect($_SERVER['REQUEST_URI']);
}

$pageTitle = 'Review Submission';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <!-- Detail Submission -->
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-file-alt"></i> Detail Submission</h4>
            </div>
            <div class="card-body">
                <h5><?= htmlspecialchars($submission['title']) ?></h5>
                
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <tr>
                            <th width="20%">Author</th>
                            <td><?= htmlspecialchars(($author['first_name'] ?? '') . ' ' . ($author['last_name'] ?? '')) ?></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td><?= htmlspecialchars($author['email'] ?? '') ?></td>
                        </tr>
                        <tr>
                            <th>Affiliasi</th>
                            <td><?= htmlspecialchars($author['affiliation'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Section</th>
                            <td><?= htmlspecialchars($submission['section']) ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><?= getStatusBadge($submission['status']) ?></td>
                        </tr>
                        <tr>
                            <th>Submitted</th>
                            <td><?= formatDateTime($submission['created_at']) ?></td>
                        </tr>
                        <tr>
                            <th>Last Updated</th>
                            <td><?= formatDateTime($submission['updated_at']) ?></td>
                        </tr>
                        <tr>
                            <th>Keywords</th>
                            <td><?= htmlspecialchars($submission['keywords'] ?? '-') ?></td>
                        </tr>
                    </table>
                </div>
                
                <h6>Abstrak</h6>
                <p class="text-justify"><?= nl2br(htmlspecialchars($submission['abstract'])) ?></p>
                
                <?php if ($submission['file_path']): ?>
                    <a href="<?= baseUrl('uploads/articles/' . $submission['file_path']) ?>" 
                       target="_blank" class="btn btn-sm btn-info">
                        <i class="fas fa-file-pdf"></i> Download File
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Reviews -->
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0"><i class="fas fa-star"></i> Reviews</h5>
            </div>
            <div class="card-body">
                <?php if ($reviews): ?>
                    <?php foreach ($reviews as $review): ?>
                        <?php $reviewer = findOne('users', 'user_id = ?', [$review['reviewer_id']]); ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong>
                                    <?= htmlspecialchars($reviewer['first_name'] . ' ' . $reviewer['last_name']) ?>
                                </strong>
                                <span class="badge badge-<?= $review['status'] === 'completed' ? 'success' : 'warning' ?>">
                                    <?= $review['status'] === 'completed' ? 'Completed' : 'Pending' ?>
                                </span>
                            </div>
                            
                            <?php if ($review['status'] === 'completed'): ?>
                                <div class="mt-2">
                                    <div>
                                        <strong>Rating:</strong> 
                                        <?= str_repeat('⭐', $review['rating'] ?? 0) ?>
                                    </div>
                                    <div>
                                        <strong>Rekomendasi:</strong>
                                        <span class="badge badge-<?= $review['recommendation'] === 'accept' ? 'success' : ($review['recommendation'] === 'revision' ? 'warning' : 'danger') ?>">
                                            <?= ucfirst($review['recommendation']) ?>
                                        </span>
                                    </div>
                                    <div class="mt-1">
                                        <strong>Komentar:</strong>
                                        <p class="small"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                    </div>
                                    <?php if ($review['file_path']): ?>
                                        <a href="<?= baseUrl('uploads/articles/' . $review['file_path']) ?>" 
                                           target="_blank" class="btn btn-sm btn-secondary">
                                            <i class="fas fa-file"></i> Review File
                                        </a>
                                    <?php endif; ?>
                                    <div class="text-muted small">
                                        <?= formatDateTime($review['updated_at']) ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info mt-2">
                                    <i class="fas fa-clock"></i> Menunggu review selesai
                                    <?php if ($review['due_date']): ?>
                                        <br>
                                        <small>Batas waktu: <?= formatDate($review['due_date']) ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">Belum ada review</p>
                    <a href="<?= baseUrl('editor/assign.php?sub_id=' . $subId) ?>" class="btn btn-sm btn-warning">
                        <i class="fas fa-user-plus"></i> Assign Reviewer
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Actions -->
        <div class="card mb-3">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-cog"></i> Actions</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="mb-2">
                    <input type="hidden" name="action" value="accept">
                    <button type="submit" class="btn btn-success btn-block" 
                            <?= $submission['status'] === 'accepted' || $submission['status'] === 'published' ? 'disabled' : '' ?>>
                        <i class="fas fa-check"></i> Accept
                    </button>
                </form>
                
                <form method="POST" action="" class="mb-2">
                    <input type="hidden" name="action" value="reject">
                    <button type="submit" class="btn btn-danger btn-block"
                            <?= $submission['status'] === 'rejected' ? 'disabled' : '' ?>>
                        <i class="fas fa-times"></i> Reject
                    </button>
                </form>
                
                <form method="POST" action="" class="mb-2">
                    <input type="hidden" name="action" value="publish">
                    <button type="submit" class="btn btn-primary btn-block"
                            <?= $submission['status'] === 'published' ? 'disabled' : '' ?>>
                        <i class="fas fa-globe"></i> Publish
                    </button>
                </form>
                
                <?php if ($article && $article['status'] === 'published'): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="unpublish">
                        <button type="submit" class="btn btn-warning btn-block">
                            <i class="fas fa-undo"></i> Unpublish
                        </button>
                    </form>
                <?php endif; ?>
                
                <hr>
                
                <a href="<?= baseUrl('editor/assign.php?sub_id=' . $subId) ?>" class="btn btn-warning btn-block">
                    <i class="fas fa-user-plus"></i> Assign Reviewer
                </a>
                
                <a href="<?= baseUrl('editor/submissions.php') ?>" class="btn btn-secondary btn-block">
                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
        
        <!-- Status Info -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Status Info</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled small">
                    <li class="mb-2">
                        <span class="badge badge-secondary">Draft</span>
                        <span class="text-muted">- Belum disubmit</span>
                    </li>
                    <li class="mb-2">
                        <span class="badge badge-info">Submitted</span>
                        <span class="text-muted">- Menunggu review</span>
                    </li>
                    <li class="mb-2">
                        <span class="badge badge-warning">Review</span>
                        <span class="text-muted">- Dalam proses review</span>
                    </li>
                    <li class="mb-2">
                        <span class="badge badge-danger">Revision</span>
                        <span class="text-muted">- Perlu revisi</span>
                    </li>
                    <li class="mb-2">
                        <span class="badge badge-success">Accepted</span>
                        <span class="text-muted">- Diterima</span>
                    </li>
                    <li class="mb-2">
                        <span class="badge badge-dark">Rejected</span>
                        <span class="text-muted">- Ditolak</span>
                    </li>
                    <li class="mb-2">
                        <span class="badge badge-primary">Published</span>
                        <span class="text-muted">- Terbit</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>