<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireClient();
$pageTitle='My Projects'; $activePage='projects';
$client=db1("SELECT c.* FROM clients c JOIN users u ON u.id=c.user_id WHERE u.id=?",[$_SESSION['user_id']]);
if(!$client) redirect(APP_URL.'/login.php');
$cid=$client['id'];

$fs=$_GET['status']??'';
$sql="SELECT p.*,(SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS task_count,(SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS done_count FROM projects p WHERE p.client_id=? ";
$params=[$cid];
if($fs){$sql.=' AND p.status=?';$params[]=$fs;}
$sql.=" ORDER BY FIELD(p.status,'in_progress','review','planning','on_hold','completed'),p.due_date ASC";
$projects=dbq($sql,$params);

require APP_PATH.'/views/layouts/client_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>My Projects</h1><p><?=count($projects)?> project<?=count($projects)!==1?'s':''?></p></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
  <?php foreach([''=>'All','planning'=>'Planning','in_progress'=>'In Progress','review'=>'Review','completed'=>'Completed','on_hold'=>'On Hold'] as $v=>$l):
    $a=$fs===$v?'btn-primary':'btn-secondary';?>
  <a href="?status=<?=$v?>" class="btn <?=$a?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
</div>

<?php foreach($projects as $p):
  $prog=$p['task_count']>0?round(($p['done_count']/$p['task_count'])*100):0;
  $pc=$prog>=75?'#10b981':($prog>=40?'#f59e0b':'#6366f1');
  $tasks=dbq("SELECT * FROM tasks WHERE project_id=? ORDER BY FIELD(status,'in_progress','todo','done'),due_date ASC",[$p['id']]);
  $files=dbq("SELECT * FROM files WHERE project_id=? ORDER BY uploaded_at DESC LIMIT 6",[$p['id']]);
  $daysLeft=$p['due_date']?(int)ceil((strtotime($p['due_date'])-time())/86400):null;
?>
<div class="card" style="padding:0;overflow:hidden;margin-bottom:20px">
  <!-- Colored top bar -->
  <div style="height:4px;background:<?=$pc?>;width:100%"></div>

  <!-- Project header -->
  <div style="padding:20px 24px;border-bottom:1px solid var(--border)">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:16px">
      <div>
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
          <h2 style="font-size:17px;font-weight:800"><?=e($p['title'])?></h2>
          <?=statusBadge($p['status'])?>
        </div>
        <?php if($p['description']): ?><p style="font-size:13px;color:var(--text2);line-height:1.6;max-width:600px"><?=e($p['description'])?></p><?php endif; ?>
        <div style="display:flex;gap:20px;margin-top:10px;font-size:12px;color:var(--text3)">
          <?php if($p['start_date']): ?><span><i class="ti ti-calendar"></i> Start: <?=fmtDate($p['start_date'])?></span><?php endif; ?>
          <?php if($p['due_date']): ?><span style="color:<?=$daysLeft!==null&&$daysLeft<0?'#ef4444':($daysLeft!==null&&$daysLeft<=7?'#f59e0b':'var(--text3)')?>"><i class="ti ti-calendar-due"></i> Due: <?=fmtDate($p['due_date'])?> <?php if($daysLeft!==null): ?>(<?=$daysLeft<0?abs($daysLeft).' days overdue':($daysLeft===0?'today':$daysLeft.' days left')?>) <?php endif; ?></span><?php endif; ?>
        </div>
      </div>
      <div style="text-align:right">
        <p style="font-size:11px;color:var(--text3);margin-bottom:2px">Budget</p>
        <p style="font-size:20px;font-weight:800;color:var(--brand)"><?=money((float)$p['budget'])?></p>
      </div>
    </div>

    <!-- Progress -->
    <div style="margin-top:16px">
      <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text3);margin-bottom:6px">
        <span><?=$p['done_count']?> of <?=$p['task_count']?> tasks completed</span>
        <span style="font-weight:700;color:<?=$pc?>"><?=$prog?>% complete</span>
      </div>
      <div class="progress-track" style="height:8px;border-radius:99px"><div class="progress-fill" style="width:<?=$prog?>%;background:<?=$pc?>;border-radius:99px;transition:width .8s ease"></div></div>
    </div>
  </div>

  <!-- Tasks + Files grid -->
  <div style="display:grid;grid-template-columns:1fr 1fr">

    <!-- Tasks -->
    <div style="padding:18px 24px;border-right:1px solid var(--border)">
      <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text3);margin-bottom:12px">Tasks</p>
      <?php if(empty($tasks)): ?>
      <p style="font-size:13px;color:var(--text3)">No tasks assigned yet.</p>
      <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach($tasks as $task):
          $tc=$task['status']==='done'?'#10b981':($task['status']==='in_progress'?'#f59e0b':'var(--border2)');
        ?>
        <div style="display:flex;align-items:center;gap:10px">
          <div style="width:16px;height:16px;border-radius:50%;background:<?=$tc?>;flex-shrink:0;display:flex;align-items:center;justify-content:center">
            <?php if($task['status']==='done'): ?><i class="ti ti-check" style="font-size:10px;color:#fff"></i><?php endif; ?>
          </div>
          <span style="font-size:13px;<?=$task['status']==='done'?'text-decoration:line-through;color:var(--text3)':'color:var(--text)'?>;flex:1"><?=e($task['title'])?></span>
          <?php if($task['due_date']): ?><span style="font-size:10px;color:var(--text3);flex-shrink:0"><?=fmtDate($task['due_date'],'d M')?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Files / deliverables -->
    <div style="padding:18px 24px">
      <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text3);margin-bottom:12px">Deliverables</p>
      <?php if(empty($files)): ?>
      <p style="font-size:13px;color:var(--text3)">No files uploaded yet.</p>
      <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach($files as $f):
          $ext=strtolower(pathinfo($f['original_name'],PATHINFO_EXTENSION));
          $iconMap=['pdf'=>['ti-file-type-pdf','#ef4444'],'jpg'=>['ti-photo','#3b82f6'],'jpeg'=>['ti-photo','#3b82f6'],'png'=>['ti-photo','#3b82f6'],'doc'=>['ti-file-type-doc','#2563eb'],'docx'=>['ti-file-type-doc','#2563eb'],'zip'=>['ti-file-zip','#f59e0b']];
          [$ficon,$fcol]=$iconMap[$ext]??['ti-file','#94a3b8'];
        ?>
        <a href="<?=APP_URL?>/<?=e($f['file_path'])?>" target="_blank" download
           style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;background:var(--surface2);text-decoration:none;transition:background .15s">
          <i class="ti <?=$ficon?>" style="font-size:18px;color:<?=$fcol?>;flex-shrink:0"></i>
          <span style="font-size:12px;font-weight:600;color:var(--text);flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=e($f['original_name'])?></span>
          <i class="ti ti-download" style="font-size:14px;color:var(--text3);flex-shrink:0"></i>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>

<?php if(empty($projects)): ?>
<div class="empty-state"><i class="ti ti-briefcase"></i><h3>No projects yet</h3><p>Your projects will appear here once your agency assigns them.</p></div>
<?php endif; ?>

<?php require APP_PATH.'/views/layouts/client_layout_end.php'; ?>
