<?php
// =============================================
// FILE: author/submit.php
// Halaman submit artikel untuk author
// =============================================

require_once '../config.php';

// Cek login dan role
requireRole('author');

$journal = getActiveJournal();
if (!$journal) {
    setFlashMessage('error', 'Tidak ada jurnal aktif');
    redirect(baseUrl());
}

// Proses submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $abstract = sanitizeInput($_POST['abstract'] ?? '');
    $keywords = sanitizeInput($_POST['keywords'] ?? '');
    $section = sanitizeInput($_POST['section'] ?? 'Articles');
    
    // Validasi
    if (empty($title) || empty($abstract)) {
        setFlashMessage('error', 'Judul dan abstrak harus diisi');
    } else {
        // Upload file
        $filePath = '';
        if (isset($_FILES['article_file']) && $_FILES['article_file']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile(
                $_FILES['article_file'],
                UPLOAD_DIR . 'articles/',
                ['pdf', 'doc', 'docx']
            );
            if ($uploadResult['success']) {
                $filePath = $uploadResult['filename'];
            } else {
                setFlashMessage('error', $uploadResult['message']);
                redirect($_SERVER['REQUEST_URI']);
            }
        }
        
        // Simpan submission
        $data = [
            'journal_id' => $journal['journal_id'],
            'user_id' => $_SESSION['user_id'],
            'section' => $section,
            'title' => $title,
            'abstract' => $abstract,
            'keywords' => $keywords,
            'file_path' => $filePath,
            'status' => 'submitted'
        ];
        
        $subId = create('submissions', $data);
        
        if ($subId) {
            logActivity($_SESSION['user_id'], 'submit_article', "Submitted article: {$title}");
            setFlashMessage('success', 'Artikel berhasil disubmit! Menunggu review dari editor.');
            redirect(baseUrl('author/submissions.php'));
        } else {
            setFlashMessage('error', 'Gagal menyimpan artikel');
        }
    }
}

$pageTitle = 'Submit Artikel';
include '../templates/header.php';
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="fas fa-upload"></i> Submit Artikel</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="title">Judul Artikel <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" 
                               placeholder="Masukkan judul artikel" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="section">Section</label>
                        <select class="form-control" id="section" name="section">
                            <option value="Articles">Articles</option>
                            <option value="Reviews">Reviews</option>
                            <option value="Case Reports">Case Reports</option>
                            <option value="Short Communications">Short Communications</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="abstract">Abstrak <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="abstract" name="abstract" rows="5" 
                                  placeholder="Tulis abstrak artikel (minimal 150 kata)" required></textarea>
                        <small class="form-text text-muted">Minimal 150 kata, maksimal 300 kata.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="keywords">Kata Kunci</label>
                        <input type="text" class="form-control" id="keywords" name="keywords" 
                               placeholder="Pisahkan dengan koma (contoh: pendidikan, teknologi, inovasi)">
                    </div>
                    
                    <div class="form-group">
                        <label for="article_file">File Artikel <span class="text-danger">*</span></label>
                        <div class="upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                            <p class="mb-0">Klik atau drag file untuk upload</p>
                            <small class="text-muted">Format: PDF, DOC, DOCX (Max 5MB)</small>
                            <input type="file" class="form-control-file d-none" id="article_file" name="article_file" 
                                   accept=".pdf,.doc,.docx" required>
                        </div>
                        <div id="fileInfo" class="mt-2 d-none">
                            <div class="alert alert-info">
                                <i class="fas fa-file"></i> <span id="fileName">-</span>
                                <button type="button" class="close" id="removeFile">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Dengan mengirimkan artikel ini, Anda menyatakan bahwa artikel ini adalah karya asli dan belum pernah dipublikasikan sebelumnya.
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-block">
                        <i class="fas fa-paper-plane"></i> Submit Artikel
                    </button>
                    <a href="<?= baseUrl('author/submissions.php') ?>" class="btn btn-secondary btn-block">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extraJS = "
<script>
$(document).ready(function() {
    // Upload area click
    $('#uploadArea').click(function() {
        $('#article_file').click();
    });
    
    // File selected
    $('#article_file').change(function() {
        if (this.files.length > 0) {
            var file = this.files[0];
            $('#fileName').text(file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)');
            $('#fileInfo').removeClass('d-none');
            $('#uploadArea').addClass('d-none');
        }
    });
    
    // Remove file
    $('#removeFile').click(function() {
        $('#article_file').val('');
        $('#fileInfo').addClass('d-none');
        $('#uploadArea').removeClass('d-none');
    });
    
    // Drag and drop
    var uploadArea = document.getElementById('uploadArea');
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        var files = e.dataTransfer.files;
        if (files.length > 0) {
            $('#article_file')[0].files = files;
            $('#article_file').trigger('change');
        }
    });
});
</script>
";
include '../templates/footer.php';
?>