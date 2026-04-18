<?php
// admin/audit-log.php — Admin activity audit log
require_once 'includes/config.php';
admin_auth();

$page_title = 'Audit Log';

$page    = max(1,(int)($_GET['page']??1));
$perPage = 30;
$offset  = ($page-1)*$perPage;

$total = $pdo->query("SELECT COUNT(*) FROM tbl_audit_log")->fetchColumn();
$pages = (int)ceil($total/$perPage);

$logs = $pdo->prepare("
    SELECT l.*, a.full_name AS admin_name
    FROM tbl_audit_log l
    LEFT JOIN admin a ON a.id = l.admin_id
    ORDER BY l.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$logs->execute();
$logs = $logs->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Audit Log</h2>
    <div class="breadcrumb">Settings › Audit Log</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Admin Activity Log</span>
    <span style="font-size:.82rem;color:var(--text-muted)"><?= number_format($total) ?> entries</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Date & Time</th><th>Admin</th><th>Action</th><th>Table</th><th>Record ID</th><th>Details</th><th>IP</th></tr></thead>
      <tbody>
      <?php $cnt=($page-1)*$perPage+1; foreach($logs as $log): ?>
      <tr>
        <td><?= $cnt++ ?></td>
        <td style="white-space:nowrap;font-size:.82rem"><?= date('d M Y H:i', strtotime($log->created_at)) ?></td>
        <td style="font-weight:600;font-size:.85rem"><?= clean($log->admin_name ?? 'System') ?></td>
        <td>
          <span class="badge <?= str_contains($log->action,'Delete')?'badge-danger':(str_contains($log->action,'Add')?'badge-success':'badge-info') ?>">
            <?= clean($log->action) ?>
          </span>
        </td>
        <td style="font-size:.8rem;color:var(--text-muted)"><?= clean($log->table_name ?? '—') ?></td>
        <td style="font-size:.82rem"><?= $log->record_id ?: '—' ?></td>
        <td style="font-size:.8rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= clean($log->details) ?>">
          <?= clean($log->details ?: '—') ?>
        </td>
        <td style="font-size:.78rem;color:var(--text-muted)"><?= clean($log->ip_address ?? '—') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($logs)): ?>
      <tr><td colspan="8" class="text-center text-muted" style="padding:2rem">No audit logs yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<div style="display:flex;justify-content:center;margin-top:1.5rem">
  <div class="pagination">
    <?php if($page>1): ?><a href="?page=<?= $page-1 ?>"><i class="fa fa-chevron-left"></i></a><?php endif; ?>
    <?php for($p=max(1,$page-3);$p<=min($pages,$page+3);$p++): ?>
    <a href="?page=<?= $p ?>" class="<?= $p===$page?'active':'' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if($page<$pages): ?><a href="?page=<?= $page+1 ?>"><i class="fa fa-chevron-right"></i></a><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
