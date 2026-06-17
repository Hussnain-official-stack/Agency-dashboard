# Agency SaaS Dashboard v2 — Complete Setup Guide

A modern, full-featured digital agency dashboard with Admin panel + Client portal, built in plain PHP 8 + MySQL + Tailwind-free custom design system.

## What's new in this version
- Modern redesigned UI with custom CSS design system (light/dark mode toggle)
- Analytics page with 6 charts (revenue trend, rev vs expenses, invoice/project breakdowns, top services, new clients)
- AI Assistant — Claude-powered chatbot for drafting emails, proposals, summaries
- Admin ↔ Client real-time-style messaging (Chat)
- File Manager — upload/download files per client/project
- Kanban-ready CSS classes, skeleton loaders, tooltips, pagination
- Fully responsive sidebar with mobile overlay

---

## 1. Install required tools

| Tool | Link |
|---|---|
| XAMPP | https://www.apachefriends.org |
| Composer | https://getcomposer.org/download |
| VS Code | https://code.visualstudio.com |

VS Code extensions: **PHP Intelephense**, **PHP Debug**, **MySQL (cweijan)**, **Prettier**

---

## 2. Copy project files

Extract the ZIP and copy everything into:
```
C:/xampp/htdocs/agency-saas/
```

Folder should look like:
```
C:/xampp/htdocs/agency-saas/public/
C:/xampp/htdocs/agency-saas/app/
C:/xampp/htdocs/agency-saas/database/
C:/xampp/htdocs/agency-saas/.env
```

---

## 3. Start XAMPP

Open XAMPP Control Panel → Start **Apache** and **MySQL**.

---

## 4. Create database

Go to `http://localhost/phpmyadmin`:
1. Click **New** → name it `agency_saas` → **Create**
2. Select it → **Import** tab → choose `database/schema.sql` → **Go**
3. **Import** again → choose `database/seed.sql` → **Go**

(Or via terminal: `mysql -u root agency_saas < database/schema.sql` then `seed.sql`)

---

## 5. Configure .env

The `.env` file is already included and pre-configured for XAMPP defaults:
```
DB_HOST=localhost
DB_NAME=agency_saas
DB_USER=root
DB_PASS=
APP_URL=http://localhost/agency-saas/public
```
No changes needed unless your MySQL has a password.

---

## 6. Install Composer packages (optional — for PDF/email)

```bash
cd C:/xampp/htdocs/agency-saas
composer install
```
Without this, invoice PDFs still work via the built-in HTML/print fallback in `client/invoice-pdf.php`.

---

## 7. Open in browser

```
http://localhost/agency-saas-v2/public/
```

---

## Login credentials

| Role | Email | Password |
|---|---|---|
| Admin | admin@agency.com | Admin@1234 |
| Client | sarah@techcorp.com | Admin@1234 |
| Client | mike@brandstudio.com | Admin@1234 |

---

## File map

```
agency-saas/
├── public/                         ← Web root — point browser here
│   ├── index.php                   Landing page
│   ├── login.php                   Unified login (gradient split-panel design)
│   ├── logout.php
│   │
│   ├── admin/
│   │   ├── dashboard.php           KPIs, charts, recent activity, top clients
│   │   ├── analytics.php           Full analytics suite — 6 charts
│   │   ├── ai-assistant.php        Claude-powered AI chatbot
│   │   ├── chat.php                Admin ↔ Client messaging
│   │   ├── clients.php             Client CRUD
│   │   ├── projects.php            Project CRUD with progress bars
│   │   ├── invoices.php            Invoice CRUD + PDF link
│   │   ├── payments.php            Payment logging
│   │   ├── content.php             CMS — pages/blog/portfolio/services
│   │   ├── requests.php            Client request inbox
│   │   ├── files.php               File manager (upload/download)
│   │   ├── notifications.php       Notification center
│   │   └── settings.php            Company + billing settings
│   │
│   ├── client/
│   │   ├── dashboard.php           Client home — gradient banner + stats
│   │   ├── projects.php            Project + task + file view
│   │   ├── invoices.php            Invoice list + PDF download
│   │   ├── requests.php            Submit & track requests
│   │   ├── files.php               Grouped file downloads
│   │   └── invoice-pdf.php         Printable invoice (HTML/print, no library needed)
│   │
│   └── assets/
│       ├── css/admin.css           Full design system (light/dark, ~870 lines)
│       └── js/admin.js             Theme, sidebar, charts, AI chat logic
│
├── app/
│   ├── config/
│   │   ├── config.php              Bootstrap + db1()/dbq()/dbx() helpers
│   │   └── db.php                  PDO singleton
│   ├── helpers/
│   │   ├── auth.php                Login/logout/role guards
│   │   └── functions.php           money(), fmtDate(), statusBadge(), etc.
│   └── views/layouts/
│       ├── admin_layout.php / _end.php
│       └── client_layout.php / _end.php
│
├── database/
│   ├── schema.sql                  Run FIRST
│   └── seed.sql                    Run SECOND (demo data)
│
├── .env                            Pre-configured for XAMPP
├── .htaccess                       Blocks /app and /database
└── composer.json
```

---

## How the AI Assistant works

`admin/ai-assistant.php` calls the Anthropic API directly from the browser (see `admin.js` → `sendAiMessage()`). It already includes live agency context (client count, overdue invoices, etc.) in the system prompt so answers are relevant. No API key needs to be added manually — this works automatically inside Claude.ai when the page is rendered as an artifact-style app; if you deploy this standalone outside Claude's environment, you'll need to add your own Anthropic API key handling on a backend proxy (never expose a real API key in client-side JS in production).

---

## Common issues

| Problem | Fix |
|---|---|
| Blank page | `.env` → set `APP_DEBUG=true` to see the real error |
| DB connection failed | Check `DB_PASS=` is blank for default XAMPP MySQL |
| Charts not showing | Make sure you have internet (Chart.js loads from CDN) |
| File upload fails | Create `public/assets/uploads/` folder manually, ensure writable |
| AI Assistant not responding | This calls api.anthropic.com directly from browser — needs the Claude.ai artifact runtime or your own backend proxy with an API key |

---

## Adding a new client (admin)

1. Login as admin → **Clients** → **Add client**
2. Fill name, email, company → Save (default password: `Client@1234`)
3. Client logs in at `/login.php` and sees only their own data
