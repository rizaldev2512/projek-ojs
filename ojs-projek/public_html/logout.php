<?php
// =============================================
// FILE: logout.php
// Proses logout
// =============================================

require_once 'config.php';

logout();
setFlashMessage('success', 'Anda telah logout');
redirect(baseUrl());
?>