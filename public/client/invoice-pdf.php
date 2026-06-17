<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireLogin();
$id=(int)($_GET['id']??0);

if(!isAdmin()){
    $cl=db1("SELECT id FROM clients WHERE user_id=?",[$_SESSION['user_id']]);
    $stmt=Database::connect()->prepare("SELECT * FROM invoices WHERE id=? AND client_id=?");
    $stmt->execute([$id,$cl['id']??0]);
    $invoice=$stmt->fetch(PDO::FETCH_ASSOC);
} else {
    $invoice=db1("SELECT * FROM invoices WHERE id=?",[$id]);
}
if(!$invoice){http_response_code(404);die('Invoice not found.');}

$client=db1("SELECT c.*,u.name,u.email FROM clients c JOIN users u ON u.id=c.user_id WHERE c.id=?",[$invoice['client_id']]);
$project=$invoice['project_id']?db1("SELECT title FROM projects WHERE id=?",[$invoice['project_id']]):null;
$items=dbq("SELECT * FROM invoice_items WHERE invoice_id=?",[$id]);

$s=[];foreach(dbq("SELECT setting_key,setting_value FROM settings") as $r) $s[$r['setting_key']]=$r['setting_value'];
$co=$s['company_name']??APP_NAME; $ce=$s['company_email']??''; $ca=$s['company_address']??'';
$tl=$s['tax_label']??'Tax'; $cs=$s['currency_symbol']??'$';

$sub=(float)$invoice['amount'];
$tax=$sub*((float)$invoice['tax_rate']/100);
$total=$sub+$tax;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?=e($invoice['invoice_number'])?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Helvetica Neue',Arial,sans-serif;font-size:14px;color:#1e293b;background:#f8fafc;padding:40px 20px}
.page{max-width:740px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.12)}
.header{background:linear-gradient(135deg,#6366f1,#764ba2);color:#fff;padding:40px 48px;display:flex;justify-content:space-between;align-items:flex-start}
.brand-name{font-size:22px;font-weight:800;margin-bottom:4px}
.brand-sub{font-size:13px;opacity:.8}
.inv-label{font-size:30px;font-weight:900;letter-spacing:-.5px;text-align:right}
.inv-num{font-size:14px;opacity:.8;text-align:right;margin-top:4px}
.meta{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-bottom:1px solid #e2e8f0}
.meta-cell{padding:20px 24px;border-right:1px solid #e2e8f0}
.meta-cell:last-child{border-right:none}
.meta-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;margin-bottom:4px}
.meta-value{font-size:14px;font-weight:700;color:#1e293b}
.bill{padding:28px 48px;border-bottom:1px solid #e2e8f0}
.bill h3{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;margin-bottom:8px}
.bill p{font-size:14px;line-height:1.7}
table{width:100%;border-collapse:collapse}
thead tr{background:#f8fafc;border-bottom:2px solid #e2e8f0}
th{padding:12px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b}
th:last-child{text-align:right}
td{padding:14px 16px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#334155}
td:last-child{text-align:right;font-weight:600}
.items-wrap{padding:0 24px 0}
.totals{padding:24px 48px;background:#f8fafc;display:flex;justify-content:flex-end}
.totals-box{width:280px}
.total-row{display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:#64748b}
.total-row.final{border-top:2px solid #6366f1;margin-top:8px;padding-top:12px;font-size:18px;font-weight:800;color:#6366f1}
.notes{padding:24px 48px;border-top:1px solid #e2e8f0}
.notes h3{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;margin-bottom:8px}
.footer{padding:20px 48px;background:linear-gradient(135deg,#6366f1,#764ba2);color:rgba(255,255,255,.7);font-size:12px;text-align:center}
.badge{display:inline-flex;padding:4px 12px;border-radius:99px;font-size:11px;font-weight:700;text-transform:uppercase}
.paid{background:#dcfce7;color:#166534}
.overdue{background:#fee2e2;color:#991b1b}
.sent{background:#dbeafe;color:#1e40af}
.draft{background:#f1f5f9;color:#475569}
.no-print{position:fixed;bottom:24px;right:24px;display:flex;gap:10px;z-index:100}
.no-print button{padding:12px 20px;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit}
.btn-print{background:#6366f1;color:#fff}
.btn-back{background:#f1f5f9;color:#475569}
@media print{body{background:#fff;padding:0}.page{box-shadow:none;border-radius:0}.no-print{display:none!important}}
</style>
</head>
<body>

<div class="no-print">
  <button class="btn-back" onclick="history.back()">← Back</button>
  <button class="btn-print" onclick="window.print()">🖨 Print / Save PDF</button>
</div>

<div class="page">
  <!-- Header -->
  <div class="header">
    <div>
      <p class="brand-name"><?=e($co)?></p>
      <p class="brand-sub"><?=e($ce)?></p>
      <?php if($ca): ?><p class="brand-sub"><?=e($ca)?></p><?php endif; ?>
    </div>
    <div>
      <p class="inv-label">INVOICE</p>
      <p class="inv-num"><?=e($invoice['invoice_number'])?></p>
      <div style="margin-top:12px;text-align:right">
        <?php $bc=['paid'=>'paid','overdue'=>'overdue','sent'=>'sent','draft'=>'draft']; ?>
        <span class="badge <?=$bc[$invoice['status']]??'draft'?>"><?=strtoupper($invoice['status'])?></span>
      </div>
    </div>
  </div>

  <!-- Meta -->
  <div class="meta">
    <div class="meta-cell"><p class="meta-label">Issue date</p><p class="meta-value"><?=fmtDate($invoice['issued_at'])?></p></div>
    <div class="meta-cell"><p class="meta-label">Due date</p><p class="meta-value" style="color:<?=$invoice['status']==='overdue'?'#ef4444':'inherit'?>"><?=fmtDate($invoice['due_at'])?></p></div>
    <div class="meta-cell"><p class="meta-label">Project</p><p class="meta-value"><?=e($project['title']??'—')?></p></div>
  </div>

  <!-- Bill to -->
  <div class="bill">
    <h3>Bill to</h3>
    <p style="font-weight:700"><?=e($client['name']??'')?></p>
    <p><?=e($client['company_name']??'')?></p>
    <p><?=e($client['email']??'')?></p>
    <?php if($client['address']??''): ?><p><?=e($client['address'])?></p><?php endif; ?>
    <?php if($client['phone']??''): ?><p><?=e($client['phone'])?></p><?php endif; ?>
  </div>

  <!-- Items -->
  <div class="items-wrap">
    <table>
      <thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Total</th></tr></thead>
      <tbody>
      <?php if(!empty($items)): ?>
        <?php foreach($items as $item): $lt=(float)$item['quantity']*(float)$item['unit_price']; ?>
        <tr>
          <td><?=e($item['description'])?></td>
          <td><?=$item['quantity']?></td>
          <td><?=$cs.number_format((float)$item['unit_price'],2)?></td>
          <td><?=$cs.number_format($lt,2)?></td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="4" style="color:#94a3b8;font-style:italic;text-align:center;padding:24px">Services as agreed</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Totals -->
  <div class="totals">
    <div class="totals-box">
      <div class="total-row"><span>Subtotal</span><span><?=$cs.number_format($sub,2)?></span></div>
      <?php if($invoice['tax_rate']>0): ?><div class="total-row"><span><?=e($tl)?> (<?=$invoice['tax_rate']?>%)</span><span><?=$cs.number_format($tax,2)?></span></div><?php endif; ?>
      <div class="total-row final"><span>Total</span><span><?=$cs.number_format($total,2)?></span></div>
    </div>
  </div>

  <?php if($invoice['notes']): ?>
  <div class="notes"><h3>Notes</h3><p style="color:#64748b;line-height:1.7"><?=e($invoice['notes'])?></p></div>
  <?php endif; ?>

  <div class="footer">Thank you for your business. Please pay by <?=fmtDate($invoice['due_at'])?>. Contact us at <?=e($ce)?> for any questions.</div>
</div>
</body>
</html>
