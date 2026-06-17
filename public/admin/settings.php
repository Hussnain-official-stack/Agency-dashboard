<?php
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();
$pageTitle='Settings'; $activePage='settings';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    foreach(['company_name','company_email','company_phone','company_address','currency','currency_symbol','invoice_prefix','tax_label'] as $k){
        $v=trim($_POST[$k]??'');
        dbx("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?",[$k,$v,$v]);
    }
    if(!empty($_POST['new_password'])){
        dbx("UPDATE users SET password_hash=? WHERE id=?",[password_hash($_POST['new_password'],PASSWORD_BCRYPT),currentUser()['id']]);
    }
    setFlash('success','Settings saved.');
    redirect(APP_URL.'/admin/settings.php');
}
$rows=dbq("SELECT setting_key,setting_value FROM settings");
$s=[]; foreach($rows as $r) $s[$r['setting_key']]=$r['setting_value'];
$g=fn($k,$d='')=>e($s[$k]??$d);
require APP_PATH.'/views/layouts/admin_layout.php';
?>
<div class="page-header"><div class="page-header-left"><h1>Settings</h1><p>Configure your agency details and preferences.</p></div></div>
<form method="POST" style="max-width:680px">
  <?=csrfField()?>
  <div class="card" style="margin-bottom:16px">
    <h3 style="font-size:14px;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)"><i class="ti ti-building" style="color:var(--brand)"></i> Company information</h3>
    <div class="form-grid">
      <div class="form-group"><label>Company name</label><input type="text" name="company_name" value="<?=$g('company_name')?>" class="form-control"></div>
      <div class="form-group"><label>Company email</label><input type="email" name="company_email" value="<?=$g('company_email')?>" class="form-control"></div>
      <div class="form-group"><label>Phone</label><input type="text" name="company_phone" value="<?=$g('company_phone')?>" class="form-control"></div>
      <div class="form-group"><label>Address</label><input type="text" name="company_address" value="<?=$g('company_address')?>" class="form-control"></div>
    </div>
  </div>
  <div class="card" style="margin-bottom:16px">
    <h3 style="font-size:14px;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)"><i class="ti ti-receipt" style="color:var(--brand)"></i> Billing & invoicing</h3>
    <div class="form-grid">
      <div class="form-group"><label>Currency code</label><input type="text" name="currency" value="<?=$g('currency','USD')?>" placeholder="USD" class="form-control"></div>
      <div class="form-group"><label>Currency symbol</label><input type="text" name="currency_symbol" value="<?=$g('currency_symbol','$')?>" placeholder="$" class="form-control"></div>
      <div class="form-group"><label>Invoice prefix</label><input type="text" name="invoice_prefix" value="<?=$g('invoice_prefix','INV-')?>" class="form-control"></div>
      <div class="form-group"><label>Tax label</label><input type="text" name="tax_label" value="<?=$g('tax_label','VAT')?>" class="form-control"></div>
    </div>
  </div>
  <div class="card" style="margin-bottom:20px">
    <h3 style="font-size:14px;font-weight:700;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)"><i class="ti ti-lock" style="color:var(--brand)"></i> Change password</h3>
    <div class="form-grid">
      <div class="form-group"><label>New password <small style="color:var(--text3)">(leave blank to keep current)</small></label><input type="password" name="new_password" placeholder="••••••••" class="form-control"></div>
    </div>
  </div>
  <div style="display:flex;justify-content:flex-end">
    <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Save settings</button>
  </div>
</form>
<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
