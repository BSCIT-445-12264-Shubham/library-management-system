<?php
// admin/manage-issued-books.php — View & manage all issued books
require_once 'includes/config.php';
admin_auth();

$page_title = 'Manage Issued Books';

// ── Handle return action ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_book'])) {
    verify_csrf();
    $rid        = (int)$_POST['rid'];
    $fine_amount= (float)$_POST['fine_amount'];
    $fine_paid  = isset($_POST['fine_paid']) ? 1 : 0;
    $remark     = trim($_POST['remark'] ?? '');

    $row = $pdo->prepare("SELECT * FROM tblissuedbookdetails WHERE id=?");
    $row->execute([$rid]); $row = $row->fetch();

    if ($row && !$row->return_status) {
        $pdo->prepare("UPDATE tblissuedbookdetails SET return_status=1, return_date=NOW(), fine_amount=?, fine_paid=?, remark=? WHERE id=?")
            ->execute([$fine_amount, $fine_paid, $remark, $rid]);
        // Restore available qty
        $pdo->prepare("UPDATE tblbooks SET available=available+1 WHERE id=?")->execute([$row->book_id]);
        audit_log($pdo, $_SESSION['admin_id'], 'Book Returned', 'tblissuedbookdetails', $rid, "Fine: ₹$fine_amount");
        set_flash('success', 'Book marked as returned. Fine: ₹' . number_format($fine_amount, 2));
    }
    header('Location: manage-issued-books.php'); exit;
}

// ── Filters ───────────────────────────────────────────────
$filter = $_GET['filter'] ?? 'all'; // all | active | returned | overdue
$search = trim($_GET['q'] ?? '');

$where  = ['1=1'];
$params = [];
if ($search) {
    $where[] = "(s.full_name LIKE ? OR s.student_id LIKE ? OR b.title LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($filter === 'active')   { $where[] = "i.return_status=0"; }
if ($filter === 'returned') { $where[] = "i.return_status=1"; }
if ($filter === 'overdue')  { $where[] = "i.return_status=0 AND i.due_date < NOW()"; }
$whereStr = implode(' AND ', $where);

$page    = max(1,(int)($_GET['page']??1));
$perPage = 20;
$offset  = ($page-1)*$perPage;

$total = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails i JOIN tblstudents s ON s.student_id=i.student_id JOIN tblbooks b ON b.id=i.book_id WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = (int)ceil($total/$perPage);

$issues = $pdo->prepare("
    SELECT i.*, s.full_name, s.email, b.title AS book_title, b.isbn
    FROM tblissuedbookdetails i
    JOIN tblstudents s ON s.student_id = i.student_id
    JOIN tblbooks b ON b.id = i.book_id
    WHERE $whereStr
    ORDER BY i.issue_date DESC
    LIMIT $perPage OFFSET $offset
");
$issues->execute($params);
$issues = $issues->fetchAll();

$fineCfg = get_fine_config($pdo);

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Manage Issued Books</h2>
    <div class="breadcrumb">Circulation › Issued Books</div>
  </div>
  <a href="issue-book.php" class="btn btn-gold"><i class="fa fa-plus"></i> Issue New</a>
</div>

<!-- Filters -->
<div style="display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap;align-items:center">
  <?php foreach (['all'=>'All','active'=>'Active','returned'=>'Returned','overdue'=>'Overdue'] as $k=>$v): ?>
  <a href="?filter=<?= $k ?>&q=<?= urlencode($search) ?>"
     class="btn btn-sm <?= $filter===$k ? 'btn-primary' : 'btn-outline' ?>">
    <?= $v ?>
  </a>
  <?php endforeach; ?>
  <form method="GET" style="margin-left:auto;display:flex;gap:.5rem">
    <input type="hidden" name="filter" value="<?= clean($filter) ?>">
    <input type="text" name="q" class="form-control" placeholder="Search student or book..." value="<?= clean($search) ?>" style="width:220px">
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i></button>
    <?php if($search): ?><a href="?filter=<?= $filter ?>" class="btn btn-outline btn-sm"><i class="fa fa-xmark"></i></a><?php endif; ?>
  </form>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Issued Books <span style="font-size:.82rem;color:var(--text-muted);font-family:var(--font-body)">(<?= $total ?> records)</span></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Student</th><th>Book</th><th>Issued</th><th>Due Date</th><th>Return Date</th><th>Fine</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php $cnt=($page-1)*$perPage+1; foreach($issues as $row):
        $fine   = calculate_fine($pdo, $row->due_date, $row->return_status ? $row->return_date : null);
        $overdue= !$row->return_status && (new DateTime() > new DateTime($row->due_date));
      ?>
      <tr>
        <td><?= $cnt++ ?></td>
        <td>
          <div style="font-weight:600"><?= clean($row->full_name) ?></div>
          <div style="font-size:.75rem;color:var(--text-muted)"><?= clean($row->student_id) ?></div>
        </td>
        <td>
          <div style="font-weight:500;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= clean($row->book_title) ?>">
            <?= clean($row->book_title) ?>
          </div>
          <div style="font-size:.73rem;color:var(--text-muted)">ISBN: <?= clean($row->isbn) ?></div>
        </td>
        <td style="white-space:nowrap"><?= date('d M Y', strtotime($row->issue_date)) ?></td>
        <td style="white-space:nowrap">
          <?= date('d M Y', strtotime($row->due_date)) ?>
          <?php if ($overdue): ?><br><span class="badge badge-danger" style="font-size:.65rem">Overdue</span><?php endif; ?>
        </td>
        <td><?= $row->return_date ? date('d M Y', strtotime($row->return_date)) : '<span style="color:var(--text-muted)">—</span>' ?></td>
        <td>
          <?php if ($fine > 0 || $row->fine_amount > 0): ?>
            <span class="fine-badge">₹<?= number_format($row->return_status ? $row->fine_amount : $fine, 2) ?></span>
            <?php if ($row->return_status && $row->fine_paid): ?>
            <span class="badge badge-success" style="font-size:.65rem;display:block;margin-top:.2rem">Paid</span>
            <?php endif; ?>
          <?php else: ?>
            <span style="color:var(--success)">₹0</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($row->return_status): ?>
            <span class="badge badge-success"><i class="fa fa-check"></i> Returned</span>
          <?php elseif ($overdue): ?>
            <span class="badge badge-danger">Overdue</span>
          <?php else: ?>
            <span class="badge badge-warning">Issued</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if (!$row->return_status): ?>
          <button class="btn btn-sm btn-success" onclick="openReturnModal(<?= $row->id ?>, '<?= addslashes($row->book_title) ?>', '<?= addslashes($row->full_name) ?>', <?= round($fine,2) ?>)">
            <i class="fa fa-rotate-left"></i> Return
          </button>
          <?php else: ?>
          <span class="text-muted" style="font-size:.8rem">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($issues)): ?>
      <tr><td colspan="9" class="text-center text-muted" style="padding:2rem">No records found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<div style="display:flex;justify-content:center;margin-top:1.5rem">
  <div class="pagination">
    <?php if($page>1): ?><a href="?filter=<?= $filter ?>&q=<?= urlencode($search) ?>&page=<?= $page-1 ?>"><i class="fa fa-chevron-left"></i></a><?php endif; ?>
    <?php for($p=1;$p<=$pages;$p++): ?>
    <a href="?filter=<?= $filter ?>&q=<?= urlencode($search) ?>&page=<?= $p ?>" class="<?= $p===$page?'active':'' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if($page<$pages): ?><a href="?filter=<?= $filter ?>&q=<?= urlencode($search) ?>&page=<?= $page+1 ?>"><i class="fa fa-chevron-right"></i></a><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Return modal -->
<div class="modal-overlay" id="returnModal">
  <div class="modal-box">
    <div class="modal-header">
      <span class="card-title">Mark Book as Returned</span>
      <button class="modal-close" onclick="closeModal()">×</button>
    </div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="rid" id="modal_rid">
      <div class="modal-body">
        <p style="margin-bottom:1rem;font-size:.92rem">
          Returning <strong id="modal_book"></strong> from <strong id="modal_student"></strong>
        </p>
        <div class="form-group">
          <label class="form-label">Fine Amount (₹)</label>
          <input type="number" name="fine_amount" id="modal_fine" class="form-control" min="0" step="0.01" value="0">
          <div class="form-hint">Auto-calculated based on due date. Edit if needed.</div>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
          <input type="checkbox" name="fine_paid" id="fine_paid" style="width:16px;height:16px">
          <label for="fine_paid" class="form-label" style="margin:0;cursor:pointer">Fine Paid</label>
        </div>
        <div class="form-group">
          <label class="form-label">Remark</label>
          <textarea name="remark" class="form-control" rows="2" placeholder="Condition, notes..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button type="submit" name="return_book" class="btn btn-success"><i class="fa fa-check"></i> Confirm Return</button>
      </div>
    </form>
  </div>
</div>

<?php
$extra_js = <<<JS
<script>
function openReturnModal(rid, book, student, fine) {
  document.getElementById('modal_rid').value = rid;
  document.getElementById('modal_book').textContent = book;
  document.getElementById('modal_student').textContent = student;
  document.getElementById('modal_fine').value = fine.toFixed(2);
  document.getElementById('returnModal').classList.add('open');
}
function closeModal() {
  document.getElementById('returnModal').classList.remove('open');
}
document.getElementById('returnModal').addEventListener('click', function(e){ if(e.target===this) closeModal(); });
</script>
JS;
include 'includes/footer.php';
?>
