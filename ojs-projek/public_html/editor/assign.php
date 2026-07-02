<?php
// =============================================
// FILE: editor/assign.php
// Assign reviewer ke submission
// =============================================

require_once '../config.php';
requireRole('editor');

$subId = (int)($_GET['sub_id'] ?? 0);
$submission = findOne('submissions', 'sub_id = ?', [$subId]);

if (!$submission) {
    setFlashMessage('error', 'Submission tidak ditemukan');
    redirect(baseUrl('editor/submissions.php'));
}

// Proses assign
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviewerId = (int)($_POST['reviewer_id'] ?? 0);
    $dueDate = sanitizeInput($_POST['due_date'] ?? '');
    
    if ($reviewerId <= 0) {
        setFlashMessage('error', 'Pilih reviewer terlebih dahulu');
    } else {
        $reviewModel = new Review();
        $result = $reviewModel->assign($subId, $reviewerId, $dueDate);
        
        if ($result['success']) {
            setFlashMessage('success', 'Reviewer berhasil diassign');
            redirect(baseUrl('editor/review.php?id=' . $subId));
        } else {
            setFlashMessage('error', $result['message']);
        }
    }
}

// Ambil daftar reviewer
$reviewers = findAll('users', 'role = ? AND is_active = 1', ['reviewer']);
$editors = findAll('users', 'role = ? AND is_active = 1', ['editor']);
$allReviewers = array_merge($reviewers, $editors);

// Ambil review yang sudah ada
$existingReviews = findAll('reviews', 'sub_id = ?', [$subId]);
$assignedReviewers = array_column($existingReviews, 'reviewer_id');

$pageTitle = 'Assign Reviewer';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <h4 class="mb-0"><i class="fas fa-user-plus"></i> Assign Reviewer</h4>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>Submission:</strong> <?= htmlspecialchars($submission['title']) ?>
                    <br>
                    <strong>Status saat ini:</strong> <?= getStatusBadge($submission['status']) ?>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="reviewer_id">Pilih Reviewer <span class="text-danger">*</span></label>
                        <select class="form-control" id="reviewer_id" name="reviewer_id" required>
                            <option value="">-- Pilih Reviewer --</option>
                            <?php foreach ($allReviewers as $reviewer): ?>
                                <?php if (in_array($reviewer['user_id'], $assignedReviewers)): ?>
                                    <option value="<?= $reviewer['user_id'] ?>" disabled>
                                        <?= htmlspecialchars($reviewer['first_name'] . ' ' . $reviewer['last_name']) ?>
                                        (<?= htmlspecialchars($reviewer['email']) ?>) - Already Assigned
                                    </option>
                                <?php else: ?>
                                    <option value="<?= $reviewer['user_id'] ?>">
                                        <?= htmlspecialchars($reviewer['first_name'] . ' ' . $reviewer['last_name']) ?>
                                        (<?= htmlspecialchars($reviewer['email']) ?>)
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Reviewer yang sudah diassign tidak dapat dipilih lagi.
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="due_date">Batas Waktu</label>
                        <input type="date" class="form-control" id="due_date" name="due_date" 
                               value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                        <small class="form-text text-muted">Batas waktu reviewer menyelesaikan review (default: 14 hari)</small>
                    </div>
                    
                    <div class="form-group">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Catatan:</strong>
                            <ul class="mb-0">
                                <li>Status submission akan berubah menjadi "In Review"</li>
                                <li>Reviewer akan menerima notifikasi via email (jika SMTP dikonfigurasi)</li>
                                <li>Anda dapat mengassign lebih dari satu reviewer</li>
                            </ul>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Assign Reviewer
                    </button>
                    <a href="<?= baseUrl('editor/review.php?id=' . $subId) ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </form>
                
                <hr>
                
                <h6>Reviewer yang Sudah Diassign</h6>
                <?php if ($existingReviews): ?>
                    <ul class="list-group">
                        <?php foreach ($existingReviews as $review): ?>
                            <?php $reviewer = findOne('users', 'user_id = ?', [$review['reviewer_id']]); ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?= htmlspecialchars($reviewer['first_name'] . ' ' . $reviewer['last_name']) ?>
                                (<?= htmlspecialchars($reviewer['email']) ?>)
                                <span class="badge badge-<?= $review['status'] === 'completed' ? 'success' : 'warning' ?>">
                                    <?= $review['status'] === 'completed' ? 'Selesai' : 'Pending' ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">Belum ada reviewer yang diassign</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>