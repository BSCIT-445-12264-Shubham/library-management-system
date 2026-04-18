<?php
// admin/reports.php — Report generation with CSV export
require_once 'includes/config.php';
admin_auth();

$page_title = 'Reports';

$report_type = $_GET['type'] ?? 'daily';
$from_date   = $_GET['from'] ?? date('Y-m-01');
$to_date     = $_GET['to']   ?? date('Y-m-d');
$export      = $_GET['export'] ?? '';

// ── Build query based on type ─────────────────────────────
function getReportData(PDO $pdo, string $type, string $from, string $to): array {
    $base = "SELECT i.id, i.student_id, s.full_name AS student_name, s.email,
                     b.title AS book_title, b.isbn,
                     i.issue_date, i.due_date, i.return_date, i.return_status,
                     i.fine_amount, i.fine_paid, i.remark
              FROM tblissuedbookdetails i
              JOIN tblstudents s ON s.student_id = i.student_id
              JOIN tblbooks b ON b.id = i.book_id
              WHERE DATE(i.issue_date) BETWEEN ? AND ?";
    $stmt = $pdo->prepare($base . " ORDER BY i.issue_date DESC");
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$data = getReportData($pdo, $report_type, $from_date, $to_date);

// ── CSV Export ────────────────────────────────────────────
if ($export === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="library_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Student ID','Student Name','Email','Book Title','ISBN','Issue Date','Due Date','Return Date','Returned','Fine (₹)','Fine Paid','Remark']);
    foreach ($data as $row) {
        fputcsv($out, [
            $row['id'], $row['student_id'], $row['student_name'], $row['email'],
            $row['book_title'], $row['isbn'],
            date('d-m-Y', strtotime($row['issue_date'])),
            date('d-m-Y', strtotime($row['due_date'])),
            $row['return_date'] ? date('d-m-Y', strtotime($row['return_date'])) : '',
            $row['return_status'] ? 'Yes' : 'No',
            $row['fine_amount'], $row['fine_paid'] ? 'Yes' : 'No',
            $row['remark']
        ]);
    }
    fclose($out); exit;
}

// ── Summary stats for date range ─────────────────────────
$totalInRange    = count($data);
$returnedInRange = count(array_filter($data, fn($r) => $r['return_status']));
$pendingInRange  = $totalInRange - $returnedInRange;
$fineInRange     = array_sum(array_column($data, 'fine_amount'));

// ── Monthly summary (last 12 months) ─────────────────────
$monthlySummary = [];
for ($i = 11; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $lbl = date('M Y', strtotime("-$i months"));
    $iss = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails WHERE DATE_FORMAT(issue_date,'%Y-%m')=?");
    $iss->execute([$m]);
    $ret = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails WHERE return_status=1 AND DATE_FORMAT(return_date,'%Y-%m')=?");
    $ret->execute([$m]);
    $fine = $pdo->prepare("SELECT COALESCE(SUM(fine_amount),0) FROM tblissuedbookdetails WHERE DATE_FORMAT(issue_date,'%Y-%m')=?");
    $fine->execute([$m]);
    $monthlySummary[] = ['month'=>$lbl,'issued'=>(int)$iss->fetchColumn(),'returned'=>(int)$ret->fetchColumn(),'fine'=>(float)$fine->fetchColumn()];
}

include 'includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h2>Reports</h2>
    <div class="breadcrumb">Analytics › Reports</div>
  </div>
  <div style="display:flex;gap:.5rem">
    <a href="?type=<?= $report_type ?>&from=<?= $from_date ?>&to=<?= $to_date ?>&export=csv" class="btn btn-success">
      <i class="fa fa-file-csv"></i> Export CSV
    </a>
    <button onclick="window.print()" class="btn btn-outline"><i class="fa fa-print"></i> Print</button>
  </div>
</div>

<!-- Filter -->
<div class="card card-body mb-3">
  <form method="GET" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap">
    <div>
      <label class="form-label">Report Type</label>
      <select name="type" class="form-control">
        <option value="daily"   <?= $report_type==='daily'  ?'selected':''?>>Daily</option>
        <option value="monthly" <?= $report_type==='monthly'?'selected':''?>>Monthly / Custom</option>
      </select>
    </div>
    <div>
      <label class="form-label">From Date</label>
      <input type="date" name="from" class="form-control" value="<?= $from_date ?>">
    </div>
    <div>
      <label class="form-label">To Date</label>
      <input type="date" name="to" class="form-control" value="<?= $to_date ?>">
    </div>
    <div style="display:flex;gap:.5rem;padding-bottom:1px">
      <button type="submit" class="btn btn-primary"><i class="fa fa-filter"></i> Generate</button>
      <!-- Quick ranges -->
      <a href="?type=daily&from=<?= date('Y-m-d') ?>&to=<?= date('Y-m-d') ?>" class="btn btn-outline btn-sm">Today</a>
      <a href="?type=monthly&from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-d') ?>" class="btn btn-outline btn-sm">This Month</a>
    </div>
  </form>
</div>

<!-- Summary cards -->
<div class="stat-grid mb-3" style="grid-template-columns:repeat(4,1fr)">
  <div class="stat-card">
    <div class="stat-info"><div class="stat-label">Total Issued</div><div class="stat-val"><?= $totalInRange ?></div></div>
    <div class="stat-icon-wrap ic-navy"><i class="fa fa-bookmark"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info"><div class="stat-label">Returned</div><div class="stat-val"><?= $returnedInRange ?></div></div>
    <div class="stat-icon-wrap ic-green"><i class="fa fa-check"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info"><div class="stat-label">Pending</div><div class="stat-val"><?= $pendingInRange ?></div></div>
    <div class="stat-icon-wrap ic-orange"><i class="fa fa-clock"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-info"><div class="stat-label">Fine Collected</div><div class="stat-val">₹<?= number_format($fineInRange, 0) ?></div></div>
    <div class="stat-icon-wrap ic-gold"><i class="fa fa-rupee-sign"></i></div>
  </div>
</div>

<!-- Monthly chart -->
<div class="card mb-3">
  <div class="card-header"><span class="card-title">12-Month Overview</span></div>
  <div class="card-body"><div class="chart-box"><canvas id="reportChart"></canvas></div></div>
</div>

<!-- Monthly summary table -->
<div class="card mb-3">
  <div class="card-header"><span class="card-title">Monthly Summary</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Month</th><th>Books Issued</th><th>Books Returned</th><th>Fine Collected (₹)</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($monthlySummary) as $m): ?>
      <tr>
        <td style="font-weight:600"><?= $m['month'] ?></td>
        <td><span class="badge badge-gold"><?= $m['issued'] ?></span></td>
        <td><span class="badge badge-success"><?= $m['returned'] ?></span></td>
        <td><?= $m['fine'] > 0 ? '₹'.number_format($m['fine'],2) : '—' ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Detail records -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Detail Records (<?= date('d M Y',strtotime($from_date)) ?> – <?= date('d M Y',strtotime($to_date)) ?>)</span>
    <span style="font-size:.82rem;color:var(--text-muted)"><?= $totalInRange ?> records</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Student</th><th>Book</th><th>Issued</th><th>Due</th><th>Returned</th><th>Fine</th><th>Status</th></tr></thead>
      <tbody>
      <?php $cnt=1; foreach($data as $row): ?>
      <tr>
        <td><?= $cnt++ ?></td>
        <td>
          <div style="font-weight:600"><?= htmlspecialchars($row['student_name']) ?></div>
          <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($row['student_id']) ?></div>
        </td>
        <td>
          <div style="font-size:.88rem;font-weight:500"><?= htmlspecialchars($row['book_title']) ?></div>
          <div style="font-size:.73rem;color:var(--text-muted)"><?= htmlspecialchars($row['isbn']) ?></div>
        </td>
        <td style="font-size:.82rem"><?= date('d M Y',strtotime($row['issue_date'])) ?></td>
        <td style="font-size:.82rem"><?= date('d M Y',strtotime($row['due_date'])) ?></td>
        <td style="font-size:.82rem"><?= $row['return_date'] ? date('d M Y',strtotime($row['return_date'])) : '—' ?></td>
        <td><?= $row['fine_amount']>0 ? '<span class="fine-badge">₹'.number_format($row['fine_amount'],2).'</span>' : '₹0' ?></td>
        <td><span class="badge <?= $row['return_status']?'badge-success':'badge-warning' ?>"><?= $row['return_status']?'Returned':'Pending' ?></span></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($data)): ?>
      <tr><td colspan="8" class="text-center text-muted" style="padding:2rem">No records in selected date range.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$labels  = json_encode(array_column($monthlySummary,'month'));
$issued  = json_encode(array_column($monthlySummary,'issued'));
$returned= json_encode(array_column($monthlySummary,'returned'));

$extra_js = <<<JS
<script>
new Chart(document.getElementById('reportChart').getContext('2d'), {
  type: 'line',
  data: {
    labels: $labels,
    datasets: [
      { label:'Issued', data:$issued, borderColor:'#0d1b2a', backgroundColor:'rgba(13,27,42,.08)', tension:.4, fill:true },
      { label:'Returned', data:$returned, borderColor:'#c9a84c', backgroundColor:'rgba(201,168,76,.08)', tension:.4, fill:true }
    ]
  },
  options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'top'}}, scales:{y:{beginAtZero:true,ticks:{stepSize:1}}} }
});
</script>
JS;

include 'includes/footer.php';
?>
