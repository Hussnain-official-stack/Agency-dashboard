<?php
require_once dirname(__DIR__).'/app/config/config.php';
if(isLoggedIn()) redirect(isAdmin()?APP_URL.'/admin/dashboard.php':APP_URL.'/client/dashboard.php');
try {
    $services=dbq("SELECT * FROM content_pages WHERE type='service' AND is_published=1 ORDER BY id LIMIT 6");
} catch(Exception $e){ $services=[]; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= APP_NAME ?> — Digital Agency</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#fff;color:#0f172a}
/* Nav */
nav{position:fixed;top:0;left:0;right:0;z-index:100;background:rgba(255,255,255,.92);backdrop-filter:blur(12px);border-bottom:1px solid rgba(0,0,0,.06)}
.nav-inner{max-width:1160px;margin:0 auto;padding:0 24px;height:64px;display:flex;align-items:center;justify-content:space-between}
.nav-brand{display:flex;align-items:center;gap:10px}
.nav-icon{width:36px;height:36px;background:linear-gradient(135deg,#6366f1,#7c3aed);border-radius:9px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px}
.nav-name{font-weight:800;font-size:16px}
.nav-links{display:flex;align-items:center;gap:28px}
.nav-links a{font-size:14px;font-weight:500;color:#475569;text-decoration:none;transition:color .2s}
.nav-links a:hover{color:#6366f1}
.nav-cta{background:#6366f1;color:#fff!important;padding:8px 18px;border-radius:8px;font-weight:600!important;transition:background .2s!important}
.nav-cta:hover{background:#4f46e5!important}
/* Hero */
.hero{padding:140px 24px 100px;text-align:center;background:linear-gradient(180deg,#f8f7ff 0%,#fff 100%)}
.hero-badge{display:inline-flex;align-items:center;gap:6px;background:#ede9fe;color:#6366f1;font-size:12px;font-weight:700;padding:6px 14px;border-radius:99px;margin-bottom:24px;text-transform:uppercase;letter-spacing:.05em}
.hero h1{font-size:clamp(36px,6vw,72px);font-weight:900;line-height:1.1;letter-spacing:-.03em;margin-bottom:20px;background:linear-gradient(135deg,#0f172a,#6366f1);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.hero-sub{font-size:18px;color:#64748b;max-width:560px;margin:0 auto 36px;line-height:1.7}
.hero-btns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.btn-hero-primary{background:linear-gradient(135deg,#6366f1,#7c3aed);color:#fff;padding:14px 28px;border-radius:10px;font-weight:700;font-size:15px;text-decoration:none;transition:transform .2s,opacity .2s;display:inline-flex;align-items:center;gap:8px}
.btn-hero-primary:hover{transform:translateY(-2px);opacity:.92}
.btn-hero-secondary{background:#fff;color:#0f172a;padding:14px 28px;border-radius:10px;font-weight:600;font-size:15px;text-decoration:none;border:1.5px solid #e2e8f0;transition:border-color .2s;display:inline-flex;align-items:center;gap:8px}
.btn-hero-secondary:hover{border-color:#6366f1;color:#6366f1}
/* Stats */
.stats{max-width:900px;margin:60px auto;display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:#e2e8f0;border-radius:16px;overflow:hidden}
.stat{background:#fff;padding:28px;text-align:center}
.stat-val{font-size:32px;font-weight:900;color:#6366f1}
.stat-label{font-size:13px;color:#64748b;margin-top:4px}
/* Services */
.section{padding:80px 24px;max-width:1160px;margin:0 auto}
.section-head{text-align:center;margin-bottom:56px}
.section-badge{display:inline-block;background:#ede9fe;color:#6366f1;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;padding:5px 14px;border-radius:99px;margin-bottom:14px}
.section-title{font-size:36px;font-weight:800;letter-spacing:-.02em;margin-bottom:12px}
.section-sub{font-size:16px;color:#64748b;max-width:520px;margin:0 auto}
.services-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.service-card{border:1.5px solid #f1f5f9;border-radius:16px;padding:28px;transition:all .25s;background:#fff}
.service-card:hover{border-color:#c7d2fe;box-shadow:0 8px 32px rgba(99,102,241,.1);transform:translateY(-4px)}
.service-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:16px}
.service-title{font-size:16px;font-weight:700;margin-bottom:8px}
.service-desc{font-size:14px;color:#64748b;line-height:1.7}
/* Steps */
.steps-bg{background:linear-gradient(135deg,#f8f7ff,#faf5ff);padding:80px 24px}
.steps-inner{max-width:1000px;margin:0 auto}
.steps-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-top:48px}
.step{text-align:center}
.step-num{width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#7c3aed);color:#fff;font-size:18px;font-weight:800;display:flex;align-items:center;justify-content:center;margin:0 auto 14px}
.step-title{font-size:15px;font-weight:700;margin-bottom:6px}
.step-desc{font-size:13px;color:#64748b;line-height:1.6}
/* CTA */
.cta-section{background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:80px 24px;text-align:center;color:#fff}
.cta-title{font-size:36px;font-weight:800;margin-bottom:14px}
.cta-sub{font-size:16px;opacity:.8;margin-bottom:32px}
.btn-cta{display:inline-flex;align-items:center;gap:8px;background:#fff;color:#6366f1;font-weight:700;font-size:15px;padding:14px 30px;border-radius:10px;text-decoration:none;transition:transform .2s}
.btn-cta:hover{transform:translateY(-2px)}
/* Footer */
footer{background:#0f172a;color:#94a3b8;padding:32px 24px;text-align:center;font-size:13px}
@media(max-width:768px){.services-grid,.steps-grid{grid-template-columns:1fr}.stats{grid-template-columns:repeat(2,1fr)}.nav-links{display:none}}
</style>
</head>
<body>

<nav>
  <div class="nav-inner">
    <div class="nav-brand">
      <div class="nav-icon"><i class="ti ti-bolt"></i></div>
      <span class="nav-name"><?= APP_NAME ?></span>
    </div>
    <div class="nav-links">
      <a href="#services">Services</a>
      <a href="#how">How it works</a>
      <a href="<?= APP_URL ?>/login.php" class="nav-cta"><i class="ti ti-login"></i> Client login</a>
    </div>
  </div>
</nav>

<!-- Hero -->
<div class="hero">
  <div class="hero-badge"><i class="ti ti-sparkles"></i> Digital Agency Platform</div>
  <h1>We build digital<br>experiences that convert</h1>
  <p class="hero-sub">Web design, SEO, and digital marketing — all managed through your dedicated client portal.</p>
  <div class="hero-btns">
    <a href="<?= APP_URL ?>/login.php" class="btn-hero-primary"><i class="ti ti-login"></i> Access client portal</a>
    <a href="#services" class="btn-hero-secondary">Our services <i class="ti ti-arrow-down"></i></a>
  </div>
</div>

<!-- Stats -->
<div style="max-width:1160px;margin:0 auto;padding:0 24px">
<div class="stats">
  <div class="stat"><p class="stat-val">50+</p><p class="stat-label">Happy clients</p></div>
  <div class="stat"><p class="stat-val">200+</p><p class="stat-label">Projects delivered</p></div>
  <div class="stat"><p class="stat-val">98%</p><p class="stat-label">Client satisfaction</p></div>
  <div class="stat"><p class="stat-val">5★</p><p class="stat-label">Average rating</p></div>
</div>
</div>

<!-- Services -->
<div class="section" id="services">
  <div class="section-head">
    <span class="section-badge">What we do</span>
    <h2 class="section-title">Services that grow your business</h2>
    <p class="section-sub">End-to-end digital solutions tailored for businesses that want to scale.</p>
  </div>
  <div class="services-grid">
    <?php
    $default=[
      ['ti-device-laptop','#eef2ff','#6366f1','Web Design','Stunning, fast, responsive websites built to convert visitors into customers.'],
      ['ti-search','#f0fdf4','#16a34a','SEO Optimization','Data-driven strategies that put you ahead of the competition in search results.'],
      ['ti-speakerphone','#fff7ed','#ea580c','Digital Marketing','Full-funnel campaigns from strategy through to execution and reporting.'],
      ['ti-palette','#faf5ff','#9333ea','Brand Identity','Logos, color systems, and brand guides that make your business memorable.'],
      ['ti-shopping-cart','#f0f9ff','#0284c7','E-Commerce','Custom online stores with seamless checkout and inventory management.'],
      ['ti-chart-bar','#fefce8','#ca8a04','Analytics & Reporting','Deep insights into traffic, conversions, and customer behaviour.'],
    ];
    $display=!empty($services)?array_map(fn($s)=>['ti-file-text','#eef2ff','#6366f1',$s['title'],strip_tags($s['body']??'')],$services):$default;
    foreach($display as [$icon,$bg,$col,$title,$desc]):
    ?>
    <div class="service-card">
      <div class="service-icon" style="background:<?=$bg?>;color:<?=$col?>"><i class="ti <?=$icon?>"></i></div>
      <p class="service-title"><?=e($title)?></p>
      <p class="service-desc"><?=e(truncate($desc,100))?></p>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- How it works -->
<div class="steps-bg" id="how">
  <div class="steps-inner">
    <div class="section-head">
      <span class="section-badge">Process</span>
      <h2 class="section-title">How we work</h2>
      <p class="section-sub">Simple, transparent, and results-driven collaboration.</p>
    </div>
    <div class="steps-grid">
      <?php foreach([
        ['1','Discovery','We learn about your business, goals, and target audience in depth.'],
        ['2','Strategy','A tailored digital roadmap with clear milestones and deliverables.'],
        ['3','Execution','Our expert team builds, launches, and optimises every detail.'],
        ['4','Growth','Ongoing support, monthly reporting, and continuous improvement.'],
      ] as [$n,$t,$d]): ?>
      <div class="step">
        <div class="step-num"><?=$n?></div>
        <p class="step-title"><?=$t?></p>
        <p class="step-desc"><?=$d?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- CTA -->
<div class="cta-section">
  <h2 class="cta-title">Ready to grow your business?</h2>
  <p class="cta-sub">Join our clients and experience results-driven digital marketing.</p>
  <a href="<?= APP_URL ?>/login.php" class="btn-cta"><i class="ti ti-login"></i> Access your portal</a>
</div>

<footer>
  <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
</footer>
</body>
</html>
