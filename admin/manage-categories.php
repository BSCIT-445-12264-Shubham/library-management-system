<?php
// admin/manage-categories.php — Category CRUD with clean simple validation
require_once 'includes/config.php';
admin_auth();

$page_title = 'Manage Categories';
$errors     = [];
$old        = ['name' => '', 'description' => ''];

// ── Validate category name: letters only ──────────────────
function validateCategoryName(string $name): string {
    if ($name === '')          return 'Category name is required.';
    if (strlen($name) < 3)    return 'Name must be at least 3 characters.';
    if (strlen($name) > 100)  return 'Name must not exceed 100 characters.';
    if (preg_match('/[0-9]/', $name))      return 'Numbers are not allowed in category name.';
    if (preg_match('/[^A-Za-z]/', $name))  return 'Only letters (A-Z) are allowed. No spaces or symbols.';
    return '';
}

// ── DELETE ────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $chk = $pdo->prepare("SELECT COUNT(*) FROM tblbooks WHERE cat_id=?");
    $chk->execute([$id]);
    if ($chk->fetchColumn()) {
        set_flash('danger', 'Cannot delete: category has books assigned.');
    } else {
        $pdo->prepare("DELETE FROM tblcategory WHERE id=?")->execute([$id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Deleted Category', 'tblcategory', $id, '');
        set_flash('success', 'Category deleted.');
    }
    header('Location: manage-categories.php'); exit;
}

// ── TOGGLE STATUS ─────────────────────────────────────────
if (isset($_GET['toggle'])) {
    $id  = (int)$_GET['toggle'];
    $row = $pdo->prepare("SELECT status FROM tblcategory WHERE id=?");
    $row->execute([$id]); $row = $row->fetch();
    if ($row) {
        $pdo->prepare("UPDATE tblcategory SET status=? WHERE id=?")->execute([$row->status ? 0 : 1, $id]);
        set_flash('success', 'Status updated.');
    }
    header('Location: manage-categories.php'); exit;
}

// ── ADD ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cat'])) {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $old  = ['name' => $name, 'description' => $desc];

    $nameErr = validateCategoryName($name);
    if ($nameErr) $errors['name'] = $nameErr;

    if (empty($errors)) {
        $dup = $pdo->prepare("SELECT id FROM tblcategory WHERE LOWER(name)=LOWER(?)");
        $dup->execute([$name]);
        if ($dup->rowCount() > 0) $errors['name'] = "Category \"$name\" already exists.";
    }

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO tblcategory(name,description,status) VALUES(?,?,1)")
            ->execute([$name, $desc]);
        audit_log($pdo, $_SESSION['admin_id'], 'Added Category', 'tblcategory', (int)$pdo->lastInsertId(), $name);
        set_flash('success', "Category \"$name\" added.");
        header('Location: manage-categories.php'); exit;
    }
}

// ── EDIT ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_cat'])) {
    verify_csrf();
    $id   = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $old  = ['name' => $name, 'description' => $desc];

    $nameErr = validateCategoryName($name);
    if ($nameErr) $errors['name'] = $nameErr;

    if (empty($errors)) {
        $dup = $pdo->prepare("SELECT id FROM tblcategory WHERE LOWER(name)=LOWER(?) AND id!=?");
        $dup->execute([$name, $id]);
        if ($dup->rowCount() > 0) $errors['name'] = "Category \"$name\" already exists.";
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE tblcategory SET name=?,description=?,updated_at=NOW() WHERE id=?")
            ->execute([$name, $desc, $id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Updated Category', 'tblcategory', $id, $name);
        set_flash('success', 'Category updated.');
        header('Location: manage-categories.php'); exit;
    }
    $editing_err = $id;
}

// ── LOAD DATA ─────────────────────────────────────────────
$cats = $pdo->query("
    SELECT c.*, COUNT(b.id) AS book_count
    FROM tblcategory c LEFT JOIN tblbooks b ON b.cat_id = c.id
    GROUP BY c.id ORDER BY c.name
")->fetchAll();

$editing = null;
if (isset($_GET['edit']) || isset($editing_err)) {
    $editId  = isset($editing_err) ? $editing_err : (int)$_GET['edit'];
    $stmt    = $pdo->prepare("SELECT * FROM tblcategory WHERE id=?");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    if (!empty($old['name'])) {
        $editing->name        = $old['name'];
        $editing->description = $old['description'];
    }
}

include 'includes/header.php';
?>

<style>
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
    <h2>Manage Categories</h2>
    <div class="breadcrumb">Library › Categories</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">

  <!-- FORM -->
  <div class="card">
    <div class="card-header">
      <span class="card-title"><?= $editing ? 'Edit Category' : 'Add New Category' ?></span>
      <?php if ($editing): ?>
      <a href="manage-categories.php" class="btn btn-sm btn-outline">Cancel</a>
      <?php endif; ?>
    </div>
    <div class="card-body">

      <form method="POST" id="catForm" novalidate>
        <?= csrf_field() ?>
        <?php if ($editing): ?>
        <input type="hidden" name="id" value="<?= $editing->id ?>">
        <?php endif; ?>

        <!-- Category Name -->
        <div class="form-group">
          <label class="form-label">Category Name <span class="req">*</span></label>
          <input type="text"
                 name="name"
                 id="catName"
                 class="form-control <?= isset($errors['name']) ? 'err-input' : '' ?>"
                 placeholder="e.g. Science, History, Literature"
                 value="<?= clean($editing?->name ?? $old['name'] ?? '') ?>"
                 maxlength="100"
                 autocomplete="off"
                 required>
          <!-- PHP server-side error -->
          <?php if (isset($errors['name'])): ?>
          <div class="err-msg"><i class="fa fa-circle-exclamation"></i> <?= clean($errors['name']) ?></div>
          <?php endif; ?>
          <!-- JS live error -->
          <div id="catNameErr" class="err-msg" style="display:none"></div>
          <div class="form-hint">Only letters A–Z allowed. No numbers or symbols.</div>
        </div>

        <!-- Description -->
        <div class="form-group">
          <label class="form-label">Description <span style="font-size:.75rem;color:var(--text-muted)">(optional)</span></label>
          <textarea name="description" class="form-control" rows="3"
                    placeholder="Brief description..."><?= clean($editing?->description ?? $old['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" name="<?= $editing ? 'edit_cat' : 'add_cat' ?>" class="btn btn-primary">
          <i class="fa fa-<?= $editing ? 'save' : 'plus' ?>"></i>
          <?= $editing ? 'Save Changes' : 'Add Category' ?>
        </button>
      </form>

    </div>
  </div>

  <!-- TABLE -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">All Categories (<?= count($cats) ?>)</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Name</th><th>Books</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php $cnt = 1; foreach ($cats as $c): ?>
        <tr>
          <td><?= $cnt++ ?></td>
          <td style="font-weight:600"><?= clean($c->name) ?></td>
          <td><span class="badge badge-gold"><?= $c->book_count ?></span></td>
          <td>
            <a href="?toggle=<?= $c->id ?>"
               class="badge <?= $c->status ? 'badge-success' : 'badge-danger' ?>"
               style="cursor:pointer;text-decoration:none">
              <?= $c->status ? 'Active' : 'Inactive' ?>
            </a>
          </td>
          <td>
            <div class="table-actions">
              <a href="?edit=<?= $c->id ?>" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i></a>
              <button onclick="confirmDelete('manage-categories.php?delete=<?= $c->id ?>','<?= addslashes($c->name) ?>')"
                      class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($cats)): ?>
        <tr><td colspan="5" class="text-center text-muted" style="padding:2rem">No categories found.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php
$extra_js = <<<'JS'
<script>
var catField  = document.getElementById('catName');
var catErrEl  = document.getElementById('catNameErr');

// ── Category name: letters only ───────────────────────────
catField.addEventListener('input', function() {
  var val = this.value;
  var msg = '';

  if (val.length > 0) {
    if (/[0-9]/.test(val))        msg = 'Numbers are not allowed.';
    else if (/ /.test(val))       msg = 'Spaces are not allowed in category name.';
    else if (/[^A-Za-z]/.test(val)) msg = 'Only letters A–Z are allowed.';
  }

  if (msg) {
    catErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> ' + msg;
    catErrEl.style.display = 'flex';
    catField.classList.add('err-input');
    catField.classList.remove('ok-input');
  } else if (val.length >= 3) {
    catErrEl.style.display = 'none';
    catField.classList.remove('err-input');
    catField.classList.add('ok-input');
  } else {
    catErrEl.style.display = 'none';
    catField.classList.remove('err-input', 'ok-input');
  }
});

// ── Block invalid keys instantly ──────────────────────────
catField.addEventListener('keypress', function(e) {
  var ch = String.fromCharCode(e.which);
  if (!/^[A-Za-z]$/.test(ch)) e.preventDefault();
});

// ── Form submit ───────────────────────────────────────────
document.getElementById('catForm').addEventListener('submit', function(e) {
  var name = catField.value.trim();
  if (!name) {
    catErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> Category name is required.';
    catErrEl.style.display = 'flex';
    catField.classList.add('err-input');
    e.preventDefault();
  } else if (!/^[A-Za-z]+$/.test(name)) {
    catErrEl.innerHTML = '<i class="fa fa-circle-exclamation"></i> Only letters A–Z are allowed.';
    catErrEl.style.display = 'flex';
    catField.classList.add('err-input');
    e.preventDefault();
  }
});
</script>
JS;
include 'includes/footer.php';
?>
