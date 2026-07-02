<?php
// =============================================
// FILE: login.php
// Halaman login
// =============================================

require_once 'config.php';

// Jika sudah login, redirect ke home
if (isLoggedIn()) {
    redirect(baseUrl());
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($username) || empty($password)) {
        setFlashMessage('error', 'Username dan password harus diisi');
    } else {
        $result = login($username, $password);
        if ($result['success']) {
            setFlashMessage('success', 'Selamat datang, ' . $_SESSION['user_name'] . '!');
            
            // Redirect ke halaman sebelumnya atau home
            $redirect = $_SESSION['redirect_to'] ?? baseUrl();
            unset($_SESSION['redirect_to']);
            redirect($redirect);
        } else {
            setFlashMessage('error', $result['message']);
        }
    }
}

$pageTitle = 'Login';
include 'templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0 text-center">
                    <i class="fas fa-sign-in-alt"></i> Login
                </h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username atau Email</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                            </div>
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Masukkan username atau email" required autofocus
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            </div>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Masukkan password" required>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">Ingat Saya</label>
                        </div>
                        <a href="<?= baseUrl('forgot-password.php') ?>" class="text-muted small">
                            Lupa Password?
                        </a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <hr>
                
                <p class="text-center mb-0">
                    Belum punya akun? <a href="<?= baseUrl('register.php') ?>">Daftar di sini</a>
                </p>
            </div>
        </div>
        
        <!-- Demo Account -->
        <div class="card mt-3">
            <div class="card-header bg-secondary text-white">
                <i class="fas fa-info-circle"></i> Akun Demo
            </div>
            <div class="card-body small">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Admin:</strong><br>
                        <code>admin / admin123</code>
                    </div>
                    <div class="col-md-6">
                        <strong>Author:</strong><br>
                        <code>author / author123</code>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6">
                        <strong>Reviewer:</strong><br>
                        <code>reviewer / reviewer123</code>
                    </div>
                    <div class="col-md-6">
                        <strong>Editor:</strong><br>
                        <code>editor / editor123</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraJS = "
<script>
$(document).ready(function() {
    // Toggle password visibility
    $('#togglePassword').click(function() {
        var password = $('#password');
        var type = password.attr('type') === 'password' ? 'text' : 'password';
        password.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
});
</script>
";

include 'templates/footer.php';
?>
