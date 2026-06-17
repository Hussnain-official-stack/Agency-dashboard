<?php
// ============================================================
//  public/client/dashboard.php  —  Client Dashboard
// ============================================================
require_once dirname(__DIR__,2).'/app/config/config.php';
requireClient();

$pageTitle='My Dashboard'; $activePage='dashboard';

$client = db1("SELECT c.*, u.name FROM clients c JOIN users u ON u.id=c.user_id WHERE u.id=?", [$_SESSION['user_id']]);
if (!$client) { setFlash('error','Profile not found.'); redirect(APP_URL.'/login.php'); }
$cid = $client['id'];

// ── Stats ─────────────────────────────────────────────────────
$activeProjects = (int)(db1("SELECT COUNT(*) AS v FROM projects WHERE client_id=? AND status IN('planning','in_progress','review')",[$cid])['v']??0);
$completedProj  = (int)(db1("SELECT COUNT(*) AS v FROM projects WHERE client_id=? AND status='completed'",[$cid])['v']??0);
$paidInvoices   = (int)(db1("SELECT COUNT(*) AS v FROM invoices WHERE client_id=? AND status='paid'",[$cid])['v']??0);
$outstanding    = (float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE client_id=? AND status IN('sent','overdue')",[$cid])['v']??0);
$openRequests   = (int)(db1("SELECT COUNT(*) AS v FROM requests WHERE client_id=? AND status IN('open','in_review')",[$cid])['v']??0);
$totalSpent     = (float)(db1("SELECT COALESCE(SUM(p.amount_paid),0) AS v FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE i.client_id=?",[$cid])['v']??0);

// ── Active projects ────────────────────────────────────────────
$projects = dbq("SELECT p.*,
    (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS task_count,
    (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS done_count
    FROM projects p WHERE p.client_id=?
    ORDER BY FIELD(p.status,'in_progress','review','planning','on_hold','completed'), p.due_date ASC
    LIMIT 4", [$cid]);

// ── Recent invoices ────────────────────────────────────────────
$invoices = dbq("SELECT i.*,p.title AS project_title FROM invoices i
    LEFT JOIN projects p ON p.id=i.project_id WHERE i.client_id=? ORDER BY i.created_at DESC LIMIT 4", [$cid]);

// ── Recent requests ────────────────────────────────────────────
$requests = dbq("SELECT r.*,p.title AS project_title FROM requests r
    LEFT JOIN projects p ON p.id=r.project_id WHERE r.client_id=? ORDER BY r.created_at DESC LIMIT 3", [$cid]);

// ── Recent files ───────────────────────────────────────────────
$files = dbq("SELECT f.*,p.title AS project_title FROM files f
    LEFT JOIN projects p ON p.id=f.project_id WHERE f.client_id=? ORDER BY f.uploaded_at DESC LIMIT 4", [$cid]);

require APP_PATH.'/views/layouts/client_layout.php';
?>

<!-- Welcome banner -->
<div style="background:linear-gradient(135deg,#6366f1 0%,#764ba2 100%);border-radius:var(--radius-lg);padding:28px 32px;margin-bottom:24px;color:#fff;position:relative;overflow:hidden">
  <div style="position:absolute;right:-20px;top:-20px;width:180px;height:180px;background:rgba(255,255,255,.06);border-radius:50%"></div>
  <div style="position:absolute;right:60px;bottom:-40px;width:120px;height:120px;background:rgba(255,255,255,.04);border-radius:50%"></div>
  <p style="font-size:13px;opacity:.8;margin-bottom:4px">Welcome back</p>
  <h2 style="font-size:22px;font-weight:800;margin-bottom:4px"><?= e($client['company_name']) ?></h2>
  <p style="font-size:13px;opacity:.75">Here's an overview of your projects and account.</p>
  <div style="display:flex;gap:24px;margin-top:20px">
    <div><p style="font-size:11px;opacity:.7;text-transform:uppercase;letter-spacing:.06em">Total invested</p><p style="font-size:20px;font-weight:800"><?= money($totalSpent) ?></p></div>
    <div style="width:1px;background:rgba(255,255,255,.2)"></div>
    <div><p style="font-size:11px;opacity:.7;text-transform:uppercase;letter-spacing:.06em">Outstanding</p><p style="font-size:20px;font-weight:800;color:<?= $outstanding>0?'#fca5a5':'#86efac' ?>"><?= money($outstanding) ?></p></div>
    <div style="width:1px;background:rgba(255,255,255,.2)"></div>
    <div><p style="font-size:11px;opacity:.7;text-transform:uppercase;letter-spacing:.06em">Projects</p><p style="font-size:20px;font-weight:800"><?= $activeProjects ?> active</p></div>
  </div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px">
  <div class="kpi" style="--kpi-color:#6366f1"><div class="kpi-icon"><i class="ti ti-briefcase"></i></div><p class="kpi-label">Active Projects</p><p class="kpi-value"><?= $activeProjects ?></p><p class="kpi-trend trend-neu"><i class="ti ti-circle-check"></i> <?= $completedProj ?> completed</p></div>
  <div class="kpi" style="--kpi-color:#10b981"><div class="kpi-icon"><i class="ti ti-file-check"></i></div><p class="kpi-label">Paid Invoices</p><p class="kpi-value"><?= $paidInvoices ?></p><p class="kpi-trend trend-up"><i class="ti ti-arrow-up"></i> On time</p></div>
  <div class="kpi" style="--kpi-color:<?= $outstanding>0?'#ef4444':'#10b981' ?>"><div class="kpi-icon"><i class="ti ti-credit-card"></i></div><p class="kpi-label">Outstanding</p><p class="kpi-value"><?= money($outstanding) ?></p><p class="kpi-trend <?= $outstanding>0?'trend-down':'trend-up' ?>"><i class="ti ti-<?= $outstanding>0?'alert-triangle':'check' ?>"></i> <?= $outstanding>0?'Awaiting payment':'All clear' ?></p></div>
  <div class="kpi" style="--kpi-color:#f59e0b"><div class="kpi-icon"><i class="ti ti-message"></i></div><p class="kpi-label">Open Requests</p><p class="kpi-value"><?= $openRequests ?></p><p class="kpi-trend trend-neu"><i class="ti ti-clock"></i> In progress</p></div>
</div>

<!-- Projects -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
  <h2 style="font-size:15px;font-weight:700">My projects</h2>
  <a href="<?= APP_URL ?>/client/projects.php" style="font-size:12px;color:var(--brand)">View all →</a>
</div>

<div class="grid-2" style="margin-bottom:24px">
<?php foreach($projects as $p):
  $prog = $p['task_count']>0 ? round(($p['done_count']/$p['task_count'])*100) : 0;
  $pc   = $prog>=75?'#10b981':($prog>=40?'#f59e0b':'#6366f1');
  $daysLeft = $p['due_date'] ? (int)ceil((strtotime($p['due_date'])-time())/86400) : null;
?>
<div class="card" style="padding:0;overflow:hidden">
  <div style="height:3px;background:<?= $pc ?>;width:<?= $prog ?>%"></div>
  <div style="padding:16px 18px">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px">
      <div>
        <p style="font-weight:700;font-size:14px"><?= e($p['title']) ?></p>
        <?php if($p['description']): ?><p style="font-size:12px;color:var(--text3);margin-top:2px"><?= e(truncate($p['description'],60)) ?></p><?php endif; ?>
      </div>
      <?= statusBadge($p['status']) ?>
    </div>

    <!-- Progress -->
    <div style="margin-bottom:12px">
      <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text3);margin-bottom:5px">
        <span><?= $p['done_count'] ?>/<?= $p['task_count'] ?> tasks done</span>
        <span style="font-weight:700;color:<?= $pc ?>"><?= $prog ?>%</span>
      </div>
      <div class="progress-track" style="height:6px"><div class="progress-fill" style="width:<?= $prog ?>%;background:<?= $pc ?>"></div></div>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text3)">
      <span><i class="ti ti-currency-dollar"></i> <?= money((float)$p['budget']) ?></span>
      <?php if($daysLeft!==null): ?>
      <span style="color:<?= $daysLeft<0?'#ef4444':($daysLeft<=7?'#f59e0b':'var(--text3)') ?>">
        <i class="ti ti-calendar"></i>
        <?= $daysLeft<0 ? abs($daysLeft).' days overdue' : ($daysLeft===0?'Due today':$daysLeft.' days left') ?>
      </span>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php if(empty($projects)): ?>
<div class="empty-state" style="grid-column:1/-1"><i class="ti ti-briefcase"></i><h3>No active projects</h3><p>Your projects will appear here once created.</p></div>
<?php endif; ?>
</div>

<!-- Invoices + Requests -->
<div class="grid-2" style="margin-bottom:24px">

  <!-- Invoices -->
  <div class="card" style="padding:0;overflow:hidden">
    <div class="card-header" style="padding:14px 18px;border-bottom:1px solid var(--border)">
      <h3>Recent invoices</h3>
      <a href="<?= APP_URL ?>/client/invoices.php" style="font-size:12px;color:var(--brand)">View all →</a>
    </div>
    <div>
    <?php foreach($invoices as $inv): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid var(--border)">
      <div>
        <p style="font-weight:600;font-size:13px"><?= e($inv['invoice_number']) ?></p>
        <p style="font-size:11px;color:var(--text3)">Due <?= fmtDate($inv['due_at']) ?></p>
      </div>
      <div style="display:flex;align-items:center;gap:10px">
        <?= statusBadge($inv['status']) ?>
        <strong style="font-size:13px"><?= money((float)$inv['amount']) ?></strong>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if(empty($invoices)): ?><div style="padding:32px;text-align:center;color:var(--text3);font-size:13px">No invoices yet.</div><?php endif; ?>
    </div>
  </div>

  <!-- Requests -->
  <div class="card" style="padding:0;overflow:hidden">
    <div class="card-header" style="padding:14px 18px;border-bottom:1px solid var(--border)">
      <h3>My requests</h3>
      <a href="<?= APP_URL ?>/client/requests.php" style="font-size:12px;color:var(--brand)">Submit new →</a>
    </div>
    <div>
    <?php foreach($requests as $r): ?>
    <div style="padding:12px 18px;border-bottom:1px solid var(--border)">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
        <p style="font-weight:600;font-size:13px"><?= e(truncate($r['subject'],40)) ?></p>
        <?= statusBadge($r['status']) ?>
      </div>
      <?php if($r['project_title']): ?><p style="font-size:11px;color:var(--text3);margin-top:2px"><i class="ti ti-briefcase"></i> <?= e($r['project_title']) ?></p><?php endif; ?>
      <p style="font-size:11px;color:var(--text3);margin-top:2px"><?= timeAgo($r['created_at']) ?></p>
    </div>
    <?php endforeach; ?>
    <?php if(empty($requests)): ?><div style="padding:32px;text-align:center;color:var(--text3);font-size:13px">No requests yet.</div><?php endif; ?>
    </div>
  </div>
</div>

<!-- Recent files -->
<?php if(!empty($files)): ?>
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
  <h2 style="font-size:15px;font-weight:700">Recent files</h2>
  <a href="<?= APP_URL ?>/client/files.php" style="font-size:12px;color:var(--brand)">View all →</a>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
<?php foreach($files as $f):
  $ext=strtolower(pathinfo($f['original_name'],PATHINFO_EXTENSION));
  $iconMap=['pdf'=>['ti-file-type-pdf','#ef4444'],'jpg'=>['ti-photo','#3b82f6'],'jpeg'=>['ti-photo','#3b82f6'],'png'=>['ti-photo','#3b82f6'],'doc'=>['ti-file-type-doc','#2563eb'],'docx'=>['ti-file-type-doc','#2563eb'],'xls'=>['ti-file-spreadsheet','#16a34a'],'xlsx'=>['ti-file-spreadsheet','#16a34a'],'zip'=>['ti-file-zip','#f59e0b']];
  [$ficon,$fcol]=$iconMap[$ext]??['ti-file','#94a3b8'];
?>
<a href="<?= APP_URL ?>/<?= e($f['file_path']) ?>" target="_blank" download
   style="display:flex;align-items:center;gap:12px;padding:14px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);text-decoration:none;transition:all .15s">
  <i class="ti <?= $ficon ?>" style="font-size:24px;color:<?= $fcol ?>;flex-shrink:0"></i>
  <div style="min-width:0">
    <p style="font-size:12px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($f['original_name']) ?></p>
    <p style="font-size:11px;color:var(--text3)"><?= fmtDate($f['uploaded_at']) ?></p>
  </div>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php require APP_PATH.'/views/layouts/client_layout_end.php'; ?>
