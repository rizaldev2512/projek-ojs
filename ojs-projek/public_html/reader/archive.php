<?php
// =============================================
// FILE: reader/archive.php
// Halaman arsip artikel
// =============================================

require_once '../config.php';

$page = (int)($_GET['page'] ?? 1);
$perPage = 10;
$totalArticles = getArticleCount();
$pagination = paginate($totalArticles, $page, $perPage);

$articles = findAll('articles', 'status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?', 
                    ['published', $perPage, $pagination['offset']]);

// Ambil issues untuk filter
$issues = findAll('issues', 'status = ? ORDER BY year DESC, volume DESC', ['published']);

$pageTitle = 'Arsip Artikel';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <h3><i class="fas fa-archive"></i> Arsip Artikel</h3>
        <hr>
        
        <?php if ($articles): ?>
            <?php foreach ($articles as $article): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">
                            <a href="<?= baseUrl('reader/article.php?id=' . $article['article_id']) ?>" 
                               class="text-dark">
                                <?= htmlspecialchars($article['title']) ?>
                            </a>
                        </h5>
                        <?php if ($article['abstract']): ?>
                            <p class="card-text text-muted small">
                                <?= truncateText($article['abstract'], 150) ?>
                            </p>
                        <?php endif; ?>
                        <div class="text-muted small">
                            <i class="far fa-calendar-alt"></i> <?= formatDate($article['created_at']) ?>
                            <span class="mx-2">|</span>
                            <i class="far fa-eye"></i> <?= $article['views'] ?? 0 ?> views
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <nav>
                    <ul class="pagination justify-content-center">
                        <?php if ($pagination['has_prev']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $pagination['prev_page'] ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $pagination['next_page'] ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Belum ada artikel yang dipublikasikan.
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <!-- Issues -->
        <?php if ($issues): ?>
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-calendar"></i> Issues
                </div>
                <div class="card-body">
                    <?php foreach ($issues as $issue): ?>
                        <div class="border-bottom pb-2 mb-2">
                            <a href="#" class="text-dark">
                                <strong>Volume <?= htmlspecialchars($issue['volume']) ?> No. <?= htmlspecialchars($issue['number']) ?></strong>
                            </a>
                            <br>
                            <span class="text-muted small"><?= formatDate($issue['date_published']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include '../templates/footer.php';
?>