<?php
// ============================================================
//  public/admin/chat.php  —  Admin ↔ Client Messaging
// ============================================================
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();

$pageTitle  = 'Messages';
$activePage = 'chat';
$myId       = currentUser()['id'];

// ── Create chat_messages table if not exists ──────────────────
dbx("CREATE TABLE IF NOT EXISTS chat_messages (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id   INT UNSIGNED NOT NULL,
  receiver_id INT UNSIGNED NOT NULL,
  message     TEXT NOT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// ── Send message ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && !empty($_POST['message'])) {
    verifyCsrf();
    $toId = (int)($_POST['to_id']??0);
    $msg  = trim($_POST['message']??'');
    if ($toId && $msg) {
        dbx("INSERT INTO chat_messages (sender_id,receiver_id,message) VALUES (?,?,?)", [$myId,$toId,$msg]);
        // mark admin messages as sent
    }
    redirect(APP_URL.'/admin/chat.php?to='.$toId);
}

// ── Mark messages read ────────────────────────────────────────
$toId = (int)($_GET['to'] ?? 0);
if ($toId) {
    dbx("UPDATE chat_messages SET is_read=1 WHERE sender_id=? AND receiver_id=?", [$toId,$myId]);
}

// ── Load all clients with last message ───────────────────────
$threads = dbq("SELECT u.id, u.name, c.company_name,
    (SELECT message FROM chat_messages WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id) ORDER BY created_at DESC LIMIT 1) AS last_msg,
    (SELECT created_at FROM chat_messages WHERE (sender_id=u.id AND receiver_id=?) OR (sender_id=? AND receiver_id=u.id) ORDER BY created_at DESC LIMIT 1) AS last_time,
    (SELECT COUNT(*) FROM chat_messages WHERE sender_id=u.id AND receiver_id=? AND is_read=0) AS unread
    FROM users u JOIN clients c ON c.user_id=u.id WHERE u.role='client' AND u.is_active=1
    ORDER BY last_time DESC", [$myId,$myId,$myId,$myId,$myId]);

// ── Active thread messages ────────────────────────────────────
$messages   = [];
$activeUser = null;
if ($toId) {
    $messages   = dbq("SELECT m.*, u.name AS sender_name FROM chat_messages m JOIN users u ON u.id=m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.created_at ASC", [$myId,$toId,$toId,$myId]);
    $activeUser = db1("SELECT u.id,u.name,c.company_name FROM users u JOIN clients c ON c.user_id=u.id WHERE u.id=?",[$toId]);
}

require APP_PATH.'/views/layouts/admin_layout.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>Messages</h1>
    <p>Direct messaging with your clients.</p>
  </div>
</div>

<div class="chat-wrap">

  <!-- Threads sidebar -->
  <div class="chat-sidebar">
    <div class="chat-sidebar-header">
      <span>Conversations</span>
      <span style="font-size:12px;color:var(--text3)"><?= count($threads) ?> clients</span>
    </div>
    <div style="overflow-y:auto;flex:1;">
      <?php if(empty($threads)): ?>
      <div class="empty-state" style="padding:40px 16px">
        <i class="ti ti-message-off"></i>
        <h3>No conversations</h3>
        <p>Clients appear here once added.</p>
      </div>
      <?php endif; ?>
      <?php foreach($threads as $t): ?>
      <a href="?to=<?= $t['id'] ?>" class="chat-thread <?= $toId===$t['id']?'active':'' ?>">
        <div class="av" style="background:var(--brand);color:#fff"><?= strtoupper(substr($t['name'],0,1)) ?></div>
        <div class="chat-thread-info">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <span class="chat-thread-name"><?= e($t['name']) ?></span>
            <?php if($t['unread']>0): ?><span class="nav-badge" style="font-size:9px"><?= $t['unread'] ?></span><?php endif; ?>
          </div>
          <span class="chat-thread-preview"><?= $t['last_msg'] ? e(truncate($t['last_msg'],34)) : '<em>No messages yet</em>' ?></span>
          <?php if($t['last_time']): ?><span style="font-size:10px;color:var(--text3)"><?= timeAgo($t['last_time']) ?></span><?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Message area -->
  <div class="chat-main">
    <?php if($toId && $activeUser): ?>
    <div class="chat-header">
      <div class="av" style="background:var(--brand);color:#fff"><?= strtoupper(substr($activeUser['name'],0,1)) ?></div>
      <div>
        <p style="font-size:14px;font-weight:600"><?= e($activeUser['name']) ?></p>
        <p style="font-size:11px;color:var(--text3)"><?= e($activeUser['company_name']) ?></p>
      </div>
    </div>

    <div class="chat-messages" id="chatMessages">
      <?php if(empty($messages)): ?>
      <div class="empty-state">
        <i class="ti ti-message"></i>
        <h3>Start the conversation</h3>
        <p>Send your first message to <?= e($activeUser['name']) ?>.</p>
      </div>
      <?php endif; ?>
      <?php foreach($messages as $msg): $isMe=$msg['sender_id']==$myId; ?>
      <div class="msg <?= $isMe?'msg-out':'msg-in' ?>">
        <div class="msg-text"><?= e($msg['message']) ?></div>
        <div class="msg-time"><?= fmtDate($msg['created_at'],'d M H:i') ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <form class="chat-input-bar" method="POST" id="chatForm">
      <?= csrfField() ?>
      <input type="hidden" name="to_id" value="<?= $toId ?>"/>
      <input type="text" name="message" id="chatInput" placeholder="Type a message…" autocomplete="off" required/>
      <button type="submit" class="btn btn-primary btn-icon"><i class="ti ti-send"></i></button>
    </form>

    <?php else: ?>
    <div class="empty-state" style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center">
      <i class="ti ti-message-circle" style="font-size:60px;color:var(--border2)"></i>
      <h3 style="margin-top:16px">Select a conversation</h3>
      <p>Choose a client from the left to start messaging.</p>
    </div>
    <?php endif; ?>
  </div>

</div>

<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
