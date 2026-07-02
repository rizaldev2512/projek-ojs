<?php
// =============================================
// FILE: index.php
// Halaman utama website
// =============================================

require_once 'config.php';

$pageTitle = 'Home';
$articles = getPublishedArticles(6);
$journal = getActiveJournal();

// Ambil issue terbaru
$latestIssue = findOne('issues', 'status = ? ORDER BY issue_id DESC', ['published']);

// Include header
include 'templates/header.php';
?>

<div class="row">
    <!-- Main Content -->
    <div class="col-lg-8">
        <!-- Journal Info -->
        <div class="jumbotron bg-light">
            <h1 class="display-4"><?= htmlspecialchars($journal['title'] ?? SITE_NAME) ?></h1>
            <p class="lead"><?= htmlspecialchars($journal['description'] ?? '') ?></p>
            <?php if ($journal && $journal['issn']): ?>
                <p class="text-muted">ISSN: <?= htmlspecialchars($journal['issn']) ?></p>
            <?php endif; ?>
            <hr class="my-4">
            <p>Selamat datang di portal jurnal ilmiah. Kami menerbitkan artikel berkualitas dari berbagai disiplin ilmu.</p>
            <?php if (!isLoggedIn()): ?>
                <a href="<?= baseUrl('register.php') ?>" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-plus"></i> Daftar Sebagai Author
                </a>
            <?php endif; ?>
            <?php if (isAuthor()): ?>
                <a href="<?= baseUrl('author/submit.php') ?>" class="btn btn-success btn-lg">
                    <i class="fas fa-upload"></i> Submit Artikel
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Latest Articles -->
        <h3 class="mb-3"><i class="fas fa-newspaper"></i> Artikel Terbaru</h3>
        <hr>
        
        <?php if ($articles): ?>
            <?php foreach ($articles as $article): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title">
                            <a href="<?= baseUrl('reader/article.php?id=' . $article['article_id']) ?>" class="text-dark">
                                <?= htmlspecialchars($article['title']) ?>
                            </a>
                        </h5>
                        <p class="card-text text-muted small">
                            <?= truncateText($article['abstract'] ?? '', 200) ?>
                        </p>
                        <div class="text-muted small">
                            <i class="far fa-calendar-alt"></i> <?= formatDate($article['created_at']) ?>
                            <span class="mx-2">|</span>
                            <i class="far fa-eye"></i> <?= $article['views'] ?? 0 ?> views
                            <span class="mx-2">|</span>
                            <i class="fas fa-download"></i> <?= $article['downloads'] ?? 0 ?> downloads
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="text-center">
                <a href="<?= baseUrl('reader/archive.php') ?>" class="btn btn-outline-primary">
                    <i class="fas fa-archive"></i> Lihat Semua Artikel
                </a>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Belum ada artikel yang dipublikasikan.
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Latest Issue -->
        <?php if ($latestIssue): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-calendar"></i> Edisi Terbaru
                </div>
                <div class="card-body">
                    <h5><?= htmlspecialchars($latestIssue['title'] ?? 'Volume ' . $latestIssue['volume'] . ' No. ' . $latestIssue['number']) ?></h5>
                    <p class="text-muted small">
                        Volume <?= $latestIssue['volume'] ?>, No. <?= $latestIssue['number'] ?>
                        <br>
                        <?= formatDate($latestIssue['date_published']) ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <i class="fas fa-bolt"></i> Aksi Cepat
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAuthor()): ?>
                            <a href="<?= baseUrl('author/submit.php') ?>" class="list-group-item list-group-item-action">
                                <i class="fas fa-upload text-success"></i> Submit Artikel
                            </a>
                        <?php endif; ?>
                        <?php if (isEditor()): ?>
                            <a href="<?= baseUrl('admin/dashboard.php') ?>" class="list-group-item list-group-item-action">
                                <i class="fas fa-tachometer-alt text-primary"></i> Dashboard Admin
                            </a>
                        <?php endif; ?>
                        <a href="<?= baseUrl('profile.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-user text-info"></i> Profil Saya
                        </a>
                    <?php else: ?>
                        <a href="<?= baseUrl('login.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-sign-in-alt text-primary"></i> Login
                        </a>
                        <a href="<?= baseUrl('register.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-user-plus text-success"></i> Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Journal Info -->
        <?php if ($journal): ?>
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-info-circle"></i> Tentang Jurnal
                </div>
                <div class="card-body small">
                    <p><?= truncateText($journal['description'] ?? '', 150) ?></p>
                    <?php if ($journal['issn']): ?>
                        <p><strong>ISSN:</strong> <?= htmlspecialchars($journal['issn']) ?></p>
                    <?php endif; ?>
                    <?php if ($journal['email']): ?>
                        <p><strong>Email:</strong> <?= htmlspecialchars($journal['email']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include 'templates/footer.php';
?>