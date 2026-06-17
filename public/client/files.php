<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireClient();
$pageTitle='My Files'; $activePage='files';
$client=db1("SELECT c.* FROM clients c JOIN users u ON u.id=c.user_id WHERE u.id=?",[$_SESSION['user_id']]);
if(!$client) redirect(APP_URL.'/login.php');
$cid=$client['id'];

$files=dbq("SELECT f.*,p.title AS project_title FROM files f LEFT JOIN projects p ON p.id=f.project_id WHERE f.client_id=? ORDER BY f.uploaded_at DESC",[$cid]);

function fileIconClient(string $name):array{
    $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
    return match(true){
        $ext==='pdf'                         =>['ti-file-type-pdf','#ef4444','PDF'],
        in_array($ext,['jpg','jpeg','png','gif','webp'])=>['ti-photo','#3b82f6','Image'],
        in_array($ext,['doc','docx'])        =>['ti-file-type-doc','#2563eb','Word'],
        in_array($ext,['xls','xlsx'])        =>['ti-file-spreadsheet','#16a34a','Excel'],
        in_array($ext,['zip','rar','7z'])    =>['ti-file-zip','#f59e0b','Archive'],
        default                              =>['ti-file','#94a3b8',strtoupper($ext)],
    };
}

require APP_PATH.'/views/layouts/client_layout.php';
?>
<div class="page-header"><div class="page-header-left"><h1>My Files</h1><p><?=count($files)?> file<?=count($files)!==1?'s':''?> shared with you</p></div></div>

<?php if(empty($files)): ?>
<div class="empty-state"><i class="ti ti-folder-open"></i><h3>No files yet</h3><p>Files and deliverables shared by your agency will appear here.</p></div>
<?php else: ?>

<!-- Group by project -->
<?php
$grouped=[];
foreach($files as $f){
    $key=$f['project_title']??'General';
    $grouped[$key][]=$f;
}
?>
<?php foreach($grouped as $projName=>$projFiles): ?>
<div style="margin-bottom:28px">
  <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px">
    <i class="ti ti-folder" style="color:var(--brand);font-size:18px"></i>
    <h2 style="font-size:14px;font-weight:700"><?=e($projName)?></h2>
    <span class="tag"><?=count($projFiles)?> file<?=count($projFiles)!==1?'s':''?></span>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">
  <?php foreach($projFiles as $f):
    [$ficon,$fcol,$ftype]=fileIconClient($f['original_name']);
    $size=$f['file_size']?number_format($f['file_size']/1024,1).' KB':'—';
  ?>
  <a href="<?=APP_URL?>/<?=e($f['file_path'])?>" target="_blank" download
     style="display:block;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:16px;text-decoration:none;transition:all .15s;cursor:pointer"
     onmouseover="this.style.borderColor='var(--brand)';this.style.transform='translateY(-2px)'"
     onmouseout="this.style.borderColor='var(--border)';this.style.transform=''">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
      <i class="ti <?=$ficon?>" style="font-size:32px;color:<?=$fcol?>"></i>
      <span style="font-size:10px;font-weight:700;text-transform:uppercase;background:<?=$fcol?>20;color:<?=$fcol?>;padding:2px 8px;border-radius:99px"><?=$ftype?></span>
    </div>
    <p style="font-size:13px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:4px"><?=e($f['original_name'])?></p>
    <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text3)">
      <span><?=$size?></span>
      <span><?=fmtDate($f['uploaded_at'],'d M Y')?></span>
    </div>
    <div style="margin-top:10px;padding-top:10px;border-top:1px solid var(--border);display:flex;align-items:center;gap:6px;color:var(--brand);font-size:12px;font-weight:600">
      <i class="ti ti-download"></i> Download
    </div>
  </a>
  <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>

<?php endif; ?>
<?php require APP_PATH.'/views/layouts/client_layout_end.php'; ?>
