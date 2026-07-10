<?php
session_start();
require_once 'config/auth.php';
require_once 'config/database.php';
requireLogin();

$db = getDB();
$page_title = 'Dashboard';
$page_icon = 'fas fa-chart-pie';

// Current week stats
$today = date('Y-m-d');
$current_week = $db->query("SELECT * FROM weeks WHERE week_start <= '$today' AND week_end >= '$today' ORDER BY id DESC LIMIT 1")->fetch_assoc();

$current_week_id = $current_week['id'] ?? 0;

// This week's sales
$week_sales = 0;
if ($current_week_id) {
    $r = $db->query("SELECT COALESCE(SUM(total_amount),0) as total FROM sales WHERE week_id = $current_week_id");
    $week_sales = $r->fetch_assoc()['total'];
}

// This week's purchases
$week_purchases = 0;
if ($current_week_id) {
    $r = $db->query("SELECT COALESCE(SUM(total_cost),0) as total FROM purchases WHERE week_id = $current_week_id");
    $week_purchases = $r->fetch_assoc()['total'];
}

// This month stats
$month = date('m');
$year = date('Y');
$month_data = $db->query("
    SELECT
        COALESCE(SUM(s.total_amount),0) as total_sales,
        COALESCE(SUM(p.total_cost),0) as total_purchases
    FROM weeks w
    LEFT JOIN sales s ON s.week_id = w.id
    LEFT JOIN purchases p ON p.week_id = w.id
    WHERE w.month = $month AND w.year = $year
")->fetch_assoc();

// Total remains sent to manager this month
$manager_total = $db->query("
    SELECT COALESCE(SUM(r.amount_to_manager),0) as total
    FROM remains r
    JOIN weeks w ON w.id = r.week_id
    WHERE w.month = $month AND w.year = $year
")->fetch_assoc()['total'];

// All weeks
$all_weeks = $db->query("SELECT w.*, 
    COALESCE((SELECT SUM(total_amount) FROM sales WHERE week_id=w.id),0) as week_sales,
    COALESCE((SELECT SUM(total_cost) FROM purchases WHERE week_id=w.id),0) as week_purchases,
    (SELECT id FROM remains WHERE week_id=w.id) as has_remains
    FROM weeks w ORDER BY w.week_start DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

// Monthly trend (last 6 months)
$trend = $db->query("
    SELECT w.month, w.year,
        COALESCE(SUM(s.total_amount),0) as sales,
        COALESCE(SUM(p.total_cost),0) as purchases
    FROM weeks w
    LEFT JOIN sales s ON s.week_id = w.id
    LEFT JOIN purchases p ON p.week_id = w.id
    GROUP BY w.month, w.year
    ORDER BY w.year DESC, w.month DESC
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

$trend = array_reverse($trend);

require_once 'includes/header.php';
?>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-arrow-trend-up"></i></div>
    <div class="stat-info">
      <div class="stat-label">This Week Sales</div>
      <div class="stat-value currency">TZS <?= number_format($week_sales, 0) ?></div>
      <div class="stat-sub"><?= $current_week ? htmlspecialchars($current_week['week_label']) : 'No active week' ?></div>
    </div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon"><i class="fas fa-cart-shopping"></i></div>
    <div class="stat-info">
      <div class="stat-label">This Week Purchases</div>
      <div class="stat-value currency">TZS <?= number_format($week_purchases, 0) ?></div>
      <div class="stat-sub">Stock restocking cost</div>
    </div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-sack-dollar"></i></div>
    <div class="stat-info">
      <div class="stat-label">Month Sales</div>
      <div class="stat-value currency">TZS <?= number_format($month_data['total_sales'], 0) ?></div>
      <div class="stat-sub"><?= date('F Y') ?></div>
    </div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon"><i class="fas fa-hand-holding-dollar"></i></div>
    <div class="stat-info">
      <div class="stat-label">To Manager (Month)</div>
      <div class="stat-value currency">TZS <?= number_format($manager_total, 0) ?></div>
      <div class="stat-sub">Cash + Mobile payments</div>
    </div>
  </div>
</div>

<!-- Weekly Summary in Swahili Format -->
<?php if ($current_week): ?>
<div class="card" style="margin-bottom:24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:white;">
  <div class="card-body">
    <div style="text-align:center; font-size:24px; font-weight:700; margin-bottom:24px;">
      <?= htmlspecialchars($current_week['week_label']) ?> — Muhtasari wa Wiki
    </div>
    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:20px;">
      <div style="text-align:center; padding:20px; background:rgba(255,255,255,0.15); border-radius:12px;">
        <div style="font-size:14px; font-weight:600; opacity:0.9; margin-bottom:8px;">Mauzo ya Wiki</div>
        <div style="font-size:32px; font-weight:700; margin-bottom:4px;">
          <?= number_format($week_sales, 0) ?>
        </div>
        <div style="font-size:13px; opacity:0.85;">TZS</div>
      </div>
      <div style="text-align:center; padding:20px; background:rgba(255,255,255,0.15); border-radius:12px;">
        <div style="font-size:14px; font-weight:600; opacity:0.9; margin-bottom:8px;">Manunuzi</div>
        <div style="font-size:32px; font-weight:700; margin-bottom:4px;">
          <?= number_format($week_purchases, 0) ?>
        </div>
        <div style="font-size:13px; opacity:0.85;">TZS</div>
      </div>
      <div style="text-align:center; padding:20px; background:rgba(255,255,255,0.15); border-radius:12px;">
        <div style="font-size:14px; font-weight:600; opacity:0.9; margin-bottom:8px;">Baki (Faida)</div>
        <div style="font-size:32px; font-weight:700; margin-bottom:4px;">
          <?= number_format($week_sales - $week_purchases, 0) ?>
        </div>
        <div style="font-size:13px; opacity:0.85;">TZS</div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:24px;">

  <!-- Chart -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-chart-line"></i> Sales vs Purchases Trend</div>
    </div>
    <div class="card-body">
      <canvas id="trendChart" height="240"></canvas>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-bolt"></i> Quick Actions</div>
    </div>
    <div class="card-body">
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <a href="<?= route('weeks.new') ?>" class="btn btn-secondary" style="flex-direction:column; padding:20px; text-align:center; gap:8px;">
          <i class="fas fa-calendar-plus" style="font-size:24px; color:var(--bright-blue);"></i>
          <span>New Week</span>
        </a>
        <a href="<?= route('sales.new') ?>" class="btn btn-secondary" style="flex-direction:column; padding:20px; text-align:center; gap:8px;">
          <i class="fas fa-plus-circle" style="font-size:24px; color:#22c55e;"></i>
          <span>Record Sale</span>
        </a>
        <a href="<?= route('purchases.new') ?>" class="btn btn-secondary" style="flex-direction:column; padding:20px; text-align:center; gap:8px;">
          <i class="fas fa-box" style="font-size:24px; color:#f59e0b;"></i>
          <span>Add Purchase</span>
        </a>
        <a href="<?= route('remains.index') ?>" class="btn btn-secondary" style="flex-direction:column; padding:20px; text-align:center; gap:8px;">
          <i class="fas fa-scale-balanced" style="font-size:24px; color:#6366f1;"></i>
          <span>Week Settlement</span>
        </a>
      </div>

      <?php if ($current_week): ?>
      <div style="margin-top:16px; padding:16px; background:#f0f7ff; border-radius:12px; border:1px solid rgba(37,99,235,0.15);">
        <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:var(--bright-blue); margin-bottom:6px;">
          <i class="fas fa-calendar-check"></i> Active Week
        </div>
        <div style="font-size:15px; font-weight:600;"><?= htmlspecialchars($current_week['week_label']) ?></div>
        <div style="font-size:13px; color:var(--text-muted); margin-top:2px;">
          <?= date('d M', strtotime($current_week['week_start'])) ?> – <?= date('d M Y', strtotime($current_week['week_end'])) ?>
        </div>
      </div>
      <?php else: ?>
      <div style="margin-top:16px; padding:14px; background:#fff7ed; border-radius:12px; border:1px solid rgba(245,158,11,0.2);">
        <div style="font-size:13px; color:#d97706; font-weight:600;">
          <i class="fas fa-triangle-exclamation"></i>
          No active week. <a href="<?= route('weeks.new') ?>" style="color:var(--bright-blue);">Create one now</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Recent Weeks Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-clock-rotate-left"></i> Recent Weeks</div>
    <a href="<?= route('weeks.index') ?>" class="btn btn-secondary btn-sm">View All</a>
  </div>
  <div class="table-responsive">
    <?php if (count($all_weeks) > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Week</th>
          <th>Period</th>
          <th>Sales</th>
          <th>Purchases</th>
          <th>Profit</th>
          <th>Settlement</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($all_weeks as $w): 
          $profit = $w['week_sales'] - $w['week_purchases'];
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($w['week_label']) ?></strong></td>
          <td style="font-size:13px; color:var(--text-muted);">
            <?= date('d M', strtotime($w['week_start'])) ?> – <?= date('d M', strtotime($w['week_end'])) ?>
          </td>
          <td class="text-success fw-bold">TZS <?= number_format($w['week_sales'], 0) ?></td>
          <td class="text-danger">TZS <?= number_format($w['week_purchases'], 0) ?></td>
          <td class="<?= $profit >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
            TZS <?= number_format(abs($profit), 0) ?> <?= $profit < 0 ? '↓' : '↑' ?>
          </td>
          <td>
            <?php if ($w['has_remains']): ?>
              <span class="badge badge-green"><i class="fas fa-check"></i> Settled</span>
            <?php else: ?>
              <span class="badge badge-amber"><i class="fas fa-clock"></i> Pending</span>
            <?php endif; ?>
          </td>
          <td>
            <a href="<?= route('sales.week', ['week_id' => $w['id']]) ?>" class="btn btn-icon" title="View Sales"><i class="fas fa-eye"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-calendar-xmark"></i>
      <p>No weeks created yet. <a href="<?= route('weeks.new') ?>">Create your first week</a></p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('trendChart').getContext('2d');
const trendData = <?= json_encode($trend) ?>;

const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

new Chart(ctx, {
  type: 'bar',
  data: {
    labels: trendData.map(d => months[d.month - 1] + ' ' + d.year),
    datasets: [
      {
        label: 'Sales',
        data: trendData.map(d => d.sales),
        backgroundColor: 'rgba(37,99,235,0.75)',
        borderRadius: 6,
        borderSkipped: false,
      },
      {
        label: 'Purchases',
        data: trendData.map(d => d.purchases),
        backgroundColor: 'rgba(239,68,68,0.5)',
        borderRadius: 6,
        borderSkipped: false,
      }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { position: 'top', labels: { font: { family: 'DM Sans', size: 12 }, boxRadius: 4 } },
      tooltip: {
        callbacks: {
          label: ctx => 'TZS ' + ctx.raw.toLocaleString()
        }
      }
    },
    scales: {
      y: {
        beginAtZero: true,
        ticks: {
          callback: v => 'TZS ' + (v/1000).toFixed(0) + 'K',
          font: { family: 'DM Sans', size: 11 }
        },
        grid: { color: '#f1f5f9' }
      },
      x: {
        ticks: { font: { family: 'DM Sans', size: 11 } },
        grid: { display: false }
      }
    }
  }
});
</script>

<?php require_once 'includes/footer.php'; ?>
