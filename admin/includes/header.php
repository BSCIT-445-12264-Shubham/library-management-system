<?php
// admin/includes/header.php — Admin panel header + sidebar
$admin_page = basename($_SERVER['PHP_SELF'], '.php');

// Unread notifications count
$unreadCount = 0;
try {
    $unreadCount = $pdo->query("SELECT COUNT(*) FROM tbl_notifications WHERE user_type='admin' AND is_read=0")->fetchColumn();
} catch (Exception $e) {}

// Books not returned (overdue)
$overdueCount = 0;
try {
    $overdueCount = $pdo->query("SELECT COUNT(*) FROM tblissuedbookdetails WHERE return_status=0 AND due_date < NOW()")->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= isset($page_title) ? clean($page_title) . ' — ' : '' ?>Admin | <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= ADMIN_URL ?>/assets/css/admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <?php if (isset($extra_head)) echo $extra_head; ?>
</head>
<body>

<!-- ── Sidebar ──────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon">L</div>
    <div class="sidebar-logo-text">
      <?= APP_NAME ?>
      <small>Admin Panel</small>
    </div>
  </div>

  <div class="sidebar-admin">
    <div class="sidebar-admin-avatar">
      <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 2)) ?>
    </div>
    <div>
      <div class="sidebar-admin-name"><?= clean($_SESSION['admin_name'] ?? 'Admin') ?></div>
      <div class="sidebar-admin-role"><?= ucfirst($_SESSION['admin_role'] ?? 'admin') ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="sidebar-section">Main</div>
    <a href="<?= ADMIN_URL ?>/dashboard.php" class="sidebar-link <?= $admin_page==='dashboard' ? 'active' : '' ?>">
      <i class="fa fa-gauge"></i> Dashboard
    </a>

    <div class="sidebar-section">Library</div>
    <a href="<?= ADMIN_URL ?>/manage-books.php" class="sidebar-link <?= $admin_page==='manage-books' ? 'active' : '' ?>">
      <i class="fa fa-book"></i> Manage Books
    </a>
    <a href="<?= ADMIN_URL ?>/manage-authors.php" class="sidebar-link <?= $admin_page==='manage-authors' ? 'active' : '' ?>">
      <i class="fa fa-user-pen"></i> Authors
    </a>
    <a href="<?= ADMIN_URL ?>/manage-categories.php" class="sidebar-link <?= $admin_page==='manage-categories' ? 'active' : '' ?>">
      <i class="fa fa-tags"></i> Categories
    </a>

    <div class="sidebar-section">Circulation</div>
    <a href="<?= ADMIN_URL ?>/issue-book.php" class="sidebar-link <?= $admin_page==='issue-book' ? 'active' : '' ?>">
      <i class="fa fa-right-from-bracket"></i> Issue Book
    </a>
    <a href="<?= ADMIN_URL ?>/manage-issued-books.php" class="sidebar-link <?= $admin_page==='manage-issued-books' ? 'active' : '' ?>">
      <i class="fa fa-list-check"></i> Issued Books
      <?php if ($overdueCount > 0): ?>
      <span class="sidebar-badge"><?= $overdueCount ?></span>
      <?php endif; ?>
    </a>
    <a href="<?= ADMIN_URL ?>/fine-config.php" class="sidebar-link <?= $admin_page==='fine-config' ? 'active' : '' ?>">
      <i class="fa fa-indian-rupee-sign"></i> Fine Config
    </a>

    <div class="sidebar-section">Users</div>
    <a href="<?= ADMIN_URL ?>/manage-students.php" class="sidebar-link <?= $admin_page==='manage-students' ? 'active' : '' ?>">
      <i class="fa fa-users"></i> Students
    </a>
    <a href="<?= ADMIN_URL ?>/student-history.php" class="sidebar-link <?= $admin_page==='student-history' ? 'active' : '' ?>">
      <i class="fa fa-clock-rotate-left"></i> Student History
    </a>

    <div class="sidebar-section">Reports</div>
    <a href="<?= ADMIN_URL ?>/reports.php" class="sidebar-link <?= $admin_page==='reports' ? 'active' : '' ?>">
      <i class="fa fa-chart-bar"></i> Reports
    </a>

    <div class="sidebar-section">Settings</div>
    <a href="<?= ADMIN_URL ?>/admin-profile.php" class="sidebar-link <?= $admin_page==='admin-profile' ? 'active' : '' ?>">
      <i class="fa fa-gear"></i> Profile & Password
    </a>
    <a href="<?= ADMIN_URL ?>/audit-log.php" class="sidebar-link <?= $admin_page==='audit-log' ? 'active' : '' ?>">
      <i class="fa fa-scroll"></i> Audit Log
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= ADMIN_URL ?>/logout.php" class="sidebar-link" style="border-left:none;color:rgba(255,255,255,.5)">
      <i class="fa fa-right-from-bracket"></i> Logout
    </a>
  </div>
</aside>

<!-- ── Main wrap ─────────────────────────────────────────── -->
<div class="main-wrap">
  <header class="topbar">
    <div style="display:flex;align-items:center;gap:1rem">
      <button class="topbar-btn" id="sidebarToggle" onclick="toggleSidebar()">
        <i class="fa fa-bars"></i>
      </button>
      <span class="topbar-title"><?= isset($page_title) ? clean($page_title) : 'Dashboard' ?></span>
    </div>
    <div class="topbar-right">
      <a href="<?= APP_URL ?>/listed-books.php" class="topbar-btn" title="View Site" target="_blank">
        <i class="fa fa-arrow-up-right-from-square"></i>
      </a>
      <a href="<?= ADMIN_URL ?>/manage-issued-books.php" class="topbar-btn" title="Overdue Books">
        <i class="fa fa-bell"></i>
        <?php if ($overdueCount > 0): ?><span class="topbar-dot"></span><?php endif; ?>
      </a>
      <a href="<?= ADMIN_URL ?>/admin-profile.php" class="topbar-btn" title="Profile">
        <i class="fa fa-user"></i>
      </a>
    </div>
  </header>

  <!-- Flash message -->
  <?php $flash = get_flash(); if ($flash): ?>
  <div style="padding:.6rem 2rem;background:<?= $flash['type']==='success' ? '#f0fdf4' : '#fef2f2' ?>">
    <div class="alert alert-<?= clean($flash['type']) ?>" style="margin:0">
      <i class="fa fa-<?= $flash['type']==='success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
      <?= clean($flash['msg']) ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="content-area">
