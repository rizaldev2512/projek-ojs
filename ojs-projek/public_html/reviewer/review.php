<?php
// =============================================
// FILE: reviewer/review.php
// Halaman review untuk reviewer
// =============================================

require_once '../config.php';
requireRole('reviewer');

$reviewId = (int)($_GET['id'] ?? 0);
$review = findOne('reviews', 'review_id = ? AND reviewer_id = ?', [$reviewId, $_SESSION['user_id']]);

if (!$review) {
    setFlashMessage('error', 'Review tidak ditemukan atau bukan milik Anda');
    redirect(baseUrl('reviewer/'));
}

// Ambil submission data
$submission = findOne('submissions', 'sub_id = ?', [$review['sub_id']]);
if (!$submission) {
    setFlashMessage('error', 'Submission tidak ditemukan');
    redirect(baseUrl('reviewer/'));
}

$author = findOne('users', 'user_id = ?', [$submission['user_id']]);

// Proses submit review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $review['status'] === 'pending') {
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = sanitizeInput($_POST['comment'] ?? '');
    $recommendation = sanitizeInput($_POST['recommendation'] ?? 'revision');
    
    // Validasi
    if ($rating < 1 || $rating > 5) {
        setFlashMessage('error', 'Rating harus antara 1-5');
    } elseif (empty($comment)) {
        setFlashMessage('error', 'Komentar wajib diisi');
    } elseif (!in_array($recommendation, ['accept', 'revision', 'reject'])) {
        setFlashMessage('error', 'Rekomendasi tidak valid');
    } else {
        // Upload file review jika ada
        $filePath = null;
        if (isset($_FILES['review_file']) && $_FILES['review_file']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile(
                $_FILES['review_file'],
                UPLOAD_DIR . 'articles/',
                ['pdf', 'doc', 'docx']
            );
            if ($uploadResult['success']) {
                $filePath = $uploadResult['filename'];
            } else {
                setFlashMessage('error', $uploadResult['message']);
                redirect($_SERVER['REQUEST_URI']);
            }
        }
        
        $reviewModel = new Review();
        $result = $reviewModel->submit($reviewId, $rating, $comment, $recommendation, $filePath);
        
        if ($result['success']) {
            logActivity($_SESSION['user_id'], 'submit_review', "Submitted review for submission: {$submission['sub_id']}");
            setFlashMessage('success', 'Review berhasil disubmit. Terima kasih!');
            redirect(baseUrl('reviewer/'));
        } else {
            setFlashMessage('error', $result['message']);
        }
    }
}

$pageTitle = 'Review Artikel';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <!-- Submission Detail -->
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-file-alt"></i> Detail Artikel</h4>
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
                            <th>Submitted</th>
                            <td><?= formatDateTime($submission['created_at']) ?></td>
                        </tr>
                        <tr>
                            <th>Batas Waktu</th>
                            <td>
                                <?php if ($review['due_date']): ?>
                                    <?= formatDate($review['due_date']) ?>
                                    <?php if (strtotime($review['due_date']) < time()): ?>
                                        <span class="badge badge-danger">Terlambat</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <h6>Abstrak</h6>
                <p class="text-justify"><?= nl2br(htmlspecialchars($submission['abstract'])) ?></p>
                
                <?php if ($submission['file_path']): ?>
                    <a href="<?= baseUrl('uploads/articles/' . $submission['file_path']) ?>" 
                       target="_blank" class="btn btn-sm btn-info">
                        <i class="fas fa-file-pdf"></i> Download Artikel
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Review Form -->
        <?php if ($review['status'] === 'pending'): ?>
            <div class="card">
                <div class="card-header bg-warning">
                    <h4 class="mb-0"><i class="fas fa-star"></i> Form Review</h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="rating">Rating <span class="text-danger">*</span></label>
                            <div class="rating-input">
                                <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <label class="btn btn-outline-warning <?= $i === 3 ? 'active' : '' ?>">
                                            <input type="radio" name="rating" value="<?= $i ?>" <?= $i === 3 ? 'checked' : '' ?> required>
                                            <?= str_repeat('⭐', $i) ?>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <small class="form-text text-muted">Pilih rating 1-5</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="recommendation">Rekomendasi <span class="text-danger">*</span></label>
                            <select class="form-control" id="recommendation" name="recommendation" required>
                                <option value="accept">Accept - Diterima</option>
                                <option value="revision" selected>Revision - Perlu Revisi</option>
                                <option value="reject">Reject - Ditolak</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="comment">Komentar <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="comment" name="comment" rows="6" 
                                      placeholder="Tulis komentar review Anda..." required></textarea>
                            <small class="form-text text-muted">
                                Berikan masukan yang konstruktif untuk author
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label for="review_file">File Review (Opsional)</label>
                            <input type="file" class="form-control-file" id="review_file" name="review_file" 
                                   accept=".pdf,.doc,.docx">
                            <small class="form-text text-muted">Upload file review jika diperlukan (PDF, DOC, DOCX)</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Petunjuk:</strong>
                            <ul class="mb-0">
                                <li>Review bersifat <strong>rahasia</strong> dan hanya visible ke editor</li>
                                <li>Pastikan review sudah final sebelum submit</li>
                                <li>Review tidak bisa diubah setelah disubmit</li>
                            </ul>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-paper-plane"></i> Submit Review
                        </button>
                        <a href="<?= baseUrl('reviewer/') ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Batal
                        </a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Review sudah selesai -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="fas fa-check-circle"></i> Review Selesai</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-success">
                        <i class="fas fa-check"></i> Review Anda sudah disubmit. Terima kasih!
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Rating</th>
                                <td><?= str_repeat('⭐', $review['rating'] ?? 0) ?></td>
                            </tr>
                            <tr>
                                <th>Rekomendasi</th>
                                <td>
                                    <span class="badge badge-<?= $review['recommendation'] === 'accept' ? 'success' : ($review['recommendation'] === 'revision' ? 'warning' : 'danger') ?>">
                                        <?= ucfirst($review['recommendation']) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Komentar</th>
                                <td><?= nl2br(htmlspecialchars($review['comment'])) ?></td>
                            </tr>
                            <tr>
                                <th>Disubmit</th>
                                <td><?= formatDateTime($review['updated_at']) ?></td>
                            </tr>
                        </table>
                    </div>
                    <a href="<?= baseUrl('reviewer/') ?>" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-4">
        <!-- Status Info -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Status Review</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <strong>Status:</strong>
                        <span class="badge badge-<?= $review['status'] === 'pending' ? 'warning' : 'success' ?>">
                            <?= $review['status'] === 'pending' ? 'Menunggu Review' : 'Selesai' ?>
                        </span>
                    </li>
                    <li class="mb-2">
                        <strong>Tanggal Assignment:</strong>
                        <br><?= formatDateTime($review['created_at']) ?>
                    </li>
                    <?php if ($review['due_date']): ?>
                        <li class="mb-2">
                            <strong>Batas Waktu:</strong>
                            <br><?= formatDate($review['due_date']) ?>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <!-- Tips -->
        <div class="card mt-3">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-lightbulb"></i> Tips Review</h5>
            </div>
            <div class="card-body small">
                <ul>
                    <li>Baca artikel dengan teliti</li>
                    <li>Nilai orisinalitas dan kontribusi</li>
                    <li>Periksa metodologi penelitian</li>
                    <li>Beri saran yang konstruktif</li>
                    <li>Jaga kerahasiaan review</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>