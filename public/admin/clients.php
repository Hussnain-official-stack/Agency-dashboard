<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Clients'; $activePage='clients';

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $name=$_POST['name']??''; $email=$_POST['email']??''; $company=$_POST['company_name']??'';
    $phone=$_POST['phone']??''; $address=$_POST['address']??''; $website=$_POST['website']??''; $notes=$_POST['notes']??'';
    if($_POST['form_action']==='add'){
        $check=db1("SELECT id FROM users WHERE email=?",[$email]);
        if($check){ setFlash('error','Email already exists.'); }
        else {
            $uid=dbx("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'client')",[$name,$email,password_hash($_POST['password']??'Client@1234',PASSWORD_BCRYPT)]);
            dbx("INSERT INTO clients (user_id,company_name,phone,address,website,notes) VALUES (?,?,?,?,?,?)",[$uid,$company,$phone,$address,$website,$notes]);
            setFlash('success',"Client '{$company}' added.");
        }
    } elseif($_POST['form_action']==='edit'){
        $id=(int)$_POST['client_id'];
        dbx("UPDATE clients SET company_name=?,phone=?,address=?,website=?,notes=? WHERE id=?",[$company,$phone,$address,$website,$notes,$id]);
        dbx("UPDATE users SET name=?,email=? WHERE id=(SELECT user_id FROM clients WHERE id=?)",[$name,$email,$id]);
        setFlash('success','Client updated.');
    }
    redirect(APP_URL.'/admin/clients.php');
}
if(isset($_GET['delete'])){
    $r=db1("SELECT user_id FROM clients WHERE id=?",[(int)$_GET['delete']]);
    if($r){ dbx("DELETE FROM users WHERE id=?",[$r['user_id']]); setFlash('success','Client deleted.'); }
    redirect(APP_URL.'/admin/clients.php');
}

$search=$_GET['search']??'';
$sql="SELECT c.*,u.name,u.email,COUNT(DISTINCT p.id) AS proj_count,COUNT(DISTINCT i.id) AS inv_count
      FROM clients c JOIN users u ON u.id=c.user_id
      LEFT JOIN projects p ON p.client_id=c.id LEFT JOIN invoices i ON i.client_id=c.id
      WHERE 1=1";
$params=[];
if($search){$sql.=" AND (c.company_name LIKE ? OR u.name LIKE ? OR u.email LIKE ?)"; $params=array_fill(0,3,"%{$search}%");}
$sql.=" GROUP BY c.id ORDER BY c.created_at DESC";
$clients=dbq($sql,$params);

require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header">
  <div class="page-header-left"><h1>Clients</h1><p><?=count($clients)?> total clients</p></div>
  <div class="page-header-actions">
    <button onclick="openModal('clientModal')" class="btn btn-primary"><i class="ti ti-user-plus"></i> Add client</button>
  </div>
</div>

<div style="display:flex;gap:10px;margin-bottom:20px;">
  <form method="GET" style="display:flex;gap:8px;align-items:center;">
    <div class="topbar-search" style="min-width:240px">
      <i class="ti ti-search"></i>
      <input type="text" name="search" value="<?=e($search)?>" placeholder="Search clients…">
    </div>
    <?php if($search): ?><a href="?" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
  </form>
</div>

<div class="card" style="padding:0;overflow:hidden">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Client</th><th>Company</th><th>Phone</th><th>Projects</th><th>Invoices</th><th>Since</th><th></th></tr></thead>
      <tbody>
      <?php foreach($clients as $c): ?>
      <tr data-search="<?=e($c['name'].' '.$c['company_name'].' '.$c['email'])?>">
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="av" style="background:var(--brand);color:#fff;font-size:13px"><?=strtoupper(substr($c['name'],0,1))?></div>
            <div><p class="td-bold"><?=e($c['name'])?></p><p style="font-size:11px;color:var(--text3)"><?=e($c['email'])?></p></div>
          </div>
        </td>
        <td class="td-muted"><?=e($c['company_name'])?><?php if($c['website']): ?><br><a href="<?=e($c['website'])?>" target="_blank" style="font-size:11px;color:var(--brand)"><?=e(parse_url($c['website'],PHP_URL_HOST)??'')?></a><?php endif; ?></td>
        <td class="td-muted"><?=e($c['phone']??'—')?></td>
        <td><span class="tag tag-blue"><?=$c['proj_count']?> projects</span></td>
        <td><span class="tag tag-green"><?=$c['inv_count']?> invoices</span></td>
        <td class="td-muted" style="font-size:12px"><?=fmtDate($c['created_at'])?></td>
        <td>
          <div style="display:flex;gap:6px;justify-content:flex-end">
            <button onclick='openEdit(<?=json_encode($c)?>)' class="btn btn-secondary btn-sm btn-icon"><i class="ti ti-edit"></i></button>
            <a href="?delete=<?=$c['id']?>" data-confirm="Delete this client and all their data?" class="btn btn-danger btn-sm btn-icon"><i class="ti ti-trash"></i></a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($clients)): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3)">No clients found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="clientModal">
  <div class="modal">
    <div class="modal-header"><h3 id="modalTitle">Add new client</h3><button class="modal-close"><i class="ti ti-x"></i></button></div>
    <form method="POST">
      <?=csrfField()?>
      <input type="hidden" name="form_action" id="formAction" value="add">
      <input type="hidden" name="client_id" id="clientId" value="">
      <div class="form-grid">
        <div class="form-group"><label>Contact name *</label><input type="text" name="name" id="fn" required class="form-control"></div>
        <div class="form-group"><label>Email *</label><input type="email" name="email" id="fe" required class="form-control"></div>
        <div class="form-group"><label>Company *</label><input type="text" name="company_name" id="fc" required class="form-control"></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" id="fp" class="form-control"></div>
        <div class="form-group full"><label>Website</label><input type="url" name="website" id="fw" placeholder="https://" class="form-control"></div>
        <div class="form-group full"><label>Address</label><input type="text" name="address" id="fa" class="form-control"></div>
        <div class="form-group full" id="pwField"><label>Portal password <small style="color:var(--text3)">(default: Client@1234)</small></label><input type="text" name="password" placeholder="Leave blank for default" class="form-control"></div>
        <div class="form-group full"><label>Notes</label><textarea name="notes" id="fnotes" rows="2" class="form-control"></textarea></div>
      </div>
      <div class="form-actions"><button type="button" onclick="closeModal('clientModal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Save client</button></div>
    </form>
  </div>
</div>
<script>
function openEdit(c){
  document.getElementById('modalTitle').textContent='Edit client';
  document.getElementById('formAction').value='edit';
  document.getElementById('clientId').value=c.id;
  document.getElementById('fn').value=c.name||'';
  document.getElementById('fe').value=c.email||'';
  document.getElementById('fc').value=c.company_name||'';
  document.getElementById('fp').value=c.phone||'';
  document.getElementById('fw').value=c.website||'';
  document.getElementById('fa').value=c.address||'';
  document.getElementById('fnotes').value=c.notes||'';
  document.getElementById('pwField').style.display='none';
  openModal('clientModal');
}
</script>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
