<?php
// =============================================
// FILE: admin/users.php
// Manajemen user
// =============================================

require_once '../config.php';
requireRole('admin');

// Proses tambah/update/delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? 'reader');
        $first_name = sanitizeInput($_POST['first_name'] ?? '');
        $last_name = sanitizeInput($_POST['last_name'] ?? '');
        $affiliation = sanitizeInput($_POST['affiliation'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $data = [
            'email' => $email,
            'role' => $role,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'affiliation' => $affiliation,
            'is_active' => $is_active
        ];
        
        if ($action === 'add') {
            // Validasi password
            if (empty($password) || $password !== $confirm_password) {
                setFlashMessage('error', 'Password tidak cocok atau kosong');
                redirect(baseUrl('admin/users.php'));
            }
            $data['username'] = $username;
            $data['password'] = hashPassword($password);
            
            // Cek duplikat
            $existing = findOne('users', 'username = ? OR email = ?', [$username, $email]);
            if ($existing) {
                setFlashMessage('error', 'Username atau email sudah digunakan');
                redirect(baseUrl('admin/users.php'));
            }
            
            $userId = create('users', $data);
            if ($userId) {
                logActivity($_SESSION['user_id'], 'add_user', "Added user: $username");
                setFlashMessage('success', 'User berhasil ditambahkan');
            } else {
                setFlashMessage('error', 'Gagal menambahkan user');
            }
        } else {
            $userId = (int)($_POST['user_id'] ?? 0);
            
            // Update password jika diisi
            if (!empty($password)) {
                if ($password !== $confirm_password) {
                    setFlashMessage('error', 'Password tidak cocok');
                    redirect(baseUrl('admin/users.php'));
                }
                $data['password'] = hashPassword($password);
            }
            
            $updated = update('users', $data, 'user_id = ?', [$userId]);
            if ($updated) {
                logActivity($_SESSION['user_id'], 'edit_user', "Edited user ID: $userId");
                setFlashMessage('success', 'User berhasil diupdate');
            } else {
                setFlashMessage('error', 'Gagal mengupdate user');
            }
        }
        redirect(baseUrl('admin/users.php'));
    }
    
    elseif ($action === 'delete') {
        $userId = (int)($_POST['user_id'] ?? 0);
        
        // Cek jangan hapus diri sendiri
        if ($userId == $_SESSION['user_id']) {
            setFlashMessage('error', 'Tidak bisa menghapus akun sendiri');
        } else {
            $deleted = delete('users', 'user_id = ?', [$userId]);
            if ($deleted) {
                logActivity($_SESSION['user_id'], 'delete_user', "Deleted user ID: $userId");
                setFlashMessage('success', 'User berhasil dihapus');
            } else {
                setFlashMessage('error', 'Gagal menghapus user');
            }
        }
        redirect(baseUrl('admin/users.php'));
    }
}

// Ambil semua users
$users = findAll('users', '1=1 ORDER BY created_at DESC');

// Ambil user untuk edit
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = findOne('users', 'user_id = ?', [(int)$_GET['edit']]);
}

$pageTitle = 'Manajemen Users';
include '../templates/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-users"></i> Manajemen Users</h4>
        <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalUser">
            <i class="fas fa-plus"></i> Tambah User
        </button>
    </div>
    <div class="card-body">
        <?php if ($users): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['user_id'] ?></td>
                                <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                                <td><?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'editor' ? 'warning' : ($user['role'] === 'reviewer' ? 'info' : ($user['role'] === 'author' ? 'success' : 'secondary'))) ?>">
                                        <?= ucfirst($user['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="editUser(<?= $user['user_id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?= $user['user_id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <p class="text-muted">Belum ada user terdaftar.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit User -->
<div class="modal fade" id="modalUser" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fas fa-plus"></i> Tambah User</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="user_id" id="editUserId" value="0">
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="username">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Username" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="Email" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="first_name">Nama Depan</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   placeholder="Nama depan">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="last_name">Nama Belakang</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   placeholder="Nama belakang">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="affiliation">Afiliasi</label>
                        <input type="text" class="form-control" id="affiliation" name="affiliation" 
                               placeholder="Institusi/Universitas">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="role">Role <span class="text-danger">*</span></label>
                            <select class="form-control" id="role" name="role" required>
                                <option value="reader">Reader</option>
                                <option value="author">Author</option>
                                <option value="reviewer">Reviewer</option>
                                <option value="editor">Editor</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="is_active">Status</label>
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                                <label class="form-check-label" for="is_active">Aktif</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="border-top pt-3 mt-3">
                        <h6>Password</h6>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Minimal 6 karakter">
                                <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah password</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="confirm_password">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Ulangi password">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJS = "
<script>
// Edit user
function editUser(id) {
    $.get('" . baseUrl('admin/get_user.php') . "?id=' + id, function(data) {
        if (data.success) {
            $('#modalTitle').html('<i class=\"fas fa-edit\"></i> Edit User');
            $('#formAction').val('edit');
            $('#editUserId').val(data.user.user_id);
            $('#username').val(data.user.username);
            $('#email').val(data.user.email);
            $('#first_name').val(data.user.first_name);
            $('#last_name').val(data.user.last_name);
            $('#affiliation').val(data.user.affiliation);
            $('#role').val(data.user.role);
            $('#is_active').prop('checked', data.user.is_active == 1);
            $('#password').val('');
            $('#confirm_password').val('');
            $('#modalUser').modal('show');
        }
    });
}

// Delete user
function deleteUser(id) {
    if (confirm('Yakin ingin menghapus user ini?')) {
        $('<form>', {
            method: 'POST',
            action: ''
        }).append($('<input>', {
            name: 'action',
            value: 'delete'
        })).append($('<input>', {
            name: 'user_id',
            value: id
        })).appendTo('body').submit();
    }
}

// Reset modal
$('#modalUser').on('hidden.bs.modal', function() {
    $('#modalTitle').html('<i class=\"fas fa-plus\"></i> Tambah User');
    $('#formAction').val('add');
    $('#editUserId').val(0);
    $('#username').val('');
    $('#email').val('');
    $('#first_name').val('');
    $('#last_name').val('');
    $('#affiliation').val('');
    $('#role').val('reader');
    $('#is_active').prop('checked', true);
    $('#password').val('');
    $('#confirm_password').val('');
});
</script>
";

include '../templates/footer.php';
?>