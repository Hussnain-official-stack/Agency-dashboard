<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Content'; $activePage='content';
$action=$_GET['action']??'list';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $slug=trim(strtolower(preg_replace('/[^a-z0-9-]/','-',$_POST['slug']??'')));
    $title=$_POST['title']??''; $body=$_POST['body']??''; $type=$_POST['type']??'page';
    $pub=isset($_POST['is_published'])?1:0; $pubAt=$pub?date('Y-m-d H:i:s'):null;
    $img=null;
    if(!empty($_FILES['featured_image']['name'])) $img=uploadFile($_FILES['featured_image'],'content');
    if($_POST['form_action']==='add'){
        try{dbx("INSERT INTO content_pages (slug,title,body,type,featured_image,is_published,published_at) VALUES (?,?,?,?,?,?,?)",[$slug,$title,$body,$type,$img,$pub,$pubAt]);setFlash('success',"'{$title}' created.");}
        catch(\PDOException $e){setFlash('error','Slug already exists.');}
    } else {
        $id=(int)$_POST['content_id'];
        $img=$img??($_POST['existing_image']??null);
        dbx("UPDATE content_pages SET slug=?,title=?,body=?,type=?,featured_image=?,is_published=?,published_at=? WHERE id=?",[$slug,$title,$body,$type,$img,$pub,$pubAt,$id]);
        setFlash('success','Updated.');
    }
    redirect(APP_URL.'/admin/content.php');
}
if($action==='delete'&&isset($_GET['id'])){dbx("DELETE FROM content_pages WHERE id=?",[(int)$_GET['id']]);setFlash('success','Deleted.');redirect(APP_URL.'/admin/content.php');}
if($action==='toggle'&&isset($_GET['id'])){
    $id=(int)$_GET['id']; $cur=(int)(db1("SELECT is_published FROM content_pages WHERE id=?",[$id])['is_published']??0);
    $new=$cur?0:1; dbx("UPDATE content_pages SET is_published=?,published_at=? WHERE id=?",[$new,$new?date('Y-m-d H:i:s'):null,$id]);
    redirect(APP_URL.'/admin/content.php');
}

$editItem=null;
if(in_array($action,['edit','add'])&&$action==='edit'&&isset($_GET['id']))
    $editItem=db1("SELECT * FROM content_pages WHERE id=?",[(int)$_GET['id']]);

$ft=$_GET['type']??'';
$sql="SELECT * FROM content_pages WHERE 1=1"; $params=[];
if($ft){$sql.=' AND type=?';$params[]=$ft;}
$sql.=' ORDER BY updated_at DESC';
$contents=dbq($sql,$params);

require APP_PATH.'/views/layouts/admin_layout.php';
?>
<?php if($action==='add'||$editItem): ?>
<div style="max-width:800px">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
    <a href="<?=APP_URL?>/admin/content.php" class="btn btn-secondary btn-sm btn-icon"><i class="ti ti-arrow-left"></i></a>
    <h2 style="font-size:18px;font-weight:700"><?=$editItem?'Edit content':'New content'?></h2>
  </div>
  <form method="POST" enctype="multipart/form-data">
    <?=csrfField()?>
    <input type="hidden" name="form_action" value="<?=$editItem?'edit':'add'?>">
    <input type="hidden" name="content_id" value="<?=$editItem['id']??''?>">
    <input type="hidden" name="existing_image" value="<?=e($editItem['featured_image']??'')?>">
    <div class="card" style="margin-bottom:16px">
      <div class="form-grid">
        <div class="form-group"><label>Title *</label><input type="text" name="title" id="titleInput" required value="<?=e($editItem['title']??'')?>" class="form-control"></div>
        <div class="form-group"><label>Slug *</label><input type="text" name="slug" id="slugInput" required value="<?=e($editItem['slug']??'')?>" class="form-control"></div>
        <div class="form-group"><label>Type</label>
          <select name="type" class="form-control">
            <?php foreach(['page'=>'Page','blog'=>'Blog','portfolio'=>'Portfolio','service'=>'Service'] as $v=>$l): ?>
            <option value="<?=$v?>" <?=($editItem['type']??'page')===$v?'selected':''?>><?=$l?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
            <input type="checkbox" name="is_published" value="1" <?=($editItem['is_published']??0)?'checked':''?> style="width:16px;height:16px">
            <span>Publish immediately</span>
          </label>
        </div>
        <div class="form-group full"><label>Featured image</label>
          <?php if(!empty($editItem['featured_image'])): ?>
          <img src="<?=APP_URL?>/<?=e($editItem['featured_image'])?>" style="height:80px;border-radius:8px;object-fit:cover;margin-bottom:8px">
          <?php endif; ?>
          <input type="file" name="featured_image" accept="image/*" class="form-control">
        </div>
        <div class="form-group full"><label>Body (HTML)</label>
          <textarea name="body" rows="16" class="form-control" style="font-family:monospace;font-size:13px"><?=e($editItem['body']??'')?></textarea>
        </div>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:10px">
      <a href="<?=APP_URL?>/admin/content.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">Save content</button>
    </div>
  </form>
</div>
<?php else: ?>
<div class="page-header">
  <div class="page-header-left"><h1>Content / CMS</h1><p><?=count($contents)?> item<?=count($contents)!==1?'s':''?></p></div>
  <div class="page-header-actions"><a href="?action=add" class="btn btn-primary"><i class="ti ti-plus"></i> New content</a></div>
</div>
<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
  <?php foreach([''=>'All','page'=>'Pages','blog'=>'Blog','portfolio'=>'Portfolio','service'=>'Services'] as $v=>$l):
    $a=$ft===$v?'btn-primary':'btn-secondary';?>
  <a href="?type=<?=$v?>" class="btn <?=$a?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
</div>
<div class="card" style="padding:0;overflow:hidden">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Title</th><th>Type</th><th>Slug</th><th>Status</th><th>Updated</th><th></th></tr></thead>
      <tbody>
      <?php foreach($contents as $c): ?>
      <tr>
        <td class="td-bold"><?=e($c['title'])?></td>
        <td><?php $tmap=['page'=>'tag-blue','blog'=>'tag-purple','portfolio'=>'tag-green','service'=>'tag-amber']; ?><span class="tag <?=$tmap[$c['type']]??''?>"><?=ucfirst($c['type'])?></span></td>
        <td><code style="font-size:12px;background:var(--surface2);padding:2px 6px;border-radius:4px">/<?=e($c['slug'])?></code></td>
        <td><a href="?action=toggle&id=<?=$c['id']?>" class="tag <?=$c['is_published']?'tag-green':''?>"><?=$c['is_published']?'Published':'Draft'?></a></td>
        <td class="td-muted" style="font-size:12px"><?=fmtDate($c['updated_at'])?></td>
        <td><div style="display:flex;gap:6px;justify-content:flex-end">
          <a href="?action=edit&id=<?=$c['id']?>" class="btn btn-secondary btn-sm btn-icon"><i class="ti ti-edit"></i></a>
          <a href="?action=delete&id=<?=$c['id']?>" data-confirm="Delete this content?" class="btn btn-danger btn-sm btn-icon"><i class="ti ti-trash"></i></a>
        </div></td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($contents)): ?><tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text3)">No content yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
