<?php
session_start();
include 'config.php';
 
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header('Location: index.php?login=true');
    exit();
}
 
if (!isset($_SESSION['user_id'])) {
    die("User ID not found in session.");
}
 
$user_id = intval($_SESSION['user_id']);
$today   = date('Y-m-d');
 
/* ── Cancel Appointment ── */
if (isset($_POST['cancel_id'])) {
    $cancel_id = intval($_POST['cancel_id']);
    $check = $conn->prepare("SELECT status FROM appointments WHERE appointment_id=? AND user_id=?");
    $check->bind_param("ii", $cancel_id, $user_id);
    $check->execute();
    $chk = $check->get_result();
    if ($chk->num_rows > 0) {
        $r = $chk->fetch_assoc();
        if ($r['status'] === 'Pending' || $r['status'] === 'Approved') {
            $upd = $conn->prepare("UPDATE appointments SET status='Cancelled' WHERE appointment_id=?");
            $upd->bind_param("i", $cancel_id);
            $upd->execute();
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* ── Stats ── */
$total_appts    = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE user_id=?");
$total_appts->bind_param("i", $user_id); $total_appts->execute();
$total_count    = $total_appts->get_result()->fetch_assoc()['cnt'];
 
$pending_stmt   = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE user_id=? AND status='Pending'");
$pending_stmt->bind_param("i", $user_id); $pending_stmt->execute();
$pending_count  = $pending_stmt->get_result()->fetch_assoc()['cnt'];
 
$completed_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE user_id=? AND status='Completed'");
$completed_stmt->bind_param("i", $user_id); $completed_stmt->execute();
$completed_count = $completed_stmt->get_result()->fetch_assoc()['cnt'];
 
/* ── Upcoming Appointments ── */
$stmt = $conn->prepare("
    SELECT a.appointment_id, s.name AS service_name,
           CONCAT(d.firstName,' ',d.lastName) AS doctor_name,
           a.appointment_date, a.appointment_time, a.status
    FROM appointments a
    LEFT JOIN services s ON a.service_id = s.service_id
    LEFT JOIN users d ON a.doctor_id = d.user_id
    WHERE a.user_id = ? AND a.appointment_date >= ?
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$result = $stmt->get_result();
 

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SkinMedic — Patient Home</title>
<link rel="stylesheet" href="users_style.css">
<style>
body { display: flex; min-height: 100vh; }
.main { margin-left: 260px; flex: 1; padding: 32px 36px; min-height: 100vh; background: #f5f4f0; }
.topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
.topbar h2 { font-size: 1.4rem; font-weight: 700; color: #1a1f16; }
.date-box { background: #fff; border: 1px solid #e2e6ea; border-radius: 8px; padding: 8px 16px; text-align: right; font-size: 0.8rem; color: #666; }
.date-box strong { display: block; color: #1a1f16; font-size: 0.9rem; }
.status { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
.card { background: #fff; border: 1px solid #e2e6ea; border-radius: 12px; padding: 20px 22px; box-shadow: 0 1px 4px rgba(0,0,0,0.05); }
.card h2 { font-size: 2rem; font-weight: 700; color: #1a1f16; margin-bottom: 4px; }
.card p  { font-size: 0.82rem; color: #8a9080; margin: 0; }
/* ── Welcome Banner ── */
.welcome-banner {
    background: linear-gradient(135deg, #80a833 0%, #5f7f24 100%);
    border-radius: 14px;
    padding: 24px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 22px;
    color: #fff;
    overflow: hidden;
    position: relative;
}
 
.welcome-banner::after {
    content: '';
    position: absolute;
    right: -30px; top: -40px;
    width: 180px; height: 180px;
    background: rgba(255,255,255,0.07);
    border-radius: 50%;
}
 
.welcome-banner::before {
    content: '';
    position: absolute;
    right: 60px; bottom: -60px;
    width: 140px; height: 140px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
}
 
.welcome-banner h3 {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 4px;
}
 
.welcome-banner p {
    font-size: 0.85rem;
    opacity: 0.85;
    margin: 0;
}
 
.welcome-banner img {
    width: 110px;
    opacity: 0.92;
    position: relative;
    z-index: 1;
}
 
.book-now-btn {
    display: inline-block;
    margin-top: 12px;
    background: #fff;
    color: #5f7f24;
    padding: 8px 18px;
    border-radius: 20px;
    font-size: 0.82rem;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
}
.book-now-btn:hover { background: #f0f8e0; }
 
/* ── Stat Cards (reuse .status .card) ── */
.card { position: relative; overflow: hidden; }
.card::before {
    content: attr(data-icon);
    position: absolute;
    right: 14px; top: 12px;
    font-size: 1.6rem;
    opacity: 0.18;
}
 
/* ── Section header ── */
.section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 22px 0 12px;
}
.section-head h3 { font-size: 1rem; font-weight: 600; color: #333; }
.section-head a  {
    font-size: 0.8rem; color: #80a833; text-decoration: none;
    background: #eef4e0; padding: 5px 12px; border-radius: 20px; font-weight: 500;
}
.section-head a:hover { background: #d4e8a0; }
 
/* ── Appointment table ── */
.appt-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
.appt-table th {
    background: #80a833; color: #fff;
    padding: 10px 12px; text-align: left; font-weight: 600;
}
.appt-table td { padding: 10px 12px; border-bottom: 1px solid #eee; }
.appt-table tr:last-child td { border-bottom: none; }
.appt-table tr.clickable-row { cursor: pointer; transition: background 0.15s; }
.appt-table tr.clickable-row:hover td { background: #fafff2; }
 
.pill { display:inline-block; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:600; }
.pill-pending   { background:#fef3c7; color:#92400e; }
.pill-approved  { background:#dcfce7; color:#166534; }
.pill-completed { background:#dbeafe; color:#1e40af; }
.pill-cancelled { background:#fee2e2; color:#991b1b; }
 
.no-data-box {
    text-align: center; padding: 36px;
    color: #aaa; font-size: 0.88rem;
    border: 2px dashed #e5e7eb; border-radius: 10px;
}
 
/* ── Upcoming wrapper card ── */
.table-wrap {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
}
 
/* ── Modal ── */
.modal {
    display: none; position: fixed; z-index: 1000;
    left: 0; top: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    justify-content: center; align-items: center;
}
.modal.open { display: flex; }
.modal-content {
    background: #fff; padding: 26px; width: 420px;
    border-radius: 14px; position: relative;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    animation: popIn 0.22s ease;
}
@keyframes popIn {
    from { opacity:0; transform:scale(0.95) translateY(-8px); }
    to   { opacity:1; transform:scale(1) translateY(0); }
}
.modal-content h3 { margin-bottom: 16px; font-size: 1rem; color: #333; }
.modal-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #f3f3f3; font-size:0.86rem; }
.modal-row:last-of-type { border-bottom: none; }
.modal-row span:first-child { color:#888; font-weight:500; }
.modal-row span:last-child  { color:#333; font-weight:600; }
.close {
    position: absolute; right: 16px; top: 12px;
    font-size: 20px; cursor: pointer; color: #999;
}
.close:hover { color: #333; }
.cancel-btn {
    margin-top: 18px; width: 100%;
    padding: 10px; background: #ef4444;
    color: #fff; border: none; border-radius: 8px;
    font-size: 0.88rem; font-weight: 600; cursor: pointer;
    transition: background 0.2s;
}
.cancel-btn:hover { background: #dc2626; }
</style>
</head>
<body style="background:#f5f4f0;display:flex;min-height:100vh;">
 
<?php include 'sidebar_patient.php'; ?>
 
<div class="main" style="margin-left:260px;flex:1;padding:32px 36px;min-height:100vh;">
 
    <!-- Topbar -->
    <div class="topbar">
        <h2>Home</h2>
        <div class="date-box">
            <p>Today's Date</p>
            <strong><?= date("Y-m-d"); ?></strong>
        </div>
    </div>
 
    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <div>
            <h3>Welcome back, <?= htmlspecialchars($_SESSION['firstName']); ?>! 👋</h3>
            <p>Manage your appointments and stay on top of your skin health.</p>
            <a href="patient_services.php" class="book-now-btn">+ Book Appointment</a>
        </div>
        <img src="skintransparent.png" alt="SkinMedic">
    </div>
 
    <!-- Stat Cards -->
    <section class="status">
        <a href="patient_bookings.php?filter=all" class="card" data-icon="🧾" style="text-decoration:none;color:inherit;display:block;transition:transform 0.18s,box-shadow 0.18s;cursor:pointer;">
            <h2><?= $total_count ?></h2>
            <p>Total Appointments</p>
        </a>
        <a href="patient_bookings.php?filter=Pending" class="card" data-icon="⏳" style="text-decoration:none;color:inherit;display:block;transition:transform 0.18s,box-shadow 0.18s;cursor:pointer;">
            <h2><?= $pending_count ?></h2>
            <p>Pending</p>
        </a>
        <a href="patient_bookings.php?filter=Completed" class="card" data-icon="✅" style="text-decoration:none;color:inherit;display:block;transition:transform 0.18s,box-shadow 0.18s;cursor:pointer;">
            <h2><?= $completed_count ?></h2>
            <p>Completed</p>
        </a>
    </section>
 
    <!-- Upcoming Appointments -->
    <div class="section-head">
        <h3>📅 Your Upcoming Appointments</h3>
        <a href="patient_bookings.php">View All →</a>
    </div>
 
    <div class="table-wrap">
        <?php if ($result->num_rows > 0): ?>
        <table class="appt-table">
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $pillMap = ['Pending'=>'pill-pending','Approved'=>'pill-approved','Completed'=>'pill-completed','Cancelled'=>'pill-cancelled'];
            while ($row = $result->fetch_assoc()):
                $pill = $pillMap[$row['status']] ?? 'pill-pending';
                $doc  = $row['doctor_name'] ? 'Dr. ' . htmlspecialchars($row['doctor_name']) : 'Not Assigned';
            ?>
            <tr class="clickable-row" onclick="openModal(
                '<?= htmlspecialchars($row['service_name'], ENT_QUOTES) ?>',
                '<?= htmlspecialchars($row['doctor_name'],  ENT_QUOTES) ?>',
                '<?= $row['appointment_date'] ?>',
                '<?= $row['appointment_time'] ?>',
                '<?= $row['status'] ?>',
                '<?= $row['appointment_id'] ?>'
            )">
                <td><?= htmlspecialchars($row['service_name']) ?></td>
                <td><?= $doc ?></td>
                <td><?= $row['appointment_date'] ?></td>
                <td><?= $row['appointment_time'] ?></td>
                <td><span class="pill <?= $pill ?>"><?= $row['status'] ?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data-box">
            🗓️ No upcoming appointments.<br>
            <a href="patient_services.php" style="color:#80a833;font-weight:600;">Book one now →</a>
        </div>
        <?php endif; ?>
    </div>
 
</div><!-- /main -->
 
<!-- Modal -->
<div id="bookingModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3>Appointment Details</h3>
        <div class="modal-row"><span>Service</span><span id="modalService"></span></div>
        <div class="modal-row"><span>Doctor</span><span id="modalDoctor"></span></div>
        <div class="modal-row"><span>Date</span><span id="modalDate"></span></div>
        <div class="modal-row"><span>Time</span><span id="modalTime"></span></div>
        <div class="modal-row"><span>Status</span><span id="modalStatus"></span></div>
        <form method="POST" id="cancelForm">
            <input type="hidden" name="cancel_id" id="modalCancelId">
            <button type="submit" class="cancel-btn"
                onclick="return confirm('Are you sure you want to cancel this appointment?');">
                Cancel Appointment
            </button>
        </form>
    </div>
</div>
 
<script>
function openModal(service, doctor, date, time, status, id) {
    document.getElementById('modalService').innerText = service;
    document.getElementById('modalDoctor').innerText  = doctor ? 'Dr. ' + doctor : 'Not Assigned';
    document.getElementById('modalDate').innerText    = date;
    document.getElementById('modalTime').innerText    = time;
    document.getElementById('modalStatus').innerText  = status;
    document.getElementById('modalCancelId').value    = id;
    document.getElementById('cancelForm').style.display =
        (status === 'Completed' || status === 'Cancelled') ? 'none' : 'block';
    document.getElementById('bookingModal').classList.add('open');
}
function closeModal() {
    document.getElementById('bookingModal').classList.remove('open');
}
window.onclick = function(e) {
    if (e.target === document.getElementById('bookingModal')) closeModal();
}
</script>
</body>
</html>