<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= e($pageTitle??'Dashboard') ?> — <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/admin.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body data-initials="<?= userInitials() ?>">
<div class="layout" id="layout">

<!-- ── SIDEBAR ──────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-top">
    <div class="brand">
      <div class="brand-icon"><i class="ti ti-building-skyscraper"></i></div>
      <div class="brand-text">
        <span class="brand-name"><?= e(getSetting('company_name', APP_NAME)) ?></span>
        <span class="brand-role">Admin Panel</span>
      </div>
    </div>
    <button class="sidebar-close" id="sidebarClose"><i class="ti ti-x"></i></button>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-group">
      <span class="nav-label">Overview</span>
      <a href="<?= APP_URL ?>/admin/dashboard.php"   class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>"><i class="ti ti-layout-dashboard"></i><span>Dashboard</span></a>
      <a href="<?= APP_URL ?>/admin/analytics.php"   class="nav-item <?= ($activePage??'')==='analytics'?'active':'' ?>"><i class="ti ti-chart-bar"></i><span>Analytics</span></a>
    </div>
    <div class="nav-group">
      <span class="nav-label">Management</span>
      <a href="<?= APP_URL ?>/admin/clients.php"     class="nav-item <?= ($activePage??'')==='clients'?'active':'' ?>"><i class="ti ti-users"></i><span>Clients</span></a>
      <a href="<?= APP_URL ?>/admin/projects.php"    class="nav-item <?= ($activePage??'')==='projects'?'active':'' ?>"><i class="ti ti-briefcase"></i><span>Projects</span></a>
      <a href="<?= APP_URL ?>/admin/invoices.php"    class="nav-item <?= ($activePage??'')==='invoices'?'active':'' ?>"><i class="ti ti-file-invoice"></i><span>Invoices</span></a>
      <a href="<?= APP_URL ?>/admin/payments.php"    class="nav-item <?= ($activePage??'')==='payments'?'active':'' ?>"><i class="ti ti-credit-card"></i><span>Payments</span></a>
    </div>
    <div class="nav-group">
      <span class="nav-label">Communication</span>
      <a href="<?= APP_URL ?>/admin/requests.php"    class="nav-item <?= ($activePage??'')==='requests'?'active':'' ?>">
        <i class="ti ti-help-circle"></i><span>Requests</span>
        <?php $rn=db1('SELECT COUNT(*) AS n FROM requests WHERE status="open"'); if(($rn['n']??0)>0): ?><span class="nav-badge"><?= $rn['n'] ?></span><?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/admin/chat.php"        class="nav-item <?= ($activePage??'')==='chat'?'active':'' ?>">
        <i class="ti ti-message-circle"></i><span>Messages</span>
        <?php $mn=db1('SELECT COUNT(*) AS n FROM chat_messages WHERE receiver_id=? AND is_read=0',[currentUser()['id']??0]); if(($mn['n']??0)>0): ?><span class="nav-badge"><?= $mn['n'] ?></span><?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/admin/ai-assistant.php" class="nav-item <?= ($activePage??'')==='ai-assistant'?'active':'' ?>"><i class="ti ti-robot"></i><span>AI Assistant</span></a>
      <a href="<?= APP_URL ?>/admin/notifications.php" class="nav-item <?= ($activePage??'')==='notifications'?'active':'' ?>"><i class="ti ti-bell"></i><span>Notifications</span></a>
    </div>
    <div class="nav-group">
      <span class="nav-label">Content</span>
      <a href="<?= APP_URL ?>/admin/content.php"     class="nav-item <?= ($activePage??'')==='content'?'active':'' ?>"><i class="ti ti-article"></i><span>Content / CMS</span></a>
      <a href="<?= APP_URL ?>/admin/files.php"       class="nav-item <?= ($activePage??'')==='files'?'active':'' ?>"><i class="ti ti-folder"></i><span>Files</span></a>
    </div>
    <div class="nav-group">
      <span class="nav-label">System</span>
      <a href="<?= APP_URL ?>/admin/settings.php"    class="nav-item <?= ($activePage??'')==='settings'?'active':'' ?>"><i class="ti ti-settings"></i><span>Settings</span></a>
      <a href="<?= APP_URL ?>/logout.php"            class="nav-item nav-logout"><i class="ti ti-logout"></i><span>Logout</span></a>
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
        <span class="bc-root">Admin</span>
        <i class="ti ti-chevron-right bc-sep"></i>
        <span class="bc-current"><?= e($pageTitle??'Dashboard') ?></span>
      </div>
    </div>
    <div class="topbar-right">
      <div class="topbar-search">
        <i class="ti ti-search"></i>
        <input type="text" placeholder="Search…" id="globalSearch">
      </div>
      <button class="icon-btn" id="themeToggle" title="Toggle dark mode"><i class="ti ti-moon" id="themeIcon"></i></button>
      <div class="notif-wrap">
        <button class="icon-btn" id="notifBtn">
          <i class="ti ti-bell"></i>
          <?php $un=db1('SELECT COUNT(*) AS n FROM notifications WHERE user_id=? AND is_read=0',[currentUser()['id']??0]); if(($un['n']??0)>0): ?><span class="notif-dot"><?= $un['n'] ?></span><?php endif; ?>
        </button>
        <div class="notif-dropdown" id="notifDropdown">
          <div class="notif-header"><span>Notifications</span><a href="<?= APP_URL ?>/admin/notifications.php" style="font-size:12px;color:var(--brand)">See all</a></div>
          <?php foreach(dbq('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5',[currentUser()['id']??0]) as $n): ?>
          <a href="#" class="notif-item <?= $n['is_read']?'read':'' ?>">
            <span class="notif-icon" style="background:<?= e($n['color']??'#6366f1') ?>20;color:<?= e($n['color']??'#6366f1') ?>"><i class="ti <?= e($n['icon']??'ti-bell') ?>"></i></span>
            <div class="notif-body"><p><?= e($n['title']) ?></p><small><?= timeAgo($n['created_at']) ?></small></div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="user-wrap">
        <div class="user-avatar"><?= userInitials() ?></div>
        <div class="user-info">
          <span class="user-name"><?= e(currentUser()['name']??'Admin') ?></span>
          <span class="user-role">Administrator</span>
        </div>
      </div>
    </div>
  </header>

  <?php $err=flash('error'); $ok=flash('success'); ?>
  <?php if($err): ?><div class="flash flash-error"><i class="ti ti-alert-circle"></i><?= e($err) ?><button onclick="this.parentElement.remove()" class="flash-close">×</button></div><?php endif; ?>
  <?php if($ok):  ?><div class="flash flash-ok"><i class="ti ti-circle-check"></i><?= e($ok) ?><button onclick="this.parentElement.remove()" class="flash-close">×</button></div><?php endif; ?>

  <main class="page-content">
