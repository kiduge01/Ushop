<?php
// includes/header.php
require_once __DIR__ . '/../config/routes.php';
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Uduvi Shop' ?> — Management System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --dark-blue: #0a1628;
    --mid-blue: #112240;
    --accent-blue: #1a3a6b;
    --bright-blue: #2563eb;
    --light-blue: #3b82f6;
    --lighter-blue: #60a5fa;
    --white: #ffffff;
    --off-white: #f0f4f8;
    --bg-main: #f4f7fb;
    --text-dark: #0a1628;
    --text-mid: #4a5568;
    --text-muted: #8899bb;
    --border-light: #e2e8f0;
    --border-dark: rgba(255,255,255,0.08);
    --error: #ef4444;
    --success: #22c55e;
    --warning: #f59e0b;
    --info: #06b6d4;
    --card-shadow: 0 2px 12px rgba(10,22,40,0.08);
    --card-shadow-hover: 0 8px 30px rgba(10,22,40,0.14);
    --sidebar-w: 260px;
  }

  html, body {
    height: 100%;
    background: var(--bg-main);
    font-family: 'DM Sans', sans-serif;
    color: var(--text-dark);
    font-size: 15px;
  }

  /* ===== SIDEBAR ===== */
  .sidebar {
    position: fixed;
    left: 0; top: 0; bottom: 0;
    width: var(--sidebar-w);
    background: var(--dark-blue);
    display: flex;
    flex-direction: column;
    z-index: 100;
    box-shadow: 4px 0 20px rgba(0,0,0,0.2);
  }

  .sidebar::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse 100% 40% at 50% 0%, rgba(37,99,235,0.15) 0%, transparent 70%),
      linear-gradient(180deg, #0a1628 0%, #0d1f3c 100%);
    pointer-events: none;
  }

  .sidebar-brand {
    padding: 28px 24px 24px;
    border-bottom: 1px solid var(--border-dark);
    position: relative;
  }

  .sidebar-logo {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .logo-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, var(--bright-blue), #1d4ed8);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 16px rgba(37,99,235,0.4);
  }

  .logo-icon i { font-size: 20px; color: white; }

  .logo-text {
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    font-weight: 800;
    color: var(--white);
    line-height: 1.1;
  }

  .logo-text span { color: var(--lighter-blue); }

  .logo-sub {
    font-size: 10px;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 500;
  }

  /* Nav */
  .sidebar-nav {
    flex: 1;
    padding: 20px 12px;
    overflow-y: auto;
    position: relative;
  }

  .nav-section-label {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    color: rgba(136,153,187,0.5);
    padding: 0 12px;
    margin: 16px 0 8px;
  }

  .nav-section-label:first-child { margin-top: 0; }

  .nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    color: rgba(136,153,187,0.8);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
    position: relative;
    margin-bottom: 2px;
  }

  .nav-item i {
    width: 20px;
    text-align: center;
    font-size: 15px;
    flex-shrink: 0;
  }

  .nav-item:hover {
    background: rgba(37,99,235,0.1);
    color: var(--white);
  }

  .nav-item.active {
    background: linear-gradient(135deg, rgba(37,99,235,0.25), rgba(37,99,235,0.1));
    color: var(--white);
    border: 1px solid rgba(37,99,235,0.25);
  }

  .nav-item.active i { color: var(--lighter-blue); }

  .nav-item.active::before {
    content: '';
    position: absolute;
    left: 0; top: 25%; bottom: 25%;
    width: 3px;
    background: var(--bright-blue);
    border-radius: 0 3px 3px 0;
  }

  /* Sidebar footer */
  .sidebar-footer {
    padding: 16px 12px;
    border-top: 1px solid var(--border-dark);
    position: relative;
  }

  .user-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    background: rgba(255,255,255,0.04);
    border: 1px solid var(--border-dark);
    margin-bottom: 8px;
  }

  .user-avatar {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, var(--accent-blue), var(--bright-blue));
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    color: white;
    font-weight: 700;
    flex-shrink: 0;
  }

  .user-name {
    font-size: 13px;
    font-weight: 600;
    color: var(--white);
    line-height: 1.3;
  }

  .user-role {
    font-size: 11px;
    color: var(--text-muted);
  }

  .btn-logout {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 10px;
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.2);
    border-radius: 10px;
    color: #fca5a5;
    font-size: 13px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s;
  }

  .btn-logout:hover {
    background: rgba(239,68,68,0.2);
    color: #f87171;
  }

  /* ===== MAIN CONTENT ===== */
  .main-content {
    margin-left: var(--sidebar-w);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
  }

  /* Topbar */
  .topbar {
    background: var(--white);
    border-bottom: 1px solid var(--border-light);
    padding: 0 32px;
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 50;
    box-shadow: 0 1px 8px rgba(10,22,40,0.06);
  }

  .topbar-title {
    font-size: 22px;
    font-weight: 700;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .topbar-title i {
    color: var(--bright-blue);
    font-size: 20px;
  }

  .topbar-right {
    display: flex;
    align-items: center;
    gap: 20px;
  }

  .topbar-date {
    font-size: 13px;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 6px;
  }

  /* Page body */
  .page-body {
    flex: 1;
    padding: 32px;
    max-width: 1400px;
    width: 100%;
  }

  /* ===== CARDS ===== */
  .card {
    background: var(--white);
    border-radius: 16px;
    border: 1px solid var(--border-light);
    box-shadow: var(--card-shadow);
    overflow: hidden;
  }

  .card-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .card-title {
    font-size: 16px;
    font-weight: 700;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .card-title i { color: var(--bright-blue); }

  .card-body { padding: 24px; }

  /* ===== STAT CARDS ===== */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 28px;
  }

  .stat-card {
    background: var(--white);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--border-light);
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: flex-start;
    gap: 16px;
    transition: all 0.2s;
    position: relative;
    overflow: hidden;
  }

  .stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
  }

  .stat-card.blue::before { background: linear-gradient(90deg, var(--bright-blue), var(--lighter-blue)); }
  .stat-card.green::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
  .stat-card.amber::before { background: linear-gradient(90deg, #f59e0b, #fcd34d); }
  .stat-card.red::before { background: linear-gradient(90deg, #ef4444, #f87171); }
  .stat-card.indigo::before { background: linear-gradient(90deg, #6366f1, #818cf8); }
  .stat-card.teal::before { background: linear-gradient(90deg, #14b8a6, #2dd4bf); }

  .stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
  }

  .stat-card.blue .stat-icon { background: rgba(37,99,235,0.1); color: var(--bright-blue); }
  .stat-card.green .stat-icon { background: rgba(34,197,94,0.1); color: #22c55e; }
  .stat-card.amber .stat-icon { background: rgba(245,158,11,0.1); color: #f59e0b; }
  .stat-card.red .stat-icon { background: rgba(239,68,68,0.1); color: #ef4444; }
  .stat-card.indigo .stat-icon { background: rgba(99,102,241,0.1); color: #6366f1; }
  .stat-card.teal .stat-icon { background: rgba(20,184,166,0.1); color: #14b8a6; }

  .stat-info { flex: 1; }

  .stat-label {
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: var(--text-muted);
    margin-bottom: 6px;
  }

  .stat-value {
    font-size: 26px;
    font-weight: 700;
    color: var(--text-dark);
    line-height: 1;
    margin-bottom: 4px;
  }

  .stat-sub {
    font-size: 12px;
    color: var(--text-muted);
  }

  /* ===== TABLE ===== */
  .table-responsive { overflow-x: auto; }

  table {
    width: 100%;
    border-collapse: collapse;
  }

  thead th {
    background: #f8fafc;
    padding: 12px 16px;
    text-align: left;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: var(--text-muted);
    border-bottom: 1px solid var(--border-light);
    white-space: nowrap;
  }

  tbody td {
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 14px;
    color: var(--text-dark);
    vertical-align: middle;
  }

  tbody tr:last-child td { border-bottom: none; }

  tbody tr:hover td { background: #f8fafc; }

  /* ===== BADGES ===== */
  .badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
  }

  .badge-blue { background: rgba(37,99,235,0.1); color: var(--bright-blue); }
  .badge-green { background: rgba(34,197,94,0.1); color: #16a34a; }
  .badge-amber { background: rgba(245,158,11,0.1); color: #d97706; }
  .badge-red { background: rgba(239,68,68,0.1); color: #dc2626; }
  .badge-indigo { background: rgba(99,102,241,0.1); color: #4f46e5; }
  .badge-teal { background: rgba(20,184,166,0.1); color: #0d9488; }

  /* ===== BUTTONS ===== */
  .btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    border: none;
    transition: all 0.2s;
  }

  .btn-primary {
    background: linear-gradient(135deg, var(--bright-blue), #1d4ed8);
    color: white;
    box-shadow: 0 4px 14px rgba(37,99,235,0.3);
  }

  .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(37,99,235,0.4); }

  .btn-secondary {
    background: var(--off-white);
    color: var(--text-dark);
    border: 1px solid var(--border-light);
  }

  .btn-secondary:hover { background: #e2e8f0; }

  .btn-success {
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: white;
    box-shadow: 0 4px 14px rgba(34,197,94,0.25);
  }

  .btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
  }

  .btn-sm { padding: 6px 12px; font-size: 13px; }

  .btn-icon {
    width: 34px;
    height: 34px;
    padding: 0;
    justify-content: center;
    border-radius: 8px;
    background: var(--off-white);
    color: var(--text-mid);
    border: 1px solid var(--border-light);
  }

  .btn-icon:hover { background: #e2e8f0; }

  /* ===== FORMS ===== */
  .form-group { margin-bottom: 20px; }

  .form-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-mid);
    margin-bottom: 6px;
  }

  .form-control {
    width: 100%;
    padding: 11px 14px;
    border: 1.5px solid var(--border-light);
    border-radius: 10px;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    color: var(--text-dark);
    background: var(--white);
    transition: all 0.2s;
    outline: none;
  }

  .form-control:focus {
    border-color: var(--bright-blue);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
  }

  select.form-control { cursor: pointer; }

  textarea.form-control { resize: vertical; min-height: 80px; }

  /* Grid layouts */
  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
  .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
  .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }

  /* Alerts */
  .alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-size: 14px;
  }

  .alert-success { background: rgba(34,197,94,0.08); border: 1px solid rgba(34,197,94,0.25); color: #16a34a; }
  .alert-error { background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.25); color: #dc2626; }
  .alert-info { background: rgba(37,99,235,0.08); border: 1px solid rgba(37,99,235,0.2); color: var(--bright-blue); }
  .alert-warning { background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.25); color: #d97706; }

  /* Tabs */
  .tabs {
    display: flex;
    gap: 4px;
    background: var(--off-white);
    padding: 4px;
    border-radius: 12px;
    margin-bottom: 24px;
    border: 1px solid var(--border-light);
  }

  .tab-btn {
    flex: 1;
    padding: 9px 16px;
    border-radius: 8px;
    font-size: 13.5px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    background: transparent;
    color: var(--text-muted);
    font-family: 'DM Sans', sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    transition: all 0.2s;
  }

  .tab-btn.active {
    background: var(--white);
    color: var(--bright-blue);
    box-shadow: 0 2px 8px rgba(10,22,40,0.1);
  }

  /* Empty state */
  .empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-muted);
  }

  .empty-state i {
    font-size: 48px;
    margin-bottom: 16px;
    opacity: 0.4;
  }

  .empty-state p { font-size: 15px; }

  /* Currency */
  .currency { font-family: 'DM Sans', sans-serif; }

  /* Amount colors */
  .text-success { color: #16a34a; }
  .text-danger { color: #dc2626; }
  .text-warning { color: #d97706; }
  .text-blue { color: var(--bright-blue); }
  .text-muted { color: var(--text-muted); }
  .fw-bold { font-weight: 700; }

  /* Modal */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(10,22,40,0.6);
    z-index: 1000;
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
  }

  .modal-overlay.open { display: flex; }

  .modal {
    background: var(--white);
    border-radius: 20px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 40px 80px rgba(0,0,0,0.3);
    animation: modalIn 0.3s cubic-bezier(0.22,1,0.36,1);
  }

  @keyframes modalIn {
    from { opacity: 0; transform: scale(0.95) translateY(20px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
  }

  .modal-header {
    padding: 24px 28px 20px;
    border-bottom: 1px solid var(--border-light);
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .modal-title {
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .modal-title i { color: var(--bright-blue); }

  .modal-close {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: var(--off-white);
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-muted);
    transition: all 0.2s;
  }

  .modal-close:hover { background: #e2e8f0; color: var(--text-dark); }

  .modal-body { padding: 24px 28px; }
  .modal-footer { padding: 16px 28px 24px; display: flex; gap: 10px; justify-content: flex-end; }

  /* Responsive */
  @media (max-width: 900px) {
    .sidebar { transform: translateX(-100%); transition: transform 0.3s; }
    .sidebar.open { transform: translateX(0); }
    .main-content { margin-left: 0; }
    .grid-3, .grid-4 { grid-template-columns: 1fr 1fr; }
  }

  @media (max-width: 600px) {
    .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
    .page-body { padding: 20px 16px; }
    .topbar { padding: 0 16px; }
  }
</style>

<nav class="sidebar" id="sidebar">
  <div style="position:relative; z-index:1; display:flex; flex-direction:column; height:100%;">
    <div class="sidebar-brand">
      <div class="sidebar-logo">
        <div class="logo-icon"><i class="fas fa-store"></i></div>
        <div>
          <div class="logo-text">Uduvi <span>Shop</span></div>
          <div class="logo-sub">Management System</div>
        </div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section-label">Overview</div>
      <a href="<?= route('dashboard') ?>" class="nav-item <?= $current_page === 'dashboard' ? 'active' : '' ?>">
        <i class="fas fa-chart-pie"></i> Dashboard
      </a>

      <div class="nav-section-label">Weekly Operations</div>
      <a href="<?= route('weeks.index') ?>" class="nav-item <?= $current_page === 'weeks' ? 'active' : '' ?>">
        <i class="fas fa-calendar-week"></i> Manage Weeks
      </a>
      <a href="<?= route('sales.index') ?>" class="nav-item <?= $current_page === 'sales' ? 'active' : '' ?>">
        <i class="fas fa-arrow-trend-up"></i> Sales
      </a>
      <a href="<?= route('purchases.index') ?>" class="nav-item <?= $current_page === 'purchases' ? 'active' : '' ?>">
        <i class="fas fa-cart-shopping"></i> Purchases
      </a>
      <a href="<?= route('expenses.index') ?>" class="nav-item <?= $current_page === 'expenses' ? 'active' : '' ?>">
        <i class="fas fa-money-bill-1-wave"></i> Expenses
      </a>

      <div class="nav-section-label">End of Week</div>
      <a href="<?= route('remains.index') ?>" class="nav-item <?= $current_page === 'remains' ? 'active' : '' ?>">
        <i class="fas fa-scale-balanced"></i> Remains & Settlement
      </a>

      <div class="nav-section-label">Reports</div>
      <a href="<?= route('monthly.index') ?>" class="nav-item <?= $current_page === 'monthly' ? 'active' : '' ?>">
        <i class="fas fa-chart-bar"></i> Monthly Revenue
      </a>
      <a href="<?= route('reports.index') ?>" class="nav-item <?= $current_page === 'reports' ? 'active' : '' ?>">
        <i class="fas fa-file-invoice"></i> Reports
      </a>

      <div class="nav-section-label">Settings</div>
      <a href="<?= route('settings') ?>" class="nav-item <?= $current_page === 'settings' ? 'active' : '' ?>">
        <i class="fas fa-gear"></i> Settings
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="user-info">
        <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1)) ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
          <div class="user-role">Shop Manager</div>
        </div>
      </div>
      <a href="<?= route('logout') ?>" class="btn-logout">
        <i class="fas fa-right-from-bracket"></i> Sign Out
      </a>
    </div>
  </div>
</nav>

<div class="main-content">
  <div class="topbar">
    <div class="topbar-title">
      <i class="<?= $page_icon ?? 'fas fa-home' ?>"></i>
      <?= $page_title ?? 'Dashboard' ?>
    </div>
    <div class="topbar-right">
      <div class="topbar-date">
        <i class="fas fa-calendar"></i>
        <?= date('D, d M Y') ?>
      </div>
    </div>
  </div>
  <div class="page-body">
