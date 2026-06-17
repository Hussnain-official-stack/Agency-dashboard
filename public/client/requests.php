<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireClient();
$pageTitle='Submit Request'; $activePage='requests';
$client=db1("SELECT c.* FROM clients c JOIN users u ON u.id=c.user_id WHERE u.id=?",[$_SESSION['user_id']]);
if(!$client) redirect(APP_URL.'/login.php');
$cid=$client['id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $subject=trim($_POST['subject']??''); $message=trim($_POST['message']??''); $pid=(int)($_POST['project_id']??0)?:null;
    if($subject&&$message){
        dbx("INSERT INTO requests (client_id,project_id,subject,message,status) VALUES (?,?,?,?,'open')",[$cid,$pid,$subject,$message]);
        $admin=db1("SELECT id FROM users WHERE role='admin' LIMIT 1");
        if($admin) dbx("INSERT INTO notifications (user_id,title,message,type,icon,color) VALUES (?,?,?,'info','ti-message','#6366f1')",[$admin['id'],'New client request',$client['company_name']." submitted: ".$subject]);
        setFlash('success','Request submitted! We will get back to you soon.');
    } else { setFlash('error','Please fill in all fields.'); }
    redirect(APP_URL.'/client/requests.php');
}

$projects=dbq("SELECT id,title FROM projects WHERE client_id=? AND status!='completed' ORDER BY title",[$cid]);
$requests=dbq("SELECT r.*,p.title AS project_title FROM requests r LEFT JOIN projects p ON p.id=r.project_id WHERE r.client_id=? ORDER BY r.created_at DESC",[$cid]);

require APP_PATH.'/views/layouts/client_layout.php';
?>
<div class="page-header"><div class="page-header-left"><h1>Submit Request</h1><p>Send a message, request a change, or ask a question.</p></div></div>

<!-- Submit form -->
<div class="card" style="margin-bottom:24px;max-width:700px">
  <h3 style="font-size:14px;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)"><i class="ti ti-send" style="color:var(--brand)"></i> New request</h3>
  <form method="POST">
    <?=csrfField()?>
    <div class="form-grid">
      <div class="form-group"><label>Subject *</label><input type="text" name="subject" required placeholder="Brief description of your request" class="form-control"></div>
      <div class="form-group"><label>Related project (optional)</label>
        <select name="project_id" class="form-control">
          <option value="">— Not project-specific —</option>
          <?php foreach($projects as $pr): ?><option value="<?=$pr['id']?>"><?=e($pr['title'])?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group full"><label>Message *</label><textarea name="message" rows="5" required placeholder="Describe your request in detail…" class="form-control"></textarea></div>
    </div>
    <div class="form-actions" style="justify-content:flex-end">
      <button type="submit" class="btn btn-primary"><i class="ti ti-send"></i> Submit request</button>
    </div>
  </form>
</div>

<!-- History -->
<h2 style="font-size:15px;font-weight:700;margin-bottom:12px">My request history</h2>
<div style="display:flex;flex-direction:column;gap:10px">
<?php foreach($requests as $r): ?>
<div class="card" style="padding:16px 20px">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px">
    <div style="flex:1">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
        <p style="font-weight:700;font-size:14px"><?=e($r['subject'])?></p>
        <?=statusBadge($r['status'])?>
      </div>
      <p style="font-size:13px;color:var(--text2);line-height:1.5"><?=e($r['message'])?></p>
      <div style="display:flex;gap:16px;margin-top:8px;font-size:12px;color:var(--text3)">
        <?php if($r['project_title']): ?><span><i class="ti ti-briefcase"></i> <?=e($r['project_title'])?></span><?php endif; ?>
        <span><i class="ti ti-clock"></i> <?=fmtDate($r['created_at'],'d M Y H:i')?></span>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php if(empty($requests)): ?><div class="empty-state"><i class="ti ti-message-off"></i><h3>No requests yet</h3><p>Submit your first request above.</p></div><?php endif; ?>
</div>
<?php require APP_PATH.'/views/layouts/client_layout_end.php'; ?>
