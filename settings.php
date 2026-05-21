<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Settings';
$page_icon = 'fas fa-gear';

$message = '';
$message_type = '';

$user_id = $_SESSION['user_id'];
$user = $db->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Change full name
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $username  = trim($_POST['username'] ?? '');

        if (empty($full_name) || empty($username)) {
            $message = 'Name and username cannot be empty.';
            $message_type = 'error';
        } else {
            // Check username uniqueness
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->bind_param('si', $username, $user_id);
            $stmt->execute();
            $dup = $stmt->get_result()->fetch_assoc();

            if ($dup) {
                $message = 'Username already taken.';
                $message_type = 'error';
            } else {
                $stmt = $db->prepare("UPDATE users SET full_name = ?, username = ? WHERE id = ?");
                $stmt->bind_param('ssi', $full_name, $username, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['username'] = $username;
                    $user['full_name'] = $full_name;
                    $user['username'] = $username;
                    $message = 'Profile updated successfully!';
                    $message_type = 'success';
                }
            }
        }
    }

    // Change password
    if ($action === 'change_password') {
        $current_pw   = $_POST['current_password'] ?? '';
        $new_pw       = $_POST['new_password'] ?? '';
        $confirm_pw   = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_pw, $user['password_hash'])) {
            $message = 'Current password is incorrect.';
            $message_type = 'error';
        } elseif (strlen($new_pw) < 6) {
            $message = 'New password must be at least 6 characters.';
            $message_type = 'error';
        } elseif ($new_pw !== $confirm_pw) {
            $message = 'Passwords do not match.';
            $message_type = 'error';
        } else {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->bind_param('si', $hash, $user_id);
            if ($stmt->execute()) {
                $message = 'Password changed successfully!';
                $message_type = 'success';
            }
        }
    }

    // Clear all data (dangerous!)
    if ($action === 'clear_data') {
        $confirm_text = $_POST['confirm_text'] ?? '';
        if ($confirm_text === 'DELETE ALL DATA') {
            $db->query("DELETE FROM remains");
            $db->query("DELETE FROM sales");
            $db->query("DELETE FROM purchases");
            $db->query("DELETE FROM weeks");
            $message = 'All shop data has been cleared.';
            $message_type = 'success';
        } else {
            $message = 'Confirmation text did not match. Data not cleared.';
            $message_type = 'error';
        }
    }
}

// Stats for info panel
$total_weeks    = $db->query("SELECT COUNT(*) as c FROM weeks")->fetch_assoc()['c'];
$total_sales    = $db->query("SELECT COUNT(*) as c FROM sales")->fetch_assoc()['c'];
$total_purchases= $db->query("SELECT COUNT(*) as c FROM purchases")->fetch_assoc()['c'];
$total_settled  = $db->query("SELECT COUNT(*) as c FROM remains")->fetch_assoc()['c'];

require_once 'includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= $message_type === 'success' ? 'success' : 'error' ?>">
  <i class="fas fa-<?= $message_type === 'success' ? 'circle-check' : 'circle-xmark' ?>"></i>
  <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<div style="margin-bottom:28px;">
  <h2 style="font-size:20px; font-weight:700;">Settings</h2>
  <p style="color:var(--text-muted); font-size:14px;">Manage your account, security, and system data</p>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">

  <!-- Profile Settings -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-user-circle"></i> Profile Information</div>
    </div>
    <div class="card-body">
      <!-- Avatar display -->
      <div style="display:flex; align-items:center; gap:16px; margin-bottom:28px; padding-bottom:24px; border-bottom:1px solid var(--border-light);">
        <div style="width:72px; height:72px; background:linear-gradient(135deg,var(--accent-blue),var(--bright-blue)); border-radius:18px; display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:800; color:white;">
          <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
        </div>
        <div>
          <div style="font-size:18px; font-weight:700;"><?= htmlspecialchars($user['full_name']) ?></div>
          <div style="color:var(--text-muted); font-size:14px;">@<?= htmlspecialchars($user['username']) ?></div>
          <div style="margin-top:4px;"><span class="badge badge-blue"><i class="fas fa-shield-halved"></i> Shop Manager</span></div>
        </div>
      </div>

      <form method="POST">
        <input type="hidden" name="action" value="update_profile">
        <div class="form-group">
          <label class="form-label"><i class="fas fa-user"></i> Full Name</label>
          <input type="text" name="full_name" class="form-control"
            value="<?= htmlspecialchars($user['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-at"></i> Username</label>
          <input type="text" name="username" class="form-control"
            value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        <div style="text-align:right;">
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Password Change -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-lock"></i> Change Password</div>
    </div>
    <div class="card-body">
      <div style="padding:14px; background:#f0f7ff; border-radius:10px; border:1px solid rgba(37,99,235,0.15); margin-bottom:20px;">
        <div style="font-size:13px; color:var(--bright-blue);">
          <i class="fas fa-shield-halved"></i>
          Passwords are encrypted with BCrypt. Minimum 6 characters required.
        </div>
      </div>

      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label class="form-label"><i class="fas fa-key"></i> Current Password</label>
          <div style="position:relative;">
            <input type="password" name="current_password" id="curPw" class="form-control" required style="padding-right:44px;">
            <button type="button" onclick="togglePw('curPw','curPwIcon')" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
              <i class="fas fa-eye" id="curPwIcon"></i>
            </button>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-lock"></i> New Password</label>
          <input type="password" name="new_password" class="form-control"
            placeholder="Min. 6 characters" minlength="6" required>
        </div>
        <div class="form-group">
          <label class="form-label"><i class="fas fa-lock-open"></i> Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <div style="text-align:right;">
          <button type="submit" class="btn btn-primary"><i class="fas fa-shield-halved"></i> Update Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- System Info -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-info-circle"></i> System Information</div>
  </div>
  <div class="card-body">
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:16px; margin-bottom:20px;">
      <?php
      $infos = [
        ['Weeks Created', $total_weeks, 'fas fa-calendar-week', '#2563eb'],
        ['Sales Records', $total_sales, 'fas fa-receipt', '#16a34a'],
        ['Purchase Records', $total_purchases, 'fas fa-boxes-stacked', '#d97706'],
        ['Settled Weeks', $total_settled, 'fas fa-scale-balanced', '#6366f1'],
      ];
      foreach ($infos as $info): ?>
      <div style="padding:16px; background:#f8fafc; border-radius:12px; border:1px solid var(--border-light); text-align:center;">
        <i class="<?= $info[2] ?>" style="font-size:24px; color:<?= $info[3] ?>; margin-bottom:8px; display:block;"></i>
        <div style="font-size:24px; font-weight:800; color:var(--text-dark);"><?= $info[1] ?></div>
        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;"><?= $info[0] ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; padding:16px; background:#f8fafc; border-radius:12px; border:1px solid var(--border-light); font-size:13px;">
      <div><span style="color:var(--text-muted);">Shop Name:</span> <strong>Uduvi Shop</strong></div>
      <div><span style="color:var(--text-muted);">PHP Version:</span> <strong><?= PHP_VERSION ?></strong></div>
      <div><span style="color:var(--text-muted);">Database:</span> <strong>MySQL / MariaDB</strong></div>
      <div><span style="color:var(--text-muted);">System Date:</span> <strong><?= date('d M Y') ?></strong></div>
      <div><span style="color:var(--text-muted);">Currency:</span> <strong>TZS (Tanzanian Shilling)</strong></div>
      <div><span style="color:var(--text-muted);">Version:</span> <strong>1.0.0</strong></div>
    </div>
  </div>
</div>

<!-- Danger Zone -->
<div class="card" style="border:1.5px solid rgba(239,68,68,0.25);">
  <div class="card-header" style="background:rgba(239,68,68,0.04);">
    <div class="card-title" style="color:#dc2626;"><i class="fas fa-triangle-exclamation"></i> Danger Zone</div>
  </div>
  <div class="card-body">
    <div style="display:flex; justify-content:space-between; align-items:center; padding:16px; background:#fef2f2; border-radius:12px; border:1px solid #fecaca;">
      <div>
        <div style="font-weight:700; font-size:15px; color:#dc2626;">Clear All Shop Data</div>
        <div style="font-size:13px; color:var(--text-muted); margin-top:3px;">
          Permanently deletes all weeks, sales, purchases and settlement records. This cannot be undone.
        </div>
      </div>
      <button class="btn btn-danger btn-sm" onclick="document.getElementById('dangerModal').classList.add('open')">
        <i class="fas fa-trash-can"></i> Clear Data
      </button>
    </div>
  </div>
</div>

<!-- Danger Modal -->
<div class="modal-overlay" id="dangerModal">
  <div class="modal" style="max-width:480px;">
    <div class="modal-header">
      <div class="modal-title" style="color:#dc2626;"><i class="fas fa-triangle-exclamation"></i> Confirm Data Deletion</div>
      <button class="modal-close" onclick="document.getElementById('dangerModal').classList.remove('open')">
        <i class="fas fa-xmark"></i>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="clear_data">
      <div class="modal-body">
        <div style="padding:14px; background:#fef2f2; border-radius:10px; border:1px solid #fecaca; margin-bottom:20px;">
          <p style="color:#dc2626; font-size:14px; font-weight:600;">
            <i class="fas fa-skull-crossbones"></i>
            WARNING: This will permanently delete ALL data including weeks, sales, purchases, and settlements.
          </p>
        </div>
        <div class="form-group">
          <label class="form-label">Type <strong style="color:#dc2626;">DELETE ALL DATA</strong> to confirm:</label>
          <input type="text" name="confirm_text" class="form-control" placeholder="DELETE ALL DATA" required
            style="border-color:rgba(239,68,68,0.4);">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('dangerModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-danger"><i class="fas fa-trash-can"></i> Yes, Delete Everything</button>
      </div>
    </form>
  </div>
</div>

<script>
function togglePw(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
}
</script>

<?php require_once 'includes/footer.php'; ?>
