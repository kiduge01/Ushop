<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Monthly Revenue';
$page_icon = 'fas fa-chart-bar';

$filter_year = intval($_GET['year'] ?? date('Y'));
$filter_month = intval($_GET['month'] ?? date('n'));

$month_names = ['','January','February','March','April','May','June','July','August','September','October','November','December'];

// Get available years
$years_result = $db->query("SELECT DISTINCT year FROM weeks ORDER BY year DESC");
$available_years = $years_result->fetch_all(MYSQLI_ASSOC);

// Monthly summary for selected year
$monthly_data = [];
for ($m = 1; $m <= 12; $m++) {
    $r = $db->query("
        SELECT
            COALESCE(SUM(s.total_amount),0) as total_sales,
            COALESCE(SUM(p.total_cost),0) as total_purchases,
            COUNT(DISTINCT w.id) as week_count
        FROM weeks w
        LEFT JOIN sales s ON s.week_id = w.id
        LEFT JOIN purchases p ON p.week_id = w.id
        WHERE w.month = $m AND w.year = $filter_year
    ")->fetch_assoc();

    $remains_r = $db->query("
        SELECT
            COALESCE(SUM(rm.amount_to_manager),0) as to_manager,
            COALESCE(SUM(rm.amount_to_restock),0) as to_restock,
            COALESCE(SUM(rm.savings),0) as savings,
            COALESCE(SUM(rm.gross_profit),0) as gross_profit
        FROM remains rm
        JOIN weeks w ON w.id = rm.week_id
        WHERE w.month = $m AND w.year = $filter_year
    ")->fetch_assoc();

    $monthly_data[$m] = array_merge($r, $remains_r, ['month' => $m]);
}

// Year totals
$year_totals = [
    'total_sales' => 0, 'total_purchases' => 0,
    'to_manager' => 0, 'to_restock' => 0, 'savings' => 0, 'gross_profit' => 0
];
foreach ($monthly_data as $md) {
    $year_totals['total_sales'] += $md['total_sales'];
    $year_totals['total_purchases'] += $md['total_purchases'];
    $year_totals['to_manager'] += $md['to_manager'];
    $year_totals['to_restock'] += $md['to_restock'];
    $year_totals['savings'] += $md['savings'];
    $year_totals['gross_profit'] += $md['gross_profit'];
}

// Selected month detail
$selected_month_weeks = $db->query("
    SELECT w.*, 
        COALESCE((SELECT SUM(total_amount) FROM sales WHERE week_id=w.id),0) as week_sales,
        COALESCE((SELECT SUM(total_cost) FROM purchases WHERE week_id=w.id),0) as week_purchases,
        rm.gross_profit, rm.amount_to_manager, rm.amount_to_restock, rm.savings, rm.payment_method, rm.settled_at
    FROM weeks w
    LEFT JOIN remains rm ON rm.week_id = w.id
    WHERE w.month = $filter_month AND w.year = $filter_year
    ORDER BY w.week_start ASC
")->fetch_all(MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
  <div>
    <h2 style="font-size:20px; font-weight:700;">Monthly Revenue</h2>
    <p style="color:var(--text-muted); font-size:14px;">Full financial overview by month and year</p>
  </div>
  <form method="GET" style="display:flex; gap:8px; align-items:center;">
    <select name="year" class="form-control" style="width:auto;">
      <?php if (count($available_years) > 0): ?>
        <?php foreach ($available_years as $y): ?>
        <option value="<?= $y['year'] ?>" <?= $y['year'] == $filter_year ? 'selected' : '' ?>><?= $y['year'] ?></option>
        <?php endforeach; ?>
      <?php else: ?>
        <option value="<?= date('Y') ?>"><?= date('Y') ?></option>
      <?php endif; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
  </form>
</div>

<!-- Year Summary Cards -->
<div class="stats-grid" style="margin-bottom:28px;">
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-arrow-trend-up"></i></div>
    <div class="stat-info">
      <div class="stat-label">Year Sales <?= $filter_year ?></div>
      <div class="stat-value" style="font-size:22px;">TZS <?= number_format($year_totals['total_sales'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon"><i class="fas fa-cart-shopping"></i></div>
    <div class="stat-info">
      <div class="stat-label">Year Purchases</div>
      <div class="stat-value" style="font-size:22px;">TZS <?= number_format($year_totals['total_purchases'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
    <div class="stat-info">
      <div class="stat-label">Year Gross Profit</div>
      <div class="stat-value" style="font-size:22px;">TZS <?= number_format($year_totals['gross_profit'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon"><i class="fas fa-hand-holding-dollar"></i></div>
    <div class="stat-info">
      <div class="stat-label">To Manager (Year)</div>
      <div class="stat-value" style="font-size:22px;">TZS <?= number_format($year_totals['to_manager'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card indigo">
    <div class="stat-icon"><i class="fas fa-piggy-bank"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Savings</div>
      <div class="stat-value" style="font-size:22px;">TZS <?= number_format($year_totals['savings'], 0) ?></div>
    </div>
  </div>
  <div class="stat-card teal">
    <div class="stat-icon"><i class="fas fa-boxes-stacked"></i></div>
    <div class="stat-info">
      <div class="stat-label">Total Restocked</div>
      <div class="stat-value" style="font-size:22px;">TZS <?= number_format($year_totals['to_restock'], 0) ?></div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:28px;">
  <div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Monthly Sales vs Purchases</div></div>
    <div class="card-body"><canvas id="monthlyChart" height="260"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-chart-pie"></i> Annual Allocation</div></div>
    <div class="card-body" style="display:flex; align-items:center; justify-content:center;">
      <canvas id="allocationChart" height="260"></canvas>
    </div>
  </div>
</div>

<!-- Monthly Table -->
<div class="card" style="margin-bottom:28px;">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-table"></i> Monthly Breakdown — <?= $filter_year ?></div>
  </div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Month</th>
          <th>Weeks</th>
          <th>Total Sales</th>
          <th>Total Purchases</th>
          <th>Gross Profit</th>
          <th>To Manager</th>
          <th>To Restock</th>
          <th>Savings</th>
          <th>Details</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($monthly_data as $m => $md): ?>
        <tr class="<?= $m == $filter_month ? 'highlighted-row' : '' ?>" style="<?= $m == $filter_month ? 'background:#f0f7ff;' : '' ?>">
          <td>
            <strong><?= $month_names[$m] ?></strong>
            <?php if ($m == date('n') && $filter_year == date('Y')): ?>
              <span class="badge badge-blue" style="margin-left:6px; font-size:10px;">Current</span>
            <?php endif; ?>
          </td>
          <td><?= $md['week_count'] ?></td>
          <td class="text-success fw-bold">TZS <?= number_format($md['total_sales'], 0) ?></td>
          <td class="text-danger">TZS <?= number_format($md['total_purchases'], 0) ?></td>
          <td class="<?= ($md['total_sales']-$md['total_purchases']) >= 0 ? 'text-blue' : 'text-danger' ?> fw-bold">
            TZS <?= number_format($md['total_sales'] - $md['total_purchases'], 0) ?>
          </td>
          <td style="color:#d97706; font-weight:600;">TZS <?= number_format($md['to_manager'], 0) ?></td>
          <td style="color:#14b8a6;">TZS <?= number_format($md['to_restock'], 0) ?></td>
          <td style="color:#6366f1;">TZS <?= number_format($md['savings'], 0) ?></td>
          <td>
            <a href="<?= route('monthly.year_month', ['year' => $filter_year, 'month' => $m]) ?>" class="btn btn-secondary btn-sm">
              <i class="fas fa-eye"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f8fafc; font-weight:700; border-top:2px solid var(--border-light);">
          <td><strong>TOTAL <?= $filter_year ?></strong></td>
          <td></td>
          <td class="text-success">TZS <?= number_format($year_totals['total_sales'], 0) ?></td>
          <td class="text-danger">TZS <?= number_format($year_totals['total_purchases'], 0) ?></td>
          <td class="text-blue">TZS <?= number_format($year_totals['gross_profit'], 0) ?></td>
          <td style="color:#d97706;">TZS <?= number_format($year_totals['to_manager'], 0) ?></td>
          <td style="color:#14b8a6;">TZS <?= number_format($year_totals['to_restock'], 0) ?></td>
          <td style="color:#6366f1;">TZS <?= number_format($year_totals['savings'], 0) ?></td>
          <td></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Selected Month Weekly Detail -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-calendar-week"></i>
      <?= $month_names[$filter_month] ?> <?= $filter_year ?> — Weekly Breakdown
    </div>
    <form method="GET" style="display:flex; gap:8px; align-items:center; margin:0;">
      <input type="hidden" name="year" value="<?= $filter_year ?>">
      <select name="month" class="form-control" style="width:auto;" onchange="this.form.submit()">
        <?php for ($m = 1; $m <= 12; $m++): ?>
        <option value="<?= $m ?>" <?= $m == $filter_month ? 'selected' : '' ?>><?= $month_names[$m] ?></option>
        <?php endfor; ?>
      </select>
    </form>
  </div>
  <div class="table-responsive">
    <?php if (count($selected_month_weeks) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Week</th>
          <th>Period</th>
          <th>Sales</th>
          <th>Purchases</th>
          <th>Profit</th>
          <th>To Manager</th>
          <th>Method</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $mth_sales = 0; $mth_pur = 0; $mth_mgr = 0;
        foreach ($selected_month_weeks as $wk):
            $mth_sales += $wk['week_sales'];
            $mth_pur += $wk['week_purchases'];
            $mth_mgr += $wk['amount_to_manager'] ?? 0;
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($wk['week_label']) ?></strong></td>
          <td style="font-size:13px; color:var(--text-muted);">
            <?= date('d M', strtotime($wk['week_start'])) ?> – <?= date('d M', strtotime($wk['week_end'])) ?>
          </td>
          <td class="text-success fw-bold">TZS <?= number_format($wk['week_sales'], 0) ?></td>
          <td class="text-danger">TZS <?= number_format($wk['week_purchases'], 0) ?></td>
          <td class="text-blue fw-bold">TZS <?= number_format($wk['week_sales'] - $wk['week_purchases'], 0) ?></td>
          <td style="color:#d97706; font-weight:600;">TZS <?= number_format($wk['amount_to_manager'] ?? 0, 0) ?></td>
          <td>
            <?php if ($wk['payment_method']): ?>
            <?php
            $pm = $wk['payment_method'];
            $colors = ['cash' => 'badge-green', 'mobile' => 'badge-blue', 'both' => 'badge-indigo'];
            ?>
            <span class="badge <?= $colors[$pm] ?? 'badge-blue' ?>"><?= ucfirst($pm) ?></span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td>
            <?php if ($wk['settled_at']): ?>
            <span class="badge badge-green"><i class="fas fa-check"></i> Settled</span>
            <?php else: ?>
            <span class="badge badge-amber"><i class="fas fa-clock"></i> Pending</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#f8fafc; font-weight:700; border-top:2px solid var(--border-light);">
          <td colspan="2">Month Total</td>
          <td class="text-success">TZS <?= number_format($mth_sales, 0) ?></td>
          <td class="text-danger">TZS <?= number_format($mth_pur, 0) ?></td>
          <td class="text-blue">TZS <?= number_format($mth_sales - $mth_pur, 0) ?></td>
          <td style="color:#d97706;">TZS <?= number_format($mth_mgr, 0) ?></td>
          <td colspan="2"></td>
        </tr>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-calendar-xmark"></i>
      <p>No data for <?= $month_names[$filter_month] ?> <?= $filter_year ?>.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const monthlyRaw = <?= json_encode(array_values($monthly_data)) ?>;

new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: monthNames,
    datasets: [
      {
        label: 'Sales',
        data: monthlyRaw.map(d => d.total_sales),
        backgroundColor: 'rgba(37,99,235,0.8)',
        borderRadius: 5,
        borderSkipped: false
      },
      {
        label: 'Purchases',
        data: monthlyRaw.map(d => d.total_purchases),
        backgroundColor: 'rgba(239,68,68,0.6)',
        borderRadius: 5,
        borderSkipped: false
      }
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'top', labels: { font: { family: 'DM Sans', size: 12 }, boxRadius: 4 } },
      tooltip: { callbacks: { label: c => 'TZS ' + c.raw.toLocaleString() } }
    },
    scales: {
      y: { beginAtZero: true, ticks: { callback: v => 'TZS ' + (v/1000).toFixed(0) + 'K', font: { family: 'DM Sans', size: 11 } }, grid: { color: '#f1f5f9' } },
      x: { ticks: { font: { family: 'DM Sans', size: 11 } }, grid: { display: false } }
    }
  }
});

const totals = <?= json_encode($year_totals) ?>;
new Chart(document.getElementById('allocationChart'), {
  type: 'doughnut',
  data: {
    labels: ['To Manager', 'Restocked', 'Savings', 'Purchases Cost'],
    datasets: [{
      data: [totals.to_manager, totals.to_restock, totals.savings, totals.total_purchases],
      backgroundColor: ['#f59e0b', '#14b8a6', '#6366f1', '#ef4444'],
      borderWidth: 0,
      hoverOffset: 8
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
      legend: { position: 'bottom', labels: { font: { family: 'DM Sans', size: 12 }, padding: 14, boxRadius: 4 } },
      tooltip: { callbacks: { label: c => ' TZS ' + c.raw.toLocaleString() } }
    }
  }
});
</script>

<?php require_once 'includes/footer.php'; ?>
