<?php
/**
 * ONE-TIME ADMIN RESET SCRIPT
 * Run this once via browser: http://localhost/uduvi_shop/reset_admin.php
 * DELETE THIS FILE immediately after use!
 */

require_once 'config/database.php';
require_once 'config/routes.php';

$db = getDB();

$username  = 'admin';
$password  = 'admin123';
$full_name = 'Shop Manager';
$hash      = password_hash($password, PASSWORD_BCRYPT);

// Delete existing admin and re-insert with fresh hash
$db->query("DELETE FROM users WHERE username = 'admin'");
$stmt = $db->prepare("INSERT INTO users (username, password_hash, full_name) VALUES (?, ?, ?)");
$stmt->bind_param('sss', $username, $hash, $full_name);

if ($stmt->execute()) {
    echo '
    <div style="font-family:sans-serif; max-width:500px; margin:60px auto; padding:32px;
                background:#f0fdf4; border:2px solid #22c55e; border-radius:16px; text-align:center;">
        <div style="font-size:48px; margin-bottom:16px;">✅</div>
        <h2 style="color:#16a34a; margin-bottom:8px;">Admin Reset Successful!</h2>
        <p style="color:#374151; margin-bottom:20px;">
            Username: <strong>admin</strong><br>
            Password: <strong>admin123</strong>
        </p>
          <a href="' . route('login') . '" style="display:inline-block; padding:12px 28px;
              background:#2563eb; color:white; border-radius:10px;
              text-decoration:none; font-weight:700; font-size:15px;">
              Go to Login →
          </a>
        <p style="color:#ef4444; margin-top:20px; font-size:13px;">
            ⚠️ Please DELETE this file (reset_admin.php) now for security!
        </p>
    </div>';
} else {
    echo '
    <div style="font-family:sans-serif; max-width:500px; margin:60px auto; padding:32px;
                background:#fef2f2; border:2px solid #ef4444; border-radius:16px; text-align:center;">
        <div style="font-size:48px; margin-bottom:16px;">❌</div>
        <h2 style="color:#dc2626;">Reset Failed</h2>
        <p style="color:#374151;">Error: ' . htmlspecialchars($db->error) . '</p>
    </div>';
}
?>
