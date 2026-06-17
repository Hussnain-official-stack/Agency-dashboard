<?php
// ============================================================
//  public/admin/ai-assistant.php  —  AI Assistant (Claude)
// ============================================================
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();

$pageTitle  = 'AI Assistant';
$activePage = 'ai-assistant';

// Load some context to help the AI answer data questions
$clientCount   = db1("SELECT COUNT(*) AS n FROM clients")['n']??0;
$projectCount  = db1("SELECT COUNT(*) AS n FROM projects WHERE status IN('planning','in_progress','review')")['n']??0;
$overdueCount  = db1("SELECT COUNT(*) AS n FROM invoices WHERE status='overdue'")['n']??0;
$pendingRev    = (float)(db1("SELECT COALESCE(SUM(amount),0) AS v FROM invoices WHERE status IN('sent','overdue')")['v']??0);
$totalRev      = (float)(db1("SELECT COALESCE(SUM(amount_paid),0) AS v FROM payments")['v']??0);
$openRequests  = db1("SELECT COUNT(*) AS n FROM requests WHERE status='open'")['n']??0;

require APP_PATH.'/views/layouts/admin_layout.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>AI Assistant</h1>
    <p>Powered by Claude — ask anything about your agency, clients, projects, or get help drafting content.</p>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;height:calc(100vh - 200px)">

  <!-- ── Chat area ── -->
  <div class="aichat-wrap" style="display:flex;flex-direction:column;">
    <!-- Header -->
    <div class="aichat-header">
      <div class="aichat-header-info">
        <div class="aichat-avatar"><i class="ti ti-robot"></i></div>
        <div>
          <p class="aichat-title">Agency AI Assistant</p>
          <p class="aichat-status"><span class="aichat-status-dot"></span>Online — ready to help</p>
        </div>
      </div>
      <button onclick="clearChat()" style="background:rgba(255,255,255,.15);border:none;color:#fff;padding:6px 12px;border-radius:8px;font-size:12px;cursor:pointer;font-family:inherit;">
        <i class="ti ti-trash"></i> Clear
      </button>
    </div>

    <!-- Messages -->
    <div class="aichat-messages" id="aiChatMessages" style="flex:1;overflow-y:auto;">
      <!-- Welcome message -->
      <div class="ai-msg bot">
        <div class="ai-msg-avatar"><i class="ti ti-robot"></i></div>
        <div>
          <div class="ai-bubble">
            <p>👋 Hi <?= e(currentUser()['name']??'there') ?>! I'm your Agency AI Assistant.</p>
            <p>Here's a quick snapshot of your agency right now:</p>
            <ul>
              <li><strong><?= $clientCount ?></strong> total clients</li>
              <li><strong><?= $projectCount ?></strong> active projects</li>
              <li><strong><?= $overdueCount ?></strong> overdue invoices (<?= money($pendingRev) ?> pending)</li>
              <li><strong><?= $openRequests ?></strong> open client requests</li>
              <li><strong><?= money($totalRev) ?></strong> total revenue collected</li>
            </ul>
            <p>How can I help you today?</p>
          </div>
          <div class="ai-msg-time"><?= date('H:i') ?></div>
        </div>
      </div>
    </div>

    <!-- Quick suggestions -->
    <div style="padding:10px 16px 0;background:var(--surface);border-top:1px solid var(--border)">
      <div class="aichat-suggestions">
        <button class="aichat-chip">Draft a client proposal</button>
        <button class="aichat-chip">Write a follow-up email</button>
        <button class="aichat-chip">Summarize my overdue invoices</button>
        <button class="aichat-chip">SEO tips for clients</button>
        <button class="aichat-chip">Project status report</button>
        <button class="aichat-chip">Invoice reminder template</button>
      </div>
    </div>

    <!-- Input -->
    <div class="aichat-input-area">
      <div class="aichat-input-row">
        <textarea id="aiChatInput" placeholder="Ask anything — draft emails, analyze data, write proposals…" rows="1"></textarea>
        <button class="aichat-send" id="aiSendBtn" title="Send (Enter)">
          <i class="ti ti-send"></i>
        </button>
      </div>
      <p style="font-size:11px;color:var(--text3);margin-top:6px;text-align:center;">
        Powered by Claude AI · Responses may not reflect real-time data
      </p>
    </div>
  </div>

  <!-- ── Sidebar: context + history ── -->
  <div style="display:flex;flex-direction:column;gap:16px;overflow-y:auto;">

    <!-- Agency snapshot -->
    <div class="card card-sm">
      <div class="card-header"><h3>Agency snapshot</h3></div>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <?php
        $snaps=[
          ['Clients',           $clientCount,         '#6366f1'],
          ['Active projects',   $projectCount,        '#10b981'],
          ['Overdue invoices',  $overdueCount,        '#ef4444'],
          ['Pending revenue',   money($pendingRev),   '#f59e0b'],
          ['Total revenue',     money($totalRev),     '#3b82f6'],
          ['Open requests',     $openRequests,        '#ec4899'],
        ];
        foreach($snaps as [$lbl,$val,$col]):
        ?>
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <span style="font-size:12px;color:var(--text2)"><?= $lbl ?></span>
          <span style="font-size:13px;font-weight:700;color:<?= $col ?>"><?= $val ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- What I can do -->
    <div class="card card-sm">
      <div class="card-header"><h3>What I can help with</h3></div>
      <div style="display:flex;flex-direction:column;gap:8px;font-size:12px;color:var(--text2)">
        <?php
        $helps=[
          ['ti-mail','Draft client emails'],
          ['ti-file-text','Write proposals & briefs'],
          ['ti-chart-bar','Explain analytics & data'],
          ['ti-search','SEO & marketing advice'],
          ['ti-bulb','Business strategy ideas'],
          ['ti-language','Translate or rephrase content'],
          ['ti-list','Create task checklists'],
          ['ti-message','Reply to client requests'],
        ];
        foreach($helps as [$icon,$text]):
        ?>
        <div style="display:flex;align-items:center;gap:8px;">
          <i class="ti <?= $icon ?>" style="color:var(--brand);font-size:15px;width:18px"></i>
          <?= $text ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Tips -->
    <div class="card card-sm" style="background:var(--brand-soft);border-color:rgba(99,102,241,.2)">
      <p style="font-size:12px;font-weight:700;color:var(--brand);margin-bottom:6px">💡 Pro tips</p>
      <ul style="font-size:12px;color:var(--text2);padding-left:16px;line-height:1.8">
        <li>Press <kbd style="background:var(--surface);padding:1px 5px;border-radius:4px;font-size:10px">Enter</kbd> to send</li>
        <li>Be specific for better results</li>
        <li>Include client name for tailored drafts</li>
        <li>Ask for multiple options or formats</li>
      </ul>
    </div>
  </div>
</div>

<script>
function clearChat() {
  if(!confirm('Clear chat history?')) return;
  const msgs = document.getElementById('aiChatMessages');
  msgs.innerHTML = '';
  aiHistory = [];
}
</script>

<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
