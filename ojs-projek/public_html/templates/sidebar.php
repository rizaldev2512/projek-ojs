<?php
// =============================================
// FILE: templates/sidebar.php
// Sidebar untuk website
// =============================================

// Get active journal
$journal = getActiveJournal();
$journalId = $journal ? $journal['journal_id'] : 0;

// Get latest issue
$latestIssue = null;
if ($journalId) {
    $latestIssue = findOne('issues', 'journal_id = ? AND status = ? ORDER BY year DESC, volume DESC, number DESC LIMIT 1', 
                           [$journalId, 'published']);
}

// Get published articles count
$articleCount = getArticleCount();

// Get categories/sections
$sections = Database::getInstance()->fetchAll(
    "SELECT DISTINCT section FROM submissions WHERE journal_id = ? AND status = 'published'",
    [$journalId]
);
?>

<div class="col-lg-4">
    <!-- Search -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-search"></i> Cari Artikel
        </div>
        <div class="card-body">
            <form action="<?= baseUrl('reader/search.php') ?>" method="GET">
                <div class="input-group">
                    <input type="text" class="form-control" name="q" placeholder="Cari judul, abstrak...">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Latest Issue -->
    <?php if ($latestIssue): ?>
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <i class="fas fa-calendar"></i> Edisi Terbaru
            </div>
            <div class="card-body">
                <h6>
                    <?php if ($latestIssue['title']): ?>
                        <?= htmlspecialchars($latestIssue['title']) ?>
                    <?php else: ?>
                        Volume <?= htmlspecialchars($latestIssue['volume']) ?> No. <?= htmlspecialchars($latestIssue['number']) ?>
                    <?php endif; ?>
                </h6>
                <p class="text-muted small">
                    Tahun <?= htmlspecialchars($latestIssue['year']) ?>
                    <?php if ($latestIssue['date_published']): ?>
                        <br>Terbit: <?= formatDate($latestIssue['date_published']) ?>
                    <?php endif; ?>
                </p>
                <?php if ($latestIssue['cover_image']): ?>
                    <img src="<?= baseUrl('uploads/images/' . $latestIssue['cover_image']) ?>" 
                         alt="Cover" class="img-fluid mb-2">
                <?php endif; ?>
                <a href="<?= baseUrl('reader/issue.php?id=' . $latestIssue['issue_id']) ?>" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-eye"></i> Lihat Edisi
                </a>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Quick Actions -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <i class="fas fa-bolt"></i> Aksi Cepat
        </div>
        <div class="card-body p-0">
            <div class="list-group list-group-flush">
                <?php if (isLoggedIn()): ?>
                    <?php if (isAuthor()): ?>
                        <a href="<?= baseUrl('author/submit.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-upload text-success"></i> Submit Artikel
                        </a>
                        <a href="<?= baseUrl('author/submissions.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-list text-info"></i> Submission Saya
                        </a>
                    <?php endif; ?>
                    
                    <?php if (isReviewer()): ?>
                        <a href="<?= baseUrl('reviewer/') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-check-double text-warning"></i> Dashboard Reviewer
                        </a>
                    <?php endif; ?>
                    
                    <?php if (isEditor()): ?>
                        <a href="<?= baseUrl('editor/') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-tasks text-primary"></i> Dashboard Editor
                        </a>
                        <a href="<?= baseUrl('editor/submissions.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-alt text-info"></i> Manajemen Submission
                        </a>
                    <?php endif; ?>
                    
                    <?php if (isAdmin()): ?>
                        <a href="<?= baseUrl('admin/dashboard.php') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-cog text-danger"></i> Admin Panel
                        </a>
                    <?php endif; ?>
                    
                    <a href="<?= baseUrl('profile.php') ?>" class="list-group-item list-group-item-action">
                        <i class="fas fa-user text-primary"></i> Profil Saya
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
    
    <!-- Sections -->
    <?php if ($sections): ?>
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <i class="fas fa-tags"></i> Section
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($sections as $section): ?>
                        <a href="<?= baseUrl('reader/section.php?section=' . urlencode($section['section'])) ?>" 
                           class="list-group-item list-group-item-action">
                            <?= htmlspecialchars($section['section']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Journal Info -->
    <?php if ($journal): ?>
        <div class="card">
            <div class="card-header bg-dark text-white">
                <i class="fas fa-info-circle"></i> Tentang Jurnal
            </div>
            <div class="card-body small">
                <?php if ($journal['logo']): ?>
                    <img src="<?= baseUrl('uploads/images/' . $journal['logo']) ?>" 
                         alt="Logo" class="img-fluid mb-2" style="max-height: 80px;">
                <?php endif; ?>
                <p><?= truncateText($journal['description'] ?? '', 150) ?></p>
                
                <?php if ($journal['issn']): ?>
                    <p><strong>ISSN:</strong> <?= htmlspecialchars($journal['issn']) ?></p>
                <?php endif; ?>
                
                <?php if ($journal['email']): ?>
                    <p><strong>Email:</strong> <a href="mailto:<?= htmlspecialchars($journal['email']) ?>">
                        <?= htmlspecialchars($journal['email']) ?></a>
                    </p>
                <?php endif; ?>
                
                <?php if ($journal['phone']): ?>
                    <p><strong>Telepon:</strong> <?= htmlspecialchars($journal['phone']) ?></p>
                <?php endif; ?>
                
                <?php if ($journal['address']): ?>
                    <p><strong>Alamat:</strong> <?= nl2br(htmlspecialchars($journal['address'])) ?></p>
                <?php endif; ?>
                
                <hr>
                <div class="text-center">
                    <span class="badge badge-primary">
                        <i class="fas fa-file-alt"></i> <?= $articleCount ?> Artikel
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>