<?php
// admin/fine-config.php — Configure fine per day and lending period
require_once 'includes/config.php';
admin_auth();

$page_title = 'Fine Configuration';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_config'])) {
    verify_csrf();
    $fpd  = (float)$_POST['fine_per_day'];
    $days = (int)$_POST['issue_days'];
    if ($fpd < 0 || $days < 1) { set_flash('danger','Invalid values.'); }
    else {
        $pdo->prepare("UPDATE tbl_fine_config SET fine_per_day=?, issue_days=? WHERE id=1")->execute([$fpd,$days]);
        audit_log($pdo,$_SESSION['admin_id'],'Updated Fine Config','tbl_fine_config',1,"₹$fpd/day, $days days");
        set_flash('success','Fine configuration updated.');
    }
    header('Location: fine-config.php'); exit;
}

$cfg = get_fine_config($pdo);

// Show overdue summary
$overdue = $pdo->query("
    SELECT i.student_id, s.full_name, b.title AS book_title, i.due_date,
           DATEDIFF(NOW(), i.due_date) AS days_late
    FROM tblissuedbookdetails i
    JOIN tblstudents s ON s.student_id=i.student_id
    JOIN tblbooks b ON b.id=i.book_id
    WHERE i.return_status=0 AND i.due_date < NOW()
    ORDER BY i.due_date ASC
    LIMIT 20
")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Fine Configuration</h2>
    <div class="breadcrumb">Circulation › Fine Config</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">
  <!-- Config form -->
  <div class="card">
    <div class="card-header"><span class="card-title">Fine Settings</span></div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Fine Per Day (₹) <span class="req">*</span></label>
          <input type="number" name="fine_per_day" class="form-control" min="0" step="0.50"
                 value="<?= $cfg->fine_per_day ?>" style="max-width:200px" required>
          <div class="form-hint">Charged for each day past due date</div>
        </div>
        <div class="form-group">
          <label class="form-label">Default Lending Period (days) <span class="req">*</span></label>
          <input type="number" name="issue_days" class="form-control" min="1" max="365"
                 value="<?= $cfg->issue_days ?>" style="max-width:200px" required>
          <div class="form-hint">Number of days a book can be kept before fine starts</div>
        </div>
        <div style="background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.25);border-radius:var(--radius);padding:1rem;margin-bottom:1.25rem;font-size:.88rem">
          <strong>Current Settings:</strong> ₹<?= $cfg->fine_per_day ?>/day &nbsp;|&nbsp; <?= $cfg->issue_days ?> day lending period
          <br><span style="color:var(--text-muted)">A student keeping a book <?= $cfg->issue_days+7 ?> days would incur ₹<?= $cfg->fine_per_day * 7 ?> fine</span>
        </div>
        <button type="submit" name="save_config" class="btn btn-primary"><i class="fa fa-save"></i> Save Configuration</button>
      </form>
    </div>
  </div>

  <!-- Overdue list -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Currently Overdue Books</span>
      <span class="badge badge-danger"><?= count($overdue) ?></span>
    </div>
    <?php if (empty($overdue)): ?>
    <div class="card-body text-center" style="padding:2rem">
      <i class="fa fa-circle-check" style="color:var(--success);font-size:2rem;margin-bottom:.75rem;display:block"></i>
      <p style="color:var(--text-muted)">No overdue books. Great!</p>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Student</th><th>Book</th><th>Due</th><th>Days Late</th><th>Est. Fine</th></tr></thead>
        <tbody>
        <?php foreach ($overdue as $row): ?>
        <tr>
          <td>
            <div style="font-weight:600"><?= clean($row->full_name) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted)"><?= clean($row->student_id) ?></div>
          </td>
          <td style="font-size:.85rem"><?= clean($row->book_title) ?></td>
          <td style="font-size:.82rem;white-space:nowrap"><?= date('d M', strtotime($row->due_date)) ?></td>
          <td><span class="badge badge-danger"><?= $row->days_late ?> days</span></td>
          <td><span class="fine-badge">₹<?= number_format($row->days_late * $cfg->fine_per_day, 2) ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
