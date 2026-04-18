<?php
// admin/change-bookimg.php — Change book cover image only
require_once 'includes/config.php';
admin_auth();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: manage-books.php'); exit; }

$book = $pdo->prepare("SELECT * FROM tblbooks WHERE id=?");
$book->execute([$id]); $book = $book->fetch();
if (!$book) { set_flash('danger','Book not found.'); header('Location: manage-books.php'); exit; }

$page_title = 'Change Book Image';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_img'])) {
    verify_csrf();
    if (!empty($_FILES['cover']['name'])) {
        $uploaded = upload_cover($_FILES['cover'], __DIR__ . '/bookimg/');
        if ($uploaded) {
            if ($book->cover && $book->cover !== 'no-cover.jpg') @unlink(__DIR__ . '/bookimg/' . $book->cover);
            $pdo->prepare("UPDATE tblbooks SET cover=?,updated_at=NOW() WHERE id=?")->execute([$uploaded,$id]);
            set_flash('success','Book cover updated.');
        } else {
            set_flash('danger','Invalid image format. Use JPG, PNG, GIF or WEBP.');
        }
    } else {
        set_flash('danger','Please select an image file.');
    }
    header('Location: change-bookimg.php?id='.$id); exit;
}

// Reload after potential update
$book = $pdo->prepare("SELECT * FROM tblbooks WHERE id=?");
$book->execute([$id]); $book = $book->fetch();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Change Book Cover</h2>
    <div class="breadcrumb"><a href="manage-books.php">Books</a> › Change Cover</div>
  </div>
  <a href="manage-books.php" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a>
</div>

<div style="max-width:500px">
  <div class="card card-body text-center" style="padding:2rem;margin-bottom:1.25rem">
    <?php if ($book->cover && $book->cover !== 'no-cover.jpg'): ?>
    <img src="bookimg/<?= clean($book->cover) ?>" id="preview"
         style="max-width:180px;max-height:240px;object-fit:cover;border-radius:10px;border:3px solid var(--border);margin:0 auto 1rem;display:block"
         onerror="this.style.display='none'">
    <?php else: ?>
    <div id="preview" style="width:140px;height:190px;background:var(--sidebar-bg);border-radius:10px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:rgba(255,255,255,.3);font-size:3rem">
      <i class="fa fa-book"></i>
    </div>
    <?php endif; ?>
    <div style="font-weight:700;font-size:1.05rem"><?= clean($book->title) ?></div>
    <div style="font-size:.8rem;color:var(--text-muted);margin-top:.25rem">ISBN: <?= clean($book->isbn) ?></div>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title">Upload New Cover</span></div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Select Image</label>
          <input type="file" name="cover" class="form-control" accept="image/*" id="imgInput" required>
          <div class="form-hint">JPG, PNG, GIF or WEBP. Max 5MB recommended.</div>
        </div>
        <div style="display:flex;gap:.75rem">
          <button type="submit" name="update_img" class="btn btn-primary"><i class="fa fa-upload"></i> Upload Cover</button>
          <a href="manage-books.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('imgInput').addEventListener('change', function(e) {
  var file = e.target.files[0];
  if (!file) return;
  var reader = new FileReader();
  reader.onload = function(ev) {
    var prev = document.getElementById('preview');
    var img = document.createElement('img');
    img.src = ev.target.result;
    img.style = 'max-width:180px;max-height:240px;object-fit:cover;border-radius:10px;border:3px solid var(--border);margin:0 auto 1rem;display:block';
    img.id = 'preview';
    prev.parentNode.replaceChild(img, prev);
  };
  reader.readAsDataURL(file);
});
</script>

<?php include 'includes/footer.php'; ?>
