<?php
// =============================================
// FILE: author/edit.php
// Edit submission / lihat detail
// =============================================

require_once '../config.php';
requireRole('author');

$subId = (int)($_GET['id'] ?? 0);
$submission = findOne('submissions', 'sub_id = ? AND user_id = ?', [$subId, $_SESSION['user_id']]);

if (!$submission) {
    setFlashMessage('error', 'Submission tidak ditemukan atau bukan milik Anda');
    redirect(baseUrl('author/submissions.php'));
}

// Cek apakah submission bisa diedit
$canEdit = in_array($submission['status'], ['draft', 'submitted', 'revision']);

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    $title = sanitizeInput($_POST['title'] ?? '');
    $abstract = sanitizeInput($_POST['abstract'] ?? '');
    $keywords = sanitizeInput($_POST['keywords'] ?? '');
    $section = sanitizeInput($_POST['section'] ?? 'Articles');
    
    if (empty($title) || empty($abstract)) {
        setFlashMessage('error', 'Judul dan abstrak harus diisi');
    } else {
        $data = [
            'title' => $title,
            'abstract' => $abstract,
            'keywords' => $keywords,
            'section' => $section
        ];
        
        // Upload file baru jika ada
        if (isset($_FILES['article_file']) && $_FILES['article_file']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile(
                $_FILES['article_file'],
                UPLOAD_DIR . 'articles/',
                ['pdf', 'doc', 'docx']
            );
            if ($uploadResult['success']) {
                $data['file_path'] = $uploadResult['filename'];
            } else {
                setFlashMessage('error', $uploadResult['message']);
                redirect($_SERVER['REQUEST_URI']);
            }
        }
        
        // Jika status revision, ubah ke submitted setelah diupdate
        if ($submission['status'] === 'revision') {
            $data['status'] = 'submitted';
        }
        
        $updated = update('submissions', $data, 'sub_id = ?', [$subId]);
        if ($updated) {
            logActivity($_SESSION['user_id'], 'edit_submission', "Edited submission: $title");
            setFlashMessage('success', 'Submission berhasil diupdate');
            redirect(baseUrl('author/submissions.php'));
        } else {
            setFlashMessage('error', 'Gagal mengupdate submission');
        }
    }
}

// Ambil review untuk submission ini
$reviews = findAll('reviews', 'sub_id = ?', [$subId]);

// Ambil artikel jika sudah dipublish
$article = findOne('articles', 'sub_id = ?', [$subId]);

$pageTitle = 'Edit Submission';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h4 class="mb-0"><i class="fas fa-edit"></i> Detail Submission</h4>
            </div>
            <div class="card-body">
                <!-- Status -->
                <div class="alert alert-<?= $submission['status'] === 'published' ? 'success' : 'info' ?>">
                    <strong>Status: <?= getStatusBadge($submission['status']) ?></strong>
                    <br>
                    <small>Terakhir diupdate: <?= formatDateTime($submission['updated_at']) ?></small>
                </div>
                
                <?php if ($canEdit): ?>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="title">Judul Artikel <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?= htmlspecialchars($submission['title']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="section">Section</label>
                            <select class="form-control" id="section" name="section">
                                <option value="Articles" <?= $submission['section'] === 'Articles' ? 'selected' : '' ?>>Articles</option>
                                <option value="Reviews" <?= $submission['section'] === 'Reviews' ? 'selected' : '' ?>>Reviews</option>
                                <option value="Case Reports" <?= $submission['section'] === 'Case Reports' ? 'selected' : '' ?>>Case Reports</option>
                                <option value="Short Communications" <?= $submission['section'] === 'Short Communications' ? 'selected' : '' ?>>Short Communications</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="abstract">Abstrak <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="abstract" name="abstract" rows="5" required><?= htmlspecialchars($submission['abstract']) ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="keywords">Kata Kunci</label>
                            <input type="text" class="form-control" id="keywords" name="keywords" 
                                   value="<?= htmlspecialchars($submission['keywords']) ?>" 
                                   placeholder="Pisahkan dengan koma">
                        </div>
                        
                        <div class="form-group">
                            <label for="article_file">File Artikel</label>
                            <?php if ($submission['file_path']): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-file"></i> File saat ini: 
                                    <a href="<?= baseUrl('uploads/articles/' . $submission['file_path']) ?>" target="_blank">
                                        <?= htmlspecialchars($submission['file_path']) ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control-file" id="article_file" name="article_file" 
                                   accept=".pdf,.doc,.docx">
                            <small class="form-text text-muted">Upload file baru untuk mengganti (PDF, DOC, DOCX)</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Submission
                        </button>
                        <a href="<?= baseUrl('author/submissions.php') ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </form>
                <?php else: ?>
                    <!-- Tampilan read-only -->
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Judul</th>
                                <td><?= htmlspecialchars($submission['title']) ?></td>
                            </tr>
                            <tr>
                                <th>Section</th>
                                <td><?= htmlspecialchars($submission['section']) ?></td>
                            </tr>
                            <tr>
                                <th>Abstrak</th>
                                <td><?= nl2br(htmlspecialchars($submission['abstract'])) ?></td>
                            </tr>
                            <tr>
                                <th>Kata Kunci</th>
                                <td><?= htmlspecialchars($submission['keywords']) ?></td>
                            </tr>
                            <tr>
                                <th>File</th>
                                <td>
                                    <?php if ($submission['file_path']): ?>
                                        <a href="<?= baseUrl('uploads/articles/' . $submission['file_path']) ?>" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fas fa-file-pdf"></i> Download File
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Tidak ada file</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><?= getStatusBadge($submission['status']) ?></td>
                            </tr>
                            <tr>
                                <th>Tanggal Submit</th>
                                <td><?= formatDateTime($submission['created_at']) ?></td>
                            </tr>
                            <tr>
                                <th>Terakhir Update</th>
                                <td><?= formatDateTime($submission['updated_at']) ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <a href="<?= baseUrl('author/submissions.php') ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Review Results -->
        <?php if ($reviews): ?>
            <div class="card">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="fas fa-star"></i> Hasil Review</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($reviews as $review): ?>
                        <?php if ($review['status'] === 'completed'): ?>
                            <div class="border-bottom pb-2 mb-2">
                                <div class="d-flex justify-content-between">
                                    <strong>Rating:</strong>
                                    <span><?= str_repeat('⭐', $review['rating'] ?? 0) ?></span>
                                </div>
                                <div class="mt-1">
                                    <strong>Rekomendasi:</strong>
                                    <span class="badge badge-<?= $review['recommendation'] === 'accept' ? 'success' : ($review['recommendation'] === 'revision' ? 'warning' : 'danger') ?>">
                                        <?= ucfirst($review['recommendation']) ?>
                                    </span>
                                </div>
                                <?php if ($review['comment']): ?>
                                    <div class="mt-2">
                                        <strong>Komentar:</strong>
                                        <p class="small"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                <small class="text-muted"><?= formatDate($review['updated_at']) ?></small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-clock"></i> Review masih dalam proses
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Published Article Link -->
        <?php if ($article && $article['status'] === 'published'): ?>
            <div class="card mt-3">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-check-circle"></i> Artikel Diterbitkan</h5>
                </div>
                <div class="card-body text-center">
                    <a href="<?= baseUrl('reader/article.php?id=' . $article['article_id']) ?>" class="btn btn-success" target="_blank">
                        <i class="fas fa-eye"></i> Lihat Artikel
                    </a>
                    <br>
                    <small class="text-muted">Dipublikasikan: <?= formatDate($article['created_at']) ?></small>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include '../templates/footer.php';
?>