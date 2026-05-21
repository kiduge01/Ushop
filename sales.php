<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Sales';
$page_icon = 'fas fa-arrow-trend-up';

$message = '';
$message_type = '';

$today = date('Y-m-d');
$filter_week = isset($_GET['week_id']) ? intval($_GET['week_id']) : 0;

// Get all weeks for filter dropdown
$weeks = $db->query("SELECT id, week_label, week_start, week_end FROM weeks ORDER BY week_start DESC")->fetch_all(MYSQLI_ASSOC);

// Auto-select current week
if (!$filter_week) {
    foreach ($weeks as $w) {
        if ($today >= $w['week_start'] && $today <= $w['week_end']) {
            $filter_week = $w['id'];
            break;
        }
    }
    if (!$filter_week && count($weeks) > 0) {
        $filter_week = $weeks[0]['id'];
    }
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_sale') {
        $week_id = intval($_POST['week_id']);
        $total_amount = floatval($_POST['total_amount'] ?? 0);
        $sale_date = $_POST['sale_date'] ?? $today;
        $notes = trim($_POST['notes'] ?? '');

        if ($total_amount <= 0) {
            $message = 'Please enter a valid sales amount.';
            $message_type = 'error';
        } else {
            $stmt = $db->prepare("INSERT INTO sales (week_id, item_name, quantity, unit, unit_price, total_amount, sale_date, notes) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param('isdsddss', $week_id, $item_name, $quantity, $unit, $unit_price, $total_amount, $sale_date, $notes);
            $item_name = '';
            $quantity = 0;
            $unit = '';
            $unit_price = 0;
            if ($stmt->execute()) {
                $message = "Sale recorded: TZS " . number_format($total_amount, 0);
                $message_type = 'success';
                $filter_week = $week_id;
            } else {
                $message = 'Error saving sale.';
                $message_type = 'error';
            }
        }
    }

    if ($action === 'delete_sale') {
        $sid = intval($_POST['sale_id']);
        $week_id = intval($_POST['week_id']);
        $db->query("DELETE FROM sales WHERE id = $sid");
        $message = 'Sale record deleted.';
        $message_type = 'success';
        $filter_week = $week_id;
    }
}

// Current week info
$current_week = null;
if ($filter_week) {
    $current_week = $db->query("SELECT * FROM weeks WHERE id = $filter_week")->fetch_assoc();
}

// Sales for current week
$sales = [];
$week_total = 0;
if ($filter_week) {
    $sales = $db->query("SELECT * FROM sales WHERE week_id = $filter_week ORDER BY sale_date DESC, created_at DESC")->fetch_all(MYSQLI_ASSOC);
    $r = $db->query("SELECT COALESCE(SUM(total_amount),0) as total FROM sales WHERE week_id = $filter_week");
    $week_total = $r->fetch_assoc()['total'];
}

require_once 'includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= $message_type === 'success' ? 'success' : 'error' ?>">
  <i class="fas fa-<?= $message_type === 'success' ? 'circle-check' : 'circle-xmark' ?>"></i>
  <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
  <div>
    <h2 style="font-size:20px; font-weight:700;">Sales Records</h2>
    <p style="color:var(--text-muted); font-size:14px;">Record and track all sales transactions by week</p>
  </div>
  <div style="display:flex; gap:12px; align-items:center;">
    <!-- Week filter -->
    <form method="GET" style="display:flex; gap:8px; align-items:center;">
      <select name="week_id" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">-- Select Week --</option>
        <?php foreach ($weeks as $w): ?>
        <option value="<?= $w['id'] ?>" <?= $w['id'] == $filter_week ? 'selected' : '' ?>>
          <?= htmlspecialchars($w['week_label']) ?> (<?= date('d M', strtotime($w['week_start'])) ?>)
        </option>
        <?php endforeach; ?>
      </select>
    </form>
    <button class="btn btn-primary" onclick="document.getElementById('addSaleForm').style.display='block'">
      <i class="fas fa-plus"></i> Add Sale
    </button>
  </div>
</div>

<!-- Week summary -->
<?php if ($current_week): ?>
<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom:20px;">
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Transactions</div>
      <div class="stat-value"><?= count($sales) ?></div>
      <div class="stat-sub">This week</div>
    </div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-sack-dollar"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Sales</div>
      <div class="stat-value">TZS <?= number_format($week_total, 0) ?></div>
      <div class="stat-sub"><?= htmlspecialchars($current_week['week_label']) ?></div>
    </div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon"><i class="fas fa-calculator"></i></div>
    <div class="stat-info">
      <div class="stat-label">Daily Average</div>
      <div class="stat-value">TZS <?= count($sales) > 0 ? number_format($week_total / 7, 0) : '0' ?></div>
      <div class="stat-sub">Per day estimate</div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Add Sale Form -->
<div class="card" id="addSaleForm" style="display:none; margin-bottom:24px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-plus-circle"></i> Record New Sale</div>
    <button class="btn btn-icon" onclick="document.getElementById('addSaleForm').style.display='none'"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="add_sale">
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Week <span style="color:red">*</span></label>
          <select name="week_id" class="form-control" required>
            <?php foreach ($weeks as $w): ?>
            <option value="<?= $w['id'] ?>" <?= $w['id'] == $filter_week ? 'selected' : '' ?>>
              <?= htmlspecialchars($w['week_label']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Sale Date <span style="color:red">*</span></label>
          <input type="date" name="sale_date" class="form-control" value="<?= $today ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Total Sales Amount (TZS) <span style="color:red">*</span></label>
          <input type="number" name="total_amount" class="form-control currency-input" step="0.01" min="0" placeholder="0.00" required>
        </div>
        <div class="form-group">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" placeholder="Optional notes..."></textarea>
        </div>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('addSaleForm').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Sale</button>
      </div>
    </form>
  </div>
</div>

<!-- Sales Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-list"></i>
      <?= $current_week ? htmlspecialchars($current_week['week_label']) . ' — Sales' : 'All Sales' ?>
    </div>
    <?php if ($week_total > 0): ?>
    <div style="font-size:15px; font-weight:700; color:#16a34a;">
      Total: TZS <?= number_format($week_total, 0) ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <?php if (count($sales) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Amount</th>
          <th>Notes</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php $grand = 0; foreach ($sales as $i => $s): $grand += $s['total_amount']; ?>
        <tr>
          <td style="color:var(--text-muted); font-size:13px;"><?= $i+1 ?></td>
          <td style="font-size:13px;"><?= date('d M Y', strtotime($s['sale_date'])) ?></td>
          <td class="text-success fw-bold">TZS <?= number_format($s['total_amount'], 0) ?></td>
          <td style="font-size:13px; color:var(--text-muted); max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
            <?= htmlspecialchars($s['notes'] ?: '—') ?>
          </td>
          <td>
            <form method="POST" onsubmit="return confirm('Delete this sale record?')">
              <input type="hidden" name="action" value="delete_sale">
              <input type="hidden" name="sale_id" value="<?= $s['id'] ?>">
              <input type="hidden" name="week_id" value="<?= $filter_week ?>">
              <button type="submit" class="btn btn-icon" style="color:var(--error);"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f8fafc; border-top:2px solid var(--border-light);">
          <td colspan="2" style="text-align:right; font-weight:700; font-size:14px;">Week Total:</td>
          <td class="text-success fw-bold" style="font-size:16px;">TZS <?= number_format($grand, 0) ?></td>
          <td colspan="2"></td>
        </tr>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-receipt"></i>
      <p>No sales recorded for <?= $current_week ? htmlspecialchars($current_week['week_label']) : 'this week' ?> yet.</p>
    </div>
    <?php endif; ?>
  </div>
</div>


<?php require_once 'includes/footer.php'; ?>
