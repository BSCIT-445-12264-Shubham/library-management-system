<?php
// admin/includes/config.php — Admin-side config (loads global config)
require_once dirname(__DIR__, 2) . '/includes/config.php';

// Admin auth guard
function admin_auth(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . ADMIN_URL . '/index.php'); exit;
    }
}

// Get fine config from DB
function get_fine_config(PDO $pdo): object {
    $row = $pdo->query("SELECT * FROM tbl_fine_config LIMIT 1")->fetch();
    return $row ?: (object)['fine_per_day' => DEFAULT_FINE_PER_DAY, 'issue_days' => DEFAULT_ISSUE_DAYS];
}
