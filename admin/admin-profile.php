<?php
// admin/admin-profile.php — Admin profile and password change
require_once 'includes/config.php';
admin_auth();

$page_title = 'My Profile';

$admin = $pdo->prepare("SELECT * FROM admin WHERE id=?");
$admin->execute([$_SESSION['admin_id']]); $admin = $admin->fetch();

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    verify_csrf();
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if (!$name || !$email) { set_flash('danger','Name and email are required.'); }
    else {
        $pdo->prepare("UPDATE admin SET full_name=?,email=?,updated_at=NOW() WHERE id=?")->execute([$name,$email,$_SESSION['admin_id']]);
        $_SESSION['admin_name'] = $name;
        audit_log($pdo,$_SESSION['admin_id'],'Updated Admin Profile','admin',$_SESSION['admin_id'],'');
        set_flash('success','Profile updated.');
    }
    header('Location: admin-profile.php'); exit;
}

// Change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    verify_csrf();
    $old  = $_POST['old_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';
    $conf = $_POST['confirm_password'] ?? '';
    if (md5($old) !== $admin->password) { set_flash('danger','Current password is incorrect.'); }
    elseif (strlen($new) < 8)                     { set_flash('danger','New password min 8 chars.'); }
    elseif ($new !== $conf)                        { set_flash('danger','Passwords do not match.'); }
    else {
        $hashed = md5($new);
        $pdo->prepare("UPDATE admin SET password=? WHERE id=?")->execute([$hashed,$_SESSION['admin_id']]);
        audit_log($pdo,$_SESSION['admin_id'],'Changed Admin Password','admin',$_SESSION['admin_id'],'');
        set_flash('success','Password changed successfully.');
    }
    header('Location: admin-profile.php'); exit;
}

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left"><h2>Admin Profile</h2></div>
</div>

<div class="grid-2" style="align-items:start">
  <!-- Update profile -->
  <div class="card">
    <div class="card-header"><span class="card-title">Profile Details</span></div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control" value="<?= clean($admin->full_name) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email <span class="req">*</span></label>
          <input type="email" name="email" class="form-control" value="<?= clean($admin->email) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Username (read-only)</label>
          <input type="text" class="form-control" value="<?= clean($admin->username) ?>" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <input type="text" class="form-control" value="<?= ucfirst($admin->role) ?>" disabled>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary"><i class="fa fa-save"></i> Save Profile</button>
      </form>
    </div>
  </div>

  <!-- Change password -->
  <div class="card">
    <div class="card-header"><span class="card-title">Change Password</span></div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Current Password</label>
          <input type="password" name="old_password" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" required>
          <div class="form-hint">Minimum 8 characters</div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" name="change_password" class="btn btn-danger"><i class="fa fa-lock"></i> Update Password</button>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
