-- ============================================================
--  Agency SaaS — Seed / Demo Data
--  Run AFTER schema.sql
--  All passwords = Admin@1234
-- ============================================================
USE agency_saas;

-- Users
INSERT INTO users (name,email,password_hash,role) VALUES
('Agency Owner',  'admin@agency.com',      '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Sarah Johnson', 'sarah@techcorp.com',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','client'),
('Mike Williams', 'mike@brandstudio.com',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','client'),
('Emma Davis',    'emma@startuphq.com',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','client')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Clients
INSERT INTO clients (user_id,company_name,phone,address,website,notes)
SELECT id,'TechCorp Solutions','+1 415 555 0101','200 Market St, San Francisco, CA','https://techcorp.com','Long-term client. Prefers Slack.' FROM users WHERE email='sarah@techcorp.com'
ON DUPLICATE KEY UPDATE company_name=VALUES(company_name);

INSERT INTO clients (user_id,company_name,phone,address,website,notes)
SELECT id,'Brand Studio NYC','+1 212 555 0192','350 5th Ave, New York, NY','https://brandstudio.com','Needs weekly updates.' FROM users WHERE email='mike@brandstudio.com'
ON DUPLICATE KEY UPDATE company_name=VALUES(company_name);

INSERT INTO clients (user_id,company_name,phone,address,website,notes)
SELECT id,'StartupHQ Berlin','+49 30 555 0170','Unter den Linden 10, Berlin','https://startuphq.de','EU timezone client.' FROM users WHERE email='emma@startuphq.com'
ON DUPLICATE KEY UPDATE company_name=VALUES(company_name);

-- Projects
INSERT INTO projects (client_id,title,description,status,budget,start_date,due_date)
SELECT c.id,'Website Redesign','Full redesign of corporate website with new brand identity','in_progress',8500.00,'2026-04-01','2026-07-30'
FROM clients c WHERE c.company_name='TechCorp Solutions' LIMIT 1;

INSERT INTO projects (client_id,title,description,status,budget,start_date,due_date)
SELECT c.id,'SEO Campaign Q2','On-page and off-page SEO for 3 months','completed',3200.00,'2026-01-15','2026-04-15'
FROM clients c WHERE c.company_name='TechCorp Solutions' LIMIT 1;

INSERT INTO projects (client_id,title,description,status,budget,start_date,due_date)
SELECT c.id,'Brand Identity Package','Logo, colors, typography, brand guide','review',5000.00,'2026-03-10','2026-06-30'
FROM clients c WHERE c.company_name='Brand Studio NYC' LIMIT 1;

INSERT INTO projects (client_id,title,description,status,budget,start_date,due_date)
SELECT c.id,'Marketing Landing Page','High-converting product launch landing page','planning',2800.00,'2026-06-01','2026-07-15'
FROM clients c WHERE c.company_name='StartupHQ Berlin' LIMIT 1;

-- Tasks
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'Wireframing','done','2026-04-15' FROM projects p WHERE p.title='Website Redesign' LIMIT 1;
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'UI Design in Figma','done','2026-05-01' FROM projects p WHERE p.title='Website Redesign' LIMIT 1;
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'Frontend Development','in_progress','2026-06-15' FROM projects p WHERE p.title='Website Redesign' LIMIT 1;
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'CMS Integration','todo','2026-07-10' FROM projects p WHERE p.title='Website Redesign' LIMIT 1;
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'Logo Concepts (3)','done','2026-04-01' FROM projects p WHERE p.title='Brand Identity Package' LIMIT 1;
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'Client Feedback Round','in_progress','2026-05-15' FROM projects p WHERE p.title='Brand Identity Package' LIMIT 1;
INSERT INTO tasks (project_id,title,status,due_date) SELECT p.id,'Copywriting','todo','2026-06-10' FROM projects p WHERE p.title='Marketing Landing Page' LIMIT 1;

-- Invoices
INSERT INTO invoices (client_id,project_id,invoice_number,amount,tax_rate,status,issued_at,due_at)
SELECT c.id,p.id,'INV-2026-001',4250.00,10.00,'paid','2026-04-01','2026-04-15'
FROM clients c JOIN projects p ON p.client_id=c.id WHERE c.company_name='TechCorp Solutions' AND p.title='Website Redesign' LIMIT 1
ON DUPLICATE KEY UPDATE amount=VALUES(amount);

INSERT INTO invoices (client_id,project_id,invoice_number,amount,tax_rate,status,issued_at,due_at)
SELECT c.id,p.id,'INV-2026-002',3200.00,10.00,'paid','2026-04-16','2026-04-30'
FROM clients c JOIN projects p ON p.client_id=c.id WHERE c.company_name='TechCorp Solutions' AND p.title='SEO Campaign Q2' LIMIT 1
ON DUPLICATE KEY UPDATE amount=VALUES(amount);

INSERT INTO invoices (client_id,project_id,invoice_number,amount,tax_rate,status,issued_at,due_at)
SELECT c.id,p.id,'INV-2026-003',2500.00,10.00,'sent','2026-05-01','2026-05-31'
FROM clients c JOIN projects p ON p.client_id=c.id WHERE c.company_name='Brand Studio NYC' LIMIT 1
ON DUPLICATE KEY UPDATE amount=VALUES(amount);

INSERT INTO invoices (client_id,project_id,invoice_number,amount,tax_rate,status,issued_at,due_at)
SELECT c.id,p.id,'INV-2026-004',4250.00,10.00,'overdue','2026-05-01','2026-05-15'
FROM clients c JOIN projects p ON p.client_id=c.id WHERE c.company_name='TechCorp Solutions' AND p.title='Website Redesign' LIMIT 1
ON DUPLICATE KEY UPDATE amount=VALUES(amount);

INSERT INTO invoices (client_id,project_id,invoice_number,amount,tax_rate,status,issued_at,due_at)
SELECT c.id,p.id,'INV-2026-005',1400.00,10.00,'draft','2026-06-01','2026-06-20'
FROM clients c JOIN projects p ON p.client_id=c.id WHERE c.company_name='StartupHQ Berlin' LIMIT 1
ON DUPLICATE KEY UPDATE amount=VALUES(amount);

-- Invoice items
INSERT INTO invoice_items (invoice_id,description,quantity,unit_price)
SELECT id,'UI/UX Design — Phase 1',1.00,2500.00 FROM invoices WHERE invoice_number='INV-2026-001';
INSERT INTO invoice_items (invoice_id,description,quantity,unit_price)
SELECT id,'Project Management',10.00,175.00 FROM invoices WHERE invoice_number='INV-2026-001';
INSERT INTO invoice_items (invoice_id,description,quantity,unit_price)
SELECT id,'SEO Audit & Strategy',1.00,1200.00 FROM invoices WHERE invoice_number='INV-2026-002';
INSERT INTO invoice_items (invoice_id,description,quantity,unit_price)
SELECT id,'Content Optimization',8.00,250.00 FROM invoices WHERE invoice_number='INV-2026-002';
INSERT INTO invoice_items (invoice_id,description,quantity,unit_price)
SELECT id,'Logo Design',1.00,1800.00 FROM invoices WHERE invoice_number='INV-2026-003';
INSERT INTO invoice_items (invoice_id,description,quantity,unit_price)
SELECT id,'Brand Guide Document',1.00,700.00 FROM invoices WHERE invoice_number='INV-2026-003';

-- Payments
INSERT INTO payments (invoice_id,amount_paid,paid_at,method,reference)
SELECT id,4675.00,'2026-04-14 10:30:00','bank_transfer','TXN-APR-001' FROM invoices WHERE invoice_number='INV-2026-001';
INSERT INTO payments (invoice_id,amount_paid,paid_at,method,reference)
SELECT id,3520.00,'2026-04-29 14:15:00','bank_transfer','TXN-APR-002' FROM invoices WHERE invoice_number='INV-2026-002';

-- Requests
INSERT INTO requests (client_id,project_id,subject,message,status)
SELECT c.id,p.id,'Homepage banner copy update','Please update the hero text to reflect our new tagline: Future Forward.','open'
FROM clients c JOIN projects p ON p.client_id=c.id WHERE c.company_name='TechCorp Solutions' AND p.title='Website Redesign' LIMIT 1;

INSERT INTO requests (client_id,subject,message,status)
SELECT c.id,'Additional color palette option','Can we see a dark mode version of the brand colors?','in_review'
FROM clients c WHERE c.company_name='Brand Studio NYC' LIMIT 1;

-- Notifications (admin)
INSERT INTO notifications (user_id,title,message,type,icon,color)
SELECT id,'Invoice overdue','INV-2026-004 for TechCorp is overdue. Follow up needed.','error','ti-alert-circle','#ef4444' FROM users WHERE role='admin' LIMIT 1;
INSERT INTO notifications (user_id,title,message,type,icon,color)
SELECT id,'New request received','Sarah Johnson submitted a new project request.','info','ti-message','#6366f1' FROM users WHERE role='admin' LIMIT 1;
INSERT INTO notifications (user_id,title,message,type,icon,color)
SELECT id,'Payment received','Payment of $4,675 received for INV-2026-001.','success','ti-circle-check','#10b981' FROM users WHERE role='admin' LIMIT 1;

-- Content pages
INSERT IGNORE INTO content_pages (slug,title,body,type,is_published,published_at) VALUES
('home','Home','<h1>We build digital experiences</h1>','page',1,NOW()),
('about','About Us','<p>We are a full-service digital agency.</p>','page',1,NOW()),
('web-design','Web Design','<p>Stunning, fast, responsive websites.</p>','service',1,NOW()),
('seo','SEO Optimization','<p>Results-driven search engine optimization.</p>','service',1,NOW()),
('digital-marketing','Digital Marketing','<p>Full-funnel marketing that converts.</p>','service',1,NOW()),
('our-first-post','Our First Blog Post','<p>Welcome to our agency blog!</p>','blog',1,NOW());
