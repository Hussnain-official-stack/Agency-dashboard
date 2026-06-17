<?php
require_once dirname(__DIR__).'/app/config/config.php';
if(isLoggedIn()) redirect(isAdmin()?APP_URL.'/admin/dashboard.php':APP_URL.'/client/dashboard.php');

$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $email=trim($_POST['email']??'');
    $pass=$_POST['password']??'';
    $user=db1("SELECT * FROM users WHERE email=? AND is_active=1",[$email]);
    if($user && password_verify($pass,$user['password_hash'])){
        loginUser($user);
        dbx("UPDATE users SET updated_at=NOW() WHERE id=?",[$user['id']]);
        redirect($user['role']==='admin'?APP_URL.'/admin/dashboard.php':APP_URL.'/client/dashboard.php');
    }
    $err='Invalid email or password. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Sign In — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;min-height:100vh;display:flex;background:#f1f5f9}
.left{flex:1;background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 50%,#a855f7 100%);display:flex;flex-direction:column;justify-content:center;align-items:center;padding:60px;position:relative;overflow:hidden}
.left::before{content:'';position:absolute;width:400px;height:400px;border-radius:50%;background:rgba(255,255,255,.05);top:-100px;right:-100px}
.left::after{content:'';position:absolute;width:300px;height:300px;border-radius:50%;background:rgba(255,255,255,.04);bottom:-80px;left:-60px}
.left-content{position:relative;z-index:1;color:#fff;max-width:420px}
.left-icon{width:64px;height:64px;background:rgba(255,255,255,.15);backdrop-filter:blur(10px);border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:28px;margin-bottom:28px;border:1px solid rgba(255,255,255,.2)}
.left-title{font-size:36px;font-weight:800;line-height:1.2;margin-bottom:14px}
.left-sub{font-size:16px;opacity:.8;line-height:1.6;margin-bottom:40px}
.feature{display:flex;align-items:center;gap:12px;margin-bottom:16px;font-size:14px;opacity:.9}
.feature i{width:32px;height:32px;background:rgba(255,255,255,.15);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.right{width:480px;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:60px 48px;background:#fff}
.login-card{width:100%;max-width:380px}
.logo-row{display:flex;align-items:center;gap:10px;margin-bottom:36px}
.logo-box{width:40px;height:40px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px}
.logo-name{font-size:17px;font-weight:800;color:#0f172a}
h1{font-size:26px;font-weight:800;color:#0f172a;margin-bottom:6px}
.sub{font-size:14px;color:#64748b;margin-bottom:28px}
.alert{background:#fee2e2;color:#991b1b;border-radius:10px;padding:12px 14px;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px;border:1px solid #fecaca}
.form-group{margin-bottom:18px}
label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px}
.inp-wrap{position:relative}
.inp-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:17px;color:#94a3b8}
input[type=email],input[type=password]{width:100%;padding:11px 12px 11px 40px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:13px;font-family:inherit;outline:none;transition:all .2s;color:#0f172a;background:#fafafa}
input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.12);background:#fff}
.eye-btn{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;font-size:16px;padding:4px}
.eye-btn:hover{color:#6366f1}
.btn-login{width:100%;padding:13px;background:linear-gradient(135deg,#6366f1,#7c3aed);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;margin-top:6px;transition:opacity .2s,transform .15s;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:8px}
.btn-login:hover{opacity:.92;transform:translateY(-1px)}
.btn-login:active{transform:translateY(0)}
.demo-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-top:24px}
.demo-title{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94a3b8;margin-bottom:10px}
.demo-row{display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px dashed #e2e8f0;font-size:12px}
.demo-row:last-child{border:none;padding-bottom:0}
.demo-role{color:#64748b;font-weight:500}
.demo-email{color:#6366f1;font-weight:600;cursor:pointer;background:none;border:none;font-size:12px;font-family:inherit;padding:0}
.demo-email:hover{text-decoration:underline}
.demo-pw{font-size:11px;color:#94a3b8;margin-top:8px;text-align:center}
@media(max-width:768px){.left{display:none}.right{width:100%;padding:40px 24px}}
</style>
</head>
<body>

<!-- Left panel -->
<div class="left">
  <div class="left-content">
    <div class="left-icon"><i class="ti ti-building-skyscraper"></i></div>
    <h2 class="left-title">Manage your agency smarter</h2>
    <p class="left-sub">One platform for clients, projects, invoices, and team communication.</p>
    <div class="feature"><i class="ti ti-users"></i><span>Client portal with project tracking</span></div>
    <div class="feature"><i class="ti ti-file-invoice"></i><span>Automated invoicing & payments</span></div>
    <div class="feature"><i class="ti ti-chart-bar"></i><span>Analytics & business insights</span></div>
    <div class="feature"><i class="ti ti-robot"></i><span>AI assistant for drafts & advice</span></div>
  </div>
</div>

<!-- Right panel -->
<div class="right">
  <div class="login-card">
    <div class="logo-row">
      <div class="logo-box"><i class="ti ti-bolt"></i></div>
      <span class="logo-name"><?= APP_NAME ?></span>
    </div>

    <h1>Welcome back</h1>
    <p class="sub">Sign in to your account to continue</p>

    <?php if($err): ?>
    <div class="alert"><i class="ti ti-alert-circle"></i><?= e($err) ?></div>
    <?php endif; ?>

    <form method="POST">
      <?= csrfField() ?>
      <div class="form-group">
        <label>Email address</label>
        <div class="inp-wrap">
          <i class="ti ti-mail"></i>
          <input type="email" name="email" value="<?= e($_POST['email']??'') ?>" required autofocus placeholder="you@example.com">
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="inp-wrap">
          <i class="ti ti-lock"></i>
          <input type="password" name="password" id="pwField" required placeholder="••••••••">
          <button type="button" class="eye-btn" onclick="togglePw()"><i class="ti ti-eye" id="eyeIcon"></i></button>
        </div>
      </div>
      <button type="submit" class="btn-login"><i class="ti ti-login"></i> Sign in</button>
    </form>

    <div class="demo-box">
      <p class="demo-title">Demo accounts</p>
      <div class="demo-row">
        <span class="demo-role">👑 Admin</span>
        <button class="demo-email" onclick="fill('admin@agency.com')">admin@agency.com</button>
      </div>
      <div class="demo-row">
        <span class="demo-role">👤 Client</span>
        <button class="demo-email" onclick="fill('sarah@techcorp.com')">sarah@techcorp.com</button>
      </div>
      <div class="demo-row">
        <span class="demo-role">👤 Client</span>
        <button class="demo-email" onclick="fill('mike@brandstudio.com')">mike@brandstudio.com</button>
      </div>
      <p class="demo-pw">Password for all: <strong>Admin@1234</strong></p>
    </div>
  </div>
</div>

<script>
function fill(email){
  document.querySelector('input[type=email]').value=email;
  document.querySelector('input[type=password]').value='Admin@1234';
}
function togglePw(){
  const f=document.getElementById('pwField');
  const i=document.getElementById('eyeIcon');
  f.type=f.type==='password'?'text':'password';
  i.className=f.type==='password'?'ti ti-eye':'ti ti-eye-off';
}
</script>
</body>
</html>
