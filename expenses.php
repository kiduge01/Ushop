<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Expenses';
$page_icon = 'fas fa-money-bill-1-wave';

$message = '';
$message_type = '';
$today = date('Y-m-d');

$filter_week = isset($_GET['week_id']) ? intval($_GET['week_id']) : 0;

$weeks = $db->query("SELECT id, week_label, week_start, week_end FROM weeks ORDER BY week_start DESC")->fetch_all(MYSQLI_ASSOC);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_expense') {
        $week_id = intval($_POST['week_id']);
        $expense_name = trim($_POST['expense_name'] ?? '');
        $category = trim($_POST['category'] ?? 'other');
        $amount = floatval($_POST['amount'] ?? 0);
        $expense_date = $_POST['expense_date'] ?? $today;
        $notes = trim($_POST['notes'] ?? '');

        if (empty($expense_name) || $amount <= 0) {
            $message = 'Please fill all required fields with valid values.';
            $message_type = 'error';
        } else {
            $stmt = $db->prepare("INSERT INTO expenses (week_id, expense_name, category, amount, expense_date, notes) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('issdss', $week_id, $expense_name, $category, $amount, $expense_date, $notes);
            if ($stmt->execute()) {
                $message = "Expense recorded: $expense_name — TZS " . number_format($amount, 0);
                $message_type = 'success';
                $filter_week = $week_id;
            } else {
                $message = 'Error saving expense.';
                $message_type = 'error';
            }
        }
    }

    if ($action === 'delete_expense') {
        $eid = intval($_POST['expense_id']);
        $filter_week = intval($_POST['week_id']);
        $db->query("DELETE FROM expenses WHERE id = $eid");
        $message = 'Expense deleted.';
        $message_type = 'success';
    }
}

$current_week = null;
if ($filter_week) {
    $current_week = $db->query("SELECT * FROM weeks WHERE id = $filter_week")->fetch_assoc();
}

$expenses = [];
$week_total = 0;
if ($filter_week) {
    $expenses = $db->query("SELECT * FROM expenses WHERE week_id = $filter_week ORDER BY expense_date DESC, created_at DESC")->fetch_all(MYSQLI_ASSOC);
    $r = $db->query("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE week_id = $filter_week");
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
    <h2 style="font-size:20px; font-weight:700;">Expenses</h2>
    <p style="color:var(--text-muted); font-size:14px;">Track weekly business expenses (rent, utilities, transport, etc.)</p>
  </div>
  <div style="display:flex; gap:12px; align-items:center;">
    <form method="GET" style="display:flex; gap:8px; align-items:center;">
      <select name="week_id" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">-- Select Week --</option>
        <?php foreach ($weeks as $w): ?>
        <option value="<?= $w['id'] ?>" <?= $w['id'] == $filter_week ? 'selected' : '' ?>>
          <?= htmlspecialchars($w['week_label']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </form>
    <button class="btn btn-primary" onclick="document.getElementById('addExpenseForm').style.display='block'">
      <i class="fas fa-plus"></i> Add Expense
    </button>
  </div>
</div>

<!-- Stats -->
<?php if ($current_week): ?>
<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom:20px;">
  <div class="stat-card orange">
    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
    <div class="stat-info">
      <div class="stat-label">Expenses Count</div>
      <div class="stat-value"><?= count($expenses) ?></div>
      <div class="stat-sub">Items this week</div>
    </div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon"><i class="fas fa-money-bill-1-wave"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Expenses</div>
      <div class="stat-value">TZS <?= number_format($week_total, 0) ?></div>
      <div class="stat-sub"><?= htmlspecialchars($current_week['week_label']) ?></div>
    </div>
  </div>
  <div class="stat-card indigo">
    <div class="stat-icon"><i class="fas fa-calendar-days"></i></div>
    <div class="stat-info">
      <div class="stat-label">Week Period</div>
      <div class="stat-value" style="font-size:16px;"><?= date('d M', strtotime($current_week['week_start'])) ?> - <?= date('d M', strtotime($current_week['week_end'])) ?></div>
      <div class="stat-sub">Daily tracking</div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Add Expense Form -->
<div class="card" id="addExpenseForm" style="display:none; margin-bottom:24px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-plus-circle"></i> Record New Expense</div>
    <button class="btn btn-icon" onclick="document.getElementById('addExpenseForm').style.display='none'"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="add_expense">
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
          <label class="form-label">Expense Date <span style="color:red">*</span></label>
          <input type="date" name="expense_date" class="form-control" value="<?= $today ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Expense Name <span style="color:red">*</span></label>
          <input type="text" name="expense_name" class="form-control" placeholder="e.g. Rent, Transport, Utilities..." required>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="form-control">
            <option value="rent">Rent / Shop Space</option>
            <option value="transport">Transport / Delivery</option>
            <option value="utilities">Utilities (Water, Electricity)</option>
            <option value="staff">Staff / Wages</option>
            <option value="maintenance">Maintenance / Repairs</option>
            <option value="packaging">Packaging Materials</option>
            <option value="marketing">Marketing / Advertising</option>
            <option value="equipment">Equipment</option>
            <option value="other" selected>Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Amount (TZS) <span style="color:red">*</span></label>
          <input type="number" name="amount" class="form-control currency-input" step="0.01" min="0.01" placeholder="0.00" required>
        </div>
        <div class="form-group">
          <label class="form-label">Notes</label>
          <input type="text" name="notes" class="form-control" placeholder="Additional details...">
        </div>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('addExpenseForm').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Expense</button>
      </div>
    </form>
  </div>
</div>

<!-- Expenses Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-list"></i>
      <?= $current_week ? htmlspecialchars($current_week['week_label']) . ' — Expenses' : 'All Expenses' ?>
    </div>
    <?php if ($week_total > 0): ?>
    <div style="font-size:15px; font-weight:700; color:#dc2626;">
      Total: TZS <?= number_format($week_total, 0) ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <?php if (count($expenses) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Expense Name</th>
          <th>Category</th>
          <th>Amount</th>
          <th>Notes</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php $grand = 0; foreach ($expenses as $i => $e): $grand += $e['amount']; ?>
        <tr>
          <td style="color:var(--text-muted); font-size:13px;"><?= $i+1 ?></td>
          <td><?= date('d M Y', strtotime($e['expense_date'])) ?></td>
          <td><strong><?= htmlspecialchars($e['expense_name']) ?></strong></td>
          <td>
            <span class="badge badge-gray" style="text-transform: capitalize;">
              <?= htmlspecialchars($e['category']) ?>
            </span>
          </td>
          <td style="text-align:right; font-weight:600;">TZS <?= number_format($e['amount'], 0) ?></td>
          <td style="color:var(--text-muted); font-size:13px; max-width:200px;"><?= htmlspecialchars($e['notes'] ?? '-') ?></td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="delete_expense">
              <input type="hidden" name="expense_id" value="<?= $e['id'] ?>">
              <input type="hidden" name="week_id" value="<?= $filter_week ?>">
              <button type="submit" class="btn btn-icon btn-sm" onclick="return confirm('Delete this expense?')" title="Delete">
                <i class="fas fa-trash" style="color:#dc2626;"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f9fafb; border-top:2px solid #e5e7eb; font-weight:700;">
          <td colspan="4" style="text-align:right; padding:12px 16px;">
            <i class="fas fa-calculator" style="margin-right:8px; color:#d97706;"></i> TOTAL EXPENSES:
          </td>
          <td style="text-align:right; padding:12px 16px; color:#dc2626; font-size:15px;">TZS <?= number_format($grand, 0) ?></td>
          <td></td>
          <td></td>
        </tr>
      </tbody>
    </table>
    <?php else: ?>
    <div style="padding:40px; text-align:center; color:var(--text-muted);">
      <i class="fas fa-inbox" style="font-size:40px; opacity:0.3; margin-bottom:12px; display:block;"></i>
      <p>No expenses recorded for this week.</p>
      <p style="font-size:13px;">Expenses will appear here once you add them.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<style>
  .currency-input {
    font-family: 'Courier New', monospace;
  }

  .table-responsive {
    overflow-x: auto;
  }

  table {
    width: 100%;
    border-collapse: collapse;
  }

  table thead {
    background: #f3f4f6;
    border-bottom: 2px solid #e5e7eb;
  }

  table th {
    padding: 12px 16px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #4b5563;
  }

  table td {
    padding: 12px 16px;
    border-bottom: 1px solid #e5e7eb;
  }

  table tbody tr:hover {
    background: #f9fafb;
  }

  .badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
  }

  .badge-gray {
    background: #e5e7eb;
    color: #374151;
  }

  .btn-icon {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    transition: background 0.2s;
  }

  .btn-icon:hover {
    background: #f3f4f6;
  }

  .btn-sm {
    padding: 6px 10px;
    font-size: 12px;
  }
</style>
