<?php
// ============================================================
//  public/admin/dashboard.php  —  Modern Admin Dashboard
// ============================================================
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

// ── KPIs ─────────────────────────────────────────────────────
$totalRevenue  = (float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments")['v'] ?? 0);
$monthRevenue  = (float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments WHERE MONTH(paid_at)=MONTH(NOW()) AND YEAR(paid_at)=YEAR(NOW())")['v'] ?? 0);
$lastMonthRev  = (float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments WHERE MONTH(paid_at)=MONTH(NOW()-INTERVAL 1 MONTH) AND YEAR(paid_at)=YEAR(NOW()-INTERVAL 1 MONTH)")['v'] ?? 0);
$activeProjs   = (int)(db1("SELECT COUNT(*) AS v FROM projects WHERE status IN('planning','in_progress','review')")['v'] ?? 0);
$totalClients  = (int)(db1("SELECT COUNT(*) AS v FROM clients")['v'] ?? 0);
$newClients    = (int)(db1("SELECT COUNT(*) AS v FROM clients WHERE created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY)")['v'] ?? 0);
$pendingAmt    = (float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE status IN('sent','overdue')")['v'] ?? 0);
$overdueCount  = (int)(db1("SELECT COUNT(*) AS v FROM invoices WHERE status='overdue'")['v'] ?? 0);
$openRequests  = (int)(db1("SELECT COUNT(*) AS v FROM requests WHERE status='open'")['v'] ?? 0);

// month-over-month growth
$revGrowth = $lastMonthRev > 0 ? round((($monthRevenue - $lastMonthRev) / $lastMonthRev) * 100) : 0;

// ── Revenue chart — last 7 months ────────────────────────────
$monthlyRev = dbq("SELECT DATE_FORMAT(paid_at,'%b') AS m, DATE_FORMAT(paid_at,'%Y-%m') AS mk, COALESCE(SUM(amount_paid),0) AS rev
    FROM payments WHERE paid_at >= DATE_SUB(NOW(),INTERVAL 7 MONTH)
    GROUP BY mk, m ORDER BY mk ASC");

// ── Project status ────────────────────────────────────────────
$projStatus = dbq("SELECT status, COUNT(*) AS n FROM projects GROUP BY status");
$statusMap  = array_column($projStatus,'n','status');

// ── Recent projects ───────────────────────────────────────────
$recentProjects = dbq("SELECT p.*, c.company_name,
    (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS task_count,
    (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS done_count
    FROM projects p JOIN clients c ON c.id=p.client_id ORDER BY p.updated_at DESC LIMIT 6");

// ── Recent invoices ───────────────────────────────────────────
$recentInvoices = dbq("SELECT i.*, c.company_name FROM invoices i JOIN clients c ON c.id=i.client_id ORDER BY i.created_at DESC LIMIT 5");

// ── Top clients by revenue ────────────────────────────────────
$topClients = dbq("SELECT c.company_name, COALESCE(SUM(p2.amount_paid),0) AS total
    FROM clients c
    LEFT JOIN invoices i ON i.client_id=c.id
    LEFT JOIN payments p2 ON p2.invoice_id=i.id
    GROUP BY c.id ORDER BY total DESC LIMIT 5");

// ── Activity feed ─────────────────────────────────────────────
$activity = dbq("SELECT n.*, u.name AS uname FROM notifications n LEFT JOIN users u ON u.id=n.user_id ORDER BY n.created_at DESC LIMIT 8");

require APP_PATH.'/views/layouts/admin_layout.php';
?>

<!-- ── Page header ── -->
<div class="page-header">
  <div class="page-header-left">
    <h1>Dashboard</h1>
    <p>Welcome back, <?= e(currentUser()['name']??'Admin') ?>. Here's what's happening today.</p>
  </div>
  <div class="page-header-actions">
    <a href="<?= APP_URL ?>/admin/projects.php?action=new" class="btn btn-secondary"><i class="ti ti-briefcase"></i> New project</a>
    <a href="<?= APP_URL ?>/admin/invoices.php?action=new" class="btn btn-primary"><i class="ti ti-plus"></i> New invoice</a>
  </div>
</div>

<!-- ── Quick actions ── -->
<div class="quick-grid">
  <a href="<?= APP_URL ?>/admin/projects.php?action=new" class="quick-card">
    <div class="quick-icon" style="background:#eef2ff;color:#6366f1"><i class="ti ti-plus"></i></div>
    <div><p class="quick-label">New project</p><p class="quick-sub">Start a project</p></div>
  </a>
  <a href="<?= APP_URL ?>/admin/invoices.php?action=new" class="quick-card">
    <div class="quick-icon" style="background:#dcfce7;color:#16a34a"><i class="ti ti-file-invoice"></i></div>
    <div><p class="quick-label">New invoice</p><p class="quick-sub">Bill a client</p></div>
  </a>
  <a href="<?= APP_URL ?>/admin/clients.php?action=new" class="quick-card">
    <div class="quick-icon" style="background:#fef3c7;color:#d97706"><i class="ti ti-user-plus"></i></div>
    <div><p class="quick-label">Add client</p><p class="quick-sub">Onboard new</p></div>
  </a>
  <a href="<?= APP_URL ?>/admin/ai-assistant.php" class="quick-card">
    <div class="quick-icon" style="background:#fae8ff;color:#9333ea"><i class="ti ti-robot"></i></div>
    <div><p class="quick-label">AI Assistant</p><p class="quick-sub">Ask anything</p></div>
  </a>
</div>

<!-- ── Alerts ── -->
<?php if($overdueCount > 0 || $openRequests > 0): ?>
<div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
  <?php if($overdueCount>0): ?>
  <a href="<?= APP_URL ?>/admin/invoices.php?status=overdue" style="display:flex;align-items:center;gap:8px;background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 16px;border-radius:10px;font-size:13px;font-weight:600;">
    <i class="ti ti-alert-triangle"></i> <?= $overdueCount ?> overdue invoice<?= $overdueCount>1?'s':'' ?> — <?= money($pendingAmt) ?> outstanding
  </a>
  <?php endif; ?>
  <?php if($openRequests>0): ?>
  <a href="<?= APP_URL ?>/admin/requests.php" style="display:flex;align-items:center;gap:8px;background:#fef3c7;color:#92400e;border:1px solid #fde68a;padding:10px 16px;border-radius:10px;font-size:13px;font-weight:600;">
    <i class="ti ti-message"></i> <?= $openRequests ?> open client request<?= $openRequests>1?'s':'' ?>
  </a>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- ── KPI Cards ── -->
<div class="kpi-grid">
  <div class="kpi" style="--kpi-color:#6366f1">
    <div class="kpi-icon"><i class="ti ti-currency-dollar"></i></div>
    <p class="kpi-label">Total Revenue</p>
    <p class="kpi-value"><?= money($totalRevenue) ?></p>
    <p class="kpi-trend <?= $revGrowth>=0?'trend-up':'trend-down' ?>">
      <i class="ti ti-arrow-<?= $revGrowth>=0?'up':'down' ?>"></i>
      <?= money($monthRevenue) ?> this month
      <?php if($revGrowth!==0): ?><span style="margin-left:4px;opacity:.7">(<?= ($revGrowth>0?'+':'').$revGrowth ?>%)</span><?php endif; ?>
    </p>
  </div>
  <div class="kpi" style="--kpi-color:#10b981">
    <div class="kpi-icon"><i class="ti ti-briefcase"></i></div>
    <p class="kpi-label">Active Projects</p>
    <p class="kpi-value"><?= $activeProjs ?></p>
    <p class="kpi-trend trend-neu"><i class="ti ti-point"></i> <?= array_sum(array_column($projStatus,'n')) ?> total projects</p>
  </div>
  <div class="kpi" style="--kpi-color:#f59e0b">
    <div class="kpi-icon"><i class="ti ti-clock"></i></div>
    <p class="kpi-label">Pending Invoices</p>
    <p class="kpi-value"><?= money($pendingAmt) ?></p>
    <p class="kpi-trend <?= $overdueCount>0?'trend-down':'trend-neu' ?>">
      <i class="ti ti-<?= $overdueCount>0?'alert-triangle':'check' ?>"></i>
      <?= $overdueCount ?> overdue
    </p>
  </div>
  <div class="kpi" style="--kpi-color:#3b82f6">
    <div class="kpi-icon"><i class="ti ti-users"></i></div>
    <p class="kpi-label">Total Clients</p>
    <p class="kpi-value"><?= $totalClients ?></p>
    <p class="kpi-trend trend-up"><i class="ti ti-arrow-up"></i> +<?= $newClients ?> this month</p>
  </div>
</div>

<!-- ── Charts row ── -->
<div class="grid-2-1" style="margin-bottom:24px;">
  <div class="chart-card">
    <div class="chart-card-header">
      <div><p class="chart-card-title">Revenue over time</p><p class="chart-card-sub">Last 7 months</p></div>
      <span class="metric-delta <?= $revGrowth>=0?'delta-up':'delta-down' ?>">
        <i class="ti ti-trend-<?= $revGrowth>=0?'up':'down-2' ?>"></i> <?= ($revGrowth>0?'+':'').$revGrowth ?>% MoM
      </span>
    </div>
    <div style="height:220px"><canvas id="revenueChart"></canvas></div>
  </div>
  <div class="chart-card">
    <div class="chart-card-header">
      <div><p class="chart-card-title">Project status</p><p class="chart-card-sub"><?= array_sum(array_column($projStatus,'n')) ?> total</p></div>
    </div>
    <div style="height:220px"><canvas id="statusChart"></canvas></div>
  </div>
</div>

<!-- ── Projects & Invoices ── -->
<div class="grid-2" style="margin-bottom:24px;">

  <!-- Recent projects -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <h3>Recent projects</h3>
      <a href="<?= APP_URL ?>/admin/projects.php" style="font-size:12px;color:var(--brand);">View all →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Project</th><th>Client</th><th>Progress</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($recentProjects as $p):
          $prog = $p['task_count']>0 ? round(($p['done_count']/$p['task_count'])*100) : 0;
          $pc   = $prog>=75?'#10b981':($prog>=40?'#f59e0b':'#6366f1');
        ?>
        <tr data-search="<?= e($p['title'].' '.$p['company_name']) ?>">
          <td class="td-bold"><?= e(truncate($p['title'],28)) ?></td>
          <td class="td-muted"><?= e($p['company_name']) ?></td>
          <td style="min-width:100px;">
            <div class="progress-track"><div class="progress-fill" style="width:<?= $prog ?>%;background:<?= $pc ?>"></div></div>
            <span style="font-size:11px;color:var(--text3)"><?= $prog ?>%</span>
          </td>
          <td><?= statusBadge($p['status']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($recentProjects)): ?><tr><td colspan="4" style="text-align:center;padding:32px;color:var(--text3)">No projects yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent invoices -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <h3>Recent invoices</h3>
      <a href="<?= APP_URL ?>/admin/invoices.php" style="font-size:12px;color:var(--brand);">View all →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Invoice</th><th>Client</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($recentInvoices as $inv): ?>
        <tr>
          <td class="td-bold"><?= e($inv['invoice_number']) ?></td>
          <td class="td-muted"><?= e($inv['company_name']) ?></td>
          <td><strong><?= money((float)$inv['amount']) ?></strong></td>
          <td><?= statusBadge($inv['status']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($recentInvoices)): ?><tr><td colspan="4" style="text-align:center;padding:32px;color:var(--text3)">No invoices yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Top clients + Activity ── -->
<div class="grid-2-1">

  <!-- Top clients -->
  <div class="card" style="padding:0;overflow:hidden;">
    <div class="card-header" style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <h3>Top clients by revenue</h3>
    </div>
    <div style="padding:16px 20px;">
      <?php foreach($topClients as $i=>$cl):
        $max = max(array_column($topClients,'total')) ?: 1;
        $pct = round(($cl['total']/$max)*100);
        $colors=['#6366f1','#10b981','#f59e0b','#3b82f6','#ec4899'];
        $c=$colors[$i]??'#6366f1';
      ?>
      <div style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;">
          <span style="font-weight:600"><?= e($cl['company_name']) ?></span>
          <span style="color:var(--text2)"><?= money((float)$cl['total']) ?></span>
        </div>
        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $c ?>"></div></div>
      </div>
      <?php endforeach; ?>
      <?php if(empty($topClients)): ?><p style="color:var(--text3);font-size:13px;text-align:center;padding:20px 0">No data yet.</p><?php endif; ?>
    </div>
  </div>

  <!-- Activity feed -->
  <div class="card">
    <div class="card-header">
      <h3>Recent activity</h3>
      <a href="<?= APP_URL ?>/admin/notifications.php" style="font-size:12px;color:var(--brand)">See all →</a>
    </div>
    <?php if(empty($activity)): ?>
    <p style="color:var(--text3);font-size:13px;text-align:center;padding:20px 0">No activity yet.</p>
    <?php endif; ?>
    <?php foreach($activity as $a): ?>
    <div class="list-item">
      <div style="width:34px;height:34px;border-radius:9px;background:<?= e($a['color']??'#6366f1') ?>20;color:<?= e($a['color']??'#6366f1') ?>;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;">
        <i class="ti <?= e($a['icon']??'ti-bell') ?>"></i>
      </div>
      <div class="list-info">
        <strong><?= e(truncate($a['title'],40)) ?></strong>
        <small><?= timeAgo($a['created_at']) ?></small>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<?php
$revLabels = json_encode(array_column($monthlyRev,'m'));
$revData   = json_encode(array_map('floatval', array_column($monthlyRev,'rev')));
$extraJs   = "
initRevenueChart({$revLabels},{$revData});
initStatusChart([
  ".intval($statusMap['in_progress']??0).",
  ".intval($statusMap['review']??0).",
  ".intval($statusMap['completed']??0).",
  ".intval($statusMap['on_hold']??0).",
  ".intval($statusMap['cancelled']??0)."
]);";
require APP_PATH.'/views/layouts/admin_layout_end.php';
?>
