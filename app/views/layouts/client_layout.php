<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= e($pageTitle??'My Portal') ?> — <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/admin.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
/* Client-specific overrides */
.sidebar { background: #fff; border-right: 1px solid var(--border); }
.sidebar .brand { border-bottom: 1px solid var(--border); }
.sidebar .brand-name { color: var(--text); }
.sidebar .brand-role { color: var(--text3); }
.sidebar .nav-item { color: var(--text2); }
.sidebar .nav-item:hover { background: var(--surface2); color: var(--text); }
.sidebar .nav-item.active { background: var(--brand-soft); color: var(--brand); font-weight: 600; }
.sidebar .nav-item.active i { color: var(--brand); }
.sidebar .nav-label { color: var(--text3); }
.sidebar .nav-logout { color: var(--danger); }
.client-pill {
  margin: 10px 12px 4px;
  background: var(--brand-soft);
  border-radius: var(--radius);
  padding: 10px 12px;
}
.client-pill-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--brand); }
.client-pill-name  { font-size: 13px; font-weight: 700; color: var(--text); margin-top: 2px; }
[data-theme="dark"] .sidebar { background: var(--sidebar-bg); border-right-color: var(--border); }
[data-theme="dark"] .sidebar .nav-item { color: var(--text2); }
[data-theme="dark"] .sidebar .nav-item:hover { background: var(--surface2); color: var(--text); }
</style>
</head>
<body data-initials="<?= userInitials() ?>">
<?php
$client = null;
if (!empty($_SESSION['user_id'])) {
    $client = db1("SELECT c.*, u.name FROM clients c JOIN users u ON u.id=c.user_id WHERE u.id=?", [$_SESSION['user_id']]);
}
?>
<div class="layout" id="layout">

<!-- ── SIDEBAR ─────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-top">
    <div class="brand">
      <div class="brand-icon"><i class="ti ti-building-skyscraper"></i></div>
      <div class="brand-text">
        <span class="brand-name"><?= e(getSetting('company_name', APP_NAME)) ?></span>
        <span class="brand-role">Client Portal</span>
      </div>
    </div>
    <button class="sidebar-close" id="sidebarClose"><i class="ti ti-x"></i></button>
  </div>

  <!-- Client pill -->
  <?php if ($client): ?>
  <div class="client-pill">
    <p class="client-pill-label">Logged in as</p>
    <p class="client-pill-name"><?= e($client['company_name']) ?></p>
  </div>
  <?php endif; ?>

  <nav class="sidebar-nav">
    <div class="nav-group">
      <span class="nav-label">My Portal</span>
      <a href="<?= APP_URL ?>/client/dashboard.php"  class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>"><i class="ti ti-layout-dashboard"></i><span>Dashboard</span></a>
      <a href="<?= APP_URL ?>/client/projects.php"   class="nav-item <?= ($activePage??'')==='projects'?'active':'' ?>"><i class="ti ti-briefcase"></i><span>My Projects</span></a>
      <a href="<?= APP_URL ?>/client/invoices.php"   class="nav-item <?= ($activePage??'')==='invoices'?'active':'' ?>"><i class="ti ti-file-invoice"></i><span>My Invoices</span></a>
      <a href="<?= APP_URL ?>/client/requests.php"   class="nav-item <?= ($activePage??'')==='requests'?'active':'' ?>">
        <i class="ti ti-message"></i><span>Submit Request</span>
        <?php
        if ($client) {
            $or = db1("SELECT COUNT(*) AS n FROM requests WHERE client_id=? AND status IN('open','in_review')", [$client['id']]);
            if (($or['n']??0) > 0): ?>
            <span class="nav-badge"><?= $or['n'] ?></span>
        <?php endif; } ?>
      </a>
      <a href="<?= APP_URL ?>/client/files.php"      class="nav-item <?= ($activePage??'')==='files'?'active':'' ?>"><i class="ti ti-folder"></i><span>My Files</span></a>
    </div>
    <div class="nav-group">
      <span class="nav-label">Account</span>
      <a href="<?= APP_URL ?>/logout.php" class="nav-item nav-logout"><i class="ti ti-logout"></i><span>Sign out</span></a>
    </div>
  </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ── MAIN ──────────────────────────────────────────────── -->
<div class="main-wrap">
  <header class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" id="menuBtn"><i class="ti ti-menu-2"></i></button>
      <div class="breadcrumb">
        <span class="bc-root">Client Portal</span>
        <i class="ti ti-chevron-right bc-sep"></i>
        <span class="bc-current"><?= e($pageTitle??'Dashboard') ?></span>
      </div>
    </div>
    <div class="topbar-right">
      <button class="icon-btn" id="themeToggle" title="Toggle dark mode"><i class="ti ti-moon" id="themeIcon"></i></button>
      <div class="user-wrap">
        <div class="user-avatar" style="background:var(--brand)"><?= userInitials() ?></div>
        <div class="user-info">
          <span class="user-name"><?= e(currentUser()['name']??'Client') ?></span>
          <span class="user-role"><?= e($client['company_name']??'Client') ?></span>
        </div>
      </div>
    </div>
  </header>

  <?php $err=flash('error'); $ok=flash('success'); ?>
  <?php if($err): ?><div class="flash flash-error"><i class="ti ti-alert-circle"></i><?= e($err) ?><button onclick="this.parentElement.remove()" class="flash-close">×</button></div><?php endif; ?>
  <?php if($ok):  ?><div class="flash flash-ok"><i class="ti ti-circle-check"></i><?= e($ok) ?><button onclick="this.parentElement.remove()" class="flash-close">×</button></div><?php endif; ?>

  <main class="page-content">
