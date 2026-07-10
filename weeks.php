<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Manage Weeks';
$page_icon = 'fas fa-calendar-week';

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_week') {
        $week_label = trim($_POST['week_label'] ?? '');
        $week_start = $_POST['week_start'] ?? '';
        $week_end = $_POST['week_end'] ?? '';
        $opening_stock = floatval($_POST['opening_stock_value'] ?? 0);

        if (empty($week_label) || empty($week_start) || empty($week_end)) {
            $message = 'Please fill all required fields.';
            $message_type = 'error';
        } elseif ($week_start >= $week_end) {
            $message = 'End date must be after start date.';
            $message_type = 'error';
        } else {
            $month = date('n', strtotime($week_start));
            $year = date('Y', strtotime($week_start));
            $stmt = $db->prepare("INSERT INTO weeks (week_label, week_start, week_end, month, year, opening_stock_value) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('sssiid', $week_label, $week_start, $week_end, $month, $year, $opening_stock);
            if ($stmt->execute()) {
                $message = "Week '$week_label' created successfully!";
                $message_type = 'success';
            } else {
                $message = 'Failed to create week: ' . $db->error;
                $message_type = 'error';
            }
        }
    }

    if ($action === 'delete_week') {
        $wid = intval($_POST['week_id']);
        $db->query("DELETE FROM weeks WHERE id = $wid");
        $message = 'Week deleted.';
        $message_type = 'success';
    }
}

// Auto-generate week label suggestion
$latest = $db->query("SELECT MAX(week_end) as last_end FROM weeks")->fetch_assoc();
$suggested_start = $latest['last_end'] ? date('Y-m-d', strtotime($latest['last_end'] . ' +1 day')) : date('Y-m-d');
$suggested_end = date('Y-m-d', strtotime($suggested_start . ' +6 days'));
$week_num = $db->query("SELECT COUNT(*) as cnt FROM weeks")->fetch_assoc()['cnt'] + 1;
$suggested_label = 'Week ' . $week_num . ' - ' . date('d M', strtotime($suggested_start)) . ' to ' . date('d M Y', strtotime($suggested_end));

$show_form = isset($_GET['action']) && $_GET['action'] === 'new';

// Fetch all weeks
$weeks = $db->query("
    SELECT w.*,
        COALESCE((SELECT SUM(total_amount) FROM sales WHERE week_id=w.id),0) as total_sales,
        COALESCE((SELECT SUM(total_cost) FROM purchases WHERE week_id=w.id),0) as total_purchases,
        (SELECT id FROM remains WHERE week_id=w.id) as has_remains,
        (SELECT amount_to_manager FROM remains WHERE week_id=w.id) as manager_amount
    FROM weeks w ORDER BY w.week_start DESC
")->fetch_all(MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= $message_type === 'success' ? 'success' : 'error' ?>">
  <i class="fas fa-<?= $message_type === 'success' ? 'circle-check' : 'circle-xmark' ?>"></i>
  <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
  <div>
    <h2 style="font-size:20px; font-weight:700;">Weekly Management</h2>
    <p style="color:var(--text-muted); font-size:14px;">Create and manage weekly periods for tracking sales & purchases</p>
  </div>
  <button class="btn btn-primary" onclick="toggleForm()">
    <i class="fas fa-plus"></i> Create New Week
  </button>
</div>

<!-- Create Form -->
<div class="card" id="createForm" style="<?= $show_form ? '' : 'display:none' ?>; margin-bottom:24px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-calendar-plus"></i> Create New Week</div>
    <button class="btn btn-icon" onclick="toggleForm()"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="create_week">
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Week Label <span style="color:red">*</span></label>
          <input type="text" name="week_label" class="form-control" value="<?= htmlspecialchars($suggested_label) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Opening Stock Value (TZS)</label>
          <input type="number" name="opening_stock_value" class="form-control currency-input" step="0.01" min="0" placeholder="0.00">
        </div>
        <div class="form-group">
          <label class="form-label">Week Start Date <span style="color:red">*</span></label>
          <input type="date" name="week_start" class="form-control" value="<?= $suggested_start ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Week End Date <span style="color:red">*</span></label>
          <input type="date" name="week_end" class="form-control" value="<?= $suggested_end ?>" required>
        </div>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-secondary" onclick="toggleForm()">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Week</button>
      </div>
    </form>
  </div>
</div>

<!-- Weeks List -->
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-list"></i> All Weeks (<?= count($weeks) ?>)</div>
  </div>
  <div class="table-responsive">
    <?php if (count($weeks) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Week Label</th>
          <th>Period</th>
          <th>Month</th>
          <th>Sales</th>
          <th>Purchases</th>
          <th>Profit</th>
          <th>Opening Stock</th>
          <th>Settlement</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($weeks as $i => $w):
          $profit = $w['total_sales'] - $w['total_purchases'];
          $today = date('Y-m-d');
          $is_active = $today >= $w['week_start'] && $today <= $w['week_end'];
        ?>
        <tr>
          <td style="color:var(--text-muted); font-size:13px;"><?= count($weeks) - $i ?></td>
          <td>
            <strong><?= htmlspecialchars($w['week_label']) ?></strong>
            <?php if ($is_active): ?>
              <span class="badge badge-blue" style="margin-left:6px;"><i class="fas fa-circle" style="font-size:8px;"></i> Active</span>
            <?php endif; ?>
          </td>
          <td style="font-size:13px; color:var(--text-muted);">
            <?= date('d M', strtotime($w['week_start'])) ?> – <?= date('d M Y', strtotime($w['week_end'])) ?>
          </td>
          <td><?= date('F Y', strtotime($w['week_start'])) ?></td>
          <td class="text-success fw-bold">TZS <?= number_format($w['total_sales'], 0) ?></td>
          <td class="text-danger">TZS <?= number_format($w['total_purchases'], 0) ?></td>
          <td class="<?= $profit >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
            <?= $profit >= 0 ? '+' : '' ?>TZS <?= number_format($profit, 0) ?>
          </td>
          <td>TZS <?= number_format($w['opening_stock_value'], 0) ?></td>
          <td>
            <?php if ($w['has_remains']): ?>
              <span class="badge badge-green"><i class="fas fa-check"></i> Done</span>
            <?php else: ?>
              <span class="badge badge-amber"><i class="fas fa-hourglass-half"></i> Pending</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex; gap:6px;">
              <a href="<?= route('sales.week', ['week_id' => $w['id']]) ?>" class="btn btn-icon" title="Sales"><i class="fas fa-arrow-trend-up"></i></a>
              <a href="<?= route('purchases.week', ['week_id' => $w['id']]) ?>" class="btn btn-icon" title="Purchases"><i class="fas fa-cart-shopping"></i></a>
              <?php if (!$w['has_remains']): ?>
              <a href="<?= route('remains.week', ['week_id' => $w['id']]) ?>" class="btn btn-icon" style="color:var(--bright-blue);" title="Settle"><i class="fas fa-scale-balanced"></i></a>
              <?php endif; ?>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this week and ALL its data?')">
                <input type="hidden" name="action" value="delete_week">
                <input type="hidden" name="week_id" value="<?= $w['id'] ?>">
                <button type="submit" class="btn btn-icon" style="color:var(--error);" title="Delete"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-calendar-xmark"></i>
      <p>No weeks yet. Create your first week to start tracking.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
function toggleForm() {
  const form = document.getElementById('createForm');
  form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
<?php if ($show_form): ?>
document.getElementById('createForm').style.display = 'block';
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>
