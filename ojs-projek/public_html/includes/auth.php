<?php
// =============================================
// FILE: includes/auth.php
// Autentikasi user
// =============================================

function login($username, $password) {
    $user = findOne('users', 'username = ? OR email = ?', [$username, $username]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'Username atau password salah'];
    }
    
    if (!$user['is_active']) {
        return ['success' => false, 'message' => 'Akun Anda tidak aktif'];
    }
    
    // Cek password (support MD5 untuk backward compatibility)
    if ($user['password'] === md5($password) || verifyPassword($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        
        logActivity($user['user_id'], 'login', 'User logged in');
        
        return ['success' => true, 'user' => $user];
    }
    
    return ['success' => false, 'message' => 'Username atau password salah'];
}

function logout() {
    if (isLoggedIn()) {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    }
    session_destroy();
    return true;
}

function register($data) {
    // Validasi
    if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
        return ['success' => false, 'message' => 'Semua field harus diisi'];
    }
    
    if (!validateEmail($data['email'])) {
        return ['success' => false, 'message' => 'Email tidak valid'];
    }
    
    if (!validatePassword($data['password'])) {
        return ['success' => false, 'message' => 'Password minimal 6 karakter'];
    }
    
    // Cek duplikat
    $existing = findOne('users', 'username = ? OR email = ?', [$data['username'], $data['email']]);
    if ($existing) {
        return ['success' => false, 'message' => 'Username atau email sudah terdaftar'];
    }
    
    // Simpan user
    $userData = [
        'username' => $data['username'],
        'email' => $data['email'],
        'password' => hashPassword($data['password']),
        'role' => $data['role'] ?? 'reader',
        'first_name' => $data['first_name'] ?? '',
        'last_name' => $data['last_name'] ?? '',
        'affiliation' => $data['affiliation'] ?? ''
    ];
    
    $userId = create('users', $userData);
    
    if ($userId) {
        logActivity($userId, 'register', 'New user registered');
        return ['success' => true, 'user_id' => $userId];
    }
    
    return ['success' => false, 'message' => 'Gagal registrasi'];
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
        redirect(baseUrl('login.php'));
    }
}

function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        setFlashMessage('error', 'Anda tidak memiliki akses ke halaman ini');
        redirect(baseUrl());
    }
}

function isCurrentUser($userId) {
    return isLoggedIn() && $_SESSION['user_id'] == $userId;
}
?>