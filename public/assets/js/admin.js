// ============================================================
//  admin.js  —  Agency SaaS  |  Full JS
// ============================================================
'use strict';

// ── Theme ────────────────────────────────────────────────────
const html      = document.documentElement;
const themeBtn  = document.getElementById('themeToggle');
const themeIcon = document.getElementById('themeIcon');

function applyTheme(t) {
  html.setAttribute('data-theme', t);
  if (themeIcon) themeIcon.className = t === 'dark' ? 'ti ti-sun' : 'ti ti-moon';
  localStorage.setItem('theme', t);
}
applyTheme(localStorage.getItem('theme') || 'light');
themeBtn?.addEventListener('click', () => applyTheme(html.dataset.theme === 'dark' ? 'light' : 'dark'));

// ── Sidebar ──────────────────────────────────────────────────
const sidebar        = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const menuBtn        = document.getElementById('menuBtn');
const sidebarClose   = document.getElementById('sidebarClose');
function openSidebar()  { sidebar?.classList.add('open'); sidebarOverlay?.classList.add('open'); }
function closeSidebar() { sidebar?.classList.remove('open'); sidebarOverlay?.classList.remove('open'); }
menuBtn?.addEventListener('click', openSidebar);
sidebarClose?.addEventListener('click', closeSidebar);
sidebarOverlay?.addEventListener('click', closeSidebar);

// ── Notification dropdown ────────────────────────────────────
const notifBtn      = document.getElementById('notifBtn');
const notifDropdown = document.getElementById('notifDropdown');
notifBtn?.addEventListener('click', e => { e.stopPropagation(); notifDropdown?.classList.toggle('open'); });
document.addEventListener('click', () => notifDropdown?.classList.remove('open'));

// ── Flash auto-dismiss ────────────────────────────────────────
document.querySelectorAll('.flash').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .4s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 400);
  }, 5000);
});

// ── Modal helpers ─────────────────────────────────────────────
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }
document.querySelectorAll('.modal-backdrop').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});
document.querySelectorAll('.modal-close').forEach(b => {
  b.addEventListener('click', () => b.closest('.modal-backdrop')?.classList.remove('open'));
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.open').forEach(m => m.classList.remove('open'));
});

// ── Tabs ──────────────────────────────────────────────────────
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const group = btn.closest('[data-tabs]') || btn.closest('.tabs')?.parentElement;
    btn.closest('.tabs')?.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const target = btn.dataset.tab;
    (group || document).querySelectorAll('.tab-panel').forEach(p => {
      p.style.display = p.id === target ? '' : 'none';
    });
  });
});

// ── Global search ─────────────────────────────────────────────
document.getElementById('globalSearch')?.addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('tr[data-search]').forEach(row => {
    row.style.display = row.dataset.search.toLowerCase().includes(q) ? '' : 'none';
  });
});

// ── Invoice line items ────────────────────────────────────────
function addLineItem() {
  const tbody = document.getElementById('lineItems');
  if (!tbody) return;
  const i = tbody.children.length;
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><input type="text"   name="items[${i}][description]" class="form-control" placeholder="Service description" required></td>
    <td><input type="number" name="items[${i}][quantity]"    class="form-control" value="1"  min="0.01" step="0.5" style="width:75px"  onchange="calcLine(this)"></td>
    <td><input type="number" name="items[${i}][unit_price]"  class="form-control" value="0"  min="0"    step="1"   style="width:110px" onchange="calcLine(this)"></td>
    <td><input type="number" name="items[${i}][total]"       class="form-control" value="0"  readonly   style="width:110px;background:var(--surface2)"></td>
    <td><button type="button" onclick="this.closest('tr').remove();recalcAll()" class="btn btn-danger btn-icon btn-sm"><i class="ti ti-trash"></i></button></td>`;
  tbody.appendChild(tr);
}
function calcLine(inp) {
  const tr    = inp.closest('tr');
  const qty   = parseFloat(tr.querySelector('[name*="quantity"]').value)  || 0;
  const price = parseFloat(tr.querySelector('[name*="unit_price"]').value) || 0;
  tr.querySelector('[name*="[total]"]').value = (qty * price).toFixed(2);
  recalcAll();
}
function recalcAll() {
  let sub = 0;
  document.querySelectorAll('[name*="[total]"]').forEach(i => sub += parseFloat(i.value) || 0);
  const tax  = parseFloat(document.getElementById('taxPct')?.value  || 0);
  const disc = parseFloat(document.getElementById('discount')?.value || 0);
  const tot  = sub + (sub * tax / 100) - disc;
  const fmt  = n => (parseFloat(n)||0).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
  const set  = (id,v) => { const el = document.getElementById(id); if (el) el.textContent = '$' + fmt(v); };
  set('dSubtotal', sub); set('dTax', sub * tax / 100); set('dDiscount', disc); set('dTotal', tot);
}
document.getElementById('taxPct')?.addEventListener('input', recalcAll);
document.getElementById('discount')?.addEventListener('input', recalcAll);
if (document.getElementById('lineItems')?.children.length === 0) addLineItem();

// ── Slug auto-gen ─────────────────────────────────────────────
document.getElementById('titleInput')?.addEventListener('input', function() {
  const slugEl = document.getElementById('slugInput');
  if (slugEl && !slugEl.dataset.manual) {
    slugEl.value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g,'').replace(/\s+/g,'-').replace(/-+/g,'-');
  }
});
document.getElementById('slugInput')?.addEventListener('input', function() {
  this.dataset.manual = '1';
});

// ── Chart defaults ────────────────────────────────────────────
function chartDefaults() {
  const dark = html.dataset.theme === 'dark';
  return {
    grid   : dark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)',
    text   : dark ? '#94a3b8' : '#64748b',
    surface: dark ? '#1e293b' : '#ffffff',
  };
}

// ── Revenue line chart ────────────────────────────────────────
function initRevenueChart(labels, data) {
  const ctx = document.getElementById('revenueChart');
  if (!ctx) return;
  const d = chartDefaults();
  new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Revenue', data,
        borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.08)',
        borderWidth: 2.5, pointBackgroundColor: '#6366f1',
        pointRadius: 4, pointHoverRadius: 6, fill: true, tension: 0.4,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid:{color:d.grid}, ticks:{color:d.text, font:{size:11}} },
        y: { grid:{color:d.grid}, ticks:{color:d.text, font:{size:11}, callback: v => '$' + Number(v).toLocaleString()} }
      }
    }
  });
}

// ── Project status doughnut ───────────────────────────────────
function initStatusChart(data) {
  const ctx = document.getElementById('statusChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Active','In Review','Completed','On Hold','Cancelled'],
      datasets: [{ data, backgroundColor: ['#6366f1','#f59e0b','#10b981','#94a3b8','#ef4444'], borderWidth: 0, hoverOffset: 6 }]
    },
    options: { responsive:true, maintainAspectRatio:false, cutout:'70%',
      plugins:{legend:{position:'bottom',labels:{font:{size:11},padding:14,boxWidth:12}}}
    }
  });
}

// ── Traffic bar chart ─────────────────────────────────────────
function initTrafficChart(labels, data) {
  const ctx = document.getElementById('trafficChart');
  if (!ctx) return;
  const d = chartDefaults();
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{ label:'Page Views', data, backgroundColor:'rgba(99,102,241,0.75)', borderRadius:6, borderSkipped:false }]
    },
    options: {
      responsive:true, maintainAspectRatio:false,
      plugins:{legend:{display:false}},
      scales:{x:{grid:{display:false},ticks:{color:d.text}}, y:{grid:{color:d.grid},ticks:{color:d.text}}}
    }
  });
}

// ── Revenue vs Expenses ───────────────────────────────────────
function initRevExpChart(labels, rev, exp) {
  const ctx = document.getElementById('revExpChart');
  if (!ctx) return;
  const d = chartDefaults();
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        { label:'Revenue', data:rev, backgroundColor:'rgba(99,102,241,0.8)', borderRadius:5, borderSkipped:false },
        { label:'Expenses',data:exp, backgroundColor:'rgba(239,68,68,0.6)',  borderRadius:5, borderSkipped:false },
      ]
    },
    options: {
      responsive:true, maintainAspectRatio:false,
      plugins:{legend:{position:'top',labels:{font:{size:11}}}},
      scales:{x:{grid:{display:false},ticks:{color:d.text}}, y:{grid:{color:d.grid},ticks:{color:d.text,callback:v=>'$'+Number(v).toLocaleString()}}}
    }
  });
}

// ── Donut generic ─────────────────────────────────────────────
function initDonutChart(id, labels, data, colors) {
  const ctx = document.getElementById(id);
  if (!ctx) return;
  new Chart(ctx, {
    type: 'doughnut',
    data: { labels, datasets:[{data, backgroundColor:colors, borderWidth:0, hoverOffset:4}] },
    options: { responsive:true, maintainAspectRatio:false, cutout:'65%',
      plugins:{legend:{position:'right',labels:{font:{size:11},padding:12}}}
    }
  });
}

// ── Chat: auto-scroll ─────────────────────────────────────────
function scrollChatBottom() {
  const el = document.getElementById('chatMessages') || document.getElementById('aiChatMessages');
  if (el) el.scrollTop = el.scrollHeight;
}
scrollChatBottom();
document.getElementById('chatInput')?.addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.getElementById('chatForm')?.submit(); }
});

// ── AI Chatbot logic ──────────────────────────────────────────
const aiInput    = document.getElementById('aiChatInput');
const aiMessages = document.getElementById('aiChatMessages');
const aiForm     = document.getElementById('aiChatForm');

// Chips / quick prompts
document.querySelectorAll('.aichat-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    if (aiInput) {
      aiInput.value = chip.textContent.trim();
      aiInput.focus();
    }
  });
});

// Textarea auto-resize
aiInput?.addEventListener('input', function() {
  this.style.height = 'auto';
  this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// Send with Enter
aiInput?.addEventListener('keydown', e => {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendAiMessage(); }
});

document.getElementById('aiSendBtn')?.addEventListener('click', sendAiMessage);

function appendAiMessage(role, text) {
  if (!aiMessages) return;
  const isUser = role === 'user';
  const initials = isUser ? (document.body.dataset.initials || 'U') : 'AI';
  const time = new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});

  const div = document.createElement('div');
  div.className = `ai-msg ${isUser ? 'user' : 'bot'}`;
  div.innerHTML = `
    <div class="ai-msg-avatar">${isUser ? initials : '<i class="ti ti-robot"></i>'}</div>
    <div>
      <div class="ai-bubble">${isUser ? escHtml(text) : text}</div>
      <div class="ai-msg-time">${time}</div>
    </div>`;
  aiMessages.appendChild(div);
  aiMessages.scrollTop = aiMessages.scrollHeight;
  return div;
}

function showTyping() {
  if (!aiMessages) return null;
  const div = document.createElement('div');
  div.className = 'ai-msg bot'; div.id = 'aiTyping';
  div.innerHTML = `<div class="ai-msg-avatar"><i class="ti ti-robot"></i></div>
    <div class="ai-bubble"><div class="ai-typing"><span></span><span></span><span></span></div></div>`;
  aiMessages.appendChild(div);
  aiMessages.scrollTop = aiMessages.scrollHeight;
  return div;
}

function escHtml(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>'); }

let aiHistory = [];

async function sendAiMessage() {
  const input = aiInput;
  if (!input || !input.value.trim()) return;
  const text = input.value.trim();
  input.value = ''; input.style.height = 'auto';

  appendAiMessage('user', text);
  aiHistory.push({ role:'user', content: text });

  const typing = showTyping();
  document.getElementById('aiSendBtn').disabled = true;

  try {
    const sysPrompt = `You are an intelligent assistant for a digital agency SaaS dashboard called "${document.title.split('—')[1]?.trim() || 'Agency SaaS'}". 
You help the admin with:
- Summarizing project statuses, invoices, and client data
- Drafting professional emails to clients
- Writing proposals, project briefs, and service descriptions
- Answering questions about digital marketing, web design, and SEO
- Giving business advice for a digital agency
- Analyzing provided data and giving insights

Keep responses concise, professional, and actionable. Use markdown-style formatting where helpful.`;

    const res = await fetch('https://api.anthropic.com/v1/messages', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        model: 'claude-sonnet-4-6',
        max_tokens: 1000,
        system: sysPrompt,
        messages: aiHistory,
      })
    });

    typing?.remove();
    const data = await res.json();
    const reply = data.content?.[0]?.text || 'Sorry, I could not process that.';
    aiHistory.push({ role:'assistant', content: reply });

    // Format reply (basic markdown)
    const formatted = reply
      .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
      .replace(/\*(.*?)\*/g, '<em>$1</em>')
      .replace(/`([^`]+)`/g, '<code>$1</code>')
      .replace(/\n\n/g, '</p><p>')
      .replace(/\n/g, '<br>');

    appendAiMessage('bot', `<p>${formatted}</p>`);
  } catch(err) {
    typing?.remove();
    appendAiMessage('bot', '<p>⚠️ Could not connect to AI. Check your internet connection.</p>');
    console.error(err);
  } finally {
    document.getElementById('aiSendBtn').disabled = false;
    aiMessages?.scrollTo(0, aiMessages.scrollHeight);
  }
}

// ── Progress bars animate on load ────────────────────────────
window.addEventListener('load', () => {
  document.querySelectorAll('.progress-fill[data-width]').forEach(el => {
    setTimeout(() => { el.style.width = el.dataset.width + '%'; }, 100);
  });
});

// ── Confirm delete ────────────────────────────────────────────
document.addEventListener('click', e => {
  const a = e.target.closest('a[data-confirm]');
  if (a && !confirm(a.dataset.confirm || 'Are you sure?')) e.preventDefault();
});
