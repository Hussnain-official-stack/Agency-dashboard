<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Payments'; $activePage='payments';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $iid=(int)($_POST['invoice_id']??0); $amt=(float)($_POST['amount_paid']??0);
    $paid=$_POST['paid_at']??date('Y-m-d'); $method=$_POST['method']??'bank_transfer';
    $ref=$_POST['reference']??''; $notes=$_POST['notes']??'';
    dbx("INSERT INTO payments (invoice_id,amount_paid,paid_at,method,reference,notes) VALUES (?,?,?,?,?,?)",[$iid,$amt,$paid,$method,$ref,$notes]);
    // auto-mark paid if covered
    $inv=db1("SELECT amount,tax_rate FROM invoices WHERE id=?",[$iid]);
    if($inv){
        $total=(float)$inv['amount']*(1+(float)$inv['tax_rate']/100);
        $collected=(float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments WHERE invoice_id=?",[$iid])['v']??0);
        if($collected>=$total) dbx("UPDATE invoices SET status='paid' WHERE id=?",[$iid]);
    }
    setFlash('success','Payment logged.');
    redirect(APP_URL.'/admin/payments.php');
}
if(isset($_GET['delete'])){dbx("DELETE FROM payments WHERE id=?",[(int)$_GET['delete']]);setFlash('success','Removed.');redirect(APP_URL.'/admin/payments.php');}

$payments=dbq("SELECT p.*,i.invoice_number,i.amount AS inv_amount,c.company_name
    FROM payments p JOIN invoices i ON i.id=p.invoice_id JOIN clients c ON c.id=i.client_id
    ORDER BY p.paid_at DESC");
$unpaidInvoices=dbq("SELECT i.id,i.invoice_number,c.company_name,i.amount FROM invoices i JOIN clients c ON c.id=i.client_id WHERE i.status IN('sent','overdue','draft') ORDER BY i.invoice_number DESC");

$thisMonth=(float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments WHERE MONTH(paid_at)=MONTH(NOW()) AND YEAR(paid_at)=YEAR(NOW())")['v']??0);
$allTime=(float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments")['v']??0);
$thisYear=(float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments WHERE YEAR(paid_at)=YEAR(NOW())")['v']??0);

require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>Payments</h1><p><?=count($payments)?> payment<?=count($payments)!==1?'s':''?> recorded</p></div>
  <div class="page-header-actions">
    <button onclick="openModal('payModal')" class="btn btn-primary"><i class="ti ti-plus"></i> Log payment</button>
  </div>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px">
  <div class="kpi" style="--kpi-color:#10b981"><div class="kpi-icon"><i class="ti ti-calendar"></i></div><p class="kpi-label">This month</p><p class="kpi-value"><?=money($thisMonth)?></p></div>
  <div class="kpi" style="--kpi-color:#6366f1"><div class="kpi-icon"><i class="ti ti-calendar-stats"></i></div><p class="kpi-label">This year</p><p class="kpi-value"><?=money($thisYear)?></p></div>
  <div class="kpi" style="--kpi-color:#3b82f6"><div class="kpi-icon"><i class="ti ti-currency-dollar"></i></div><p class="kpi-label">All time</p><p class="kpi-value"><?=money($allTime)?></p></div>
</div>

<div class="card" style="padding:0;overflow:hidden">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Invoice</th><th>Client</th><th style="text-align:right">Amount paid</th><th>Method</th><th>Reference</th><th>Date</th><th></th></tr></thead>
      <tbody>
      <?php foreach($payments as $pay): ?>
      <tr>
        <td class="td-bold"><?=e($pay['invoice_number'])?></td>
        <td class="td-muted"><?=e($pay['company_name'])?></td>
        <td style="text-align:right"><strong style="color:#10b981"><?=money((float)$pay['amount_paid'])?></strong></td>
        <td><span class="tag"><?=ucwords(str_replace('_',' ',$pay['method']))?></span></td>
        <td class="td-muted" style="font-size:12px"><?=e($pay['reference']??'—')?></td>
        <td class="td-muted" style="font-size:12px"><?=fmtDate($pay['paid_at'],'d M Y')?></td>
        <td><a href="?delete=<?=$pay['id']?>" data-confirm="Remove this payment?" class="btn btn-danger btn-sm btn-icon"><i class="ti ti-trash"></i></a></td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($payments)): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3)">No payments recorded.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="payModal">
  <div class="modal" style="max-width:480px">
    <div class="modal-header"><h3>Log payment</h3><button class="modal-close"><i class="ti ti-x"></i></button></div>
    <form method="POST">
      <?=csrfField()?>
      <div class="form-grid">
        <div class="form-group full"><label>Invoice *</label>
          <select name="invoice_id" required class="form-control">
            <option value="">— Select invoice —</option>
            <?php foreach($unpaidInvoices as $inv): ?>
            <option value="<?=$inv['id']?>"><?=e($inv['invoice_number'])?> — <?=e($inv['company_name'])?> (<?=money((float)$inv['amount'])?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Amount paid (<?=CURRENCY_SYM?>)</label><input type="number" name="amount_paid" step="0.01" min="0" required class="form-control"></div>
        <div class="form-group"><label>Date paid</label><input type="date" name="paid_at" value="<?=date('Y-m-d')?>" class="form-control"></div>
        <div class="form-group"><label>Method</label>
          <select name="method" class="form-control">
            <?php foreach(['bank_transfer'=>'Bank Transfer','cash'=>'Cash','card'=>'Card','stripe'=>'Stripe','other'=>'Other'] as $v=>$l): ?><option value="<?=$v?>"><?=$l?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Reference</label><input type="text" name="reference" placeholder="TXN-XXXX" class="form-control"></div>
        <div class="form-group full"><label>Notes</label><textarea name="notes" rows="2" class="form-control"></textarea></div>
      </div>
      <div class="form-actions"><button type="button" onclick="closeModal('payModal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Log payment</button></div>
    </form>
  </div>
</div>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
