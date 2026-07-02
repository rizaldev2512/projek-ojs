<?php
// =============================================
// FILE: admin/settings.php
// Pengaturan website
// =============================================

require_once '../config.php';
requireRole('admin');

// Proses update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'site_title' => sanitizeInput($_POST['site_title'] ?? ''),
        'site_description' => sanitizeInput($_POST['site_description'] ?? ''),
        'site_email' => sanitizeInput($_POST['site_email'] ?? ''),
        'timezone' => sanitizeInput($_POST['timezone'] ?? 'Asia/Jakarta'),
        'language' => sanitizeInput($_POST['language'] ?? 'id'),
        'items_per_page' => (int)($_POST['items_per_page'] ?? 10),
        'maintenance_mode' => sanitizeInput($_POST['maintenance_mode'] ?? '0')
    ];
    
    foreach ($settings as $key => $value) {
        // Cek apakah setting sudah ada
        $existing = findOne('settings', 'setting_key = ?', [$key]);
        if ($existing) {
            update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        } else {
            create('settings', ['setting_key' => $key, 'setting_value' => $value]);
        }
    }
    
    // Upload logo
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile(
            $_FILES['site_logo'],
            UPLOAD_DIR . 'images/',
            ['jpg', 'jpeg', 'png', 'gif', 'svg']
        );
        if ($uploadResult['success']) {
            $existing = findOne('settings', 'setting_key = ?', ['site_logo']);
            if ($existing) {
                update('settings', ['setting_value' => $uploadResult['filename']], 'setting_key = ?', ['site_logo']);
            } else {
                create('settings', ['setting_key' => 'site_logo', 'setting_value' => $uploadResult['filename']]);
            }
        }
    }
    
    logActivity($_SESSION['user_id'], 'update_settings', 'Updated website settings');
    setFlashMessage('success', 'Pengaturan berhasil diupdate');
    redirect(baseUrl('admin/settings.php'));
}

// Ambil semua settings
$settings = [];
$settingsData = findAll('settings');
foreach ($settingsData as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$pageTitle = 'Pengaturan Website';
include '../templates/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h4 class="mb-0"><i class="fas fa-cog"></i> Pengaturan Website</h4>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="border-bottom pb-2">Informasi Website</h5>
                    
                    <div class="form-group">
                        <label for="site_title">Judul Website <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="site_title" name="site_title" 
                               value="<?= htmlspecialchars($settings['site_title'] ?? SITE_NAME) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_description">Deskripsi</label>
                        <textarea class="form-control" id="site_description" name="site_description" rows="3"><?= htmlspecialchars($settings['site_description'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_email">Email</label>
                        <input type="email" class="form-control" id="site_email" name="site_email" 
                               value="<?= htmlspecialchars($settings['site_email'] ?? ADMIN_EMAIL) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="site_logo">Logo Website</label>
                        <input type="file" class="form-control-file" id="site_logo" name="site_logo" 
                               accept="image/*">
                        <small class="form-text text-muted">Format: JPG, PNG, SVG (Max 2MB)</small>
                        <?php if (isset($settings['site_logo']) && $settings['site_logo']): ?>
                            <div class="mt-2">
                                <img src="<?= baseUrl('uploads/images/' . $settings['site_logo']) ?>" 
                                     alt="Logo" style="max-width: 150px; max-height: 100px;">
                                <p class="text-muted small">Logo saat ini</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h5 class="border-bottom pb-2">Konfigurasi Sistem</h5>
                    
                    <div class="form-group">
                        <label for="timezone">Zona Waktu</label>
                        <select class="form-control" id="timezone" name="timezone">
                            <option value="Asia/Jakarta" <?= ($settings['timezone'] ?? '') === 'Asia/Jakarta' ? 'selected' : '' ?>>Asia/Jakarta (WIB)</option>
                            <option value="Asia/Makassar" <?= ($settings['timezone'] ?? '') === 'Asia/Makassar' ? 'selected' : '' ?>>Asia/Makassar (WITA)</option>
                            <option value="Asia/Jayapura" <?= ($settings['timezone'] ?? '') === 'Asia/Jayapura' ? 'selected' : '' ?>>Asia/Jayapura (WIT)</option>
                            <option value="Asia/Singapore" <?= ($settings['timezone'] ?? '') === 'Asia/Singapore' ? 'selected' : '' ?>>Asia/Singapore</option>
                            <option value="Asia/Kuala_Lumpur" <?= ($settings['timezone'] ?? '') === 'Asia/Kuala_Lumpur' ? 'selected' : '' ?>>Asia/Kuala Lumpur</option>
                            <option value="Asia/Bangkok" <?= ($settings['timezone'] ?? '') === 'Asia/Bangkok' ? 'selected' : '' ?>>Asia/Bangkok</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="language">Bahasa</label>
                        <select class="form-control" id="language" name="language">
                            <option value="id" <?= ($settings['language'] ?? '') === 'id' ? 'selected' : '' ?>>Bahasa Indonesia</option>
                            <option value="en" <?= ($settings['language'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="items_per_page">Artikel per Halaman</label>
                        <input type="number" class="form-control" id="items_per_page" name="items_per_page" 
                               value="<?= htmlspecialchars($settings['items_per_page'] ?? 10) ?>" min="5" max="50">
                    </div>
                    
                    <div class="form-group">
                        <label for="maintenance_mode">Mode Maintenance</label>
                        <select class="form-control" id="maintenance_mode" name="maintenance_mode">
                            <option value="0" <?= ($settings['maintenance_mode'] ?? '0') === '0' ? 'selected' : '' ?>>Normal</option>
                            <option value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'selected' : '' ?>>Maintenance (Hanya Admin)</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Informasi Sistem -->
<div class="card mt-4">
    <div class="card-header bg-secondary text-white">
        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Sistem</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr>
                        <td><strong>PHP Version</strong></td>
                        <td><?= PHP_VERSION ?></td>
                    </tr>
                    <tr>
                        <td><strong>Database</strong></td>
                        <td>MySQL <?= db()->getAttribute(PDO::ATTR_SERVER_VERSION) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Server</strong></td>
                        <td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr>
                        <td><strong>Upload Max Size</strong></td>
                        <td><?= ini_get('upload_max_filesize') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Memory Limit</strong></td>
                        <td><?= ini_get('memory_limit') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Max Execution Time</strong></td>
                        <td><?= ini_get('max_execution_time') ?> detik</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>