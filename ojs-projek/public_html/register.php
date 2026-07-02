<?php
// =============================================
// FILE: register.php
// Halaman registrasi user
// =============================================

require_once 'config.php';

if (isLoggedIn()) {
    redirect(baseUrl());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => sanitizeInput($_POST['username'] ?? ''),
        'email' => sanitizeInput($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'first_name' => sanitizeInput($_POST['first_name'] ?? ''),
        'last_name' => sanitizeInput($_POST['last_name'] ?? ''),
        'affiliation' => sanitizeInput($_POST['affiliation'] ?? ''),
        'role' => 'author' // Default role
    ];
    
    // Validasi
    if ($data['password'] !== $data['confirm_password']) {
        setFlashMessage('error', 'Password dan konfirmasi password tidak cocok');
    } else {
        unset($data['confirm_password']);
        $result = register($data);
        if ($result['success']) {
            setFlashMessage('success', 'Registrasi berhasil! Silakan login.');
            redirect(baseUrl('login.php'));
        } else {
            setFlashMessage('error', $result['message']);
        }
    }
}

$pageTitle = 'Register';
include 'templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="fas fa-user-plus"></i> Registrasi</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="first_name">Nama Depan</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   placeholder="Nama depan" value="<?= $_POST['first_name'] ?? '' ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="last_name">Nama Belakang</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   placeholder="Nama belakang" value="<?= $_POST['last_name'] ?? '' ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Pilih username" required value="<?= $_POST['username'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="Email aktif" required value="<?= $_POST['email'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="affiliation">Afiliasi (Institusi)</label>
                        <input type="text" class="form-control" id="affiliation" name="affiliation" 
                               placeholder="Nama institusi/universitas" value="<?= $_POST['affiliation'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Minimal 6 karakter" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="Ulangi password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-block">
                        <i class="fas fa-user-plus"></i> Daftar
                    </button>
                </form>
                <hr>
                <p class="text-center mb-0">
                    Sudah punya akun? <a href="<?= baseUrl('login.php') ?>">Login di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php
include 'templates/footer.php';
?>