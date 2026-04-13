<?php
session_start();
include 'config.php';
 
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header('Location: index.php?login=true');
    exit();
}
 
$today = date('Y-m-d');
 
/* ── Stats ── */
$new_bookings    = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status='Pending'")->fetch_assoc()['cnt'];
$today_sessions  = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE appointment_date='$today' AND status IN ('Approved','Completed')")->fetch_assoc()['cnt'];
$total_services  = $conn->query("SELECT COUNT(*) AS cnt FROM services WHERE status='available'")->fetch_assoc()['cnt'];
$completed_today = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE appointment_date='$today' AND status='Completed'")->fetch_assoc()['cnt'];
 
/* ── Upcoming appointments (next 7 days) ── */
$upcoming = $conn->query("
    SELECT a.appointment_date, a.appointment_time, a.status,
           s.name AS service_name,
           CONCAT(u.firstName,' ',u.lastName) AS patient_name
    FROM appointments a
    LEFT JOIN services s ON a.service_id = s.service_id
    LEFT JOIN users    u ON a.user_id    = u.user_id
    WHERE a.appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 10
");
 
/* ── NOTIFICATIONS: Low Stock ── */
$low_stock = $conn->query("
    SELECT product_name, quantity, reorder_level
    FROM products
    WHERE quantity <= reorder_level AND quantity > 0
    ORDER BY quantity ASC
");
 
/* ── NOTIFICATIONS: Out of Stock ── */
$out_of_stock = $conn->query("
    SELECT product_name
    FROM products
    WHERE quantity = 0
");
 
/* ── NOTIFICATIONS: Near Expiry (within 7 days) ── */
$near_expiry = $conn->query("
    SELECT p.product_name, l.expiry_date,
           DATEDIFF(l.expiry_date, CURDATE()) AS days_left,
           SUM(l.quantity) AS total_qty
    FROM inventory_logs l
    JOIN products p ON p.product_id = l.product_id
    WHERE l.type='IN' AND l.quantity > 0
      AND l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    GROUP BY p.product_id, l.expiry_date
    ORDER BY l.expiry_date ASC
");
 
/* ── Collect all notifications ── */
$notifications = [];
 
if ($out_of_stock && $out_of_stock->num_rows > 0) {
    while ($r = $out_of_stock->fetch_assoc()) {
        $notifications[] = ['type'=>'danger', 'icon'=>'❌', 'msg'=> htmlspecialchars($r['product_name']) . ' is OUT OF STOCK — reorder immediately'];
    }
}
if ($low_stock && $low_stock->num_rows > 0) {
    while ($r = $low_stock->fetch_assoc()) {
        $notifications[] = ['type'=>'warning', 'icon'=>'⚠️', 'msg'=> htmlspecialchars($r['product_name']) . ' is low — only ' . $r['quantity'] . ' left (reorder at ' . $r['reorder_level'] . ')'];
    }
}
if ($near_expiry && $near_expiry->num_rows > 0) {
    while ($r = $near_expiry->fetch_assoc()) {
        $d = (int)$r['days_left'];
        $label = $d === 0 ? 'expires TODAY' : "expires in {$d} day" . ($d > 1 ? 's' : '');
        $notifications[] = ['type'=>'expiry', 'icon'=>'🕐', 'msg'=> htmlspecialchars($r['product_name']) . ' — ' . $label . ' (Qty: ' . $r['total_qty'] . ', Exp: ' . $r['expiry_date'] . ')'];
    }
}
 
$notif_count = count($notifications);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SkinMedic — Staff Dashboard</title>
<link rel="stylesheet" href="users_style.css">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ══════════════════════════════
   CSS Variables & Reset
══════════════════════════════ */
:root {
    --green:       #80a833;
    --green-dark:  #5f7f24;
    --green-light: #eef4e0;
    --green-mid:   #c8dfa0;
    --bg:          #f3f5f0;
    --surface:     #ffffff;
    --border:      #e2e8d8;
    --text:        #1e2a14;
    --text-mid:    #4a5e30;
    --text-soft:   #7a8f60;
    --orange:      #f59e0b;
    --red:         #ef4444;
    --blue:        #3b82f6;
    --shadow-sm:   0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
    --shadow-md:   0 4px 12px rgba(0,0,0,0.08);
    --shadow-lg:   0 10px 30px rgba(0,0,0,0.12);
    --radius:      14px;
    --radius-sm:   8px;
}
 
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
/* ══════════════════════════════
   Main Layout
══════════════════════════════ */
.main {
    font-family: 'Outfit', sans-serif;
    background: var(--bg);
    min-height: 100vh;
    padding: 28px 32px;
    color: var(--text);
}
 
/* ══════════════════════════════
   Top Bar
══════════════════════════════ */
.dash-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
    gap: 16px;
}
 
.dash-topbar-left h1 {
    font-size: 1.65rem;
    font-weight: 700;
    color: var(--text);
    letter-spacing: -0.5px;
    line-height: 1.1;
}
 
.dash-topbar-left .greeting {
    font-size: 0.85rem;
    color: var(--text-soft);
    font-weight: 400;
    margin-top: 2px;
}
 
.dash-topbar-right {
    display: flex;
    align-items: center;
    gap: 14px;
}
 
.date-chip {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 30px;
    padding: 7px 16px;
    font-size: 0.82rem;
    font-family: 'DM Mono', monospace;
    color: var(--text-mid);
    font-weight: 500;
    box-shadow: var(--shadow-sm);
}
 
/* ══════════════════════════════
   Notification Bell
══════════════════════════════ */
.notif-wrapper {
    position: relative;
}
 
.notif-bell {
    width: 42px;
    height: 42px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1.1rem;
    box-shadow: var(--shadow-sm);
    transition: box-shadow 0.2s, transform 0.2s;
    position: relative;
    user-select: none;
}
 
.notif-bell:hover {
    box-shadow: var(--shadow-md);
    transform: scale(1.05);
}
 
.notif-bell.has-alerts {
    animation: bellRing 1.2s ease-in-out 0.5s 3;
}
 
@keyframes bellRing {
    0%,100% { transform: rotate(0deg); }
    15%      { transform: rotate(12deg); }
    30%      { transform: rotate(-10deg); }
    45%      { transform: rotate(8deg); }
    60%      { transform: rotate(-6deg); }
    75%      { transform: rotate(4deg); }
}
 
.notif-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: var(--red);
    color: #fff;
    font-size: 0.65rem;
    font-weight: 700;
    font-family: 'Outfit', sans-serif;
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
    border: 2px solid var(--bg);
    line-height: 1;
}
 
/* ── Dropdown Panel ── */
.notif-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 360px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-lg);
    z-index: 999;
    overflow: hidden;
    animation: dropDown 0.2s ease-out;
}
 
@keyframes dropDown {
    from { opacity: 0; transform: translateY(-8px); }
    to   { opacity: 1; transform: translateY(0); }
}
 
.notif-dropdown.open { display: block; }
 
.notif-header {
    padding: 14px 18px 10px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
 
.notif-header span {
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--text);
}
 
.notif-header small {
    font-size: 0.75rem;
    color: var(--text-soft);
}
 
.notif-list {
    max-height: 340px;
    overflow-y: auto;
}
 
.notif-item {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 11px 18px;
    border-bottom: 1px solid #f0f4e8;
    transition: background 0.15s;
}
 
.notif-item:last-child { border-bottom: none; }
.notif-item:hover { background: #fafdf5; }
 
.notif-icon {
    font-size: 1rem;
    margin-top: 1px;
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
 
.notif-item.danger  .notif-icon { background: #fee2e2; }
.notif-item.warning .notif-icon { background: #fef3c7; }
.notif-item.expiry  .notif-icon { background: #dbeafe; }
 
.notif-text {
    font-size: 0.81rem;
    color: var(--text-mid);
    line-height: 1.45;
}
 
.notif-empty {
    padding: 24px 18px;
    text-align: center;
    font-size: 0.85rem;
    color: var(--text-soft);
}
 
.notif-footer {
    padding: 10px 18px;
    border-top: 1px solid var(--border);
    text-align: center;
}
 
.notif-footer a {
    font-size: 0.8rem;
    color: var(--green);
    text-decoration: none;
    font-weight: 500;
}
 
.notif-footer a:hover { text-decoration: underline; }
 
/* ══════════════════════════════
   Stat Cards
══════════════════════════════ */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
 
.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    box-shadow: var(--shadow-sm);
    position: relative;
    overflow: hidden;
    transition: box-shadow 0.2s, transform 0.2s;
    animation: fadeUp 0.4s ease both;
}
 
.stat-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}
 
.stat-card:nth-child(1) { animation-delay: 0.05s; }
.stat-card:nth-child(2) { animation-delay: 0.10s; }
.stat-card:nth-child(3) { animation-delay: 0.15s; }
.stat-card:nth-child(4) { animation-delay: 0.20s; }
 
@keyframes fadeUp {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: translateY(0); }
}
 
.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: var(--radius) var(--radius) 0 0;
}
 
.stat-card.green::before  { background: var(--green); }
.stat-card.orange::before { background: var(--orange); }
.stat-card.blue::before   { background: var(--blue); }
.stat-card.teal::before   { background: #14b8a6; }
 
.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
 
.stat-label {
    font-size: 0.78rem;
    font-weight: 500;
    color: var(--text-soft);
    text-transform: uppercase;
    letter-spacing: 0.6px;
}
 
.stat-emoji {
    font-size: 1.2rem;
    width: 36px;
    height: 36px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
}
 
.stat-card.green  .stat-emoji { background: var(--green-light); }
.stat-card.orange .stat-emoji { background: #fef3c7; }
.stat-card.blue   .stat-emoji { background: #eff6ff; }
.stat-card.teal   .stat-emoji { background: #f0fdfa; }
 
.stat-number {
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--text);
    line-height: 1;
    font-family: 'DM Mono', monospace;
}
 
.stat-sub {
    font-size: 0.75rem;
    color: var(--text-soft);
}
 
/* ══════════════════════════════
   Bottom Section
══════════════════════════════ */
.dash-bottom {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 20px;
    animation: fadeUp 0.4s ease 0.25s both;
}
 
/* ── Appointments Table Card ── */
.table-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}
 
.card-header {
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
 
.card-header h3 {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--text);
}
 
.view-all-btn {
    font-size: 0.78rem;
    color: var(--green);
    background: var(--green-light);
    border: none;
    border-radius: 20px;
    padding: 5px 13px;
    cursor: pointer;
    font-family: 'Outfit', sans-serif;
    font-weight: 500;
    transition: background 0.2s;
    text-decoration: none;
}
 
.view-all-btn:hover { background: var(--green-mid); }
 
.appt-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.83rem;
}
 
.appt-table th {
    background: #f8faf3;
    color: var(--text-soft);
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.72rem;
    letter-spacing: 0.5px;
    padding: 10px 14px;
    text-align: left;
    border-bottom: 1px solid var(--border);
}
 
.appt-table td {
    padding: 11px 14px;
    border-bottom: 1px solid #f3f6ec;
    color: var(--text);
    vertical-align: middle;
}
 
.appt-table tr:last-child td { border-bottom: none; }
.appt-table tr:hover td { background: #fafdf5; }
 
.status-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.3px;
}
 
.pill-pending   { background: #fef3c7; color: #92400e; }
.pill-approved  { background: #dcfce7; color: #166534; }
.pill-completed { background: #dbeafe; color: #1e40af; }
.pill-cancelled { background: #fee2e2; color: #991b1b; }
 
.no-data {
    text-align: center;
    padding: 36px;
    color: var(--text-soft);
    font-size: 0.85rem;
}
 
/* ── Quick Links Card ── */
.quick-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    height: fit-content;
}
 
.quick-links {
    padding: 10px 14px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
 
.quick-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: var(--radius-sm);
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--text-mid);
    background: var(--bg);
    border: 1px solid var(--border);
    transition: all 0.18s;
}
 
.quick-link:hover {
    background: var(--green-light);
    border-color: var(--green-mid);
    color: var(--green-dark);
    transform: translateX(3px);
}
 
.quick-link-icon {
    font-size: 1.1rem;
    width: 32px;
    height: 32px;
    background: var(--surface);
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: var(--shadow-sm);
}
 
/* ══════════════════════════════
   Alert Banner (top of page if critical)
══════════════════════════════ */
.alert-banner {
    background: #fff7ed;
    border: 1px solid #fed7aa;
    border-left: 4px solid var(--orange);
    border-radius: var(--radius-sm);
    padding: 11px 16px;
    margin-bottom: 20px;
    font-size: 0.83rem;
    color: #92400e;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: fadeUp 0.3s ease both;
}
 
.alert-banner.danger {
    background: #fff1f1;
    border-color: #fca5a5;
    border-left-color: var(--red);
    color: #7f1d1d;
}
 
/* ══════════════════════════════
   Responsive
══════════════════════════════ */
@media (max-width: 1100px) {
    .stats-grid  { grid-template-columns: repeat(2, 1fr); }
    .dash-bottom { grid-template-columns: 1fr; }
}
 
@media (max-width: 600px) {
    .main { padding: 16px; }
    .stats-grid { grid-template-columns: 1fr 1fr; }
    .notif-dropdown { width: 300px; right: -60px; }
}
</style>
</head>
<body>
 
<?php include 'sidebar_staff.php'; ?>
 
<div class="main">
 
    <!-- ── Top Bar ── -->
    <div class="dash-topbar">
        <div class="dash-topbar-left">
            <h1>Home</h1>
            <p class="greeting">Welcome back — here's what's happening today.</p>
        </div>
        <div class="dash-topbar-right">
            <div class="date-chip">📅 <?= date("D, M j Y") ?></div>
 
            <!-- Notification Bell -->
            <div class="notif-wrapper">
                <div class="notif-bell <?= $notif_count > 0 ? 'has-alerts' : '' ?>"
                     onclick="toggleNotif()" id="notifBell" title="Notifications">
                    🔔
                    <?php if ($notif_count > 0): ?>
                        <span class="notif-badge"><?= $notif_count > 9 ? '9+' : $notif_count ?></span>
                    <?php endif; ?>
                </div>
 
                <div class="notif-dropdown" id="notifDropdown">
                    <div class="notif-header">
                        <span>🔔 Alerts</span>
                        <small><?= $notif_count ?> notification<?= $notif_count !== 1 ? 's' : '' ?></small>
                    </div>
                    <div class="notif-list">
                        <?php if ($notif_count === 0): ?>
                            <div class="notif-empty">✅ All good — no alerts right now.</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $n): ?>
                                <div class="notif-item <?= $n['type'] ?>">
                                    <div class="notif-icon"><?= $n['icon'] ?></div>
                                    <div class="notif-text"><?= $n['msg'] ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="notif-footer">
                        <a href="staff_inventory.php">Go to Inventory →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
 
    <!-- ── Critical Alert Banners ── -->
    <?php
    $out_of_stock->data_seek(0);
    if ($out_of_stock->num_rows > 0):
        $names = [];
        while ($r = $out_of_stock->fetch_assoc()) $names[] = htmlspecialchars($r['product_name']);
    ?>
    <div class="alert-banner danger">
        ❌ <strong>Out of Stock:</strong> <?= implode(', ', $names) ?> — reorder immediately.
    </div>
    <?php endif; ?>
 
    <?php
    $near_expiry->data_seek(0);
    if ($near_expiry->num_rows > 0):
        $exp_names = [];
        while ($r = $near_expiry->fetch_assoc()) $exp_names[] = htmlspecialchars($r['product_name']);
    ?>
    <div class="alert-banner">
        🕐 <strong>Expiring soon:</strong> <?= implode(', ', $exp_names) ?> — check inventory.
    </div>
    <?php endif; ?>
 
    <!-- ── Stat Cards ── -->
    <div class="stats-grid">
        <a href="staff_bookings.php?filter=Pending" class="stat-card green" style="text-decoration:none;color:inherit;">
            <div class="stat-top">
                <span class="stat-label">Pending Bookings</span>
                <div class="stat-emoji">🧾</div>
            </div>
            <div class="stat-number"><?= $new_bookings ?></div>
            <div class="stat-sub">Awaiting approval</div>
        </a>
        <a href="staff_bookings.php?filter=all" class="stat-card orange" style="text-decoration:none;color:inherit;">
            <div class="stat-top">
                <span class="stat-label">Today's Sessions</span>
                <div class="stat-emoji">📋</div>
            </div>
            <div class="stat-number"><?= $today_sessions ?></div>
            <div class="stat-sub">Approved + Completed today</div>
        </a>
        <a href="staff_bookings.php?filter=Completed" class="stat-card blue" style="text-decoration:none;color:inherit;">
            <div class="stat-top">
                <span class="stat-label">Completed Today</span>
                <div class="stat-emoji">✅</div>
            </div>
            <div class="stat-number"><?= $completed_today ?></div>
            <div class="stat-sub">Finished appointments</div>
        </a>
        <a href="staff_services.php" class="stat-card teal" style="text-decoration:none;color:inherit;">
            <div class="stat-top">
                <span class="stat-label">Active Services</span>
                <div class="stat-emoji">💆</div>
            </div>
            <div class="stat-number"><?= $total_services ?></div>
            <div class="stat-sub">Available to book</div>
        </a>
    </div>
 
    <!-- ── Bottom: Table + Quick Links ── -->
    <div class="dash-bottom">
 
        <!-- Upcoming Appointments -->
        <div class="table-card">
            <div class="card-header">
                <h3>📅 Upcoming Appointments — Next 7 Days</h3>
                <a href="staff_bookings.php" class="view-all-btn">View All →</a>
            </div>
            <?php if ($upcoming && $upcoming->num_rows > 0): ?>
            <table class="appt-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Service</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $upcoming->fetch_assoc()):
                    $pillMap = [
                        'Pending'   => 'pill-pending',
                        'Approved'  => 'pill-approved',
                        'Completed' => 'pill-completed',
                        'Cancelled' => 'pill-cancelled',
                    ];
                    $pill = $pillMap[$row['status']] ?? 'pill-pending';
                ?>
                <tr>
                    <td><?= $row['appointment_date'] ?></td>
                    <td><?= date("g:i A", strtotime($row['appointment_time'])) ?></td>
                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                    <td><?= htmlspecialchars($row['service_name']) ?></td>
                    <td><span class="status-pill <?= $pill ?>"><?= $row['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="no-data">🗓️ No upcoming appointments in the next 7 days.</div>
            <?php endif; ?>
        </div>
 
      
 
    </div>
</div>
 
<script>
function toggleNotif() {
    const dd = document.getElementById('notifDropdown');
    dd.classList.toggle('open');
}
 
// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const wrapper = document.querySelector('.notif-wrapper');
    if (!wrapper.contains(e.target)) {
        document.getElementById('notifDropdown').classList.remove('open');
    }
});
</script>
 
</body>
</html>