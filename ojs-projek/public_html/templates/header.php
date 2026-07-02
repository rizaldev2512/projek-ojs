<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= SITE_NAME ?></title>
    
    <!-- Bootstrap 4 -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
    
    <?php if (isset($extraCSS)): ?>
        <?= $extraCSS ?>
    <?php endif; ?>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?= baseUrl() ?>">
                <i class="fas fa-book-open"></i> <?= SITE_NAME ?>
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= baseUrl() ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= baseUrl('reader/archive.php') ?>">Arsip</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isEditor()): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
                                    <i class="fas fa-tasks"></i> Management
                                </a>
                                <div class="dropdown-menu">
                                    <a class="dropdown-item" href="<?= baseUrl('admin/dashboard.php') ?>">
                                        <i class="fas fa-dashboard"></i> Dashboard
                                    </a>
                                    <a class="dropdown-item" href="<?= baseUrl('admin/submissions.php') ?>">
                                        <i class="fas fa-file-alt"></i> Submissions
                                    </a>
                                    <a class="dropdown-item" href="<?= baseUrl('admin/users.php') ?>">
                                        <i class="fas fa-users"></i> Users
                                    </a>
                                    <a class="dropdown-item" href="<?= baseUrl('admin/issues.php') ?>">
                                        <i class="fas fa-calendar"></i> Issues
                                    </a>
                                </div>
                            </li>
                        <?php endif; ?>
                        <?php if (isAuthor()): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
                                    <i class="fas fa-pen"></i> Author
                                </a>
                                <div class="dropdown-menu">
                                    <a class="dropdown-item" href="<?= baseUrl('author/submit.php') ?>">
                                        <i class="fas fa-upload"></i> Submit Artikel
                                    </a>
                                    <a class="dropdown-item" href="<?= baseUrl('author/submissions.php') ?>">
                                        <i class="fas fa-list"></i> Submissions
                                    </a>
                                </div>
                            </li>
                        <?php endif; ?>
                        <?php if (isReviewer()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= baseUrl('reviewer/') ?>">
                                    <i class="fas fa-check-double"></i> Review
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['username']) ?>
                                <span class="badge badge-light"><?= ucfirst($_SESSION['user_role']) ?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="<?= baseUrl('profile.php') ?>">
                                    <i class="fas fa-user"></i> Profile
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-danger" href="<?= baseUrl('logout.php') ?>">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= baseUrl('login.php') ?>">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= baseUrl('register.php') ?>">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <main class="container mt-4">
        <?php displayFlash(); ?>