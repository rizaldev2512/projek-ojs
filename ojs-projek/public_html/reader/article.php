<?php
// =============================================
// FILE: reader/article.php
// Halaman detail artikel
// =============================================

require_once '../config.php';

$articleId = (int)($_GET['id'] ?? 0);
$article = findOne('articles', 'article_id = ? AND status = ?', [$articleId, 'published']);

if (!$article) {
    setFlashMessage('error', 'Artikel tidak ditemukan');
    redirect(baseUrl());
}

// Increment view
incrementView($articleId);

// Ambil submission data
$submission = findOne('submissions', 'sub_id = ?', [$article['sub_id']]);

$pageTitle = htmlspecialchars($article['title']);
include '../templates/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <article>
            <h1 class="mb-3"><?= htmlspecialchars($article['title']) ?></h1>
            
            <div class="text-muted small mb-4">
                <i class="far fa-calendar-alt"></i> Dipublikasikan: <?= formatDate($article['created_at']) ?>
                <span class="mx-2">|</span>
                <i class="far fa-eye"></i> <?= $article['views'] ?> views
                <span class="mx-2">|</span>
                <i class="fas fa-download"></i> <?= $article['downloads'] ?> downloads
                <?php if ($article['doi']): ?>
                    <span class="mx-2">|</span>
                    <i class="fas fa-code"></i> DOI: <?= htmlspecialchars($article['doi']) ?>
                <?php endif; ?>
            </div>
            
            <?php if ($submission && $submission['abstract']): ?>
                <div class="card mb-4 bg-light">
                    <div class="card-body">
                        <h5><i class="fas fa-align-left"></i> Abstrak</h5>
                        <p class="text-justify"><?= nl2br(htmlspecialchars($submission['abstract'])) ?></p>
                        <?php if ($submission['keywords']): ?>
                            <p class="mb-0">
                                <strong>Kata Kunci:</strong> 
                                <?= htmlspecialchars($submission['keywords']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body text-center">
                    <?php if ($article['file_path']): ?>
                        <a href="<?= baseUrl('uploads/articles/' . $article['file_path']) ?>" 
                           target="_blank" class="btn btn-primary btn-lg">
                            <i class="fas fa-file-pdf"></i> Download Artikel (PDF)
                        </a>
                        <p class="text-muted small mt-2">
                            Klik untuk melihat atau download file PDF
                        </p>
                    <?php else: ?>
                        <p class="text-muted">File artikel tidak tersedia</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mt-4">
                <a href="<?= baseUrl('reader/archive.php') ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Arsip
                </a>
            </div>
        </article>
    </div>
</div>

<?php
include '../templates/footer.php';
?>