<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Reports';
$page_icon = 'fas fa-file-invoice';

$month_names = ['','January','February','March','April','May','June','July','August','September','October','November','December'];

// Get all weeks for dropdown
$weeks = $db->query("SELECT id, week_label, week_start, week_end FROM weeks ORDER BY week_start DESC")->fetch_all(MYSQLI_ASSOC);

// Get available years/months
$periods = $db->query("SELECT DISTINCT year, month FROM weeks ORDER BY year DESC, month DESC")->fetch_all(MYSQLI_ASSOC);

$report_type = $_GET['report_type'] ?? 'weekly';
$filter_week = intval($_GET['week_id'] ?? ($weeks[0]['id'] ?? 0));
$filter_year = intval($_GET['year'] ?? date('Y'));
$filter_month = intval($_GET['month'] ?? date('n'));

// Load weekly report data
$week_report = null;
$week_sales = [];
$week_purchases = [];
$week_remains = null;

if ($report_type === 'weekly' && $filter_week) {
    $week_report = $db->query("SELECT * FROM weeks WHERE id = $filter_week")->fetch_assoc();
    $week_sales = $db->query("SELECT * FROM sales WHERE week_id = $filter_week ORDER BY sale_date ASC")->fetch_all(MYSQLI_ASSOC);
    $week_purchases = $db->query("SELECT * FROM purchases WHERE week_id = $filter_week ORDER BY purchase_date ASC")->fetch_all(MYSQLI_ASSOC);
    $week_remains = $db->query("SELECT * FROM remains WHERE week_id = $filter_week")->fetch_assoc();
}

// Load monthly report data
$month_weeks = [];
if ($report_type === 'monthly') {
    $month_weeks = $db->query("
        SELECT w.*,
            COALESCE((SELECT SUM(total_amount) FROM sales WHERE week_id=w.id),0) as week_sales,
            COALESCE((SELECT SUM(total_cost) FROM purchases WHERE week_id=w.id),0) as week_purchases,
            r.gross_profit, r.amount_to_manager, r.amount_to_restock, r.savings, r.payment_method
        FROM weeks w
        LEFT JOIN remains r ON r.week_id = w.id
        WHERE w.month = $filter_month AND w.year = $filter_year
        ORDER BY w.week_start ASC
    ")->fetch_all(MYSQLI_ASSOC);
}

require_once 'includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
  <div>
    <h2 style="font-size:20px; font-weight:700;">Reports</h2>
    <p style="color:var(--text-muted); font-size:14px;">Generate and print weekly or monthly reports</p>
  </div>
  <button class="btn btn-primary" onclick="window.print()">
    <i class="fas fa-print"></i> Print Report
  </button>
</div>

<!-- Report type tabs -->
<div class="tabs">
  <a href="<?= route('reports.weekly', ['week_id' => $filter_week]) ?>" class="tab-btn <?= $report_type === 'weekly' ? 'active' : '' ?>">
    <i class="fas fa-calendar-week"></i> Weekly Report
  </a>
  <a href="<?= route('reports.monthly', ['year' => $filter_year, 'month' => $filter_month]) ?>" class="tab-btn <?= $report_type === 'monthly' ? 'active' : '' ?>">
    <i class="fas fa-calendar-alt"></i> Monthly Report
  </a>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-body" style="padding:16px 24px;">
    <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
      <input type="hidden" name="report_type" value="<?= $report_type ?>">

      <?php if ($report_type === 'weekly'): ?>
        <label style="font-weight:600; font-size:14px;"><i class="fas fa-calendar-week" style="color:var(--bright-blue);"></i> Week:</label>
        <select name="week_id" class="form-control" style="width:auto; min-width:260px;">
          <?php foreach ($weeks as $w): ?>
          <option value="<?= $w['id'] ?>" <?= $w['id'] == $filter_week ? 'selected' : '' ?>>
            <?= htmlspecialchars($w['week_label']) ?> (<?= date('d M', strtotime($w['week_start'])) ?>)
          </option>
          <?php endforeach; ?>
        </select>
      <?php else: ?>
        <label style="font-weight:600; font-size:14px;"><i class="fas fa-calendar" style="color:var(--bright-blue);"></i> Period:</label>
        <select name="month" class="form-control" style="width:auto;">
          <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m == $filter_month ? 'selected' : '' ?>><?= $month_names[$m] ?></option>
          <?php endfor; ?>
        </select>
        <select name="year" class="form-control" style="width:auto;">
          <?php
          $yrs = array_unique(array_column($periods, 'year'));
          if (empty($yrs)) $yrs = [date('Y')];
          foreach ($yrs as $y): ?>
          <option value="<?= $y ?>" <?= $y == $filter_year ? 'selected' : '' ?>><?= $y ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Generate</button>
    </form>
  </div>
</div>

<!-- ============ WEEKLY REPORT ============ -->
<?php if ($report_type === 'weekly' && $week_report): ?>

<div id="printArea">
  <!-- Report Header -->
  <div class="card" style="margin-bottom:20px;">
    <div style="background:linear-gradient(135deg, var(--dark-blue), var(--accent-blue)); padding:32px; color:white; border-radius:16px 16px 0 0;">
      <div style="display:flex; justify-content:space-between; align-items:flex-start;">
        <div>
          <div style="display:flex; align-items:center; gap:12px; margin-bottom:8px;">
            <div style="width:44px; height:44px; background:rgba(255,255,255,0.15); border-radius:12px; display:flex; align-items:center; justify-content:center;">
              <i class="fas fa-store" style="font-size:20px;"></i>
            </div>
            <div>
              <div style="font-family:'Playfair Display', serif; font-size:26px; font-weight:800;">Uduvi Shop</div>
              <div style="font-size:12px; opacity:0.7; letter-spacing:1px; text-transform:uppercase;">Management System</div>
            </div>
          </div>
          <div style="font-size:20px; font-weight:700; margin-top:16px;"><?= htmlspecialchars($week_report['week_label']) ?></div>
          <div style="font-size:14px; opacity:0.8; margin-top:4px;">
            <?= date('d F Y', strtotime($week_report['week_start'])) ?> — <?= date('d F Y', strtotime($week_report['week_end'])) ?>
          </div>
        </div>
        <div style="text-align:right; font-size:13px; opacity:0.7;">
          <div>Generated: <?= date('d M Y, H:i') ?></div>
          <div>By: <?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
        </div>
      </div>
    </div>
    <div style="padding:24px; display:grid; grid-template-columns:repeat(4,1fr); gap:16px;">
      <?php
      $w_sales = array_sum(array_column($week_sales, 'total_amount'));
      $w_purchases = array_sum(array_column($week_purchases, 'total_cost'));
      $w_profit = $w_sales - $w_purchases;
      ?>
      <div style="text-align:center; padding:16px; background:#f0fdf4; border-radius:12px; border:1px solid #d1fae5;">
        <div style="font-size:11px; text-transform:uppercase; color:#6b7280; letter-spacing:0.5px; margin-bottom:4px;">Total Sales</div>
        <div style="font-size:20px; font-weight:800; color:#16a34a;">TZS <?= number_format($w_sales, 0) ?></div>
      </div>
      <div style="text-align:center; padding:16px; background:#fef2f2; border-radius:12px; border:1px solid #fecaca;">
        <div style="font-size:11px; text-transform:uppercase; color:#6b7280; letter-spacing:0.5px; margin-bottom:4px;">Total Purchases</div>
        <div style="font-size:20px; font-weight:800; color:#dc2626;">TZS <?= number_format($w_purchases, 0) ?></div>
      </div>
      <div style="text-align:center; padding:16px; background:#eff6ff; border-radius:12px; border:1px solid #bfdbfe;">
        <div style="font-size:11px; text-transform:uppercase; color:#6b7280; letter-spacing:0.5px; margin-bottom:4px;">Gross Profit</div>
        <div style="font-size:20px; font-weight:800; color:#2563eb;">TZS <?= number_format($w_profit, 0) ?></div>
      </div>
      <div style="text-align:center; padding:16px; background:#fffbeb; border-radius:12px; border:1px solid #fde68a;">
        <div style="font-size:11px; text-transform:uppercase; color:#6b7280; letter-spacing:0.5px; margin-bottom:4px;">To Manager</div>
        <div style="font-size:20px; font-weight:800; color:#d97706;">TZS <?= number_format($week_remains['amount_to_manager'] ?? 0, 0) ?></div>
      </div>
    </div>
  </div>

  <!-- Sales Table -->
  <div class="card" style="margin-bottom:20px;">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-arrow-trend-up"></i> Sales Records (<?= count($week_sales) ?> items)</div>
      <div style="font-weight:700; color:#16a34a;">TZS <?= number_format($w_sales, 0) ?></div>
    </div>
    <div class="table-responsive">
      <?php if (count($week_sales) > 0): ?>
      <table>
        <thead>
          <tr>
            <th>#</th><th>Date</th><th>Item</th><th>Qty</th><th>Unit Price</th><th>Total</th><th>Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($week_sales as $i => $s): ?>
          <tr>
            <td style="color:var(--text-muted);"><?= $i+1 ?></td>
            <td><?= date('d M Y', strtotime($s['sale_date'])) ?></td>
            <td><strong><?= htmlspecialchars($s['item_name']) ?></strong></td>
            <td><?= rtrim(rtrim(number_format($s['quantity'],3),'0'),'.') ?> <?= htmlspecialchars($s['unit']) ?></td>
            <td>TZS <?= number_format($s['unit_price'],2) ?></td>
            <td class="text-success fw-bold">TZS <?= number_format($s['total_amount'],0) ?></td>
            <td style="color:var(--text-muted); font-size:13px;"><?= htmlspecialchars($s['notes'] ?: '—') ?></td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f8fafc; font-weight:700;">
            <td colspan="5" style="text-align:right;">TOTAL</td>
            <td class="text-success">TZS <?= number_format($w_sales, 0) ?></td>
            <td></td>
          </tr>
        </tbody>
      </table>
      <?php else: ?>
      <div class="empty-state"><i class="fas fa-receipt"></i><p>No sales recorded this week.</p></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Purchases Table -->
  <div class="card" style="margin-bottom:20px;">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-cart-shopping"></i> Purchases / Stock (<?= count($week_purchases) ?> items)</div>
      <div style="font-weight:700; color:#dc2626;">TZS <?= number_format($w_purchases, 0) ?></div>
    </div>
    <div class="table-responsive">
      <?php if (count($week_purchases) > 0): ?>
      <table>
        <thead>
          <tr>
            <th>#</th><th>Date</th><th>Item</th><th>Qty</th><th>Unit Cost</th><th>Total</th><th>Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($week_purchases as $i => $p): ?>
          <tr>
            <td style="color:var(--text-muted);"><?= $i+1 ?></td>
            <td><?= date('d M Y', strtotime($p['purchase_date'])) ?></td>
            <td><strong><?= htmlspecialchars($p['item_name']) ?></strong></td>
            <td><?= rtrim(rtrim(number_format($p['quantity'],3),'0'),'.') ?> <?= htmlspecialchars($p['unit']) ?></td>
            <td>TZS <?= number_format($p['unit_cost'],2) ?></td>
            <td class="text-danger fw-bold">TZS <?= number_format($p['total_cost'],0) ?></td>
            <td style="color:var(--text-muted); font-size:13px;"><?= htmlspecialchars($p['notes'] ?: '—') ?></td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f8fafc; font-weight:700;">
            <td colspan="5" style="text-align:right;">TOTAL</td>
            <td class="text-danger">TZS <?= number_format($w_purchases, 0) ?></td>
            <td></td>
          </tr>
        </tbody>
      </table>
      <?php else: ?>
      <div class="empty-state"><i class="fas fa-box-open"></i><p>No purchases recorded this week.</p></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Settlement Summary -->
  <?php if ($week_remains): ?>
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-scale-balanced"></i> Weekend Settlement Summary</div>
      <span class="badge badge-green"><i class="fas fa-check"></i> Settled</span>
    </div>
    <div class="card-body">
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px;">
        <?php
        $items = [
          ['label'=>'Gross Profit / Remains','value'=>$week_remains['gross_profit'],'color'=>'#2563eb','icon'=>'fas fa-chart-line'],
          ['label'=>'Amount to Restock','value'=>$week_remains['amount_to_restock'],'color'=>'#14b8a6','icon'=>'fas fa-boxes-stacked'],
          ['label'=>'Savings','value'=>$week_remains['savings'],'color'=>'#6366f1','icon'=>'fas fa-piggy-bank'],
          ['label'=>'Amount to Manager','value'=>$week_remains['amount_to_manager'],'color'=>'#d97706','icon'=>'fas fa-hand-holding-dollar'],
        ];
        foreach ($items as $item): ?>
        <div style="padding:16px; background:#f8fafc; border-radius:12px; border:1px solid var(--border-light);">
          <div style="font-size:12px; color:var(--text-muted); margin-bottom:6px; text-transform:uppercase; letter-spacing:0.4px;">
            <i class="<?= $item['icon'] ?>" style="color:<?= $item['color'] ?>;"></i> <?= $item['label'] ?>
          </div>
          <div style="font-size:18px; font-weight:700; color:<?= $item['color'] ?>;">
            TZS <?= number_format($item['value'], 0) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:16px; padding:14px; background:#f0f7ff; border-radius:10px; border:1px solid rgba(37,99,235,0.15);">
        <span style="font-weight:600; font-size:14px;"><i class="fas fa-credit-card"></i> Payment Method:</span>
        <span style="margin-left:10px; font-size:14px;">
          <?php
          $pm = $week_remains['payment_method'];
          echo ucfirst($pm);
          if ($pm === 'both') {
            echo " — Cash: TZS " . number_format($week_remains['cash_amount'],0) . " | Mobile: TZS " . number_format($week_remains['mobile_amount'],0);
          } elseif ($pm === 'mobile') {
            echo " — TZS " . number_format($week_remains['mobile_amount'],0);
          } else {
            echo " — TZS " . number_format($week_remains['cash_amount'],0);
          }
          ?>
        </span>
      </div>

      <?php if ($week_remains['extra_notes']): ?>
      <div style="margin-top:12px; padding:12px; background:#fffbeb; border-radius:10px; border:1px solid #fde68a;">
        <strong style="font-size:13px; color:#d97706;"><i class="fas fa-note-sticky"></i> Notes:</strong>
        <p style="margin-top:4px; font-size:14px; color:var(--text-mid);"><?= htmlspecialchars($week_remains['extra_notes']) ?></p>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php else: ?>
  <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> This week has not been settled yet.</div>
  <?php endif; ?>
</div>

<?php endif; ?>

<!-- ============ MONTHLY REPORT ============ -->
<?php if ($report_type === 'monthly'): ?>

<?php
$m_sales = array_sum(array_column($month_weeks, 'week_sales'));
$m_purchases = array_sum(array_column($month_weeks, 'week_purchases'));
$m_profit = $m_sales - $m_purchases;
$m_manager = array_sum(array_column($month_weeks, 'amount_to_manager'));
$m_restock = array_sum(array_column($month_weeks, 'amount_to_restock'));
$m_savings = array_sum(array_column($month_weeks, 'savings'));
?>

<div id="printArea">
  <div class="card" style="margin-bottom:20px;">
    <div style="background:linear-gradient(135deg, var(--dark-blue), var(--accent-blue)); padding:32px; color:white; border-radius:16px 16px 0 0;">
      <div style="display:flex; justify-content:space-between; align-items:flex-start;">
        <div>
          <div style="display:flex; align-items:center; gap:12px; margin-bottom:8px;">
            <div style="width:44px; height:44px; background:rgba(255,255,255,0.15); border-radius:12px; display:flex; align-items:center; justify-content:center;">
              <i class="fas fa-store" style="font-size:20px;"></i>
            </div>
            <div>
              <div style="font-family:'Playfair Display', serif; font-size:26px; font-weight:800;">Uduvi Shop</div>
              <div style="font-size:12px; opacity:0.7; letter-spacing:1px; text-transform:uppercase;">Monthly Revenue Report</div>
            </div>
          </div>
          <div style="font-size:22px; font-weight:700; margin-top:16px;"><?= $month_names[$filter_month] ?> <?= $filter_year ?></div>
          <div style="font-size:14px; opacity:0.8; margin-top:4px;"><?= count($month_weeks) ?> week(s) covered</div>
        </div>
        <div style="text-align:right; font-size:13px; opacity:0.7;">
          <div>Generated: <?= date('d M Y, H:i') ?></div>
          <div>By: <?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
        </div>
      </div>
    </div>
    <div style="padding:24px; display:grid; grid-template-columns:repeat(3,1fr); gap:16px;">
      <?php
      $summary_items = [
        ['Total Sales','TZS '.number_format($m_sales,0),'#f0fdf4','#d1fae5','#16a34a'],
        ['Total Purchases','TZS '.number_format($m_purchases,0),'#fef2f2','#fecaca','#dc2626'],
        ['Gross Profit','TZS '.number_format($m_profit,0),'#eff6ff','#bfdbfe','#2563eb'],
        ['To Manager','TZS '.number_format($m_manager,0),'#fffbeb','#fde68a','#d97706'],
        ['To Restock','TZS '.number_format($m_restock,0),'#f0fdfa','#99f6e4','#0d9488'],
        ['Savings','TZS '.number_format($m_savings,0),'#f5f3ff','#ddd6fe','#6366f1'],
      ];
      foreach ($summary_items as $si): ?>
      <div style="text-align:center; padding:16px; background:<?= $si[1] ?>; border-radius:12px; border:1px solid <?= $si[2] ?>;">
        <div style="font-size:11px; text-transform:uppercase; color:#6b7280; letter-spacing:0.5px; margin-bottom:4px;"><?= $si[0] ?></div>
        <div style="font-size:18px; font-weight:800; color:<?= $si[4] ?>;"><?= $si[1] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-calendar-week"></i> Weekly Breakdown</div>
    </div>
    <div class="table-responsive">
      <?php if (count($month_weeks) > 0): ?>
      <table>
        <thead>
          <tr>
            <th>Week</th><th>Period</th><th>Sales</th><th>Purchases</th>
            <th>Profit</th><th>To Manager</th><th>Restock</th><th>Savings</th><th>Payment</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($month_weeks as $wk): ?>
          <tr>
            <td><strong><?= htmlspecialchars($wk['week_label']) ?></strong></td>
            <td style="font-size:13px; color:var(--text-muted);">
              <?= date('d M', strtotime($wk['week_start'])) ?> – <?= date('d M', strtotime($wk['week_end'])) ?>
            </td>
            <td class="text-success fw-bold">TZS <?= number_format($wk['week_sales'],0) ?></td>
            <td class="text-danger">TZS <?= number_format($wk['week_purchases'],0) ?></td>
            <td class="text-blue fw-bold">TZS <?= number_format($wk['week_sales']-$wk['week_purchases'],0) ?></td>
            <td style="color:#d97706; font-weight:600;">TZS <?= number_format($wk['amount_to_manager']??0,0) ?></td>
            <td style="color:#14b8a6;">TZS <?= number_format($wk['amount_to_restock']??0,0) ?></td>
            <td style="color:#6366f1;">TZS <?= number_format($wk['savings']??0,0) ?></td>
            <td>
              <?php if ($wk['payment_method']): ?>
              <span class="badge badge-blue"><?= ucfirst($wk['payment_method']) ?></span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td>
              <?php if ($wk['gross_profit'] !== null): ?>
              <span class="badge badge-green"><i class="fas fa-check"></i> Settled</span>
              <?php else: ?>
              <span class="badge badge-amber"><i class="fas fa-clock"></i> Pending</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f8fafc; font-weight:700; border-top:2px solid var(--border-light);">
            <td colspan="2">MONTHLY TOTAL</td>
            <td class="text-success">TZS <?= number_format($m_sales,0) ?></td>
            <td class="text-danger">TZS <?= number_format($m_purchases,0) ?></td>
            <td class="text-blue">TZS <?= number_format($m_profit,0) ?></td>
            <td style="color:#d97706;">TZS <?= number_format($m_manager,0) ?></td>
            <td style="color:#14b8a6;">TZS <?= number_format($m_restock,0) ?></td>
            <td style="color:#6366f1;">TZS <?= number_format($m_savings,0) ?></td>
            <td colspan="2"></td>
          </tr>
        </tbody>
      </table>
      <?php else: ?>
      <div class="empty-state"><i class="fas fa-calendar-xmark"></i><p>No data for <?= $month_names[$filter_month] ?> <?= $filter_year ?>.</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php endif; ?>

<style>
@media print {
  .sidebar, .topbar, .tabs, .card:not(#printArea *):not(#printArea), form, .btn { display:none !important; }
  .main-content { margin-left:0 !important; }
  .page-body { padding:0 !important; }
  #printArea .card { box-shadow:none; border:1px solid #e2e8f0; }
  body { background:white; }
}
</style>

<?php require_once 'includes/footer.php'; ?>
