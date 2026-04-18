<?php
// admin/index.php — Admin login
require_once dirname(__DIR__) . '/includes/config.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && md5($password) === $admin->password) {
            $_SESSION['admin_id']   = $admin->id;
            $_SESSION['admin_name'] = $admin->full_name;
            $_SESSION['admin_role'] = $admin->role;
            $_SESSION['admin_user'] = $admin->username;
            audit_log($pdo, $admin->id, 'Admin Login', 'admin', $admin->id, 'Logged in from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
            set_flash('success', 'Welcome back, ' . $admin->full_name . '!');
            header('Location: dashboard.php'); exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= ADMIN_URL ?>/assets/css/admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body { background: linear-gradient(135deg,#0d1b2a 0%,#1e3a5f 100%); display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; }
    .login-box { background:#fff; border-radius:16px; padding:2.75rem; width:100%; max-width:400px; box-shadow:0 24px 60px rgba(0,0,0,.35); }
    .login-logo { text-align:center; margin-bottom:2rem; }
    .login-logo .icon { width:60px;height:60px;background:var(--sidebar-bg);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto .75rem;font-size:1.5rem;color:var(--gold); }
    .login-logo h2 { font-family:var(--font-head);font-size:1.6rem;color:var(--sidebar-bg); }
    .login-logo p { font-size:.82rem;color:var(--text-muted);margin-top:.2rem; }
  </style>
</head>
<body>
<div class="login-box">
  <div class="login-logo">
    <div class="icon"><i class="fa fa-shield-halved"></i></div>
    <h2><?= APP_NAME ?> Admin</h2>
    <p>Admin Panel</p>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-danger"><i class="fa fa-circle-exclamation"></i> <?= clean($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control" placeholder="admin"
             value="<?= clean($_POST['username'] ?? '') ?>" autofocus required>
    </div>
    <div class="form-group">
      <label class="form-label" style="display:flex;justify-content:space-between">
        Password
        <a href="<?= APP_URL ?>/user-forgot-password.php" style="font-weight:400;color:var(--gold);font-size:.78rem">Forgot?</a>
      </label>
      <div style="position:relative">
        <input type="password" name="password" id="pw" class="form-control" placeholder="••••••••" required>
        <button type="button" onclick="var f=document.getElementById('pw');f.type=f.type==='password'?'text':'password'" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted)"><i class="fa fa-eye"></i></button>
      </div>
    </div>
    <button type="submit" name="login" class="btn btn-primary w-100" style="width:100%;justify-content:center;padding:.75rem;margin-top:.5rem">
      <i class="fa fa-right-to-bracket"></i> Sign In
    </button>
  </form>
  <p style="text-align:center;margin-top:1.5rem;font-size:.82rem">
    <a href="<?= APP_URL ?>/index.php" style="color:var(--text-muted)"><i class="fa fa-arrow-left"></i> Back to Student Portal</a>
  </p>
  <p style="text-align:center;margin-top:.5rem;font-size:.75rem;color:var(--text-muted)">
    Default: admin / Admin@123
  </p>
</div>
</body>
</html>
