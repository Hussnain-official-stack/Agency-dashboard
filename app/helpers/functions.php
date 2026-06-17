<?php
// app/helpers/functions.php
function e(mixed $v): string { return htmlspecialchars((string)($v??''), ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function money(float $n): string { return CURRENCY_SYM.number_format($n, 2); }
function fmtDate(?string $d, string $f='d M Y'): string { return $d ? (new DateTime($d))->format($f) : '—'; }
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrfField(): string { return '<input type="hidden" name="csrf_token" value="'.csrfToken().'">'; }
function verifyCsrf(): void  {
    if (!hash_equals(csrfToken(), $_POST['csrf_token'] ?? '')) { http_response_code(403); die('CSRF mismatch'); }
}
function statusBadge(string $s): string {
    $map = [
        'active'      =>['#dcfce7','#166534'],'completed'=>['#dcfce7','#166534'],
        'in_progress' =>['#fef3c7','#92400e'],'in_review'=>['#ede9fe','#5b21b6'],
        'planning'    =>['#dbeafe','#1e40af'],'on_hold'  =>['#f1f5f9','#475569'],
        'cancelled'   =>['#fee2e2','#991b1b'],
        'paid'        =>['#dcfce7','#166534'],'sent'    =>['#dbeafe','#1e40af'],
        'draft'       =>['#f1f5f9','#475569'],'overdue' =>['#fee2e2','#991b1b'],
        'open'        =>['#dbeafe','#1e40af'],'resolved'=>['#dcfce7','#166534'],
        'closed'      =>['#f1f5f9','#475569'],
        'todo'        =>['#f1f5f9','#475569'],'done'    =>['#dcfce7','#166534'],
    ];
    [$bg,$col] = $map[$s] ?? ['#f1f5f9','#475569'];
    $label = ucwords(str_replace('_',' ',$s));
    return "<span style=\"display:inline-flex;align-items:center;padding:2px 10px;border-radius:99px;font-size:11px;font-weight:600;background:{$bg};color:{$col}\">{$label}</span>";
}
function generateInvoiceNumber(): string {
    return (getSetting('invoice_prefix','INV-')).date('Y').'-'.str_pad(random_int(1,9999),4,'0',STR_PAD_LEFT);
}
function uploadFile(array $file, string $sub='general'): string|false {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext,['jpg','jpeg','png','gif','pdf','zip','doc','docx'],true)) return false;
    if ($file['size'] > 20*1024*1024) return false;
    $dir = UPLOAD_PATH.'/'.$sub;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $stored = uniqid('f_',true).'.'.$ext;
    if (!move_uploaded_file($file['tmp_name'], $dir.'/'.$stored)) return false;
    return 'assets/uploads/'.$sub.'/'.$stored;
}
