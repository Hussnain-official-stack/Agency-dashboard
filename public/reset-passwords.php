<?php
// ============================================================
//  public/reset-passwords.php
//  ONE-TIME USE: Run this once in browser to fix login issue.
//  DELETE THIS FILE after running it successfully.
// ============================================================
require_once __DIR__ . '/../app/config/config.php';

$newPassword = 'Admin@1234';
$hash = password_hash($newPassword, PASSWORD_BCRYPT);

$db = Database::connect();
$stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE email IN (?,?,?)");
$stmt->execute([$hash, 'admin@agency.com', 'sarah@techcorp.com', 'mike@brandstudio.com']);

$count = $stmt->rowCount();

echo "<h2 style='font-family:sans-serif'>✅ Password reset complete</h2>";
echo "<p style='font-family:sans-serif'>Updated <strong>{$count}</strong> user(s).</p>";
echo "<p style='font-family:sans-serif'>New hash: <code>{$hash}</code></p>";
echo "<p style='font-family:sans-serif;color:red'><strong>⚠️ Now delete this file (reset-passwords.php) for security, then login with:</strong></p>";
echo "<ul style='font-family:sans-serif'>
        <li>admin@agency.com / Admin@1234</li>
        <li>sarah@techcorp.com / Admin@1234</li>
        <li>mike@brandstudio.com / Admin@1234</li>
      </ul>";
echo "<p><a href='" . APP_URL . "/login.php' style='font-family:sans-serif'>→ Go to login page</a></p>";