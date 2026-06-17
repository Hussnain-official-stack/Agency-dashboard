<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Notifications'; $activePage='notifications';
$uid=currentUser()['id'];
if(isset($_GET['mark_all'])){dbx("UPDATE notifications SET is_read=1 WHERE user_id=?",[$uid]);redirect(APP_URL.'/admin/notifications.php');}
if(isset($_GET['mark'])){dbx("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?",[(int)$_GET['mark'],$uid]);redirect(APP_URL.'/admin/notifications.php');}
if(isset($_GET['delete'])){dbx("DELETE FROM notifications WHERE id=? AND user_id=?",[(int)$_GET['delete'],$uid]);redirect(APP_URL.'/admin/notifications.php');}
$notes=dbq("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50",[$uid]);
require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>Notifications</h1><p><?=count($notes)?> notification<?=count($notes)!==1?'s':''?></p></div>
  <div class="page-header-actions"><a href="?mark_all=1" class="btn btn-secondary">Mark all read</a></div>
</div>
<div style="display:flex;flex-direction:column;gap:8px">
<?php foreach($notes as $n):
  $ic=['info'=>'ti-info-circle text-blue','success'=>'ti-circle-check text-green','warning'=>'ti-alert-triangle text-amber','error'=>'ti-alert-circle text-red'];
  $colors=['info'=>'#3b82f6','success'=>'#10b981','warning'=>'#f59e0b','error'=>'#ef4444'];
  $icon=$ic[$n['type']]??$ic['info']; $col=$colors[$n['type']]??'#6366f1';
?>
<div style="display:flex;align-items:flex-start;gap:14px;padding:16px 20px;background:var(--surface);border:1px solid <?=$n['is_read']?'var(--border)':'var(--brand)'?>;border-radius:var(--radius);<?=$n['is_read']?'':'background:var(--brand-soft);'?>">
  <div style="width:36px;height:36px;border-radius:10px;background:<?=$col?>20;color:<?=$col?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0"><i class="ti <?=explode(' ',$icon)[0]?>"></i></div>
  <div style="flex:1">
    <p style="font-weight:600;font-size:13px"><?=e($n['title'])?></p>
    <p style="font-size:12px;color:var(--text2);margin-top:2px"><?=e($n['message'])?></p>
    <p style="font-size:11px;color:var(--text3);margin-top:4px"><?=fmtDate($n['created_at'],'d M Y H:i')?></p>
  </div>
  <div style="display:flex;gap:6px;flex-shrink:0">
    <?php if(!$n['is_read']): ?><a href="?mark=<?=$n['id']?>" class="btn btn-secondary btn-sm" style="font-size:11px">Mark read</a><?php endif; ?>
    <a href="?delete=<?=$n['id']?>" class="btn btn-secondary btn-sm btn-icon"><i class="ti ti-x"></i></a>
  </div>
</div>
<?php endforeach; ?>
<?php if(empty($notes)): ?><div class="empty-state"><i class="ti ti-bell-off"></i><h3>No notifications</h3><p>You're all caught up!</p></div><?php endif; ?>
</div>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
