    </main>
    
    <footer class="bg-dark text-light mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-book-open"></i> <?= SITE_NAME ?></h5>
                    <p class="text-muted small">
                        Jurnal peer-review terbuka yang menerbitkan artikel ilmiah berkualitas.
                    </p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?= baseUrl() ?>" class="text-muted">Home</a></li>
                        <li><a href="<?= baseUrl('reader/archive.php') ?>" class="text-muted">Arsip</a></li>
                        <li><a href="<?= baseUrl('about.php') ?>" class="text-muted">About</a></li>
                        <li><a href="<?= baseUrl('contact.php') ?>" class="text-muted">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact</h5>
                    <ul class="list-unstyled text-muted small">
                        <li><i class="fas fa-envelope"></i> <?= ADMIN_EMAIL ?></li>
                        <li><i class="fas fa-globe"></i> <?= $_SERVER['HTTP_HOST'] ?></li>
                    </ul>
                </div>
            </div>
            <hr class="bg-secondary">
            <p class="text-center text-muted small mb-0">
                &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
            </p>
        </div>
    </footer>
    
    <!-- jQuery, Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?= baseUrl('assets/js/script.js') ?>"></script>
    
    <?php if (isset($extraJS)): ?>
        <?= $extraJS ?>
    <?php endif; ?>
</body>
</html>