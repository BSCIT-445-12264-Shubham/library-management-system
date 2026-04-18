<?php
// admin/add-book.php — Add new book
require_once 'includes/config.php';
admin_auth();

$page_title = 'Add Book';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    verify_csrf();
    $title     = trim($_POST['title'] ?? '');
    $isbn      = trim($_POST['isbn'] ?? '');
    $cat_id    = (int)($_POST['cat_id'] ?? 0);
    $author_id = (int)($_POST['author_id'] ?? 0);
    $price     = (float)($_POST['price'] ?? 0);
    $qty       = (int)($_POST['qty'] ?? 0);
    $desc      = trim($_POST['description'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $edition   = trim($_POST['edition'] ?? '');

    if (!$title) $errors[] = 'Book title is required.';
    if (!$isbn)  $errors[] = 'ISBN is required.';
    if ($qty < 0) $errors[] = 'Quantity cannot be negative.';

    // Check ISBN uniqueness
    if ($isbn) {
        $chk = $pdo->prepare("SELECT id FROM tblbooks WHERE isbn=?");
        $chk->execute([$isbn]);
        if ($chk->rowCount()) $errors[] = 'This ISBN is already registered.';
    }

    if (empty($errors)) {
        // Handle cover upload
        $cover = 'no-cover.jpg';
        if (!empty($_FILES['cover']['name'])) {
            $uploaded = upload_cover($_FILES['cover'], __DIR__ . '/bookimg/');
            if ($uploaded) $cover = $uploaded;
            else $errors[] = 'Invalid image format. Allowed: JPG, PNG, GIF, WEBP.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO tblbooks (title,isbn,cat_id,author_id,price,qty,available,cover,description,publisher,edition)
                               VALUES(?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$title, $isbn, $cat_id ?: null, $author_id ?: null, $price, $qty, $qty, $cover, $desc, $publisher, $edition]);
        $newId = $pdo->lastInsertId();
        audit_log($pdo, $_SESSION['admin_id'], 'Added Book', 'tblbooks', (int)$newId, $title);
        set_flash('success', "Book \"$title\" added successfully!");
        header('Location: manage-books.php'); exit;
    }
}

$categories = $pdo->query("SELECT * FROM tblcategory WHERE status=1 ORDER BY name")->fetchAll();
$authors    = $pdo->query("SELECT * FROM tblauthors ORDER BY name")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Add New Book</h2>
    <div class="breadcrumb"><a href="manage-books.php">Books</a> › Add New</div>
  </div>
  <a href="manage-books.php" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
  <i class="fa fa-circle-exclamation"></i>
  <div><?php foreach($errors as $e): ?><div><?= clean($e) ?></div><?php endforeach; ?></div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header"><span class="card-title">Book Information</span></div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Book Title <span class="req">*</span></label>
          <input type="text" name="title" class="form-control" value="<?= clean($_POST['title']??'') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">ISBN Number <span class="req">*</span></label>
          <input type="text" name="isbn" class="form-control" value="<?= clean($_POST['isbn']??'') ?>" required>
          <div class="form-hint">Must be unique per book</div>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="cat_id" class="form-control">
            <option value="">— Select Category —</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c->id ?>" <?= ($_POST['cat_id']??'')==$c->id?'selected':'' ?>><?= clean($c->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Author</label>
          <select name="author_id" class="form-control">
            <option value="">— Select Author —</option>
            <?php foreach ($authors as $a): ?>
            <option value="<?= $a->id ?>" <?= ($_POST['author_id']??'')==$a->id?'selected':'' ?>><?= clean($a->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Price (₹)</label>
          <input type="number" name="price" class="form-control" min="0" step="0.01" value="<?= clean($_POST['price']??'0') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Quantity <span class="req">*</span></label>
          <input type="number" name="qty" class="form-control" min="0" value="<?= clean($_POST['qty']??'1') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Publisher</label>
          <input type="text" name="publisher" class="form-control" value="<?= clean($_POST['publisher']??'') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Edition</label>
          <input type="text" name="edition" class="form-control" value="<?= clean($_POST['edition']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="3"><?= clean($_POST['description']??'') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Book Cover Image</label>
        <input type="file" name="cover" class="form-control" accept="image/*" id="coverInput">
        <div class="form-hint">JPG, PNG, GIF or WEBP recommended</div>
        <img id="coverPreview" style="max-width:120px;max-height:160px;margin-top:.75rem;border-radius:8px;display:none;object-fit:cover;border:2px solid var(--border)">
      </div>
      <div style="display:flex;gap:.75rem;margin-top:.5rem">
        <button type="submit" name="add_book" class="btn btn-primary"><i class="fa fa-plus"></i> Add Book</button>
        <a href="manage-books.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('coverInput').addEventListener('change', function(e){
  var file = e.target.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(ev){
    var img = document.getElementById('coverPreview');
    img.src = ev.target.result;
    img.style.display = 'block';
  };
  reader.readAsDataURL(file);
});
</script>

<?php include 'includes/footer.php'; ?>
