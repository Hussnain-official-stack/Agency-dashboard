<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Client Requests'; $activePage='requests';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    dbx("UPDATE requests SET status=? WHERE id=?",[$_POST['status']??'open',(int)($_POST['request_id']??0)]);
    setFlash('success','Request updated.');
    redirect(APP_URL.'/admin/requests.php');
}
if(isset($_GET['delete'])){dbx("DELETE FROM requests WHERE id=?",[(int)$_GET['delete']]);setFlash('success','Deleted.');redirect(APP_URL.'/admin/requests.php');}

$fs=$_GET['status']??'';
$sql="SELECT r.*,c.company_name,u.name AS client_name,p.title AS project_title
      FROM requests r JOIN clients c ON c.id=r.client_id JOIN users u ON u.id=c.user_id
      LEFT JOIN projects p ON p.id=r.project_id WHERE 1=1";
$params=[];
if($fs){$sql.=' AND r.status=?';$params[]=$fs;}
$sql.=' ORDER BY r.created_at DESC';
$requests=dbq($sql,$params);

require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>Client Requests</h1><p><?=count($requests)?> request<?=count($requests)!==1?'s':''?></p></div>
</div>
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
  <?php foreach([''=>'All','open'=>'Open','in_review'=>'In Review','resolved'=>'Resolved','closed'=>'Closed'] as $v=>$l):
    $a=$fs===$v?'btn-primary':'btn-secondary';?>
  <a href="?status=<?=$v?>" class="btn <?=$a?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
</div>
<div style="display:flex;flex-direction:column;gap:12px">
<?php foreach($requests as $r): ?>
<div class="card" style="padding:16px 20px">
  <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px">
    <div style="flex:1">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
        <?=statusBadge($r['status'])?>
        <?php if($r['project_title']): ?><span style="font-size:12px;color:var(--text3)"><i class="ti ti-briefcase"></i> <?=e($r['project_title'])?></span><?php endif; ?>
      </div>
      <p style="font-weight:700;font-size:14px;margin-bottom:4px"><?=e($r['subject'])?></p>
      <p style="font-size:13px;color:var(--text2);line-height:1.5"><?=e($r['message'])?></p>
      <div style="display:flex;gap:16px;margin-top:8px;font-size:12px;color:var(--text3)">
        <span><i class="ti ti-user"></i> <?=e($r['client_name'])?> — <?=e($r['company_name'])?></span>
        <span><i class="ti ti-clock"></i> <?=fmtDate($r['created_at'],'d M Y H:i')?></span>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
      <form method="POST" style="display:flex;align-items:center">
        <?=csrfField()?>
        <input type="hidden" name="request_id" value="<?=$r['id']?>">
        <select name="status" onchange="this.form.submit()" class="form-control" style="width:130px;font-size:12px">
          <?php foreach(['open'=>'Open','in_review'=>'In Review','resolved'=>'Resolved','closed'=>'Closed'] as $v=>$l): ?>
          <option value="<?=$v?>" <?=$r['status']===$v?'selected':''?>><?=$l?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="?delete=<?=$r['id']?>" data-confirm="Delete request?" class="btn btn-danger btn-sm btn-icon"><i class="ti ti-trash"></i></a>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php if(empty($requests)): ?>
<div class="empty-state"><i class="ti ti-message-off"></i><h3>No requests</h3><p>Client requests will appear here.</p></div>
<?php endif; ?>
</div>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
