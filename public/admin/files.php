<?php
// ============================================================
//  public/admin/files.php  —  File Manager
// ============================================================
require_once dirname(__DIR__,2).'/app/config/config.php';
requireAdmin();

$pageTitle  = 'Files';
$activePage = 'files';

// ── Handle upload ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && !empty($_FILES['file']['name'])) {
    verifyCsrf();
    $clientId  = (int)($_POST['client_id']??0);
    $projectId = (int)($_POST['project_id']??0) ?: null;
    $path      = uploadFile($_FILES['file'], 'shared');
    if ($path) {
        dbx("INSERT INTO files (project_id,client_id,original_name,stored_name,file_path,file_size,mime_type,uploaded_by)
             VALUES (?,?,?,?,?,?,?,?)",
            [$projectId ?: null, $clientId ?: null,
             $_FILES['file']['name'],
             basename($path), $path,
             $_FILES['file']['size'],
             $_FILES['file']['type'],
             currentUser()['id']]);
        setFlash('success','File uploaded successfully.');
    } else {
        setFlash('error','Upload failed. Check file type/size (max 20MB).');
    }
    redirect(APP_URL.'/admin/files.php');
}

// ── Delete ────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $f = db1("SELECT * FROM files WHERE id=?",[(int)$_GET['delete']]);
    if ($f) {
        $full = PUBLIC_PATH.'/'.$f['file_path'];
        if (file_exists($full)) unlink($full);
        dbx("DELETE FROM files WHERE id=?",[(int)$_GET['delete']]);
        setFlash('success','File deleted.');
    }
    redirect(APP_URL.'/admin/files.php');
}

// ── Filters ───────────────────────────────────────────────────
$filterClient = (int)($_GET['client']??0);
$search       = trim($_GET['search']??'');
$sql   = "SELECT f.*, c.company_name, p.title AS project_title, u.name AS uploader
          FROM files f
          LEFT JOIN clients c ON c.id=f.client_id
          LEFT JOIN projects p ON p.id=f.project_id
          LEFT JOIN users u ON u.id=f.uploaded_by
          WHERE 1=1";
$params=[];
if ($filterClient) { $sql.=' AND f.client_id=?'; $params[]=$filterClient; }
if ($search)       { $sql.=' AND f.original_name LIKE ?'; $params[]="%{$search}%"; }
$sql.=' ORDER BY f.uploaded_at DESC';
$files = dbq($sql,$params);

$clients  = dbq("SELECT c.id,c.company_name FROM clients c ORDER BY c.company_name");
$projects = dbq("SELECT id,title,client_id FROM projects ORDER BY title");

// File type icon helper
function fileIcon(string $name): string {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return match(true) {
        in_array($ext,['pdf'])            => 'ti-file-type-pdf" style="color:#ef4444',
        in_array($ext,['jpg','jpeg','png','gif','webp']) => 'ti-photo" style="color:#3b82f6',
        in_array($ext,['doc','docx'])     => 'ti-file-type-doc" style="color:#2563eb',
        in_array($ext,['xls','xlsx'])     => 'ti-file-spreadsheet" style="color:#16a34a',
        in_array($ext,['zip','rar','7z']) => 'ti-file-zip" style="color:#f59e0b',
        default                           => 'ti-file" style="color:#94a3b8',
    };
}

require APP_PATH.'/views/layouts/admin_layout.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <h1>File Manager</h1>
    <p><?= count($files) ?> file<?= count($files)!==1?'s':'' ?> stored</p>
  </div>
  <div class="page-header-actions">
    <button onclick="openModal('uploadModal')" class="btn btn-primary">
      <i class="ti ti-upload"></i> Upload file
    </button>
  </div>
</div>

<!-- Filters -->
<div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
  <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <div class="topbar-search" style="min-width:200px;">
      <i class="ti ti-search"></i>
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search files…">
    </div>
    <select name="client" onchange="this.form.submit()" class="form-control" style="width:180px">
      <option value="">All clients</option>
      <?php foreach($clients as $cl): ?>
      <option value="<?= $cl['id'] ?>" <?= $filterClient===$cl['id']?'selected':'' ?>><?= e($cl['company_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if($search||$filterClient): ?>
    <a href="?" class="btn btn-secondary btn-sm">Clear</a>
    <?php endif; ?>
  </form>
</div>

<!-- File grid -->
<?php if(empty($files)): ?>
<div class="empty-state">
  <i class="ti ti-folder-open"></i>
  <h3>No files yet</h3>
  <p>Upload files to share with your clients.</p>
  <button onclick="openModal('uploadModal')" class="btn btn-primary" style="margin-top:16px">Upload first file</button>
</div>
<?php else: ?>
<div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>File</th>
          <th>Client</th>
          <th>Project</th>
          <th>Size</th>
          <th>Uploaded by</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($files as $f):
        $size = $f['file_size'] ? number_format($f['file_size']/1024,1).' KB' : '—';
      ?>
      <tr data-search="<?= e($f['original_name'].' '.($f['company_name']??'')) ?>">
        <td>
          <div style="display:flex;align-items:center;gap:10px;">
            <i class="ti <?= fileIcon($f['original_name']) ?>" style="font-size:22px;flex-shrink:0"></i>
            <div>
              <p style="font-weight:600;font-size:13px"><?= e(truncate($f['original_name'],36)) ?></p>
              <p style="font-size:11px;color:var(--text3)"><?= strtoupper(pathinfo($f['original_name'],PATHINFO_EXTENSION)) ?></p>
            </div>
          </div>
        </td>
        <td class="td-muted"><?= e($f['company_name']??'—') ?></td>
        <td class="td-muted" style="font-size:12px"><?= e($f['project_title']??'—') ?></td>
        <td class="td-muted"><?= $size ?></td>
        <td class="td-muted"><?= e($f['uploader']??'Admin') ?></td>
        <td class="td-muted" style="font-size:12px"><?= fmtDate($f['uploaded_at']) ?></td>
        <td>
          <div style="display:flex;gap:6px;justify-content:flex-end;">
            <a href="<?= APP_URL ?>/<?= e($f['file_path']) ?>" target="_blank" download
               class="btn btn-secondary btn-sm btn-icon" title="Download">
              <i class="ti ti-download"></i>
            </a>
            <a href="?delete=<?= $f['id'] ?>" data-confirm="Delete this file permanently?"
               class="btn btn-danger btn-sm btn-icon" title="Delete">
              <i class="ti ti-trash"></i>
            </a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Upload Modal -->
<div class="modal-backdrop" id="uploadModal">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <h3>Upload file</h3>
      <button class="modal-close"><i class="ti ti-x"></i></button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <div class="form-grid" style="margin-bottom:16px;">
        <div class="form-group">
          <label>Client (optional)</label>
          <select name="client_id" id="uploadClient" class="form-control" onchange="filterProjects(this.value)">
            <option value="">— Not client-specific —</option>
            <?php foreach($clients as $cl): ?>
            <option value="<?= $cl['id'] ?>"><?= e($cl['company_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Project (optional)</label>
          <select name="project_id" id="uploadProject" class="form-control">
            <option value="">— No project —</option>
            <?php foreach($projects as $pr): ?>
            <option value="<?= $pr['id'] ?>" data-client="<?= $pr['client_id'] ?>"><?= e($pr['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group full">
          <label>File * (max 20MB)</label>
          <input type="file" name="file" required
                 accept=".jpg,.jpeg,.png,.gif,.pdf,.zip,.doc,.docx,.xls,.xlsx,.mp4"
                 class="form-control">
          <small style="color:var(--text3);font-size:11px;margin-top:4px">
            Allowed: JPG, PNG, PDF, ZIP, DOC, DOCX, XLS, XLSX
          </small>
        </div>
      </div>
      <div class="form-actions">
        <button type="button" onclick="closeModal('uploadModal')" class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="ti ti-upload"></i> Upload</button>
      </div>
    </form>
  </div>
</div>

<script>
function filterProjects(clientId) {
  const sel = document.getElementById('uploadProject');
  sel.querySelectorAll('option').forEach(o => {
    if (!o.value) return;
    o.style.display = (!clientId || o.dataset.client === clientId) ? '' : 'none';
  });
  sel.value = '';
}
</script>

<?php require APP_PATH.'/views/layouts/admin_layout_end.php'; ?>
