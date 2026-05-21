<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Remains & Settlement';
$page_icon = 'fas fa-scale-balanced';

$message = '';
$message_type = '';

$filter_week = isset($_GET['week_id']) ? intval($_GET['week_id']) : 0;

// Get all weeks that don't have remains yet (unsettled) + all weeks
$weeks = $db->query("SELECT w.id, w.week_label, w.week_start, w.week_end,
    COALESCE((SELECT SUM(total_amount) FROM sales WHERE week_id=w.id),0) as total_sales,
    COALESCE((SELECT SUM(total_cost) FROM purchases WHERE week_id=w.id),0) as total_purchases,
    COALESCE((SELECT SUM(amount) FROM expenses WHERE week_id=w.id),0) as total_expenses,
    (SELECT id FROM remains WHERE week_id=w.id) as remains_id
    FROM weeks w ORDER BY w.week_start DESC")->fetch_all(MYSQLI_ASSOC);

// Default: pick first unsettled week
if (!$filter_week) {
    foreach ($weeks as $w) {
        if (!$w['remains_id']) {
            $filter_week = $w['id'];
            break;
        }
    }
    if (!$filter_week && count($weeks) > 0) {
        $filter_week = $weeks[0]['id'];
    }
}

// Handle settlement form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'settle_week') {
        $week_id = intval($_POST['week_id']);
        $amount_to_restock = floatval($_POST['amount_to_restock'] ?? 0);
        $amount_to_manager = floatval($_POST['amount_to_manager'] ?? 0);
        $payment_method = $_POST['payment_method'] ?? 'cash';
        $cash_amount = floatval($_POST['cash_amount'] ?? 0);
        $mobile_amount = floatval($_POST['mobile_amount'] ?? 0);
        $savings = floatval($_POST['savings'] ?? 0);
        $extra_notes = trim($_POST['extra_notes'] ?? '');

        // Get totals
        $r = $db->query("SELECT 
            COALESCE((SELECT SUM(total_amount) FROM sales WHERE week_id=$week_id),0) as ts,
            COALESCE((SELECT SUM(total_cost) FROM purchases WHERE week_id=$week_id),0) as tp,
            COALESCE((SELECT SUM(amount) FROM expenses WHERE week_id=$week_id),0) as te");
        $row = $r->fetch_assoc();
        $total_sales = $row['ts'];
        $total_purchases = $row['tp'];
        $total_expenses = $row['te'];
        $gross_profit = $total_sales - ($total_purchases + $total_expenses);

        // Check if already settled
        $existing = $db->query("SELECT id FROM remains WHERE week_id=$week_id")->fetch_assoc();

        if ($existing) {
            // Update
            $stmt = $db->prepare("UPDATE remains SET total_sales=?, total_purchases=?, total_expenses=?, gross_profit=?, amount_to_restock=?, amount_to_manager=?, payment_method=?, cash_amount=?, mobile_amount=?, savings=?, extra_notes=?, settled_at=NOW() WHERE week_id=?");
            $stmt->bind_param('ddddddsdddsi', $total_sales, $total_purchases, $total_expenses, $gross_profit, $amount_to_restock, $amount_to_manager, $payment_method, $cash_amount, $mobile_amount, $savings, $extra_notes, $week_id);
        } else {
            $stmt = $db->prepare("INSERT INTO remains (week_id, total_sales, total_purchases, total_expenses, gross_profit, amount_to_restock, amount_to_manager, payment_method, cash_amount, mobile_amount, savings, extra_notes, settled_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
            $stmt->bind_param('iddddddsddds', $week_id, $total_sales, $total_purchases, $total_expenses, $gross_profit, $amount_to_restock, $amount_to_manager, $payment_method, $cash_amount, $mobile_amount, $savings, $extra_notes);
        }

        if ($stmt->execute()) {
            // Update next week's opening stock = amount_to_restock
            $next_week = $db->query("SELECT id FROM weeks WHERE week_start > (SELECT week_end FROM weeks WHERE id=$week_id) ORDER BY week_start ASC LIMIT 1")->fetch_assoc();
            if ($next_week) {
                $db->query("UPDATE weeks SET opening_stock_value=$amount_to_restock WHERE id=" . $next_week['id']);
            }
            $message = 'Week settlement saved successfully! Restock amount carried to next week.';
            $message_type = 'success';
            $filter_week = $week_id;
        } else {
            $message = 'Error saving settlement.';
            $message_type = 'error';
        }
    }

    if ($action === 'delete_remains') {
        $wid = intval($_POST['week_id']);
        $db->query("DELETE FROM remains WHERE week_id=$wid");
        $message = 'Settlement deleted. Week is now unsettled.';
        $message_type = 'success';
        $filter_week = $wid;
    }
}

// Load selected week
$selected_week = null;
$existing_remains = null;
foreach ($weeks as $w) {
    if ($w['id'] == $filter_week) {
        $selected_week = $w;
        break;
    }
}

if ($selected_week && $selected_week['remains_id']) {
    $existing_remains = $db->query("SELECT * FROM remains WHERE week_id=$filter_week")->fetch_assoc();
}

// All settled weeks
$settled_weeks = $db->query("
    SELECT w.week_label, w.week_start, w.week_end, r.*
    FROM remains r
    JOIN weeks w ON w.id = r.week_id
    ORDER BY w.week_start DESC
")->fetch_all(MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= $message_type === 'success' ? 'success' : 'error' ?>">
  <i class="fas fa-<?= $message_type === 'success' ? 'circle-check' : 'circle-xmark' ?>"></i>
  <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<div style="margin-bottom:24px;">
  <h2 style="font-size:20px; font-weight:700;">Weekend Remains & Settlement</h2>
  <p style="color:var(--text-muted); font-size:14px;">Calculate weekly remains, allocate to restock & manager, record payment method</p>
</div>

<!-- Week Selector -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-body" style="padding:16px 24px;">
    <form method="GET" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
      <label style="font-weight:600; font-size:14px;"><i class="fas fa-calendar-week" style="color:var(--bright-blue);"></i> Select Week:</label>
      <select name="week_id" class="form-control" style="width:auto; min-width:280px;" onchange="this.form.submit()">
        <?php foreach ($weeks as $w): ?>
        <option value="<?= $w['id'] ?>" <?= $w['id'] == $filter_week ? 'selected' : '' ?>>
          <?= htmlspecialchars($w['week_label']) ?>
          <?= $w['remains_id'] ? ' ✓ Settled' : ' — Pending' ?>
        </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>

<?php if ($selected_week): ?>
<!-- Week Summary Cards -->
<?php
$gross_profit = $selected_week['total_sales'] - ($selected_week['total_purchases'] + $selected_week['total_expenses']);
$er = $existing_remains;
?>
<div class="stats-grid" style="grid-template-columns: repeat(5, 1fr); margin-bottom:24px;">
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-arrow-trend-up"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Sales</div>
      <div class="stat-value" style="font-size:20px;">TZS <?= number_format($selected_week['total_sales'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon"><i class="fas fa-cart-shopping"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Purchases</div>
      <div class="stat-value" style="font-size:20px;">TZS <?= number_format($selected_week['total_purchases'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card orange">
    <div class="stat-icon"><i class="fas fa-money-bill-1-wave"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Expenses</div>
      <div class="stat-value" style="font-size:20px;">TZS <?= number_format($selected_week['total_expenses'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card <?= $gross_profit >= 0 ? 'blue' : 'amber' ?>">
    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
    <div class="stat-info">
      <div class="stat-label">Net Profit/Remains</div>
      <div class="stat-value" style="font-size:20px;">TZS <?= number_format(abs($gross_profit), 0) ?></div>
    </div>
  </div>
  <div class="stat-card indigo">
    <div class="stat-icon"><i class="fas fa-warehouse"></i></div>
    <div class="stat-info">
      <div class="stat-label">Opening Stock</div>
      <div class="stat-value" style="font-size:20px;">TZS <?= number_format($selected_week['opening_stock_value'] ?? 0, 0) ?></div>
    </div>
  </div>
</div>

<!-- Settlement Form -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-scale-balanced"></i>
      Weekend Settlement — <?= htmlspecialchars($selected_week['week_label']) ?>
    </div>
    <?php if ($er): ?>
    <span class="badge badge-green"><i class="fas fa-check"></i> Already Settled — Edit Below</span>
    <?php else: ?>
    <span class="badge badge-amber"><i class="fas fa-hourglass-half"></i> Unsettled</span>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="POST" id="settlementForm">
      <input type="hidden" name="action" value="settle_week">
      <input type="hidden" name="week_id" value="<?= $selected_week['id'] ?>">

      <!-- Calculation helper -->
      <div style="background:linear-gradient(135deg, #f0f7ff, #e8f0fe); border:1px solid rgba(37,99,235,0.15); border-radius:14px; padding:20px; margin-bottom:24px;">
        <div style="font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:var(--bright-blue); margin-bottom:12px;">
          <i class="fas fa-calculator"></i> Automatic Calculation: Sales - (Purchases + Expenses) = Net Profit
        </div>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:12px;">
          <div style="background:white; border-radius:10px; padding:14px; box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; margin-bottom:4px;">Sales</div>
            <div style="font-size:16px; font-weight:700; color:#16a34a;">TZS <?= number_format($selected_week['total_sales'], 0) ?></div>
          </div>
          <div style="background:white; border-radius:10px; padding:14px; box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; margin-bottom:4px;">Purchases</div>
            <div style="font-size:16px; font-weight:700; color:#dc2626;">TZS <?= number_format($selected_week['total_purchases'], 0) ?></div>
          </div>
          <div style="background:white; border-radius:10px; padding:14px; box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; margin-bottom:4px;">Expenses</div>
            <div style="font-size:16px; font-weight:700; color:#f97316;">TZS <?= number_format($selected_week['total_expenses'], 0) ?></div>
          </div>
          <div style="background:white; border-radius:10px; padding:14px; box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; margin-bottom:4px;">Net Profit</div>
            <div style="font-size:16px; font-weight:700; color:var(--bright-blue);">TZS <?= number_format($gross_profit, 0) ?></div>
          </div>
          <div style="background:white; border-radius:10px; padding:14px; box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase; margin-bottom:4px;">Unallocated</div>
            <div style="font-size:16px; font-weight:700; color:#d97706;" id="unallocatedDisplay">TZS <?= number_format($gross_profit, 0) ?></div>
          </div>
        </div>
      </div>

      <div class="grid-2">
        <!-- Restock Amount -->
        <div class="form-group">
          <label class="form-label">
            <i class="fas fa-boxes-stacked" style="color:#14b8a6;"></i>
            Amount to Restock Next Week (TZS)
          </label>
          <input type="number" name="amount_to_restock" id="restockAmt" class="form-control currency-input" step="0.01" min="0"
            value="<?= $er ? $er['amount_to_restock'] : '' ?>"
            placeholder="e.g. 50000" oninput="recalcUnallocated()">
          <small style="color:var(--text-muted); font-size:12px; margin-top:4px; display:block;">
            <i class="fas fa-info-circle"></i> This amount becomes next week's opening stock
          </small>
        </div>

        <!-- Savings -->
        <div class="form-group">
          <label class="form-label">
            <i class="fas fa-piggy-bank" style="color:#6366f1;"></i>
            Savings / Reserve (TZS)
          </label>
          <input type="number" name="savings" id="savingsAmt" class="form-control currency-input" step="0.01" min="0"
            value="<?= $er ? $er['savings'] : 0 ?>"
            placeholder="0.00" oninput="recalcUnallocated()">
        </div>

        <!-- Manager Amount -->
        <div class="form-group">
          <label class="form-label">
            <i class="fas fa-hand-holding-dollar" style="color:#f59e0b;"></i>
            Amount to Manager (TZS) <span style="color:red">*</span>
          </label>
          <input type="number" name="amount_to_manager" id="managerAmt" class="form-control currency-input" step="0.01" min="0"
            value="<?= $er ? $er['amount_to_manager'] : '' ?>"
            placeholder="e.g. 30000" oninput="recalcUnallocated()" required>
        </div>

        <!-- Payment Method -->
        <div class="form-group">
          <label class="form-label">
            <i class="fas fa-credit-card" style="color:var(--bright-blue);"></i>
            Payment Method to Manager
          </label>
          <select name="payment_method" class="form-control" id="paymentMethod" onchange="togglePaymentDetails()">
            <option value="cash" <?= ($er && $er['payment_method'] === 'cash') ? 'selected' : '' ?>>Cash Only</option>
            <option value="mobile" <?= ($er && $er['payment_method'] === 'mobile') ? 'selected' : '' ?>>Mobile Payment Only</option>
            <option value="both" <?= ($er && $er['payment_method'] === 'both') ? 'selected' : '' ?>>Both (Cash + Mobile)</option>
          </select>
        </div>
      </div>

      <!-- Payment breakdown (shown for mobile/both) -->
      <div id="paymentBreakdown" style="display:none; margin-bottom:20px;">
        <div style="background:#f8fafc; border:1px solid var(--border-light); border-radius:12px; padding:20px;">
          <div style="font-size:13px; font-weight:700; margin-bottom:14px; color:var(--text-mid);">
            <i class="fas fa-money-bill-transfer"></i> Payment Breakdown
          </div>
          <div class="grid-2">
            <div class="form-group" id="cashField" style="margin-bottom:0;">
              <label class="form-label"><i class="fas fa-money-bill-wave" style="color:#16a34a;"></i> Cash Amount (TZS)</label>
              <input type="number" name="cash_amount" class="form-control currency-input" step="0.01" min="0"
                value="<?= $er ? $er['cash_amount'] : 0 ?>" placeholder="0.00">
            </div>
            <div class="form-group" id="mobileField" style="margin-bottom:0;">
              <label class="form-label"><i class="fas fa-mobile-alt" style="color:var(--bright-blue);"></i> Mobile Payment (TZS)</label>
              <input type="number" name="mobile_amount" class="form-control currency-input" step="0.01" min="0"
                value="<?= $er ? $er['mobile_amount'] : 0 ?>" placeholder="0.00">
            </div>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label"><i class="fas fa-note-sticky"></i> Extra Notes</label>
        <textarea name="extra_notes" class="form-control" rows="3" placeholder="Any additional notes about this settlement..."><?= htmlspecialchars($er ? $er['extra_notes'] : '') ?></textarea>
      </div>

      <div style="display:flex; gap:12px; justify-content:flex-end; padding-top:8px; border-top:1px solid var(--border-light); margin-top:8px;">
        <?php if ($er): ?>
        <form method="POST" style="margin:0;" onsubmit="return confirm('Remove this settlement?')">
          <input type="hidden" name="action" value="delete_remains">
          <input type="hidden" name="week_id" value="<?= $selected_week['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Remove Settlement</button>
        </form>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-<?= $er ? 'pen' : 'check-circle' ?>"></i>
          <?= $er ? 'Update Settlement' : 'Confirm Settlement' ?>
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Settlement History -->
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-history"></i> Settlement History</div>
    <span class="badge badge-blue"><?= count($settled_weeks) ?> settled weeks</span>
  </div>
  <div class="table-responsive">
    <?php if (count($settled_weeks) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Week</th>
          <th>Period</th>
          <th>Sales</th>
          <th>Purchases</th>
          <th>Expenses</th>
          <th>Net Profit</th>
          <th>To Restock</th>
          <th>Savings</th>
          <th>To Manager</th>
          <th>Payment</th>
          <th>Settled On</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($settled_weeks as $sw): ?>
        <tr>
          <td><strong><?= htmlspecialchars($sw['week_label']) ?></strong></td>
          <td style="font-size:13px; color:var(--text-muted);">
            <?= date('d M', strtotime($sw['week_start'])) ?> – <?= date('d M', strtotime($sw['week_end'])) ?>
          </td>
          <td class="text-success">TZS <?= number_format($sw['total_sales'], 0) ?></td>
          <td class="text-danger">TZS <?= number_format($sw['total_purchases'], 0) ?></td>
          <td class="text-warning">TZS <?= number_format($sw['total_expenses'], 0) ?></td>
          <td class="text-blue fw-bold">TZS <?= number_format($sw['gross_profit'], 0) ?></td>
          <td class="text-muted">TZS <?= number_format($sw['amount_to_restock'], 0) ?></td>
          <td class="text-muted">TZS <?= number_format($sw['savings'], 0) ?></td>
          <td class="fw-bold" style="color:#d97706;">TZS <?= number_format($sw['amount_to_manager'], 0) ?></td>
          <td>
            <?php
            $pm = $sw['payment_method'];
            $icons = ['cash' => 'fas fa-money-bill', 'mobile' => 'fas fa-mobile-alt', 'both' => 'fas fa-money-bill-transfer'];
            $colors = ['cash' => 'badge-green', 'mobile' => 'badge-blue', 'both' => 'badge-indigo'];
            ?>
            <span class="badge <?= $colors[$pm] ?? 'badge-blue' ?>">
              <i class="<?= $icons[$pm] ?? 'fas fa-credit-card' ?>"></i>
              <?= ucfirst($pm) ?>
            </span>
            <?php if ($pm === 'both'): ?>
            <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
              Cash: <?= number_format($sw['cash_amount'], 0) ?> / Mobile: <?= number_format($sw['mobile_amount'], 0) ?>
            </div>
            <?php endif; ?>
          </td>
          <td style="font-size:12px; color:var(--text-muted);"><?= $sw['settled_at'] ? date('d M Y', strtotime($sw['settled_at'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-scale-unbalanced"></i>
      <p>No weeks have been settled yet. Complete a week's settlement above.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
const grossProfit = <?= $selected_week ? ($selected_week['total_sales'] - ($selected_week['total_purchases'] + $selected_week['total_expenses'])) : 0 ?>;

function recalcUnallocated() {
  const restock = parseFloat(document.getElementById('restockAmt')?.value) || 0;
  const manager = parseFloat(document.getElementById('managerAmt')?.value) || 0;
  const savings = parseFloat(document.getElementById('savingsAmt')?.value) || 0;
  const unallocated = grossProfit - restock - manager - savings;
  const el = document.getElementById('unallocatedDisplay');
  if (el) {
    el.textContent = 'TZS ' + Math.abs(unallocated).toLocaleString('en-TZ', {minimumFractionDigits:0, maximumFractionDigits:0});
    el.style.color = unallocated >= 0 ? '#16a34a' : '#dc2626';
    el.closest('div').previousElementSibling.textContent = unallocated < 0 ? 'Over-allocated' : 'Unallocated';
  }
}

function togglePaymentDetails() {
  const method = document.getElementById('paymentMethod')?.value;
  const breakdown = document.getElementById('paymentBreakdown');
  if (breakdown) {
    breakdown.style.display = (method === 'mobile' || method === 'both') ? 'block' : 'none';
    document.getElementById('cashField').style.display = method === 'both' ? 'block' : 'none';
    document.getElementById('mobileField').style.display = (method === 'mobile' || method === 'both') ? 'block' : 'none';
  }
}

// Initialize
togglePaymentDetails();
recalcUnallocated();
</script>

<?php require_once 'includes/footer.php'; ?>
