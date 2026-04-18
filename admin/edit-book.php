<?php
// admin/edit-book.php — Edit existing book
require_once 'includes/config.php';
admin_auth();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: manage-books.php'); exit; }

$book = $pdo->prepare("SELECT * FROM tblbooks WHERE id=?");
$book->execute([$id]); $book = $book->fetch();
if (!$book) { set_flash('danger','Book not found.'); header('Location: manage-books.php'); exit; }

$page_title = 'Edit Book';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_book'])) {
    verify_csrf();
    $title     = trim($_POST['title'] ?? '');
    $isbn      = trim($_POST['isbn'] ?? '');
    $cat_id    = (int)($_POST['cat_id'] ?? 0);
    $author_id = (int)($_POST['author_id'] ?? 0);
    $price     = (float)($_POST['price'] ?? 0);
    $qty       = (int)($_POST['qty'] ?? 0);
    $available = (int)($_POST['available'] ?? 0);
    $desc      = trim($_POST['description'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $edition   = trim($_POST['edition'] ?? '');

    if (!$title) $errors[] = 'Book title is required.';
    if (!$isbn)  $errors[] = 'ISBN is required.';
    if ($available > $qty) $errors[] = 'Available qty cannot exceed total qty.';

    // ISBN uniqueness check (excluding current)
    if ($isbn) {
        $chk = $pdo->prepare("SELECT id FROM tblbooks WHERE isbn=? AND id!=?");
        $chk->execute([$isbn, $id]);
        if ($chk->rowCount()) $errors[] = 'This ISBN belongs to another book.';
    }

    if (empty($errors)) {
        $cover = $book->cover;
        if (!empty($_FILES['cover']['name'])) {
            $uploaded = upload_cover($_FILES['cover'], __DIR__ . '/bookimg/');
            if ($uploaded) {
                // Remove old cover
                if ($cover && $cover !== 'no-cover.jpg') @unlink(__DIR__ . '/bookimg/' . $cover);
                $cover = $uploaded;
            } else {
                $errors[] = 'Invalid image format.';
            }
        }
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE tblbooks SET title=?,isbn=?,cat_id=?,author_id=?,price=?,qty=?,available=?,cover=?,description=?,publisher=?,edition=?,updated_at=NOW() WHERE id=?")
            ->execute([$title,$isbn,$cat_id?:null,$author_id?:null,$price,$qty,$available,$cover,$desc,$publisher,$edition,$id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Edited Book', 'tblbooks', $id, $title);
        set_flash('success', 'Book updated successfully!');
        header('Location: manage-books.php'); exit;
    }
    // Repopulate $book for form
    $book->title=$title; $book->isbn=$isbn; $book->cat_id=$cat_id; $book->author_id=$author_id;
    $book->price=$price; $book->qty=$qty; $book->available=$available; $book->description=$desc;
    $book->publisher=$publisher; $book->edition=$edition;
}

$categories = $pdo->query("SELECT * FROM tblcategory WHERE status=1 ORDER BY name")->fetchAll();
$authors    = $pdo->query("SELECT * FROM tblauthors ORDER BY name")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Edit Book</h2>
    <div class="breadcrumb"><a href="manage-books.php">Books</a> › Edit</div>
  </div>
  <a href="manage-books.php" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
  <i class="fa fa-circle-exclamation"></i>
  <div><?php foreach($errors as $e): ?><div><?= clean($e) ?></div><?php endforeach; ?></div>
</div>
<?php endif; ?>

<div class="grid-2" style="align-items:start">
  <!-- Current cover -->
  <div class="card card-body text-center">
    <?php if ($book->cover && $book->cover!=='no-cover.jpg'): ?>
    <img src="bookimg/<?= clean($book->cover) ?>" id="coverPreview"
         style="max-width:180px;max-height:240px;object-fit:cover;border-radius:10px;border:3px solid var(--border);margin:0 auto 1rem"
         onerror="this.style.display='none'">
    <?php else: ?>
    <div style="width:140px;height:190px;background:var(--sidebar-bg);border-radius:10px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:rgba(255,255,255,.3);font-size:3rem" id="coverPreview">
      <i class="fa fa-book"></i>
    </div>
    <?php endif; ?>
    <div style="font-weight:600;color:var(--sidebar-bg)"><?= clean($book->title) ?></div>
    <div style="font-size:.78rem;color:var(--text-muted);margin-top:.25rem">ISBN: <?= clean($book->isbn) ?></div>
    <div style="margin-top:1rem">
      <span class="badge <?= $book->available>0?'badge-success':'badge-danger' ?>">
        <?= $book->available ?> / <?= $book->qty ?> available
      </span>
    </div>
  </div>

  <!-- Edit form -->
  <div class="card">
    <div class="card-header"><span class="card-title">Edit Book Details</span></div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Book Title <span class="req">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= clean($book->title) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">ISBN <span class="req">*</span></label>
            <input type="text" name="isbn" class="form-control" value="<?= clean($book->isbn) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="cat_id" class="form-control">
              <option value="">— None —</option>
              <?php foreach($categories as $c): ?>
              <option value="<?=$c->id?>" <?=$book->cat_id==$c->id?'selected':''?>><?=clean($c->name)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Author</label>
            <select name="author_id" class="form-control">
              <option value="">— None —</option>
              <?php foreach($authors as $a): ?>
              <option value="<?=$a->id?>" <?=$book->author_id==$a->id?'selected':''?>><?=clean($a->name)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Price (₹)</label>
            <input type="number" name="price" class="form-control" min="0" step="0.01" value="<?= clean($book->price) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Total Qty</label>
            <input type="number" name="qty" class="form-control" min="0" value="<?= clean($book->qty) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Available Qty</label>
            <input type="number" name="available" class="form-control" min="0" value="<?= clean($book->available) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Publisher</label>
            <input type="text" name="publisher" class="form-control" value="<?= clean($book->publisher??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Edition</label>
          <input type="text" name="edition" class="form-control" value="<?= clean($book->edition??'') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= clean($book->description??'') ?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Change Cover Image</label>
          <input type="file" name="cover" class="form-control" accept="image/*" id="newCover">
        </div>
        <div style="display:flex;gap:.75rem">
          <button type="submit" name="edit_book" class="btn btn-primary"><i class="fa fa-save"></i> Save Changes</button>
          <a href="manage-books.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('newCover').addEventListener('change', function(e){
  var file = e.target.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(ev){
    var prev = document.getElementById('coverPreview');
    var img = document.createElement('img');
    img.src = ev.target.result;
    img.style = 'max-width:180px;max-height:240px;object-fit:cover;border-radius:10px;border:3px solid var(--border);margin:0 auto 1rem;display:block';
    prev.parentNode.replaceChild(img, prev);
    img.id = 'coverPreview';
  };
  reader.readAsDataURL(file);
});
</script>

<?php include 'includes/footer.php'; ?>
