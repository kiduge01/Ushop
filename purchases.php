<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Purchases';
$page_icon = 'fas fa-cart-shopping';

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

    if ($action === 'add_purchase') {
        $week_id = intval($_POST['week_id']);
        $item_name = trim($_POST['item_name'] ?? '');
        $quantity = floatval($_POST['quantity'] ?? 0);
        $unit = trim($_POST['unit'] ?? 'pcs');
        $unit_cost = floatval($_POST['unit_cost'] ?? 0);
        $purchase_date = $_POST['purchase_date'] ?? $today;
        $notes = trim($_POST['notes'] ?? '');
        $total = $quantity * $unit_cost;

        if (empty($item_name) || $quantity <= 0 || $unit_cost <= 0) {
            $message = 'Please fill all required fields with valid values.';
            $message_type = 'error';
        } else {
            $stmt = $db->prepare("INSERT INTO purchases (week_id, item_name, quantity, unit, unit_cost, total_cost, purchase_date, notes) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param('isdsddss', $week_id, $item_name, $quantity, $unit, $unit_cost, $total, $purchase_date, $notes);
            if ($stmt->execute()) {
                $message = "Purchase recorded: $item_name — TZS " . number_format($total, 0);
                $message_type = 'success';
                $filter_week = $week_id;
            } else {
                $message = 'Error saving purchase.';
                $message_type = 'error';
            }
        }
    }

    if ($action === 'delete_purchase') {
        $pid = intval($_POST['purchase_id']);
        $filter_week = intval($_POST['week_id']);
        $db->query("DELETE FROM purchases WHERE id = $pid");
        $message = 'Purchase deleted.';
        $message_type = 'success';
    }
}

$current_week = null;
if ($filter_week) {
    $current_week = $db->query("SELECT * FROM weeks WHERE id = $filter_week")->fetch_assoc();
}

$purchases = [];
$week_total = 0;
if ($filter_week) {
    $purchases = $db->query("SELECT * FROM purchases WHERE week_id = $filter_week ORDER BY purchase_date DESC, created_at DESC")->fetch_all(MYSQLI_ASSOC);
    $r = $db->query("SELECT COALESCE(SUM(total_cost),0) as total FROM purchases WHERE week_id = $filter_week");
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
    <h2 style="font-size:20px; font-weight:700;">Purchases / Stock</h2>
    <p style="color:var(--text-muted); font-size:14px;">Track all stock purchases and restocking costs</p>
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
    <button class="btn btn-primary" onclick="document.getElementById('addPurchaseForm').style.display='block'">
      <i class="fas fa-plus"></i> Add Purchase
    </button>
  </div>
</div>

<!-- Stats -->
<?php if ($current_week): ?>
<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom:20px;">
  <div class="stat-card red">
    <div class="stat-icon"><i class="fas fa-boxes-stacked"></i></div>
    <div class="stat-info">
      <div class="stat-label">Items Purchased</div>
      <div class="stat-value"><?= count($purchases) ?></div>
      <div class="stat-sub">Line items this week</div>
    </div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Cost</div>
      <div class="stat-value">TZS <?= number_format($week_total, 0) ?></div>
      <div class="stat-sub"><?= htmlspecialchars($current_week['week_label']) ?></div>
    </div>
  </div>
  <div class="stat-card teal">
    <div class="stat-icon"><i class="fas fa-warehouse"></i></div>
    <div class="stat-info">
      <div class="stat-label">Opening Stock</div>
      <div class="stat-value">TZS <?= number_format($current_week['opening_stock_value'], 0) ?></div>
      <div class="stat-sub">From previous week remains</div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Add Purchase Form -->
<div class="card" id="addPurchaseForm" style="display:none; margin-bottom:24px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-cart-plus"></i> Record New Purchase</div>
    <button class="btn btn-icon" onclick="document.getElementById('addPurchaseForm').style.display='none'"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="action" value="add_purchase">
      <div class="grid-3">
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
          <label class="form-label">Item Name <span style="color:red">*</span></label>
          <input type="text" name="item_name" class="form-control" placeholder="e.g. Sugar (50kg bags)..." required>
        </div>
        <div class="form-group">
          <label class="form-label">Purchase Date <span style="color:red">*</span></label>
          <input type="date" name="purchase_date" class="form-control" value="<?= $today ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Quantity <span style="color:red">*</span></label>
          <input type="number" name="quantity" class="form-control" step="0.001" min="0.001" id="purQty" oninput="calcPurTotal()" placeholder="1" required>
        </div>
        <div class="form-group">
          <label class="form-label">Unit</label>
          <select name="unit" class="form-control">
            <option value="pcs">Pieces</option>
            <option value="kg">Kg</option>
            <option value="g">Grams</option>
            <option value="L">Litres</option>
            <option value="mL">mL</option>
            <option value="pack">Pack</option>
            <option value="box">Box</option>
            <option value="bag">Bag</option>
            <option value="bottle">Bottle</option>
            <option value="tin">Tin</option>
            <option value="sack">Sack</option>
            <option value="crate">Crate</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Unit Cost (TZS) <span style="color:red">*</span></label>
          <input type="number" name="unit_cost" class="form-control currency-input" step="0.01" min="0" id="purCost" oninput="calcPurTotal()" placeholder="0.00" required>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" placeholder="Supplier, batch info..."></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Total Cost</label>
          <div style="padding:12px 16px; background:#fff7ed; border:1.5px solid rgba(245,158,11,0.25); border-radius:10px; font-size:20px; font-weight:700; color:#d97706;">
            TZS <span id="purTotalDisplay">0</span>
          </div>
        </div>
      </div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('addPurchaseForm').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Purchase</button>
      </div>
    </form>
  </div>
</div>

<!-- Purchases Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-list"></i>
      <?= $current_week ? htmlspecialchars($current_week['week_label']) . ' — Purchases' : 'All Purchases' ?>
    </div>
    <?php if ($week_total > 0): ?>
    <div style="font-size:15px; font-weight:700; color:#d97706;">
      Total: TZS <?= number_format($week_total, 0) ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <?php if (count($purchases) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Date</th>
          <th>Item</th>
          <th>Quantity</th>
          <th>Unit Cost</th>
          <th>Total Cost</th>
          <th>Notes</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php $grand = 0; foreach ($purchases as $i => $p): $grand += $p['total_cost']; ?>
        <tr>
          <td style="color:var(--text-muted); font-size:13px;"><?= $i+1 ?></td>
          <td style="font-size:13px;"><?= date('d M Y', strtotime($p['purchase_date'])) ?></td>
          <td><strong><?= htmlspecialchars($p['item_name']) ?></strong></td>
          <td><?= rtrim(rtrim(number_format($p['quantity'], 3), '0'), '.') ?> <?= htmlspecialchars($p['unit']) ?></td>
          <td>TZS <?= number_format($p['unit_cost'], 2) ?></td>
          <td class="text-danger fw-bold">TZS <?= number_format($p['total_cost'], 0) ?></td>
          <td style="font-size:13px; color:var(--text-muted);"><?= htmlspecialchars($p['notes'] ?: '—') ?></td>
          <td>
            <form method="POST" onsubmit="return confirm('Delete this purchase?')">
              <input type="hidden" name="action" value="delete_purchase">
              <input type="hidden" name="purchase_id" value="<?= $p['id'] ?>">
              <input type="hidden" name="week_id" value="<?= $filter_week ?>">
              <button type="submit" class="btn btn-icon" style="color:var(--error);"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f8fafc; border-top:2px solid var(--border-light);">
          <td colspan="5" style="text-align:right; font-weight:700; font-size:14px;">Week Total:</td>
          <td class="text-danger fw-bold" style="font-size:16px;">TZS <?= number_format($grand, 0) ?></td>
          <td colspan="2"></td>
        </tr>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-box-open"></i>
      <p>No purchases recorded for <?= $current_week ? htmlspecialchars($current_week['week_label']) : 'this week' ?> yet.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
function calcPurTotal() {
  const qty = parseFloat(document.getElementById('purQty').value) || 0;
  const cost = parseFloat(document.getElementById('purCost').value) || 0;
  const total = qty * cost;
  document.getElementById('purTotalDisplay').textContent = total.toLocaleString('en-TZ', {minimumFractionDigits:0, maximumFractionDigits:0});
}
</script>

<?php require_once 'includes/footer.php'; ?>
