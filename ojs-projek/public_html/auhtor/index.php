<?php
// =============================================
// FILE: author/index.php
// Dashboard author - redirect ke submissions
// =============================================

require_once '../config.php';
requireRole('author');

// Redirect ke submissions
redirect(baseUrl('author/submissions.php'));
?>