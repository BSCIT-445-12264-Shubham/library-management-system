<?php
// admin/dashboard.php — Admin dashboard with analytics
require_once 'includes/config.php';
admin_auth();

$page_title = 'Dashboard';

// ── Core statistics ──────────────────────────────────────
$totalBooks    = $pdo->query("SELECT COUNT(*) FROM tblbooks")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM tblstudents WHERE status=1")->fetchColumn();
$totalAuthors  = $pdo->query("SELECT COUNT(*) FROM tblauthors")->fetchColumn();
$totalCats     = $pdo->query("SELECT COUNT(*) FROM tblcategory")->fetchColumn();

$totalIssued   = $pdo->query("SELECT COUNT(*) FROM tblissuedbookdetails")->fetchColumn();
$currentIssued = $pdo->query("SELECT COUNT(*) FROM tblissuedbookdetails WHERE return_status=0")->fetchColumn();
$returned      = $pdo->query("SELECT COUNT(*) FROM tblissuedbookdetails WHERE return_status=1")->fetchColumn();
$overdueCount  = $pdo->query("SELECT COUNT(*) FROM tblissuedbookdetails WHERE return_status=0 AND due_date < NOW()")->fetchColumn();

$pendingFine   = $pdo->query("SELECT COALESCE(SUM(fine_amount),0) FROM tblissuedbookdetails WHERE return_status=0")->fetchColumn();
$collectedFine = $pdo->query("SELECT COALESCE(SUM(fine_amount),0) FROM tblissuedbookdetails WHERE return_status=1")->fetchColumn();

// ── Monthly chart data (last 6 months) ───────────────────
$chartLabels = $chartIssued = $chartReturned = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $chartLabels[] = $label;

    $iss = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails WHERE DATE_FORMAT(issue_date,'%Y-%m')=?");
    $iss->execute([$month]); $chartIssued[] = (int)$iss->fetchColumn();

    $ret = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails WHERE return_status=1 AND DATE_FORMAT(return_date,'%Y-%m')=?");
    $ret->execute([$month]); $chartReturned[] = (int)$ret->fetchColumn();
}

// ── Category distribution ─────────────────────────────────
$catData = $pdo->query("
    SELECT c.name, COUNT(b.id) AS cnt
    FROM tblcategory c
    LEFT JOIN tblbooks b ON b.cat_id = c.id
    GROUP BY c.id, c.name ORDER BY cnt DESC LIMIT 6
")->fetchAll();

// ── Recent issued books ───────────────────────────────────
$recentIssued = $pdo->query("
    SELECT i.*, b.title, s.full_name AS student_name, i.due_date
    FROM tblissuedbookdetails i
    JOIN tblbooks b ON b.id = i.book_id
    JOIN tblstudents s ON s.student_id = i.student_id
    WHERE i.return_status = 0
    ORDER BY i.issue_date DESC LIMIT 8
")->fetchAll();

// ── Recent registrations ──────────────────────────────────
$recentStudents = $pdo->query("SELECT * FROM tblstudents ORDER BY created_at DESC LIMIT 5")->fetchAll();

$extra_head = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>';
include 'includes/header.php';
?>

<!-- Stat cards -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Books</div>
      <div class="stat-val"><?= number_format($totalBooks) ?></div>
      <div class="stat-sub">In library collection</div>
    </div>
    <div class="stat-icon-wrap ic-navy"><i class="fa fa-book"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Active Students</div>
      <div class="stat-val"><?= number_format($totalStudents) ?></div>
      <div class="stat-sub">Registered members</div>
    </div>
    <div class="stat-icon-wrap ic-blue"><i class="fa fa-users"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Currently Issued</div>
      <div class="stat-val"><?= number_format($currentIssued) ?></div>
      <div class="stat-sub">Books not returned</div>
    </div>
    <div class="stat-icon-wrap ic-gold"><i class="fa fa-bookmark"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Overdue Books</div>
      <div class="stat-val" style="<?= $overdueCount > 0 ? 'color:var(--danger)' : '' ?>"><?= number_format($overdueCount) ?></div>
      <div class="stat-sub">Past due date</div>
    </div>
    <div class="stat-icon-wrap ic-<?= $overdueCount > 0 ? 'red' : 'green' ?>">
      <i class="fa fa-<?= $overdueCount > 0 ? 'triangle-exclamation' : 'circle-check' ?>"></i>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Pending Fine</div>
      <div class="stat-val" style="<?= $pendingFine > 0 ? 'color:var(--danger)' : '' ?>">₹<?= number_format($pendingFine, 0) ?></div>
      <div class="stat-sub">Uncollected fines</div>
    </div>
    <div class="stat-icon-wrap ic-orange"><i class="fa fa-indian-rupee-sign"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info">
      <div class="stat-label">Total Returned</div>
      <div class="stat-val"><?= number_format($returned) ?></div>
      <div class="stat-sub">Successfully returned</div>
    </div>
    <div class="stat-icon-wrap ic-green"><i class="fa fa-rotate-left"></i></div>
  </div>
</div>

<!-- Charts row -->
<div class="grid-2 mb-3">
  <!-- Monthly trend chart -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Monthly Trend (Last 6 Months)</span>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="trendChart"></canvas></div>
    </div>
  </div>
  <!-- Category pie -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Books by Category</span>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="catChart"></canvas></div>
    </div>
  </div>
</div>

<!-- Bottom row -->
<div class="grid-2">
  <!-- Recent issued -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Active Issues</span>
      <a href="manage-issued-books.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Book</th><th>Student</th><th>Due Date</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($recentIssued as $row):
          $overdue = new DateTime() > new DateTime($row->due_date);
        ?>
        <tr>
          <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= clean($row->title) ?>">
            <?= clean($row->title) ?>
          </td>
          <td><?= clean($row->student_name) ?></td>
          <td><?= date('d M', strtotime($row->due_date)) ?></td>
          <td>
            <?php if ($overdue): ?>
              <span class="badge badge-danger">Overdue</span>
            <?php else: ?>
              <span class="badge badge-warning">Issued</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentIssued)): ?>
        <tr><td colspan="4" class="text-center text-muted" style="padding:1.5rem">No active issues</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Quick actions + recent students -->
  <div style="display:flex;flex-direction:column;gap:1.25rem">
    <!-- Quick actions -->
    <div class="card card-body">
      <div class="card-title mb-2">Quick Actions</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem">
        <a href="add-book.php"         class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Book</a>
        <a href="issue-book.php"       class="btn btn-gold btn-sm"><i class="fa fa-arrow-right"></i> Issue Book</a>
        <a href="manage-students.php"  class="btn btn-outline btn-sm"><i class="fa fa-users"></i> Students</a>
        <a href="reports.php"          class="btn btn-outline btn-sm"><i class="fa fa-chart-bar"></i> Reports</a>
        <a href="manage-books.php"     class="btn btn-outline btn-sm"><i class="fa fa-book"></i> Books</a>
        <a href="fine-config.php"      class="btn btn-outline btn-sm"><i class="fa fa-rupee-sign"></i> Fine Config</a>
      </div>
    </div>
    <!-- Recent students -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">New Members</span>
        <a href="manage-students.php" class="btn btn-sm btn-outline">All</a>
      </div>
      <div style="padding:.5rem 0">
        <?php foreach ($recentStudents as $s): ?>
        <div style="display:flex;align-items:center;gap:.75rem;padding:.65rem 1rem;border-bottom:1px solid var(--border)">
          <div style="width:34px;height:34px;border-radius:50%;background:var(--sidebar-bg);color:var(--gold);display:grid;place-items:center;font-size:.75rem;font-weight:700;flex-shrink:0">
            <?= strtoupper(substr($s->full_name, 0, 2)) ?>
          </div>
          <div style="flex:1;overflow:hidden">
            <div style="font-weight:600;font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= clean($s->full_name) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted)"><?= clean($s->student_id) ?></div>
          </div>
          <div style="font-size:.72rem;color:var(--text-muted)"><?= date('d M', strtotime($s->created_at)) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php
$chartLabelsJson  = json_encode($chartLabels);
$chartIssuedJson  = json_encode($chartIssued);
$chartReturnedJson= json_encode($chartReturned);
$catNamesJson     = json_encode(array_column($catData, 'name'));
$catCountsJson    = json_encode(array_column($catData, 'cnt'));

$extra_js = <<<JS
<script>
// Monthly trend chart
const ctx1 = document.getElementById('trendChart').getContext('2d');
new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: $chartLabelsJson,
    datasets: [
      { label:'Issued', data:$chartIssuedJson, backgroundColor:'rgba(13,27,42,.8)', borderRadius:5 },
      { label:'Returned', data:$chartReturnedJson, backgroundColor:'rgba(201,168,76,.7)', borderRadius:5 }
    ]
  },
  options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'top'} }, scales:{ y:{ beginAtZero:true, ticks:{stepSize:1} } } }
});

// Category doughnut
const ctx2 = document.getElementById('catChart').getContext('2d');
new Chart(ctx2, {
  type: 'doughnut',
  data: {
    labels: $catNamesJson,
    datasets: [{ data:$catCountsJson, backgroundColor:['#0d1b2a','#c9a84c','#2e7d54','#1e6fa5','#d97706','#c0392b'], borderWidth:2 }]
  },
  options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'right'} } }
});
</script>
JS;

include 'includes/footer.php';
?>
