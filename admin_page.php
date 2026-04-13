<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php?login=true');
    exit();
}

// ── Stats ──
$totalPatients  = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='patient'")->fetch_assoc()['c'];
$totalDoctors   = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='doctor'")->fetch_assoc()['c'];
$totalBookings  = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'];
$pendingBooks   = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE status='Pending'")->fetch_assoc()['c'];
$todayBooks     = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE DATE(appointment_date)=CURDATE()")->fetch_assoc()['c'];
$totalRevenue   = $conn->query("SELECT IFNULL(SUM(s.price),0) as r FROM appointments a JOIN services s ON a.service_id=s.service_id WHERE a.status='Completed'")->fetch_assoc()['r'];
$lowStock       = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity <= reorder_level AND quantity > 0")->fetch_assoc()['c'];
$outOfStock     = $conn->query("SELECT COUNT(*) as c FROM products WHERE quantity = 0")->fetch_assoc()['c'];

// ── Popular Services ──
$popServices = $conn->query("
    SELECT s.name, COUNT(a.appointment_id) as bookings
    FROM appointments a
    JOIN services s ON a.service_id = s.service_id
    GROUP BY s.service_id
    ORDER BY bookings DESC
    LIMIT 6
");

$svcLabels = []; 
$svcData = [];
if ($popServices) {
    while ($r = $popServices->fetch_assoc()) {
        $svcLabels[] = $r['name'];
        $svcData[]   = (int)$r['bookings'];
    }
}
if (empty($svcLabels)) { $svcLabels=['No Data']; $svcData=[0]; }

// ── Bookings last 7 days ──
$last7 = $conn->query("
    SELECT DATE(appointment_date) as appointment_date, COUNT(*) as cnt
    FROM appointments
    WHERE DATE(appointment_date) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(appointment_date)
    ORDER BY appointment_date ASC
");

$lineLabels = []; 
$lineData = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $lineLabels[] = date('M d', strtotime($d));
    $lineData[$d] = 0;
}
if ($last7) {
    while ($r = $last7->fetch_assoc()) {
        $lineData[$r['appointment_date']] = (int)$r['cnt'];
    }
}
$lineValues = array_values($lineData);

// ── Stock ──
$stockRows = $conn->query("SELECT product_name, quantity, reorder_level FROM products ORDER BY quantity ASC LIMIT 8");

$stockNames=[]; 
$stockQty=[]; 
$stockReorder=[];
if ($stockRows) {
    while ($r = $stockRows->fetch_assoc()) {
        $stockNames[]   = $r['product_name'];
        $stockQty[]     = (int)$r['quantity'];
        $stockReorder[] = (int)$r['reorder_level'];
    }
}
if (empty($stockNames)) { 
    $stockNames=['No Data']; 
    $stockQty=[0]; 
    $stockReorder=[0]; 
}

// ── Status ──
$statusQ = $conn->query("SELECT status, COUNT(*) as c FROM appointments GROUP BY status");

$donutLabels=[]; 
$donutData=[]; 
$donutColors=[];
$colorMap = ['Pending'=>'#f59e0b','Approved'=>'#80a833','Completed'=>'#3b82f6','Cancelled'=>'#ef4444'];

if ($statusQ) {
    while ($r = $statusQ->fetch_assoc()) {
        $donutLabels[] = $r['status'];
        $donutData[]   = (int)$r['c'];
        $donutColors[] = $colorMap[$r['status']] ?? '#9ca3af';
    }
}
if (empty($donutLabels)) { 
    $donutLabels=['No Data']; 
    $donutData=[1]; 
    $donutColors=['#ccc']; 
}

// ── Recent bookings (FIXED) ──
$recent = $conn->query("
    SELECT a.appointment_id, 
           CONCAT(u.firstName,' ',u.lastName) as patient,
           s.name as service, 
           a.appointment_date, 
           a.status
    FROM appointments a
    JOIN users u ON a.user_id = u.user_id
    JOIN services s ON a.service_id = s.service_id
    ORDER BY a.appointment_date DESC
    LIMIT 8
");
// ── Near expiry products ───────────────────────
$nearExp = $conn->query("
    SELECT p.product_name, l.expiry_date, SUM(l.quantity) as qty
    FROM inventory_logs l 
    JOIN products p ON p.product_id = l.product_id
    WHERE l.type = 'IN' 
      AND l.quantity > 0
      AND l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
    GROUP BY p.product_id, l.expiry_date
    ORDER BY l.expiry_date ASC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — SkinMedic Admin</title>
<link rel="stylesheet" href="users_style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Fraunces:ital,wght@0,700;1,400&display=swap" rel="stylesheet">
<style>
:root {
  --accent:      #80a833;
  --accent2:     #b5d45a;
  --bg:          #f5f4f0;
  --card-bg:     #ffffff;
  --border:      #e8e6e0;
  --text:        #1a1f16;
  --muted:       #7a8070;
}
 
body { background: var(--bg); font-family: 'DM Sans', sans-serif; color: var(--text); display: flex; min-height: 100vh; }
 
.main {
  margin-left: 260px;
  padding: 32px 36px;
  min-height: 100vh;
  flex: 1;
  background: var(--bg);
}
 
/* Topbar */
.topbar {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 32px;
}
 
.page-title { font-family: 'Fraunces', serif; font-size: 30px; color: var(--text); }
.page-sub { font-size: 13px; color: var(--muted); margin-top: 2px; }
 
.date-chip {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 18px;
  text-align: right;
  font-size: 13px;
  color: var(--muted);
}
.date-chip strong { display: block; font-size: 15px; color: var(--text); font-weight: 600; }
 
/* Stat cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 28px;
}
 
.stat-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 20px 22px;
  position: relative;
  overflow: hidden;
  animation: fadeUp 0.4s ease both;
  transition: transform 0.18s, box-shadow 0.18s;
  cursor: pointer;
}
 
.stat-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}
 
.stat-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  background: var(--accent);
  border-radius: 14px 14px 0 0;
}
 
.stat-card.danger::before { background: #ef4444; }
.stat-card.warn::before   { background: #f59e0b; }
.stat-card.blue::before   { background: #3b82f6; }
 
.stat-icon { font-size: 26px; margin-bottom: 10px; }
.stat-value { font-family: 'Fraunces', serif; font-size: 32px; font-weight: 700; line-height: 1; }
.stat-label { font-size: 12px; color: var(--muted); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.8px; }
.stat-sub   { font-size: 12px; color: var(--muted); margin-top: 8px; }
.stat-sub span { color: var(--accent); font-weight: 600; }
 
@keyframes fadeUp {
  from { opacity:0; transform:translateY(14px); }
  to   { opacity:1; transform:translateY(0); }
}
 
/* Cards */
.card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 16px;
  padding: 22px 24px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); 
  transition: all 0.2s ease;
}

/* Hover effect */
.card:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
}
 
.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #111827; /* darker text */
  margin-bottom: 14px;
  
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.card::before {
  content: '';
  display: block;
  height: 4px;
  width: 100%;
  background: linear-gradient(90deg, #80a833, #b5d45a);
  border-radius: 16px 16px 0 0;
  margin: -22px -24px 18px -24px;
}
 
.card-title a {
  font-size: 12px;
  color: var(--accent);
  text-decoration: none;
  font-weight: 400;
}
 
/* Charts grid */
.charts-grid {
  display: grid;
  grid-template-columns: 1.8fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}
 
.charts-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}
 
/* Recent table */
.data-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.data-table th {
  text-align: left;
  padding: 8px 12px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  color: var(--muted);
  border-bottom: 1px solid var(--border);
}
.data-table td {
  padding: 12px;
  border-bottom: 1px solid #f1f5f9;
}

.data-table tr:hover td {
  background: #f9fafb;
}
.data-table tr:last-child td { border-bottom: none; }
 
.badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
}
.badge-pending   { background:#fef3c7; color:#92400e; }
.badge-approved  { background:#dcfce7; color:#166534; }
.badge-completed { background:#dbeafe; color:#1e40af; }
.badge-cancelled { background:#fee2e2; color:#991b1b; }
 
/* Alerts */
.alert-list { list-style: none; }
.alert-list li {
  background: #fafaf8;
  border-radius: 10px;
  padding: 10px 12px;
  margin-bottom: 8px;
  border: 1px solid #eee;
}
.alert-list li:last-child { border-bottom: none; }
.alert-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.alert-dot.red    { background: #ef4444; }
.alert-dot.orange { background: #f59e0b; }
 
.empty-state { text-align:center; color:var(--muted); font-size:13px; padding:20px 0; }

canvas {
  width: 100% !important;
  height: 260px !important;
  margin-top: 10px;
}
 
@media (max-width:1100px) {
  .stats-grid       { grid-template-columns: repeat(2,1fr); }
  .charts-grid      { grid-template-columns: 1fr; }
  .charts-row       { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<?php include 'sidebar_admin.php'; ?>
<div class="main">
  <!-- Topbar -->
  <div class="topbar">
    <div>
      <div class="page-title">Dashboard</div>
      <div class="page-sub">Welcome back, <?= htmlspecialchars($_SESSION['firstName'] ?? 'Admin') ?> 👋</div>
    </div>
    <div class="date-chip">
      Today
      <strong><?= date("l, M d Y") ?></strong>
    </div>
  </div>
 
  <!-- ── STAT CARDS ── -->
  <div class="stats-grid">
    <a href="admin_bookings.php?filter=all" class="stat-card" style="animation-delay:.05s;text-decoration:none;color:inherit;cursor:pointer;">
      <div class="stat-icon">🗓</div>
      <div class="stat-value"><?= $totalBookings ?></div>
      <div class="stat-label">Total Bookings</div>
      <div class="stat-sub">Today: <span><?= $todayBooks ?></span></div>
    </a>
    <a href="admin_bookings.php?filter=Pending" class="stat-card warn" style="animation-delay:.1s;text-decoration:none;color:inherit;cursor:pointer;">
      <div class="stat-icon">⏳</div>
      <div class="stat-value"><?= $pendingBooks ?></div>
      <div class="stat-label">Pending Approval</div>
      <div class="stat-sub">Needs attention</div>
    </a>
    <a href="admin_manage_users.php?tab=patient" class="stat-card blue" style="animation-delay:.15s;text-decoration:none;color:inherit;cursor:pointer;">
      <div class="stat-icon">👥</div>
      <div class="stat-value"><?= $totalPatients ?></div>
      <div class="stat-label">Patients</div>
      <div class="stat-sub">Doctors: <span><?= $totalDoctors ?></span></div>
    </a>
    <a href="admin_bookings.php?filter=Completed" class="stat-card" style="animation-delay:.2s;text-decoration:none;color:inherit;cursor:pointer;">
      <div class="stat-icon">💰</div>
      <div class="stat-value">₱<?= number_format($totalRevenue, 0) ?></div>
      <div class="stat-label">Total Revenue</div>
      <div class="stat-sub">From completed sessions</div>
    </a>
    <a href="admin_inventory.php" class="stat-card danger" style="animation-delay:.25s;grid-column:span 2;text-decoration:none;color:inherit;cursor:pointer;">
      <div class="stat-icon">📦</div>
      <div class="stat-value"><?= $lowStock + $outOfStock ?></div>
      <div class="stat-label">Stock Alerts</div>
      <div class="stat-sub">Low: <span style="color:#f59e0b"><?= $lowStock ?></span> &nbsp;·&nbsp; Out of stock: <span style="color:#ef4444"><?= $outOfStock ?></span></div>
    </a>
    <a href="admin_services.php" class="stat-card blue" style="animation-delay:.3s;grid-column:span 2;text-decoration:none;color:inherit;cursor:pointer;">
      <div class="stat-icon">💆</div>
      <div class="stat-value"><?= count($svcLabels) ?></div>
      <div class="stat-label">Active Services</div>
      <div class="stat-sub">Most popular: <span><?= htmlspecialchars($svcLabels[0] ?? '—') ?></span></div>
    </a>
  </div>
 
  <!-- ── CHARTS ROW 1 ── -->
  <div class="charts-grid" style="margin-bottom:20px;">
    <div class="card">
      <div class="card-title">Bookings — Last 7 Days <a href="admin_bookings.php">View all →</a></div>
      <canvas id="lineChart" height="100"></canvas>
    </div>
    <div class="card">
      <div class="card-title">Booking Status Breakdown</div>
      <canvas id="donutChart" height="200"></canvas>
    </div>
  </div>
 
  <!-- ── CHARTS ROW 2 ── -->
  <div class="charts-row">
    <div class="card">
      <div class="card-title">Most Popular Services</div>
      <canvas id="barChart" height="200"></canvas>
    </div>
    <div class="card">
      <div class="card-title">Product Stock Levels <a href="admin_inventory.php">Manage →</a></div>
      <canvas id="stockChart" height="200"></canvas>
    </div>
  </div>
 
  <!-- ── BOTTOM ROW ── -->
  <div class="charts-row">
    <!-- Recent bookings -->
    <div class="card">
      <div class="card-title">Recent Bookings <a href="admin_bookings.php">View all →</a></div>
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th><th>Patient</th><th>Service</th><th>Date</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
<?php if ($recent && $recent->num_rows > 0): ?>
  <?php while ($row = $recent->fetch_assoc()): ?>
  <tr>
    <td><?= $row['appointment_id'] ?></td>
    <td><?= htmlspecialchars($row['patient']) ?></td>
    <td><?= htmlspecialchars($row['service']) ?></td>
    <td><?= $row['appointment_date'] ?></td>
    <td><?= $row['status'] ?></td>
  </tr>
  <?php endwhile; ?>
<?php else: ?>
<tr>
  <td colspan="5" style="text-align:center;">No bookings found</td>
</tr>
<?php endif; ?>
</tbody>
      </table>
    </div>
 
    <!-- Expiry alerts -->
    <div class="card">
      <div class="card-title">⚠ Near-Expiry Products <a href="admin_inventory.php">Manage →</a></div>
      <?php if ($nearExp && $nearExp->num_rows > 0): ?>
      <ul class="alert-list">
        <?php while ($n = $nearExp->fetch_assoc()):
          $days = (strtotime($n['expiry_date']) - strtotime(date('Y-m-d'))) / 86400;
          $dotCls = $days <= 3 ? 'red' : 'orange';
        ?>
        <li>
          <span class="alert-dot <?= $dotCls ?>"></span>
          <span>
            <strong><?= htmlspecialchars($n['product_name']) ?></strong><br>
            Expires <b><?= $n['expiry_date'] ?></b> &mdash; Qty: <?= $n['qty'] ?>
            <span style="color:<?= $dotCls==='red'?'#ef4444':'#f59e0b' ?>;font-size:11px;">
              (<?= (int)$days ?> days)
            </span>
          </span>
        </li>
        <?php endwhile; ?>
      </ul>
      <?php else: ?>
        <p class="empty-state">✅ No products expiring within 14 days.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

const accent  = '#80a833';
const accent2 = '#b5d45a';

// LINE
new Chart(document.getElementById('lineChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($lineLabels ?? []) ?>,
    datasets: [{
      data: <?= json_encode($lineValues ?? []) ?>,
      borderColor: accent,
      backgroundColor: 'rgba(128,168,51,0.1)',
      fill: true,
      tension: 0.4
    }]
  }
});

// DONUT
new Chart(document.getElementById('donutChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($donutLabels ?? []) ?>,
    datasets: [{
      data: <?= json_encode($donutData ?? []) ?>,
      backgroundColor: <?= json_encode($donutColors ?? []) ?>
    }]
  }
});

// BAR
new Chart(document.getElementById('barChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($svcLabels ?? []) ?>,
    datasets: [{
      data: <?= json_encode($svcData ?? []) ?>,
      backgroundColor: accent2
    }]
  }
});

// STOCK
new Chart(document.getElementById('stockChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($stockNames ?? []) ?>,
    datasets: [{
      data: <?= json_encode($stockQty ?? []) ?>,
      backgroundColor: '#3b82f6'
    }]
  }
});

});
</script>
</body>
</html>
