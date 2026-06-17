<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireClient();
$pageTitle='My Invoices'; $activePage='invoices';
$client=db1("SELECT c.* FROM clients c JOIN users u ON u.id=c.user_id WHERE u.id=?",[$_SESSION['user_id']]);
if(!$client) redirect(APP_URL.'/login.php');
$cid=$client['id'];

$fs=$_GET['status']??'';
$sql="SELECT i.*,p.title AS project_title FROM invoices i LEFT JOIN projects p ON p.id=i.project_id WHERE i.client_id=?";
$params=[$cid];
if($fs){$sql.=' AND i.status=?';$params[]=$fs;}
$sql.=' ORDER BY i.created_at DESC';
$invoices=dbq($sql,$params);

$totalPaid=(float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE client_id=? AND status='paid'",[$cid])['v']??0);
$outstanding=(float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE client_id=? AND status IN('sent','overdue')",[$cid])['v']??0);
$overdueCount=(int)(db1("SELECT COUNT(*) AS v FROM invoices WHERE client_id=? AND status='overdue'",[$cid])['v']??0);

require APP_PATH.'/views/layouts/client_layout.php';
?>
<div class="page-header"><div class="page-header-left"><h1>My Invoices</h1><p><?=count($invoices)?> invoice<?=count($invoices)!==1?'s':''?></p></div></div>

<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px">
  <div class="kpi" style="--kpi-color:#10b981"><div class="kpi-icon"><i class="ti ti-circle-check"></i></div><p class="kpi-label">Total paid</p><p class="kpi-value"><?=money($totalPaid)?></p></div>
  <div class="kpi" style="--kpi-color:<?=$outstanding>0?'#ef4444':'#10b981'?>"><div class="kpi-icon"><i class="ti ti-clock"></i></div><p class="kpi-label">Outstanding</p><p class="kpi-value"><?=money($outstanding)?></p></div>
  <div class="kpi" style="--kpi-color:#f59e0b"><div class="kpi-icon"><i class="ti ti-alert-triangle"></i></div><p class="kpi-label">Overdue</p><p class="kpi-value"><?=$overdueCount?></p></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
  <?php foreach([''=>'All','draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','overdue'=>'Overdue'] as $v=>$l):
    $a=$fs===$v?'btn-primary':'btn-secondary';?>
  <a href="?status=<?=$v?>" class="btn <?=$a?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
</div>

<div style="display:flex;flex-direction:column;gap:12px">
<?php foreach($invoices as $inv):
  $total=(float)$inv['amount']*(1+(float)$inv['tax_rate']/100);
  $isOverdue=$inv['status']==='overdue';
?>
<div class="card" style="padding:0;overflow:hidden;<?=$isOverdue?'border-color:rgba(239,68,68,.4)':''?>">
  <?php if($isOverdue): ?><div style="height:3px;background:#ef4444"></div><?php endif; ?>
  <div style="padding:18px 22px">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:16px">
      <div>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
          <h3 style="font-size:15px;font-weight:800"><?=e($inv['invoice_number'])?></h3>
          <?=statusBadge($inv['status'])?>
        </div>
        <?php if($inv['project_title']): ?><p style="font-size:12px;color:var(--text3);margin-bottom:4px"><i class="ti ti-briefcase"></i> <?=e($inv['project_title'])?></p><?php endif; ?>
        <div style="display:flex;gap:16px;font-size:12px;color:var(--text3)">
          <span><i class="ti ti-calendar"></i> Issued: <?=fmtDate($inv['issued_at'])?></span>
          <span style="color:<?=$isOverdue?'#ef4444':'var(--text3)'?>;font-weight:<?=$isOverdue?'700':'400'?>"><i class="ti ti-calendar-due"></i> Due: <?=fmtDate($inv['due_at'])?></span>
        </div>
      </div>
      <div style="text-align:right">
        <p style="font-size:12px;color:var(--text3)">Subtotal: <?=money((float)$inv['amount'])?></p>
        <?php if($inv['tax_rate']>0): ?><p style="font-size:12px;color:var(--text3)">Tax (<?=$inv['tax_rate']?>%): <?=money((float)$inv['amount']*(float)$inv['tax_rate']/100)?></p><?php endif; ?>
        <p style="font-size:22px;font-weight:800;color:<?=$isOverdue?'#ef4444':'var(--brand)'?>;margin-top:4px"><?=money($total)?></p>
      </div>
    </div>
    <?php if($inv['notes']): ?><p style="font-size:12px;color:var(--text3);margin-top:10px;padding-top:10px;border-top:1px solid var(--border)"><?=e($inv['notes'])?></p><?php endif; ?>
    <div style="display:flex;gap:10px;margin-top:12px;padding-top:12px;border-top:1px solid var(--border)">
      <a href="<?=APP_URL?>/client/invoice-pdf.php?id=<?=$inv['id']?>" target="_blank"
         class="btn btn-secondary btn-sm"><i class="ti ti-file-download"></i> Download PDF</a>
      <?php if(in_array($inv['status'],['sent','overdue'])): ?>
      <a href="<?=APP_URL?>/client/requests.php?invoice=<?=$inv['id']?>"
         class="btn btn-secondary btn-sm"><i class="ti ti-message"></i> Query invoice</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php if(empty($invoices)): ?><div class="empty-state"><i class="ti ti-file-invoice"></i><h3>No invoices</h3><p>Your invoices will appear here.</p></div><?php endif; ?>
</div>

<?php require APP_PATH.'/views/layouts/client_layout_end.php'; ?>
