<?php
// admin/manage-books.php — Full CRUD for books
require_once 'includes/config.php';
admin_auth();

$page_title = 'Manage Books';

// ── Handle DELETE ─────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Check if currently issued
    $chk = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails WHERE book_id=? AND return_status=0");
    $chk->execute([$id]);
    if ($chk->fetchColumn() > 0) {
        set_flash('danger', 'Cannot delete: book is currently issued to a student.');
    } else {
        $book = $pdo->prepare("SELECT cover FROM tblbooks WHERE id=?");
        $book->execute([$id]);
        $bk = $book->fetch();
        // Remove cover image
        if ($bk && $bk->cover && $bk->cover !== 'no-cover.jpg') {
            @unlink(__DIR__ . '/bookimg/' . $bk->cover);
        }
        $pdo->prepare("DELETE FROM tblbooks WHERE id=?")->execute([$id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Deleted Book', 'tblbooks', $id, '');
        set_flash('success', 'Book deleted successfully.');
    }
    header('Location: manage-books.php'); exit;
}

// ── Fetch books with join ─────────────────────────────────
$search = trim($_GET['q'] ?? '');
$cat    = (int)($_GET['cat'] ?? 0);
$params = [];
$where  = ['1=1'];
if ($search) { $where[] = "(b.title LIKE ? OR b.isbn LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($cat)    { $where[] = "b.cat_id=?"; $params[] = $cat; }
$whereStr = implode(' AND ', $where);

$page    = max(1,(int)($_GET['page']??1));
$perPage = 15;
$offset  = ($page-1)*$perPage;
$total   = $pdo->prepare("SELECT COUNT(*) FROM tblbooks b WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = (int)ceil($total/$perPage);

$stmt = $pdo->prepare("
    SELECT b.*, a.name AS author_name, c.name AS cat_name
    FROM tblbooks b
    LEFT JOIN tblauthors a ON a.id=b.author_id
    LEFT JOIN tblcategory c ON c.id=b.cat_id
    WHERE $whereStr ORDER BY b.created_at DESC LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM tblcategory WHERE status=1 ORDER BY name")->fetchAll();
$authors    = $pdo->query("SELECT * FROM tblauthors ORDER BY name")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Manage Books</h2>
    <div class="breadcrumb">Library › <a href="manage-books.php">Books</a></div>
  </div>
  <a href="add-book.php" class="btn btn-primary"><i class="fa fa-plus"></i> Add New Book</a>
</div>

<!-- Search & filter -->
<div class="card card-body mb-3">
  <form method="GET" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap">
    <div style="flex:2;min-width:200px">
      <label class="form-label">Search</label>
      <input type="text" name="q" class="form-control" placeholder="Title or ISBN..." value="<?= clean($search) ?>">
    </div>
    <div style="flex:1;min-width:160px">
      <label class="form-label">Category</label>
      <select name="cat" class="form-control">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
        <option value="<?= $c->id ?>" <?= $cat==$c->id?'selected':'' ?>><?= clean($c->name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex;gap:.5rem;padding-bottom:1px">
      <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
      <?php if($search||$cat): ?>
      <a href="manage-books.php" class="btn btn-outline"><i class="fa fa-xmark"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Books table -->
<div class="card">
  <div class="card-header">
    <span class="card-title">All Books <span style="font-size:.82rem;color:var(--text-muted);font-family:var(--font-body)">(<?= $total ?> total)</span></span>
    <a href="add-book.php" class="btn btn-sm btn-gold"><i class="fa fa-plus"></i> Add</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Cover</th><th>Title / ISBN</th><th>Author</th>
          <th>Category</th><th>Price</th><th>Qty</th><th>Available</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($books)): ?>
      <tr><td colspan="9" class="text-center text-muted" style="padding:2rem">No books found.</td></tr>
      <?php endif; ?>
      <?php $cnt = ($page-1)*$perPage+1; foreach ($books as $b): ?>
      <tr>
        <td><?= $cnt++ ?></td>
        <td>
          <?php if ($b->cover && $b->cover!=='no-cover.jpg'): ?>
          <img src="bookimg/<?= clean($b->cover) ?>" style="width:36px;height:48px;object-fit:cover;border-radius:4px" onerror="this.style.display='none'">
          <?php else: ?>
          <div style="width:36px;height:48px;background:var(--sidebar-bg);border-radius:4px;display:grid;place-items:center;color:rgba(255,255,255,.4);font-size:.7rem"><i class="fa fa-book"></i></div>
          <?php endif; ?>
        </td>
        <td>
          <div style="font-weight:600;color:var(--sidebar-bg)"><?= clean($b->title) ?></div>
          <div style="font-size:.75rem;color:var(--text-muted)">ISBN: <?= clean($b->isbn) ?></div>
        </td>
        <td><?= clean($b->author_name ?? '—') ?></td>
        <td><?php if($b->cat_name): ?><span class="badge badge-info"><?= clean($b->cat_name) ?></span><?php else: ?>—<?php endif; ?></td>
        <td>₹<?= number_format($b->price,2) ?></td>
        <td><?= $b->qty ?></td>
        <td>
          <?php if ($b->available > 0): ?>
            <span class="badge badge-success"><?= $b->available ?></span>
          <?php else: ?>
            <span class="badge badge-danger">0</span>
          <?php endif; ?>
        </td>
        <td>
          <div class="table-actions">
            <a href="edit-book.php?id=<?= $b->id ?>" class="btn btn-sm btn-primary" title="Edit"><i class="fa fa-edit"></i></a>
            <a href="change-bookimg.php?id=<?= $b->id ?>" class="btn btn-sm btn-gold" title="Change Image"><i class="fa fa-image"></i></a>
            <button onclick="confirmDelete('manage-books.php?delete=<?= $b->id ?>','<?= addslashes($b->title) ?>')" class="btn btn-sm btn-danger" title="Delete"><i class="fa fa-trash"></i></button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div style="display:flex;justify-content:center;margin-top:1.5rem">
  <div class="pagination">
    <?php if ($page>1): ?><a href="?q=<?= urlencode($search) ?>&cat=<?= $cat ?>&page=<?= $page-1 ?>"><i class="fa fa-chevron-left"></i></a><?php endif; ?>
    <?php for($p=1;$p<=$pages;$p++): ?>
    <a href="?q=<?= urlencode($search) ?>&cat=<?= $cat ?>&page=<?= $p ?>" class="<?= $p===$page?'active':'' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if ($page<$pages): ?><a href="?q=<?= urlencode($search) ?>&cat=<?= $cat ?>&page=<?= $page+1 ?>"><i class="fa fa-chevron-right"></i></a><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
