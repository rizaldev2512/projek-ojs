<?php
// =============================================
// FILE: admin/index.php
// Redirect ke dashboard admin
// =============================================

require_once '../config.php';
requireRole('admin');

// Redirect ke dashboard
redirect(baseUrl('admin/dashboard.php'));
?>