<?php
// admin/logout.php
require_once dirname(__DIR__) . '/includes/config.php';
if (!empty($_SESSION['admin_id'])) {
    audit_log($pdo, $_SESSION['admin_id'], 'Admin Logout', 'admin', $_SESSION['admin_id'], '');
}
session_destroy();
header('Location: index.php'); exit;
