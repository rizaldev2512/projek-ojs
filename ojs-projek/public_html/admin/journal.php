<?php
// =============================================
// FILE: admin/journals.php
// Manajemen jurnal
// =============================================

require_once '../config.php';
requireRole('admin');

// Proses tambah/update jurnal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $path = sanitizeInput($_POST['path'] ?? '');
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $issn = sanitizeInput($_POST['issn'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? 'active');
        
        $data = [
            'title' => $title,
            'description' => $description,
            'issn' => $issn,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'status' => $status
        ];
        
        // Upload logo
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile(
                $_FILES['logo'],
                UPLOAD_DIR . 'images/',
                ['jpg', 'jpeg', 'png', 'gif', 'svg']
            );
            if ($uploadResult['success']) {
                $data['logo'] = $uploadResult['filename'];
            }
        }
        
        if ($action === 'add') {
            $data['path'] = $path;
            
            // Cek duplikat path
            $existing = findOne('journals', 'path = ?', [$path]);
            if ($existing) {
                setFlashMessage('error', 'Path jurnal sudah digunakan');
                redirect(baseUrl('admin/journals.php'));
            }
            
            $journalId = create('journals', $data);
            if ($journalId) {
                logActivity($_SESSION['user_id'], 'add_journal', "Added journal: $title");
                setFlashMessage('success', 'Jurnal berhasil ditambahkan');
            } else {
                setFlashMessage('error', 'Gagal menambahkan jurnal');
            }
        } else {
            $journalId = (int)($_POST['journal_id'] ?? 0);
            $updated = update('journals', $data, 'journal_id = ?', [$journalId]);
            if ($updated) {
                logActivity($_SESSION['user_id'], 'edit_journal', "Edited journal ID: $journalId");
                setFlashMessage('success', 'Jurnal berhasil diupdate');
            } else {
                setFlashMessage('error', 'Gagal mengupdate jurnal');
            }
        }
        redirect(baseUrl('admin/journals.php'));
    }
    
    elseif ($action === 'delete') {
        $journalId = (int)($_POST['journal_id'] ?? 0);
        
        // Cek apakah ada submission di jurnal ini
        $submissions = findAll('submissions', 'journal_id = ?', [$journalId]);
        if ($submissions) {
            setFlashMessage('error', 'Tidak bisa menghapus jurnal karena masih ada submission');
        } else {
            $deleted = delete('journals', 'journal_id = ?', [$journalId]);
            if ($deleted) {
                logActivity($_SESSION['user_id'], 'delete_journal', "Deleted journal ID: $journalId");
                setFlashMessage('success', 'Jurnal berhasil dihapus');
            } else {
                setFlashMessage('error', 'Gagal menghapus jurnal');
            }
        }
        redirect(baseUrl('admin/journals.php'));
    }
}

// Ambil semua jurnal
$journals = findAll('journals', '1=1 ORDER BY created_at DESC');

// Ambil jurnal untuk edit
$editJournal = null;
if (isset($_GET['edit'])) {
    $editJournal = findOne('journals', 'journal_id = ?', [(int)$_GET['edit']]);
}

$pageTitle = 'Manajemen Jurnal';
include '../templates/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-book"></i> Manajemen Jurnal</h4>
        <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalJournal">
            <i class="fas fa-plus"></i> Tambah Jurnal
        </button>
    </div>
    <div class="card-body">
        <?php if ($journals): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Logo</th>
                            <th>Nama Jurnal</th>
                            <th>Path</th>
                            <th>ISSN</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($journals as $journal): ?>
                            <tr>
                                <td>
                                    <?php if ($journal['logo']): ?>
                                        <img src="<?= baseUrl('uploads/images/' . $journal['logo']) ?>" 
                                             alt="Logo" style="max-width: 50px; max-height: 50px;">
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($journal['title']) ?></strong></td>
                                <td><code><?= htmlspecialchars($journal['path']) ?></code></td>
                                <td><?= htmlspecialchars($journal['issn'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($journal['email'] ?? '-') ?></td>
                                <td>
                                    <?php if ($journal['status'] === 'active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="editJournal(<?= $journal['journal_id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($journal['status'] === 'active'): ?>
                                        <a href="<?= baseUrl() ?>" target="_blank" class="btn btn-sm btn-success">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-danger" onclick="deleteJournal(<?= $journal['journal_id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                <p class="text-muted">Belum ada jurnal. Tambahkan jurnal baru!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit Jurnal -->
<div class="modal fade" id="modalJournal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fas fa-plus"></i> Tambah Jurnal</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="journal_id" id="editJournalId" value="0">
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="title">Nama Jurnal <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   placeholder="Nama jurnal" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="path">Path Jurnal <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="path" name="path" 
                                   placeholder="contoh: jurnal-utama" required>
                            <small class="form-text text-muted">URL: <?= baseUrl() ?><strong id="pathPreview">jurnal-utama</strong></small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Deskripsi singkat jurnal"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="issn">ISSN</label>
                            <input type="text" class="form-control" id="issn" name="issn" 
                                   placeholder="1234-5678">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="info@jurnal.com">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="phone">Telepon</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   placeholder="021-1234567">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Alamat</label>
                        <textarea class="form-control" id="address" name="address" rows="2" 
                                  placeholder="Alamat institusi"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="active">Aktif</option>
                                <option value="inactive">Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="logo">Logo</label>
                            <input type="file" class="form-control-file" id="logo" name="logo" 
                                   accept="image/*">
                            <small class="form-text text-muted">Format: JPG, PNG, SVG (Max 2MB)</small>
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
// Preview path
$('#path').on('keyup', function() {
    var val = $(this).val() || 'jurnal-utama';
    $('#pathPreview').text(val);
});

// Edit journal
function editJournal(id) {
    $.get('" . baseUrl('admin/get_journal.php') . "?id=' + id, function(data) {
        if (data.success) {
            $('#modalTitle').html('<i class=\"fas fa-edit\"></i> Edit Jurnal');
            $('#formAction').val('edit');
            $('#editJournalId').val(data.journal.journal_id);
            $('#title').val(data.journal.title);
            $('#path').val(data.journal.path);
            $('#pathPreview').text(data.journal.path);
            $('#description').val(data.journal.description);
            $('#issn').val(data.journal.issn);
            $('#email').val(data.journal.email);
            $('#phone').val(data.journal.phone);
            $('#address').val(data.journal.address);
            $('#status').val(data.journal.status);
            $('#modalJournal').modal('show');
        }
    });
}

// Delete journal
function deleteJournal(id) {
    if (confirm('Yakin ingin menghapus jurnal ini?')) {
        $('<form>', {
            method: 'POST',
            action: ''
        }).append($('<input>', {
            name: 'action',
            value: 'delete'
        })).append($('<input>', {
            name: 'journal_id',
            value: id
        })).appendTo('body').submit();
    }
}

// Reset modal
$('#modalJournal').on('hidden.bs.modal', function() {
    $('#modalTitle').html('<i class=\"fas fa-plus\"></i> Tambah Jurnal');
    $('#formAction').val('add');
    $('#editJournalId').val(0);
    $('#title').val('');
    $('#path').val('');
    $('#pathPreview').text('jurnal-utama');
    $('#description').val('');
    $('#issn').val('');
    $('#email').val('');
    $('#phone').val('');
    $('#address').val('');
    $('#status').val('active');
    $('#logo').val('');
});
</script>
";

include '../templates/footer.php';
?>