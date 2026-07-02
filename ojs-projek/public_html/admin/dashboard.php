<?php
// =============================================
// FILE: admin/dashboard.php
// Dashboard admin
// =============================================

require_once '../config.php';
requireRole('admin');

// Statistik
$totalUsers = Database::getInstance()->fetchOne("SELECT COUNT(*) as total FROM users")['total'] ?? 0;
$totalArticles = Database::getInstance()->fetchOne("SELECT COUNT(*) as total FROM articles WHERE status = 'published'")['total'] ?? 0;
$totalSubmissions = Database::getInstance()->fetchOne("SELECT COUNT(*) as total FROM submissions")['total'] ?? 0;
$totalPending = Database::getInstance()->fetchOne("SELECT COUNT(*) as total FROM submissions WHERE status IN ('submitted', 'review')")['total'] ?? 0;

// Chart data: submissions per bulan (6 bulan terakhir)
$chartData = Database::getInstance()->fetchAll("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
    FROM submissions
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");

$pageTitle = 'Dashboard Admin';
include '../templates/header.php';
?>

<div class="row">
    <!-- Statistik Cards -->
    <div class="col-md-3 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-users"></i> Total Users</h5>
                <h2 class="mb-0"><?= $totalUsers ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-newspaper"></i> Published</h5>
                <h2 class="mb-0"><?= $totalArticles ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-file-alt"></i> Submissions</h5>
                <h2 class="mb-0"><?= $totalSubmissions ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-clock"></i> Pending</h5>
                <h2 class="mb-0"><?= $totalPending ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Submissions -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list"></i> Submissions Terbaru
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $submissions = findAll('submissions', 'status != ? ORDER BY created_at DESC LIMIT 10', ['draft']);
                        foreach ($submissions as $sub):
                            $author = findOne('users', 'user_id = ?', [$sub['user_id']]);
                        ?>
                            <tr>
                                <td><?= htmlspecialchars(truncateText($sub['title'], 40)) ?></td>
                                <td><?= htmlspecialchars(($author['first_name'] ?? '') . ' ' . ($author['last_name'] ?? '')) ?></td>
                                <td><?= getStatusBadge($sub['status']) ?></td>
                                <td><?= formatDate($sub['created_at']) ?></td>
                                <td>
                                    <a href="<?= baseUrl('admin/submission.php?id=' . $sub['sub_id']) ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada submission</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions & Chart -->
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header">
                <i class="fas fa-bolt"></i> Aksi Cepat
            </div>
            <div class="card-body">
                <div class="list-group">
                    <a href="<?= baseUrl('admin/users.php') ?>" class="list-group-item list-group-item-action">
                        <i class="fas fa-users text-primary"></i> Kelola Users
                    </a>
                    <a href="<?= baseUrl('admin/issues.php') ?>" class="list-group-item list-group-item-action">
                        <i class="fas fa-calendar text-success"></i> Kelola Issues
                    </a>
                    <a href="<?= baseUrl('admin/setting.php') ?>" class="list-group-item list-group-item-action">
                        <i class="fas fa-cog text-warning"></i> Pengaturan
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Chart sederhana -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-bar"></i> Submissions (6 Bulan)
            </div>
            <div class="card-body">
                <?php if ($chartData): ?>
                    <?php foreach ($chartData as $data): ?>
                        <div class="mb-2">
                            <span class="font-weight-bold"><?= $data['month'] ?></span>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?= min(100, $data['count'] * 10) ?>%">
                                    <?= $data['count'] ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center">Belum ada data</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>
