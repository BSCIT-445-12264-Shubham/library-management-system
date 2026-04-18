<?php
// admin/issue-book.php — Issue book to student
require_once 'includes/config.php';
admin_auth();

$page_title = 'Issue Book';
$fineCfg    = get_fine_config($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_book'])) {
    verify_csrf();
    $student_id = strtoupper(trim($_POST['student_id'] ?? ''));
    $book_id    = (int)($_POST['book_id'] ?? 0);
    $remark     = trim($_POST['remark'] ?? '');
    $issue_days = (int)($_POST['issue_days'] ?? $fineCfg->issue_days);

    $errors = [];

    // Validate student
    $stu = $pdo->prepare("SELECT * FROM tblstudents WHERE student_id=? AND status=1");
    $stu->execute([$student_id]); $stu = $stu->fetch();
    if (!$stu) $errors[] = "Student ID \"$student_id\" not found or inactive.";

    // Validate book
    $bk = null;
    if ($book_id) {
        $bk = $pdo->prepare("SELECT * FROM tblbooks WHERE id=?");
        $bk->execute([$book_id]); $bk = $bk->fetch();
    }
    if (!$bk) $errors[] = 'Please select a valid book.';
    elseif ($bk->available < 1) $errors[] = 'This book is not available (qty = 0).';

    // Check if same book already issued to same student
    if ($stu && $bk) {
        $dup = $pdo->prepare("SELECT id FROM tblissuedbookdetails WHERE student_id=? AND book_id=? AND return_status=0");
        $dup->execute([$student_id, $book_id]);
        if ($dup->rowCount()) $errors[] = 'This book is already issued to this student.';
    }

    if (empty($errors)) {
        $due_date = date('Y-m-d', strtotime("+$issue_days days"));
        $pdo->prepare("INSERT INTO tblissuedbookdetails (book_id,student_id,issued_by,due_date,fine_per_day,remark) VALUES(?,?,?,?,?,?)")
            ->execute([$book_id, $student_id, $_SESSION['admin_id'], $due_date, $fineCfg->fine_per_day, $remark]);

        // Decrement available qty
        $pdo->prepare("UPDATE tblbooks SET available = available - 1 WHERE id=? AND available > 0")->execute([$book_id]);

        audit_log($pdo, $_SESSION['admin_id'], 'Issued Book', 'tblissuedbookdetails', (int)$pdo->lastInsertId(), "Book: {$bk->title}, Student: $student_id");
        set_flash('success', "Book \"{$bk->title}\" issued to {$stu->full_name}. Due: $due_date");
        header('Location: manage-issued-books.php'); exit;
    }

    foreach ($errors as $e) set_flash('danger', $e);
}

$books    = $pdo->query("SELECT id,title,isbn,available FROM tblbooks WHERE available>0 ORDER BY title")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Issue Book</h2>
    <div class="breadcrumb">Circulation › Issue Book</div>
  </div>
  <a href="manage-issued-books.php" class="btn btn-outline"><i class="fa fa-list"></i> All Issued</a>
</div>

<div style="max-width:680px">
  <div class="card">
    <div class="card-header"><span class="card-title">Issue Book to Student</span></div>
    <div class="card-body">
      <form method="POST" id="issueForm">
        <?= csrf_field() ?>

        <!-- Student ID -->
        <div class="form-group">
          <label class="form-label">Student ID <span class="req">*</span></label>
          <div style="display:flex;gap:.5rem">
            <input type="text" name="student_id" id="student_id" class="form-control" placeholder="e.g. SID001"
                   value="<?= clean($_POST['student_id']??'') ?>" style="text-transform:uppercase" required>
            <button type="button" class="btn btn-outline" onclick="lookupStudent()"><i class="fa fa-search"></i></button>
          </div>
          <div id="student_info" style="margin-top:.5rem;font-size:.88rem"></div>
        </div>

        <!-- Book selection -->
        <div class="form-group">
          <label class="form-label">Select Book <span class="req">*</span></label>
          <select name="book_id" id="book_id" class="form-control" required onchange="showBookInfo()">
            <option value="">— Choose a Book —</option>
            <?php foreach ($books as $b): ?>
            <option value="<?= $b->id ?>" data-isbn="<?= clean($b->isbn) ?>" data-avail="<?= $b->available ?>">
              <?= clean($b->title) ?> (ISBN: <?= clean($b->isbn) ?>) — <?= $b->available ?> available
            </option>
            <?php endforeach; ?>
          </select>
          <div id="book_info" style="margin-top:.5rem;font-size:.88rem"></div>
        </div>

        <!-- Lending period -->
        <div class="form-group">
          <label class="form-label">Lending Period (days)</label>
          <input type="number" name="issue_days" class="form-control" min="1" max="90"
                 value="<?= (int)$fineCfg->issue_days ?>" style="max-width:150px">
          <div class="form-hint">Default: <?= $fineCfg->issue_days ?> days | Fine: ₹<?= $fineCfg->fine_per_day ?>/day after due</div>
        </div>

        <!-- Remark -->
        <div class="form-group">
          <label class="form-label">Remark</label>
          <textarea name="remark" class="form-control" rows="2" placeholder="Optional note..."></textarea>
        </div>

        <div style="display:flex;gap:.75rem">
          <button type="submit" name="issue_book" class="btn btn-gold btn-lg"><i class="fa fa-arrow-right"></i> Issue Book</button>
          <a href="manage-issued-books.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function lookupStudent() {
  var sid = document.getElementById('student_id').value.trim().toUpperCase();
  if (!sid) return;
  document.getElementById('student_info').innerHTML = '<span style="color:var(--text-muted)"><i class="fa fa-spinner fa-spin"></i> Looking up...</span>';
  fetch('get_student.php?student_id=' + encodeURIComponent(sid))
    .then(r => r.json())
    .then(data => {
      var el = document.getElementById('student_info');
      if (data.found) {
        el.innerHTML = '<div style="background:rgba(46,125,84,.08);border:1px solid rgba(46,125,84,.2);border-radius:8px;padding:.65rem 1rem;color:var(--success)">'
          + '<i class="fa fa-circle-check"></i> <strong>' + data.name + '</strong> | ' + data.email
          + (data.active_issues > 0 ? ' | <span style="color:var(--warning)">' + data.active_issues + ' book(s) currently issued</span>' : '')
          + '</div>';
      } else {
        el.innerHTML = '<div style="background:rgba(192,57,43,.08);border:1px solid rgba(192,57,43,.2);border-radius:8px;padding:.65rem 1rem;color:var(--danger)">'
          + '<i class="fa fa-circle-exclamation"></i> Student not found or inactive.</div>';
      }
    });
}

function showBookInfo() {
  var sel = document.getElementById('book_id');
  var opt = sel.options[sel.selectedIndex];
  var el  = document.getElementById('book_info');
  if (!sel.value) { el.innerHTML=''; return; }
  var avail = opt.getAttribute('data-avail');
  el.innerHTML = '<span class="badge ' + (avail>0?'badge-success':'badge-danger') + '">' + avail + ' copies available</span>';
}

// Auto-lookup on blur
document.getElementById('student_id').addEventListener('blur', function(){
  if (this.value.trim()) lookupStudent();
});
</script>

<?php include 'includes/footer.php'; ?>
