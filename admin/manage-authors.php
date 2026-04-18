<?php
// admin/manage-authors.php — Author CRUD with clean simple validation
require_once 'includes/config.php';
admin_auth();

$page_title = 'Manage Authors';
$errors     = [];
$old        = ['name' => '', 'email' => '', 'bio' => ''];

// ── Validate author name: letters + spaces only ───────────
function validateAuthorName(string $name): string {
    if ($name === '')           return 'Author name is required.';
    if (strlen($name) < 3)     return 'Name must be at least 3 characters.';
    if (strlen($name) > 150)   return 'Name must not exceed 150 characters.';
    if (preg_match('/[0-9]/', $name))       return 'Numbers are not allowed in author name.';
    if (preg_match('/[^A-Za-z ]/', $name))  return 'Special characters are not allowed. Use letters and spaces only.';
    if (!preg_match('/^[A-Za-z]+( [A-Za-z]+)*$/', $name)) return 'Only letters (A-Z) and single spaces between words are allowed.';
    return '';
}

// ── Validate email: proper format ─────────────────────────
function validateEmail(string $email): string {
    if ($email === '') return '';  // optional field
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  return 'Please enter a valid email (e.g. user@gmail.com).';
    if (!preg_match('/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/', $email)) return 'Invalid email format. Example: user@gmail.com';
    return '';
}

// ── DELETE ────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $chk = $pdo->prepare("SELECT COUNT(*) FROM tblbooks WHERE author_id=?");
    $chk->execute([$id]);
    if ($chk->fetchColumn()) {
        set_flash('danger', 'Cannot delete: author has books assigned.');
    } else {
        $pdo->prepare("DELETE FROM tblauthors WHERE id=?")->execute([$id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Deleted Author', 'tblauthors', $id, '');
        set_flash('success', 'Author deleted.');
    }
    header('Location: manage-authors.php'); exit;
}

// ── ADD ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_author'])) {
    verify_csrf();
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio   = trim($_POST['bio']   ?? '');
    $old   = compact('name', 'email', 'bio');

    $nameErr  = validateAuthorName($name);
    $emailErr = validateEmail($email);
    if ($nameErr)  $errors['name']  = $nameErr;
    if ($emailErr) $errors['email'] = $emailErr;

    if (empty($errors)) {
        // Duplicate check
        $dup = $pdo->prepare("SELECT id FROM tblauthors WHERE LOWER(name)=LOWER(?)");
        $dup->execute([$name]);
        if ($dup->rowCount() > 0) { $errors['name'] = "Author \"$name\" already exists."; }
    }

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO tblauthors(name,email,bio) VALUES(?,?,?)")
            ->execute([$name, $email ?: null, $bio]);
        audit_log($pdo, $_SESSION['admin_id'], 'Added Author', 'tblauthors', (int)$pdo->lastInsertId(), $name);
        set_flash('success', "Author \"$name\" added successfully.");
        header('Location: manage-authors.php'); exit;
    }
}

// ── EDIT ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_author'])) {
    verify_csrf();
    $id    = (int)$_POST['id'];
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio   = trim($_POST['bio']   ?? '');
    $old   = compact('name', 'email', 'bio');

    $nameErr  = validateAuthorName($name);
    $emailErr = validateEmail($email);
    if ($nameErr)  $errors['name']  = $nameErr;
    if ($emailErr) $errors['email'] = $emailErr;

    if (empty($errors)) {
        $dup = $pdo->prepare("SELECT id FROM tblauthors WHERE LOWER(name)=LOWER(?) AND id!=?");
        $dup->execute([$name, $id]);
        if ($dup->rowCount() > 0) $errors['name'] = "Author \"$name\" already exists.";
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE tblauthors SET name=?,email=?,bio=?,updated_at=NOW() WHERE id=?")
            ->execute([$name, $email ?: null, $bio, $id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Updated Author', 'tblauthors', $id, $name);
        set_flash('success', 'Author updated successfully.');
        header('Location: manage-authors.php'); exit;
    }
    $editing_err = $id;
}

// ── LOAD DATA ─────────────────────────────────────────────
$authors = $pdo->query("
    SELECT a.*, COUNT(b.id) AS book_count
    FROM tblauthors a LEFT JOIN tblbooks b ON b.author_id = a.id
    GROUP BY a.id ORDER BY a.name
")->fetchAll();

$editing = null;
if (isset($_GET['edit']) || isset($editing_err)) {
    $editId  = isset($editing_err) ? $editing_err : (int)$_GET['edit'];
    $stmt    = $pdo->prepare("SELECT * FROM tblauthors WHERE id=?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    if (!empty($old['name'])) {
        $editing->name  = $old['name'];
        $editing->email = $old['email'];
        $editing->bio   = $old['bio'];
    }
}

include 'includes/header.php';
?>

<style>
/* Simple inline error style only */
.err-msg {
  color: #c0392b;
  font-size: .8rem;
  margin-top: .3rem;
  display: flex;
  align-items: center;
  gap: .3rem;
}
.err-input { border-color: #c0392b !important; }
.ok-input  { border-color: #2e7d54 !important; }
</style>

<div class="page-header">
  <div class="page-header-left">
    <h2>Manage Authors</h2>
    <div class="breadcrumb">Library › Authors</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">

  <!-- FORM -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><?= $editing ? 'Edit Author' : 'Add New Author' ?></span>
      <?php if ($editing): ?>
      <a href="manage-authors.php" class="btn btn-sm btn-outline">Cancel</a>
      <?php endif; ?>
    </div>
    <div class="card-body">

      <form method="POST" id="authorForm" novalidate>
        <?= csrf_field() ?>
        <?php if ($editing): ?>
        <input type="hidden" name="id" value="<?= $editing->id ?>">
        <?php endif; ?>

        <!-- Author Name -->
        <div class="form-group">
          <label class="form-label">Author Name <span class="req">*</span></label>
          <input type="text"
                 name="name"
                 id="authorName"
                 class="form-control <?= isset($errors['name']) ? 'err-input' : '' ?>"
                 placeholder="e.g. William Shakespeare"
                 value="<?= clean($editing?->name ?? $old['name'] ?? '') ?>"
                 maxlength="150"
                 autocomplete="off"
                 required>
          <!-- PHP error -->
          <?php if (isset($errors['name'])): ?>
          <div class="err-msg"><i class="fa fa-circle-exclamation"></i> <?= clean($errors['name']) ?></div>
          <?php endif; ?>
          <!-- JS live error -->
          <div id="nameErr" class="err-msg" style="display:none"></div>
          <div class="form-hint">Only letters and spaces. No numbers or symbols.</div>
        </div>

        <!-- Email -->
        <div class="form-group">
          <label class="form-label">Email <span style="font-size:.75rem;color:var(--text-muted)">(optional)</span></label>
          <input type="text"
                 name="email"
                 id="authorEmail"
                 class="form-control <?= isset($errors['email']) ? 'err-input' : '' ?>"
                 placeholder="e.g. author@gmail.com"
                 value="<?= clean($editing?->email ?? $old['email'] ?? '') ?>"
                 maxlength="120"
                 autocomplete="off">
          <!-- PHP error -->
          <?php if (isset($errors['email'])): ?>
          <div class="err-msg"><i class="fa fa-circle-exclamation"></i> <?= clean($errors['email']) ?></div>
          <?php endif; ?>
          <!-- JS live error -->
          <div id="emailErr" class="err-msg" style="display:none"></div>
          <div class="form-hint">Format: username@domain.com</div>
        </div>

        <!-- Bio -->
        <div class="form-group">
          <label class="form-label">Bio <span style="font-size:.75rem;color:var(--text-muted)">(optional)</span></label>
          <textarea name="bio" class="form-control" rows="3"
                    placeholder="Short biography..."><?= clean($editing?->bio ?? $old['bio'] ?? '') ?></textarea>
        </div>

        <button type="submit" name="<?= $editing ? 'edit_author' : 'add_author' ?>" class="btn btn-primary">
          <i class="fa fa-<?= $editing ? 'save' : 'plus' ?>"></i>
          <?= $editing ? 'Save Changes' : 'Add Author' ?>
        </button>
      </form>

    </div>
  </div>

  <!-- TABLE -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">All Authors (<?= count($authors) ?>)</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Name</th><th>Email</th><th>Books</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php $cnt = 1; foreach ($authors as $a): ?>
        <tr>
          <td><?= $cnt++ ?></td>
          <td style="font-weight:600"><?= clean($a->name) ?></td>
          <td style="font-size:.82rem;color:var(--text-muted)"><?= $a->email ? clean($a->email) : '—' ?></td>
          <td><span class="badge badge-gold"><?= $a->book_count ?></span></td>
          <td>
            <div class="table-actions">
              <a href="?edit=<?= $a->id ?>" class="btn btn-sm btn-primary" title="Edit"><i class="fa fa-edit"></i></a>
              <button onclick="confirmDelete('manage-authors.php?delete=<?= $a->id ?>','<?= addslashes($a->name) ?>')"
                      class="btn btn-sm btn-danger" title="Delete"><i class="fa fa-trash"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($authors)): ?>
        <tr><td colspan="5" class="text-center text-muted" style="padding:2rem">No authors found.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php
$extra_js = <<<'JS'
<script>
var nameField  = document.getElementById('authorName');
var emailField = document.getElementById('authorEmail');
var nameErrEl  = document.getElementById('nameErr');
var emailErrEl = document.getElementById('emailErr');

// ── Author name: letters + spaces only ───────────────────
nameField.addEventListener('input', function() {
  var val = this.value;
  var msg = '';

  if (val.length > 0) {
    if (/[0-9]/.test(val))        msg = 'Numbers are not allowed in author name.';
    else if (/[^A-Za-z ]/.test(val)) msg = 'Special characters are not allowed.';
    else if (/  /.test(val))      msg = 'Multiple spaces are not allowed.';
  }

  if (msg) {
    nameErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> ' + msg;
    nameErrEl.style.display = 'flex';
    nameField.classList.add('err-input');
    nameField.classList.remove('ok-input');
  } else if (val.length >= 3) {
    nameErrEl.style.display = 'none';
    nameField.classList.remove('err-input');
    nameField.classList.add('ok-input');
  } else {
    nameErrEl.style.display = 'none';
    nameField.classList.remove('err-input', 'ok-input');
  }
});

// ── Block numbers and special chars on keypress ───────────
nameField.addEventListener('keypress', function(e) {
  var ch = String.fromCharCode(e.which);
  if (!/^[A-Za-z ]$/.test(ch)) e.preventDefault();
});

// ── Email: valid format only ──────────────────────────────
emailField.addEventListener('blur', function() {
  var val = this.value.trim();
  if (!val) {
    emailErrEl.style.display = 'none';
    emailField.classList.remove('err-input', 'ok-input');
    return;
  }
  var ok = /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/.test(val);
  if (!ok) {
    var msg = 'Invalid email.';
    if (!val.includes('@'))              msg = 'Email must contain @ symbol.';
    else if (val.split('@')[1] && !val.split('@')[1].includes('.')) msg = 'Email must have a domain (e.g. gmail.com).';
    else if (val.endsWith('.') || val.includes('@.')) msg = 'Invalid email format.';
    emailErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> ' + msg;
    emailErrEl.style.display = 'flex';
    emailField.classList.add('err-input');
    emailField.classList.remove('ok-input');
  } else {
    emailErrEl.style.display = 'none';
    emailField.classList.remove('err-input');
    emailField.classList.add('ok-input');
  }
});

// ── Form submit check ─────────────────────────────────────
document.getElementById('authorForm').addEventListener('submit', function(e) {
  var name  = nameField.value.trim();
  var email = emailField.value.trim();
  var stop  = false;

  if (!name) {
    nameErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> Author name is required.';
    nameErrEl.style.display = 'flex';
    nameField.classList.add('err-input');
    stop = true;
  } else if (!/^[A-Za-z]+( [A-Za-z]+)*$/.test(name)) {
    nameErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> Only letters and spaces allowed.';
    nameErrEl.style.display = 'flex';
    nameField.classList.add('err-input');
    stop = true;
  }

  if (email && !/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/.test(email)) {
    emailErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> Please enter a valid email.';
    emailErrEl.style.display = 'flex';
    emailField.classList.add('err-input');
    stop = true;
  }

  if (stop) e.preventDefault();
});
</script>
JS;
include 'includes/footer.php';
?>
