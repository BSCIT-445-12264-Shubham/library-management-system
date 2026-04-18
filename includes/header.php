<?php
// includes/header.php — User-side header
$isLoggedIn  = !empty($_SESSION['student_id']);
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? clean($page_title) . ' — ' : '' ?><?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<nav class="lib-navbar">
  <a class="lib-logo" href="<?= APP_URL ?>/">
    <i class="fa-solid fa-book-open-reader" style="color:var(--gold)"></i>
    <?= APP_NAME ?><span> Library</span>
  </a>

  <div class="lib-nav-links">
    <a href="<?= APP_URL ?>/" class="<?= $current_page==='index' ? 'active' : '' ?>">
      <i class="fa fa-house"></i> Home
    </a>
    <a href="<?= APP_URL ?>/listed-books.php" class="<?= $current_page==='listed-books' ? 'active' : '' ?>">
      <i class="fa fa-books"></i> Browse Books
    </a>
    <?php if ($isLoggedIn): ?>
      <a href="<?= APP_URL ?>/dashboard.php" class="<?= $current_page==='dashboard' ? 'active' : '' ?>">
        <i class="fa fa-gauge"></i> Dashboard
      </a>
      <a href="<?= APP_URL ?>/issued-books.php" class="<?= $current_page==='issued-books' ? 'active' : '' ?>">
        <i class="fa fa-bookmark"></i> My Books
      </a>
    <?php endif; ?>
  </div>

  <div class="lib-nav-user">
    <?php if ($isLoggedIn): ?>
      <a href="<?= APP_URL ?>/my-profile.php" style="color:inherit;display:flex;align-items:center;gap:.5rem">
        <img src="<?= APP_URL ?>/assets/img/<?= clean($_SESSION['profile_pic'] ?? 'default.png') ?>"
             class="avatar" alt="Profile"
             onerror="this.src='<?= APP_URL ?>/assets/img/default.png'">
        <span style="font-size:.85rem"><?= clean($_SESSION['student_name'] ?? '') ?></span>
      </a>
      <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm" style="background:rgba(255,255,255,.12);color:#fff">
        <i class="fa fa-right-from-bracket"></i> Logout
      </a>
    <?php else: ?>
      <a href="<?= APP_URL ?>/index.php" class="btn btn-sm btn-outline" style="border-color:rgba(255,255,255,.3);color:#fff">Login</a>
      <a href="<?= APP_URL ?>/signup.php" class="btn btn-sm btn-gold">Register</a>
    <?php endif; ?>
  </div>
</nav>

<?php
// Show flash messages globally
$flash = get_flash();
if ($flash): ?>
<div style="padding:.75rem 2rem;background:<?= $flash['type']==='success' ? '#f0fdf4' : '#fef2f2' ?>">
  <div class="alert alert-<?= clean($flash['type']) ?>" style="max-width:1200px;margin:0 auto">
    <i class="fa fa-<?= $flash['type']==='success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
    <?= clean($flash['msg']) ?>
  </div>
</div>
<?php endif; ?>
