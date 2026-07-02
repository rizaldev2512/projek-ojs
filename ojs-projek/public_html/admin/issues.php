<?php
// =============================================
// FILE: admin/issues.php
// Manajemen issues (volume & nomor)
// =============================================

require_once '../config.php';
requireRole('admin');

$journal = getActiveJournal();
if (!$journal) {
    setFlashMessage('error', 'Tidak ada jurnal aktif');
    redirect(baseUrl());
}

$journalId = $journal['journal_id'];

// Proses tambah issue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $volume = sanitizeInput($_POST['volume'] ?? '');
        $number = sanitizeInput($_POST['number'] ?? '');
        $year = sanitizeInput($_POST['year'] ?? date('Y'));
        $title = sanitizeInput($_POST['title'] ?? '');
        $date_published = sanitizeInput($_POST['date_published'] ?? date('Y-m-d'));
        $status = sanitizeInput($_POST['status'] ?? 'unpublished');
        
        // Cek duplikat
        $existing = findOne('issues', 'journal_id = ? AND volume = ? AND number = ?', [$journalId, $volume, $number]);
        if ($existing) {
            setFlashMessage('error', 'Volume dan nomor sudah ada');
        } else {
            $data = [
                'journal_id' => $journalId,
                'volume' => $volume,
                'number' => $number,
                'year' => $year,
                'title' => $title,
                'date_published' => $date_published,
                'status' => $status
            ];
            
            // Upload cover image
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadFile(
                    $_FILES['cover_image'],
                    UPLOAD_DIR . 'images/',
                    ['jpg', 'jpeg', 'png', 'gif']
                );
                if ($uploadResult['success']) {
                    $data['cover_image'] = $uploadResult['filename'];
                }
            }
            
            $issueId = create('issues', $data);
            if ($issueId) {
                logActivity($_SESSION['user_id'], 'add_issue', "Added issue: Volume $volume No. $number");
                setFlashMessage('success', 'Issue berhasil ditambahkan');
            } else {
                setFlashMessage('error', 'Gagal menambahkan issue');
            }
        }
        redirect(baseUrl('admin/issues.php'));
    }
    
    elseif ($action === 'edit') {
        $issueId = (int)($_POST['issue_id'] ?? 0);
        $volume = sanitizeInput($_POST['volume'] ?? '');
        $number = sanitizeInput($_POST['number'] ?? '');
        $year = sanitizeInput($_POST['year'] ?? date('Y'));
        $title = sanitizeInput($_POST['title'] ?? '');
        $date_published = sanitizeInput($_POST['date_published'] ?? date('Y-m-d'));
        $status = sanitizeInput($_POST['status'] ?? 'unpublished');
        
        $data = [
            'volume' => $volume,
            'number' => $number,
            'year' => $year,
            'title' => $title,
            'date_published' => $date_published,
            'status' => $status
        ];
        
        // Upload cover image
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile(
                $_FILES['cover_image'],
                UPLOAD_DIR . 'images/',
                ['jpg', 'jpeg', 'png', 'gif']
            );
            if ($uploadResult['success']) {
                $data['cover_image'] = $uploadResult['filename'];
            }
        }
        
        $updated = update('issues', $data, 'issue_id = ? AND journal_id = ?', [$issueId, $journalId]);
        if ($updated) {
            logActivity($_SESSION['user_id'], 'edit_issue', "Edited issue ID: $issueId");
            setFlashMessage('success', 'Issue berhasil diupdate');
        } else {
            setFlashMessage('error', 'Gagal mengupdate issue');
        }
        redirect(baseUrl('admin/issues.php'));
    }
    
    elseif ($action === 'delete') {
        $issueId = (int)($_POST['issue_id'] ?? 0);
        
        // Cek apakah ada artikel di issue ini
        $articles = findAll('articles', 'issue_id = ?', [$issueId]);
        if ($articles) {
            setFlashMessage('error', 'Tidak bisa menghapus issue karena masih ada artikel di dalamnya');
        } else {
            $deleted = delete('issues', 'issue_id = ? AND journal_id = ?', [$issueId, $journalId]);
            if ($deleted) {
                logActivity($_SESSION['user_id'], 'delete_issue', "Deleted issue ID: $issueId");
                setFlashMessage('success', 'Issue berhasil dihapus');
            } else {
                setFlashMessage('error', 'Gagal menghapus issue');
            }
        }
        redirect(baseUrl('admin/issues.php'));
    }
    
    elseif ($action === 'publish') {
        $issueId = (int)($_POST['issue_id'] ?? 0);
        $updated = update('issues', ['status' => 'published'], 'issue_id = ? AND journal_id = ?', [$issueId, $journalId]);
        if ($updated) {
            logActivity($_SESSION['user_id'], 'publish_issue', "Published issue ID: $issueId");
            setFlashMessage('success', 'Issue berhasil dipublikasikan');
        } else {
            setFlashMessage('error', 'Gagal mempublikasikan issue');
        }
        redirect(baseUrl('admin/issues.php'));
    }
}

// Ambil semua issues
$issues = findAll('issues', 'journal_id = ? ORDER BY year DESC, volume DESC, number DESC', [$journalId]);

// Ambil issue untuk edit (jika ada parameter)
$editIssue = null;
if (isset($_GET['edit'])) {
    $editIssue = findOne('issues', 'issue_id = ? AND journal_id = ?', [(int)$_GET['edit'], $journalId]);
}

$pageTitle = 'Manajemen Issues';
include '../templates/header.php';
?>

<div class="card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-calendar"></i> Manajemen Issues</h4>
        <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalIssue">
            <i class="fas fa-plus"></i> Tambah Issue
        </button>
    </div>
    <div class="card-body">
        <?php if ($issues): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Volume</th>
                            <th>Nomor</th>
                            <th>Tahun</th>
                            <th>Judul</th>
                            <th>Tanggal Terbit</th>
                            <th>Status</th>
                            <th>Cover</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($issues as $issue): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($issue['volume']) ?></strong></td>
                                <td><?= htmlspecialchars($issue['number']) ?></td>
                                <td><?= htmlspecialchars($issue['year']) ?></td>
                                <td><?= htmlspecialchars($issue['title'] ?? '-') ?></td>
                                <td><?= $issue['date_published'] ? formatDate($issue['date_published']) : '-' ?></td>
                                <td>
                                    <?php if ($issue['status'] === 'published'): ?>
                                        <span class="badge badge-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($issue['cover_image']): ?>
                                        <img src="<?= baseUrl('uploads/images/' . $issue['cover_image']) ?>" 
                                             alt="Cover" style="max-width: 50px; max-height: 50px;">
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="editIssue(<?= $issue['issue_id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($issue['status'] !== 'published'): ?>
                                        <button class="btn btn-sm btn-success" onclick="publishIssue(<?= $issue['issue_id'] ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-danger" onclick="deleteIssue(<?= $issue['issue_id'] ?>)">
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
                <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                <p class="text-muted">Belum ada issue. Tambahkan issue baru!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit Issue -->
<div class="modal fade" id="modalIssue" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fas fa-plus"></i> Tambah Issue</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="issue_id" id="editIssueId" value="0">
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="volume">Volume <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="volume" name="volume" 
                                   placeholder="Contoh: 1, 2, 3" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="number">Nomor <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="number" name="number" 
                                   placeholder="Contoh: 1, 2, 3" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="title">Judul Issue</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               placeholder="Judul issue (opsional)">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="year">Tahun <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="year" name="year" 
                                   value="<?= date('Y') ?>" min="2000" max="<?= date('Y') + 1 ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="date_published">Tanggal Terbit</label>
                            <input type="date" class="form-control" id="date_published" name="date_published" 
                                   value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select class="form-control" id="status" name="status">
                            <option value="unpublished">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cover_image">Cover Image</label>
                        <input type="file" class="form-control-file" id="cover_image" name="cover_image" 
                               accept="image/*">
                        <small class="form-text text-muted">Format: JPG, PNG, GIF (Max 2MB)</small>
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
// Edit issue
function editIssue(id) {
    // Ambil data issue via AJAX
    $.get('" . baseUrl('admin/get_issue.php') . "?id=' + id, function(data) {
        if (data.success) {
            $('#modalTitle').html('<i class=\"fas fa-edit\"></i> Edit Issue');
            $('#formAction').val('edit');
            $('#editIssueId').val(data.issue.issue_id);
            $('#volume').val(data.issue.volume);
            $('#number').val(data.issue.number);
            $('#title').val(data.issue.title);
            $('#year').val(data.issue.year);
            $('#date_published').val(data.issue.date_published);
            $('#status').val(data.issue.status);
            $('#modalIssue').modal('show');
        }
    });
}

// Publish issue
function publishIssue(id) {
    if (confirm('Publikasikan issue ini?')) {
        $('<form>', {
            method: 'POST',
            action: ''
        }).append($('<input>', {
            name: 'action',
            value: 'publish'
        })).append($('<input>', {
            name: 'issue_id',
            value: id
        })).appendTo('body').submit();
    }
}

// Delete issue
function deleteIssue(id) {
    if (confirm('Yakin ingin menghapus issue ini?')) {
        $('<form>', {
            method: 'POST',
            action: ''
        }).append($('<input>', {
            name: 'action',
            value: 'delete'
        })).append($('<input>', {
            name: 'issue_id',
            value: id
        })).appendTo('body').submit();
    }
}

// Reset modal saat ditutup
$('#modalIssue').on('hidden.bs.modal', function() {
    $('#modalTitle').html('<i class=\"fas fa-plus\"></i> Tambah Issue');
    $('#formAction').val('add');
    $('#editIssueId').val(0);
    $('#volume').val('');
    $('#number').val('');
    $('#title').val('');
    $('#year').val('" . date('Y') . "');
    $('#date_published').val('" . date('Y-m-d') . "');
    $('#status').val('unpublished');
    $('#cover_image').val('');
});
</script>
";

include '../templates/footer.php';
?>