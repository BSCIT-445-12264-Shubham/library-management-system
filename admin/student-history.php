<?php
// admin/student-history.php — Full history for a student
require_once 'includes/config.php';
admin_auth();

$page_title = 'Student History';

$sid = trim($_GET['sid'] ?? '');

$student = null;
$history = [];

if ($sid) {
    $stmt = $pdo->prepare("SELECT * FROM tblstudents WHERE student_id=?");
    $stmt->execute([$sid]); $student = $stmt->fetch();

    if ($student) {
        $history = $pdo->prepare("
            SELECT i.*, b.title AS book_title, b.isbn, b.cover,
                   a.name AS author_name
            FROM tblissuedbookdetails i
            JOIN tblbooks b ON b.id = i.book_id
            LEFT JOIN tblauthors a ON a.id = b.author_id
            WHERE i.student_id = ?
            ORDER BY i.issue_date DESC
        ");
        $history->execute([$sid]);
        $history = $history->fetchAll();
    }
}

// Get all students for search dropdown
$allStudents = $pdo->query("SELECT student_id, full_name FROM tblstudents ORDER BY full_name")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Student History</h2>
    <div class="breadcrumb">Users › <a href="manage-students.php">Students</a> › History</div>
  </div>
</div>

<!-- Student selector -->
<div class="card card-body mb-3">
  <form method="GET" style="display:flex;gap:.75rem;align-items:flex-end">
    <div style="flex:1">
      <label class="form-label">Select Student</label>
      <select name="sid" class="form-control" onchange="this.form.submit()">
        <option value="">— Choose a student —</option>
        <?php foreach ($allStudents as $s): ?>
        <option value="<?= clean($s->student_id) ?>" <?= $sid===$s->student_id?'selected':'' ?>>
          <?= clean($s->student_id) ?> — <?= clean($s->full_name) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> View</button>
  </form>
</div>

<?php if ($student): ?>
<!-- Student info card -->
<div class="card card-body mb-3" style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap">
  <div style="width:54px;height:54px;border-radius:50%;background:var(--sidebar-bg);color:var(--gold);display:grid;place-items:center;font-size:1.1rem;font-weight:700;flex-shrink:0">
    <?= strtoupper(substr($student->full_name,0,2)) ?>
  </div>
  <div>
    <div style="font-weight:700;font-size:1.1rem;color:var(--sidebar-bg)"><?= clean($student->full_name) ?></div>
    <div style="font-size:.85rem;color:var(--text-muted)"><?= clean($student->email) ?> | <?= clean($student->mobile??'—') ?></div>
  </div>
  <div style="margin-left:auto;display:flex;gap:1rem;flex-wrap:wrap">
    <?php
    $totalH   = count($history);
    $activeH  = array_filter($history, fn($r) => !$r->return_status);
    $returnedH= array_filter($history, fn($r) => $r->return_status);
    $totalFine= array_sum(array_column($history, 'fine_amount'));
    ?>
    <div style="text-align:center"><div style="font-size:1.4rem;font-weight:700;color:var(--sidebar-bg)"><?= $totalH ?></div><div style="font-size:.72rem;color:var(--text-muted)">Total Issued</div></div>
    <div style="text-align:center"><div style="font-size:1.4rem;font-weight:700;color:var(--warning)"><?= count($activeH) ?></div><div style="font-size:.72rem;color:var(--text-muted)">Active</div></div>
    <div style="text-align:center"><div style="font-size:1.4rem;font-weight:700;color:var(--success)"><?= count($returnedH) ?></div><div style="font-size:.72rem;color:var(--text-muted)">Returned</div></div>
    <div style="text-align:center"><div style="font-size:1.4rem;font-weight:700;color:var(--danger)">₹<?= number_format($totalFine,0) ?></div><div style="font-size:.72rem;color:var(--text-muted)">Total Fine</div></div>
  </div>
</div>

<!-- History table -->
<div class="card">
  <div class="card-header"><span class="card-title">Complete Issue History</span></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Book</th><th>ISBN</th><th>Issued Date</th><th>Due Date</th><th>Return Date</th><th>Fine</th><th>Status</th></tr>
      </thead>
      <tbody>
      <?php $cnt=1; foreach($history as $row):
        $overdue = !$row->return_status && (new DateTime() > new DateTime($row->due_date));
      ?>
      <tr>
        <td><?= $cnt++ ?></td>
        <td>
          <div style="font-weight:600"><?= clean($row->book_title) ?></div>
          <div style="font-size:.76rem;color:var(--text-muted)"><?= clean($row->author_name??'') ?></div>
        </td>
        <td style="font-size:.82rem"><?= clean($row->isbn) ?></td>
        <td><?= date('d M Y', strtotime($row->issue_date)) ?></td>
        <td><?= date('d M Y', strtotime($row->due_date)) ?></td>
        <td><?= $row->return_date ? date('d M Y', strtotime($row->return_date)) : '—' ?></td>
        <td>
          <?php if ($row->fine_amount > 0): ?>
            <span class="fine-badge">₹<?= number_format($row->fine_amount,2) ?></span>
            <?php if ($row->fine_paid): ?><span class="badge badge-success" style="font-size:.65rem">Paid</span><?php endif; ?>
          <?php else: ?><span style="color:var(--success)">₹0</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($row->return_status): ?>
            <span class="badge badge-success">Returned</span>
          <?php elseif ($overdue): ?>
            <span class="badge badge-danger">Overdue</span>
          <?php else: ?>
            <span class="badge badge-warning">Issued</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($history)): ?>
      <tr><td colspan="8" class="text-center text-muted" style="padding:2rem">No history found for this student.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($sid): ?>
<div class="alert alert-danger"><i class="fa fa-circle-exclamation"></i> Student not found.</div>
<?php else: ?>
<div class="card card-body text-center" style="padding:3rem;color:var(--text-muted)">
  <i class="fa fa-clock-rotate-left" style="font-size:3rem;margin-bottom:1rem;display:block;color:var(--border)"></i>
  Select a student above to view their complete issue history.
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
