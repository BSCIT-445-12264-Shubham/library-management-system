<?php
// admin/manage-students.php — View and manage students
require_once 'includes/config.php';
admin_auth();

$page_title = 'Manage Students';

// Toggle status
if (isset($_GET['toggle'])) {
    $id  = (int)$_GET['toggle'];
    $row = $pdo->prepare("SELECT status FROM tblstudents WHERE id=?");
    $row->execute([$id]); $row = $row->fetch();
    if ($row) {
        $pdo->prepare("UPDATE tblstudents SET status=? WHERE id=?")->execute([$row->status?0:1,$id]);
        set_flash('success', 'Student status updated.');
    }
    header('Location: manage-students.php'); exit;
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1,(int)($_GET['page']??1));
$perPage = 20;
$offset  = ($page-1)*$perPage;

$where  = ['1=1']; $params = [];
if ($search) {
    $where[] = "(s.full_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM tblstudents s WHERE $whereStr");
$total->execute($params); $total = $total->fetchColumn();
$pages = (int)ceil($total/$perPage);

$students = $pdo->prepare("
    SELECT s.*, COUNT(i.id) AS total_issued,
           SUM(CASE WHEN i.return_status=0 THEN 1 ELSE 0 END) AS active_issued
    FROM tblstudents s
    LEFT JOIN tblissuedbookdetails i ON i.student_id = s.student_id
    WHERE $whereStr
    GROUP BY s.id
    ORDER BY s.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$students->execute($params);
$students = $students->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Manage Students</h2>
    <div class="breadcrumb">Users › Students</div>
  </div>
</div>

<!-- Search -->
<div class="card card-body mb-3" style="padding:.85rem 1.25rem">
  <form method="GET" style="display:flex;gap:.75rem;align-items:center">
    <input type="text" name="q" class="form-control" placeholder="Search by name, ID, or email..." value="<?= clean($search) ?>" style="max-width:360px">
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Search</button>
    <?php if($search): ?><a href="manage-students.php" class="btn btn-outline btn-sm"><i class="fa fa-xmark"></i></a><?php endif; ?>
    <span style="margin-left:auto;font-size:.82rem;color:var(--text-muted)"><?= $total ?> total students</span>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Student ID</th><th>Name</th><th>Email</th><th>Mobile</th><th>Joined</th><th>Active Issues</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php $cnt=($page-1)*$perPage+1; foreach($students as $s): ?>
      <tr>
        <td><?= $cnt++ ?></td>
        <td><span class="badge badge-gold"><?= clean($s->student_id) ?></span></td>
        <td style="font-weight:600"><?= clean($s->full_name) ?></td>
        <td style="font-size:.85rem"><?= clean($s->email) ?></td>
        <td style="font-size:.85rem"><?= clean($s->mobile ?? '—') ?></td>
        <td style="font-size:.82rem"><?= date('d M Y', strtotime($s->created_at)) ?></td>
        <td>
          <?php if ($s->active_issued > 0): ?>
            <span class="badge badge-warning"><?= $s->active_issued ?> book(s)</span>
          <?php else: ?>
            <span class="badge badge-gray">None</span>
          <?php endif; ?>
        </td>
        <td>
          <a href="?toggle=<?= $s->id ?>&q=<?= urlencode($search) ?>"
             class="badge <?= $s->status ? 'badge-success' : 'badge-danger' ?>" style="cursor:pointer;text-decoration:none">
            <?= $s->status ? 'Active' : 'Blocked' ?>
          </a>
        </td>
        <td>
          <div class="table-actions">
            <a href="student-history.php?sid=<?= urlencode($s->student_id) ?>" class="btn btn-sm btn-primary" title="History">
              <i class="fa fa-clock-rotate-left"></i>
            </a>
            <a href="issue-book.php?student_id=<?= urlencode($s->student_id) ?>" class="btn btn-sm btn-gold" title="Issue Book">
              <i class="fa fa-arrow-right"></i>
            </a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($students)): ?>
      <tr><td colspan="9" class="text-center text-muted" style="padding:2rem">No students found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<div style="display:flex;justify-content:center;margin-top:1.5rem">
  <div class="pagination">
    <?php if($page>1): ?><a href="?q=<?= urlencode($search) ?>&page=<?= $page-1 ?>"><i class="fa fa-chevron-left"></i></a><?php endif; ?>
    <?php for($p=1;$p<=$pages;$p++): ?>
    <a href="?q=<?= urlencode($search) ?>&page=<?= $p ?>" class="<?= $p===$page?'active':'' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if($page<$pages): ?><a href="?q=<?= urlencode($search) ?>&page=<?= $page+1 ?>"><i class="fa fa-chevron-right"></i></a><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
