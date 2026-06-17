<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Projects'; $activePage='projects';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $cid=(int)($_POST['client_id']??0); $title=$_POST['title']??''; $desc=$_POST['description']??'';
    $status=$_POST['status']??'planning'; $budget=(float)($_POST['budget']??0);
    $start=$_POST['start_date']??null; $due=$_POST['due_date']??null;
    if($_POST['form_action']==='add'){
        dbx("INSERT INTO projects (client_id,title,description,status,budget,start_date,due_date) VALUES (?,?,?,?,?,?,?)",[$cid,$title,$desc,$status,$budget,$start,$due]);
        setFlash('success',"Project '{$title}' created.");
    } else {
        $id=(int)$_POST['project_id'];
        dbx("UPDATE projects SET client_id=?,title=?,description=?,status=?,budget=?,start_date=?,due_date=? WHERE id=?",[$cid,$title,$desc,$status,$budget,$start,$due,$id]);
        setFlash('success','Project updated.');
    }
    redirect(APP_URL.'/admin/projects.php');
}
if(isset($_GET['delete'])){
    dbx("DELETE FROM projects WHERE id=?",[(int)$_GET['delete']]);
    setFlash('success','Project deleted.');
    redirect(APP_URL.'/admin/projects.php');
}

$fs=$_GET['status']??''; $search=$_GET['search']??'';
$sql="SELECT p.*,c.company_name,
      (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS task_count,
      (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS done_count
      FROM projects p JOIN clients c ON c.id=p.client_id WHERE 1=1";
$params=[];
if($fs){$sql.=' AND p.status=?';$params[]=$fs;}
if($search){$sql.=' AND p.title LIKE ?';$params[]="%{$search}%";}
$sql.=' ORDER BY p.updated_at DESC';
$projects=dbq($sql,$params);
$clients=dbq("SELECT c.id,c.company_name FROM clients c ORDER BY c.company_name");

require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>Projects</h1><p><?=count($projects)?> project<?=count($projects)!==1?'s':''?></p></div>
  <div class="page-header-actions">
    <button onclick="openModal('projectModal')" class="btn btn-primary"><i class="ti ti-plus"></i> New project</button>
  </div>
</div>

<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
  <?php foreach([''=>'All','planning'=>'Planning','in_progress'=>'In Progress','review'=>'Review','completed'=>'Completed','on_hold'=>'On Hold'] as $v=>$l):
    $a=$fs===$v?'btn-primary':'btn-secondary';?>
  <a href="?status=<?=$v?>" class="btn <?=$a?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
  <form method="GET" style="margin-left:auto;display:flex;gap:8px">
    <input type="hidden" name="status" value="<?=e($fs)?>">
    <div class="topbar-search"><i class="ti ti-search"></i><input type="text" name="search" value="<?=e($search)?>" placeholder="Search…"></div>
  </form>
</div>

<div class="grid-3">
<?php foreach($projects as $p):
  $prog=$p['task_count']>0?round(($p['done_count']/$p['task_count'])*100):0;
  $pc=$prog>=75?'#10b981':($prog>=40?'#f59e0b':'#6366f1');
?>
<div class="card" style="padding:0;overflow:hidden">
  <div style="height:4px;background:<?=$pc?>;width:<?=$prog?>%"></div>
  <div style="padding:16px">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px">
      <div>
        <p style="font-weight:700;font-size:14px;margin-bottom:2px"><?=e(truncate($p['title'],30))?></p>
        <p style="font-size:12px;color:var(--text3)"><?=e($p['company_name'])?></p>
      </div>
      <div style="display:flex;gap:4px">
        <button onclick='openProjEdit(<?=json_encode($p)?>)' class="btn btn-secondary btn-sm btn-icon"><i class="ti ti-edit"></i></button>
        <a href="?delete=<?=$p['id']?>" data-confirm="Delete this project?" class="btn btn-danger btn-sm btn-icon"><i class="ti ti-trash"></i></a>
      </div>
    </div>
    <?=statusBadge($p['status'])?>
    <?php if($p['description']): ?><p style="font-size:12px;color:var(--text2);margin-top:8px;line-height:1.5"><?=e(truncate($p['description'],80))?></p><?php endif; ?>
    <div style="margin-top:12px">
      <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text3);margin-bottom:4px">
        <span><?=$p['done_count']?>/<?=$p['task_count']?> tasks</span><span><?=$prog?>%</span>
      </div>
      <div class="progress-track"><div class="progress-fill" style="width:<?=$prog?>%;background:<?=$pc?>"></div></div>
    </div>
    <div style="display:flex;justify-content:space-between;margin-top:12px;padding-top:10px;border-top:1px solid var(--border);font-size:12px;color:var(--text3)">
      <span><i class="ti ti-currency-dollar"></i> <?=money($p['budget'])?></span>
      <span><i class="ti ti-calendar"></i> <?=fmtDate($p['due_date'])?></span>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php if(empty($projects)): ?>
<div class="empty-state" style="grid-column:1/-1"><i class="ti ti-briefcase"></i><h3>No projects found</h3><p>Create your first project to get started.</p></div>
<?php endif; ?>
</div>

<div class="modal-backdrop" id="projectModal">
  <div class="modal">
    <div class="modal-header"><h3 id="projModalTitle">New project</h3><button class="modal-close"><i class="ti ti-x"></i></button></div>
    <form method="POST">
      <?=csrfField()?>
      <input type="hidden" name="form_action" id="pAction" value="add">
      <input type="hidden" name="project_id" id="pId" value="">
      <div class="form-grid">
        <div class="form-group full"><label>Client *</label>
          <select name="client_id" id="pClient" required class="form-control">
            <option value="">— Select client —</option>
            <?php foreach($clients as $cl): ?><option value="<?=$cl['id']?>"><?=e($cl['company_name'])?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group full"><label>Title *</label><input type="text" name="title" id="pTitle" required class="form-control"></div>
        <div class="form-group"><label>Status</label>
          <select name="status" id="pStatus" class="form-control">
            <?php foreach(['planning','in_progress','review','completed','on_hold'] as $s): ?>
            <option value="<?=$s?>"><?=ucwords(str_replace('_',' ',$s))?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Budget (<?=CURRENCY_SYM?>)</label><input type="number" name="budget" id="pBudget" step="0.01" min="0" value="0" class="form-control"></div>
        <div class="form-group"><label>Start date</label><input type="date" name="start_date" id="pStart" class="form-control"></div>
        <div class="form-group"><label>Due date</label><input type="date" name="due_date" id="pDue" class="form-control"></div>
        <div class="form-group full"><label>Description</label><textarea name="description" id="pDesc" rows="3" class="form-control"></textarea></div>
      </div>
      <div class="form-actions"><button type="button" onclick="closeModal('projectModal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Save project</button></div>
    </form>
  </div>
</div>
<script>
function openProjEdit(p){
  document.getElementById('projModalTitle').textContent='Edit project';
  document.getElementById('pAction').value='edit';
  document.getElementById('pId').value=p.id;
  document.getElementById('pClient').value=p.client_id||'';
  document.getElementById('pTitle').value=p.title||'';
  document.getElementById('pStatus').value=p.status||'planning';
  document.getElementById('pBudget').value=p.budget||0;
  document.getElementById('pStart').value=p.start_date||'';
  document.getElementById('pDue').value=p.due_date||'';
  document.getElementById('pDesc').value=p.description||'';
  openModal('projectModal');
}
</script>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
