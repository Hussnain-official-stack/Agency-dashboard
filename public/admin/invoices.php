<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Invoices'; $activePage='invoices';

// Auto-mark overdue
dbx("UPDATE invoices SET status='overdue' WHERE status='sent' AND due_at < CURDATE()");

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $cid=(int)($_POST['client_id']??0); $pid=(int)($_POST['project_id']??0)?:null;
    $amt=(float)($_POST['amount']??0); $tax=(float)($_POST['tax_rate']??0);
    $status=$_POST['status']??'draft'; $issued=$_POST['issued_at']??date('Y-m-d');
    $due=$_POST['due_at']??date('Y-m-d',strtotime('+14 days')); $notes=$_POST['notes']??'';
    if($_POST['form_action']==='add'){
        $num=generateInvoiceNumber();
        dbx("INSERT INTO invoices (client_id,project_id,invoice_number,amount,tax_rate,status,issued_at,due_at,notes) VALUES (?,?,?,?,?,?,?,?,?)",[$cid,$pid,$num,$amt,$tax,$status,$issued,$due,$notes]);
        setFlash('success',"Invoice {$num} created.");
    } else {
        $id=(int)$_POST['invoice_id'];
        dbx("UPDATE invoices SET client_id=?,project_id=?,amount=?,tax_rate=?,status=?,issued_at=?,due_at=?,notes=? WHERE id=?",[$cid,$pid,$amt,$tax,$status,$issued,$due,$notes,$id]);
        setFlash('success','Invoice updated.');
    }
    redirect(APP_URL.'/admin/invoices.php');
}
if(isset($_GET['delete'])){dbx("DELETE FROM invoices WHERE id=?",[(int)$_GET['delete']]);setFlash('success','Deleted.');redirect(APP_URL.'/admin/invoices.php');}

$fs=$_GET['status']??'';
$sql="SELECT i.*,c.company_name,p.title AS project_title FROM invoices i JOIN clients c ON c.id=i.client_id LEFT JOIN projects p ON p.id=i.project_id WHERE 1=1";
$params=[];
if($fs){$sql.=' AND i.status=?';$params[]=$fs;}
$sql.=' ORDER BY i.created_at DESC';
$invoices=dbq($sql,$params);
$clients=dbq("SELECT c.id,c.company_name FROM clients c ORDER BY c.company_name");
$projects=dbq("SELECT id,title,client_id FROM projects ORDER BY title");

$totalAmt=(float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE status='paid'")['v']??0);
$pendAmt=(float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE status IN('sent','overdue')")['v']??0);

require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>Invoices</h1><p><?=count($invoices)?> invoice<?=count($invoices)!==1?'s':''?></p></div>
  <div class="page-header-actions">
    <button onclick="openModal('invModal')" class="btn btn-primary"><i class="ti ti-file-plus"></i> New invoice</button>
  </div>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px">
  <?php foreach([
    ['Paid revenue',money($totalAmt),'ti-circle-check','#10b981'],
    ['Pending',money($pendAmt),'ti-clock','#f59e0b'],
    ['Overdue',(string)(db1("SELECT COUNT(*) AS v FROM invoices WHERE status='overdue'")['v']??0).' invoices','ti-alert-triangle','#ef4444'],
    ['Draft',(string)(db1("SELECT COUNT(*) AS v FROM invoices WHERE status='draft'")['v']??0).' invoices','ti-file','#6366f1'],
  ] as [$l,$v,$i,$c]): ?>
  <div class="kpi" style="--kpi-color:<?=$c?>"><div class="kpi-icon"><i class="ti <?=$i?>"></i></div><p class="kpi-label"><?=$l?></p><p class="kpi-value" style="font-size:18px"><?=$v?></p></div>
  <?php endforeach; ?>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
  <?php foreach([''=>'All','draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $v=>$l):
    $a=$fs===$v?'btn-primary':'btn-secondary';?>
  <a href="?status=<?=$v?>" class="btn <?=$a?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
</div>

<div class="card" style="padding:0;overflow:hidden">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Invoice #</th><th>Client</th><th>Project</th><th>Status</th><th style="text-align:right">Amount</th><th>Due</th><th></th></tr></thead>
      <tbody>
      <?php foreach($invoices as $inv): ?>
      <tr style="<?=$inv['status']==='overdue'?'background:rgba(239,68,68,.04)':''?>">
        <td class="td-bold"><?=e($inv['invoice_number'])?><br><small style="color:var(--text3);font-weight:400"><?=fmtDate($inv['issued_at'])?></small></td>
        <td class="td-muted"><?=e($inv['company_name'])?></td>
        <td class="td-muted" style="font-size:12px"><?=e($inv['project_title']??'—')?></td>
        <td><?=statusBadge($inv['status'])?></td>
        <td style="text-align:right"><strong><?=money((float)$inv['amount'])?></strong><?php if($inv['tax_rate']>0): ?><br><small style="color:var(--text3)">+<?=$inv['tax_rate']?>% tax</small><?php endif; ?></td>
        <td style="font-size:12px;color:<?=$inv['status']==='overdue'?'#ef4444':'var(--text3)'?>;font-weight:<?=$inv['status']==='overdue'?'700':'400'?>"><?=fmtDate($inv['due_at'])?></td>
        <td>
          <div style="display:flex;gap:6px;justify-content:flex-end">
            <a href="<?=APP_URL?>/client/invoice-pdf.php?id=<?=$inv['id']?>" target="_blank" class="btn btn-secondary btn-sm btn-icon" title="PDF"><i class="ti ti-file-download"></i></a>
            <button onclick='openInvEdit(<?=json_encode($inv)?>)' class="btn btn-secondary btn-sm btn-icon"><i class="ti ti-edit"></i></button>
            <a href="?delete=<?=$inv['id']?>" data-confirm="Delete invoice?" class="btn btn-danger btn-sm btn-icon"><i class="ti ti-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($invoices)): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3)">No invoices found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="invModal">
  <div class="modal">
    <div class="modal-header"><h3 id="invTitle">New invoice</h3><button class="modal-close"><i class="ti ti-x"></i></button></div>
    <form method="POST">
      <?=csrfField()?>
      <input type="hidden" name="form_action" id="iAction" value="add">
      <input type="hidden" name="invoice_id" id="iId" value="">
      <div class="form-grid">
        <div class="form-group full"><label>Client *</label>
          <select name="client_id" id="iClient" required class="form-control">
            <option value="">— Select —</option>
            <?php foreach($clients as $cl): ?><option value="<?=$cl['id']?>"><?=e($cl['company_name'])?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group full"><label>Project (optional)</label>
          <select name="project_id" id="iProject" class="form-control">
            <option value="">— None —</option>
            <?php foreach($projects as $pr): ?><option value="<?=$pr['id']?>" data-client="<?=$pr['client_id']?>"><?=e($pr['title'])?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Amount (<?=CURRENCY_SYM?>)</label><input type="number" name="amount" id="iAmt" step="0.01" min="0" required class="form-control"></div>
        <div class="form-group"><label>Tax rate (%)</label><input type="number" name="tax_rate" id="iTax" step="0.01" min="0" value="0" class="form-control"></div>
        <div class="form-group"><label>Status</label>
          <select name="status" id="iStatus" class="form-control">
            <?php foreach(['draft','sent','paid','overdue','cancelled'] as $s): ?><option value="<?=$s?>"><?=ucfirst($s)?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Issue date</label><input type="date" name="issued_at" id="iIssued" value="<?=date('Y-m-d')?>" class="form-control"></div>
        <div class="form-group"><label>Due date</label><input type="date" name="due_at" id="iDue" value="<?=date('Y-m-d',strtotime('+14 days'))?>" class="form-control"></div>
        <div class="form-group full"><label>Notes</label><textarea name="notes" id="iNotes" rows="2" class="form-control"></textarea></div>
      </div>
      <div class="form-actions"><button type="button" onclick="closeModal('invModal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Save invoice</button></div>
    </form>
  </div>
</div>
<script>
function openInvEdit(i){
  document.getElementById('invTitle').textContent='Edit invoice';
  document.getElementById('iAction').value='edit';
  document.getElementById('iId').value=i.id;
  document.getElementById('iClient').value=i.client_id||'';
  document.getElementById('iProject').value=i.project_id||'';
  document.getElementById('iAmt').value=i.amount||0;
  document.getElementById('iTax').value=i.tax_rate||0;
  document.getElementById('iStatus').value=i.status||'draft';
  document.getElementById('iIssued').value=i.issued_at||'';
  document.getElementById('iDue').value=i.due_at||'';
  document.getElementById('iNotes').value=i.notes||'';
  openModal('invModal');
}
</script>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
