<?php
// ============================================================
//  public/admin/analytics.php
// ============================================================
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();

$pageTitle  = 'Analytics';
$activePage = 'analytics';

// ── Metrics ──────────────────────────────────────────────────
$totalRev    = (float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments")['v']??0);
$totalInv    = (int)(db1("SELECT COUNT(*) AS v FROM invoices")['v']??0);
$paidInv     = (int)(db1("SELECT COUNT(*) AS v FROM invoices WHERE status='paid'")['v']??0);
$totalProj   = (int)(db1("SELECT COUNT(*) AS v FROM projects")['v']??0);
$completedP  = (int)(db1("SELECT COUNT(*) AS v FROM projects WHERE status='completed'")['v']??0);
$totalCli    = (int)(db1("SELECT COUNT(*) AS v FROM clients")['v']??0);
$avgInv      = $paidInv>0 ? $totalRev/$paidInv : 0;

// ── Revenue by month — 12 months ─────────────────────────────
$revByMonth = dbq("SELECT DATE_FORMAT(paid_at,'%b %y') AS label, DATE_FORMAT(paid_at,'%Y-%m') AS mk, COALESCE(SUM(amount_paid),0) AS rev
    FROM payments WHERE paid_at>=DATE_SUB(NOW(),INTERVAL 12 MONTH)
    GROUP BY mk,label ORDER BY mk ASC");

// ── Revenue vs expenses (fake expenses = 60% of revenue for demo) ──
$revExpData = dbq("SELECT DATE_FORMAT(paid_at,'%b %y') AS label, DATE_FORMAT(paid_at,'%Y-%m') AS mk, COALESCE(SUM(amount_paid),0) AS rev
    FROM payments WHERE paid_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY mk,label ORDER BY mk ASC");

// ── Invoice status breakdown ──────────────────────────────────
$invStatus = dbq("SELECT status, COUNT(*) AS n, COALESCE(SUM(amount),0) AS total FROM invoices GROUP BY status");

// ── Project completion rate ───────────────────────────────────
$projByStatus = dbq("SELECT status, COUNT(*) AS n FROM projects GROUP BY status");

// ── Top services (by invoice amount) ─────────────────────────
$topServices = dbq("SELECT ii.description, COALESCE(SUM(ii.quantity*ii.unit_price),0) AS revenue, COUNT(*) AS count
    FROM invoice_items ii GROUP BY ii.description ORDER BY revenue DESC LIMIT 6");

// ── Monthly new clients ───────────────────────────────────────
$newClients = dbq("SELECT DATE_FORMAT(created_at,'%b %y') AS label, COUNT(*) AS n
    FROM clients WHERE created_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY DATE_FORMAT(created_at,'%Y-%m') ASC");

require APP_PATH.'/views/layouts/admin_layout.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>Analytics</h1>
    <p>Business performance overview and insights.</p>
  </div>
  <div class="page-header-actions">
    <select onchange="window.location='?period='+this.value" class="form-control" style="width:140px">
      <option value="12">Last 12 months</option>
      <option value="6">Last 6 months</option>
      <option value="3">Last 3 months</option>
    </select>
  </div>
</div>

<!-- ── KPI row ── -->
<div class="analytics-kpis">
  <?php
  $kpis=[
    ['Total Revenue',      money($totalRev),              'ti-currency-dollar','#6366f1'],
    ['Avg Invoice Value',  money($avgInv),                'ti-receipt',        '#10b981'],
    ['Total Invoices',     $totalInv.' / '.$paidInv.' paid','ti-file-invoice', '#f59e0b'],
    ['Projects',           $totalProj.' / '.$completedP.' done','ti-briefcase','#3b82f6'],
    ['Total Clients',      $totalCli,                     'ti-users',          '#ec4899'],
  ];
  foreach($kpis as [$lbl,$val,$icon,$col]):
  ?>
  <div class="kpi" style="--kpi-color:<?= $col ?>">
    <div class="kpi-icon"><i class="ti <?= $icon ?>"></i></div>
    <p class="kpi-label"><?= $lbl ?></p>
    <p class="kpi-value" style="font-size:20px"><?= $val ?></p>
  </div>
  <?php endforeach; ?>
</div>

<!-- ── Revenue chart ── -->
<div class="chart-card" style="margin-bottom:24px;">
  <div class="chart-card-header">
    <div><p class="chart-card-title">Revenue trend — 12 months</p><p class="chart-card-sub">Monthly collected payments</p></div>
    <span class="tag tag-blue"><i class="ti ti-chart-line"></i> Line</span>
  </div>
  <div style="height:260px"><canvas id="revenueChart"></canvas></div>
</div>

<!-- ── 3-col charts ── -->
<div class="grid-3" style="margin-bottom:24px;">

  <!-- Rev vs Expenses -->
  <div class="chart-card" style="grid-column:span 2">
    <div class="chart-card-header">
      <div><p class="chart-card-title">Revenue vs Expenses</p><p class="chart-card-sub">Last 6 months</p></div>
    </div>
    <div style="height:220px"><canvas id="revExpChart"></canvas></div>
  </div>

  <!-- Invoice status donut -->
  <div class="chart-card">
    <div class="chart-card-header">
      <div><p class="chart-card-title">Invoice status</p><p class="chart-card-sub">By count</p></div>
    </div>
    <div style="height:220px"><canvas id="invoiceStatusChart"></canvas></div>
  </div>
</div>

<!-- ── Tables row ── -->
<div class="grid-2" style="margin-bottom:24px;">

  <!-- Top services -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <h3>Top services by revenue</h3>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Service</th><th>Bookings</th><th>Revenue</th></tr></thead>
        <tbody>
        <?php foreach($topServices as $ts): ?>
        <tr>
          <td class="td-bold"><?= e(truncate($ts['description'],36)) ?></td>
          <td class="td-muted"><?= $ts['count'] ?></td>
          <td><strong><?= money((float)$ts['revenue']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($topServices)): ?><tr><td colspan="3" style="text-align:center;color:var(--text3);padding:32px">No data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Invoice status table -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <h3>Invoice breakdown</h3>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Status</th><th>Count</th><th>Total value</th></tr></thead>
        <tbody>
        <?php foreach($invStatus as $is): ?>
        <tr>
          <td><?= statusBadge($is['status']) ?></td>
          <td class="td-muted"><?= $is['n'] ?></td>
          <td><strong><?= money((float)$is['total']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Project completion + New clients ── -->
<div class="grid-2">
  <div class="chart-card">
    <div class="chart-card-header"><div><p class="chart-card-title">Project status breakdown</p></div></div>
    <div style="height:200px"><canvas id="projStatusChart"></canvas></div>
  </div>
  <div class="chart-card">
    <div class="chart-card-header"><div><p class="chart-card-title">New clients per month</p></div></div>
    <div style="height:200px"><canvas id="newClientsChart"></canvas></div>
  </div>
</div>

<?php
$rLabels  = json_encode(array_column($revByMonth,'label'));
$rData    = json_encode(array_map('floatval',array_column($revByMonth,'rev')));

$reLabels = json_encode(array_column($revExpData,'label'));
$reRev    = json_encode(array_map('floatval',array_column($revExpData,'rev')));
$reExp    = json_encode(array_map(fn($r)=>round((float)$r['rev']*0.55,2), $revExpData)); // simulated expenses

$isLabels = json_encode(array_column($invStatus,'status'));
$isData   = json_encode(array_map('intval',array_column($invStatus,'n')));

$psLabels = json_encode(array_column($projByStatus,'status'));
$psData   = json_encode(array_map('intval',array_column($projByStatus,'n')));

$ncLabels = json_encode(array_column($newClients,'label'));
$ncData   = json_encode(array_map('intval',array_column($newClients,'n')));

$extraJs = "
initRevenueChart({$rLabels},{$rData});
initRevExpChart({$reLabels},{$reRev},{$reExp});
initDonutChart('invoiceStatusChart',{$isLabels},{$isData},['#10b981','#3b82f6','#94a3b8','#ef4444','#f59e0b']);
initDonutChart('projStatusChart',{$psLabels},{$psData},['#6366f1','#f59e0b','#10b981','#94a3b8','#ef4444']);

// New clients bar
(function(){
  const ctx=document.getElementById('newClientsChart');
  if(!ctx)return;
  new Chart(ctx,{
    type:'bar',
    data:{labels:{$ncLabels},datasets:[{label:'New clients',data:{$ncData},backgroundColor:'rgba(16,185,129,0.75)',borderRadius:6,borderSkipped:false}]},
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false}},y:{grid:{color:'rgba(0,0,0,0.04)'},ticks:{stepSize:1}}}}
  });
})();
";
require APP_PATH.'/views/layouts/admin_layout_end.php';
?>
