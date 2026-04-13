<?php
session_start();
include 'config.php';
 
if (!isset($_SESSION['role']) ||
   ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'staff')) {
    header('Location: index.php');
    exit();
}
 
/* =========================================
AUTO COMPLETE + FIFO INVENTORY DEDUCTION
========================================= */
$appointments = $conn->query("
    SELECT appointment_id, service_id
    FROM appointments
    WHERE status = 'Approved'
    AND TIMESTAMP(appointment_date, appointment_time) <= (NOW() - INTERVAL 1 HOUR)
");
 
while ($appt = $appointments->fetch_assoc()) {
    $appointment_id = $appt['appointment_id'];
    $service_id     = $appt['service_id'];
 
    $conn->query("UPDATE appointments SET status='Completed' WHERE appointment_id=$appointment_id");
 
    // Only deduct once
    $check = $conn->query("SELECT * FROM inventory_logs WHERE appointment_id=$appointment_id AND type='OUT'");
    if ($check->num_rows == 0) {
        $products = $conn->query("SELECT product_id, quantity_used FROM service_products WHERE service_id=$service_id");
 
        while ($prod = $products->fetch_assoc()) {
            $product_id = $prod['product_id'];
            $qty        = $prod['quantity_used'];
            $remaining  = $qty;
 
            // FIFO: oldest expiry first
            $stocks = $conn->query("
                SELECT id, quantity FROM inventory_logs
                WHERE product_id = $product_id
                AND type = 'IN'
                AND quantity > 0
                ORDER BY expiry_date ASC, id ASC
            ");
 
            while ($stock = $stocks->fetch_assoc()) {
                if ($remaining <= 0) break;
                $id    = $stock['id'];   // ← correct column name (was 'id' before)
                $available = $stock['quantity'];
 
                if ($available >= $remaining) {
                    $conn->query("UPDATE inventory_logs SET quantity = quantity - $remaining WHERE id = $id");
                    $remaining = 0;
                } else {
                    $conn->query("UPDATE inventory_logs SET quantity = 0 WHERE id = $id");
                    $remaining -= $available;
                }
            }
 
            $deducted = $qty - $remaining;
            if ($deducted > 0) {
                $conn->query("UPDATE products SET quantity = quantity - $deducted WHERE product_id = $product_id");
                $conn->query("INSERT INTO inventory_logs (product_id, quantity, type, appointment_id, created_at) VALUES ($product_id, $deducted, 'OUT', $appointment_id, NOW())");
            }
        }
    }
}
 
/* -------------------------
UPDATE STATUS (APPROVE / COMPLETE)
--------------------------*/
if (isset($_POST['update_status'])) {
    $id     = intval($_POST['appointment_id']);
    $status = $_POST['status'];
 
    $row = $conn->query("SELECT status, service_id FROM appointments WHERE appointment_id=$id")->fetch_assoc();
    if ($row['status'] === 'Cancelled') exit("This booking was already cancelled.");
 
    $conn->query("UPDATE appointments SET status='$status' WHERE appointment_id=$id");
 
    /* --- Deduct inventory when marked Completed --- */
    if ($status === 'Completed') {
        $service_id = intval($row['service_id']);
 
        // Only deduct once — check if OUT log already exists for this appointment
        $already = $conn->query("SELECT id FROM inventory_logs WHERE appointment_id=$id AND type='OUT'");
        if ($already->num_rows === 0) {
 
            $products = $conn->query("SELECT product_id, quantity_used FROM service_products WHERE service_id=$service_id");
 
            while ($prod = $products->fetch_assoc()) {
                $product_id = intval($prod['product_id']);
                $qty        = intval($prod['quantity_used']);
                $remaining  = $qty;
 
                // FIFO: oldest expiry batch first
                $stocks = $conn->query("
                    SELECT id, quantity FROM inventory_logs
                    WHERE product_id = $product_id
                    AND type = 'IN'
                    AND quantity > 0
                    ORDER BY expiry_date ASC, id ASC
                ");
 
                while ($stock = $stocks->fetch_assoc()) {
                    if ($remaining <= 0) break;
                    $id    = intval($stock['id']);
                    $available = intval($stock['quantity']);
 
                    if ($available >= $remaining) {
                        $conn->query("UPDATE inventory_logs SET quantity = quantity - $remaining WHERE id = $id");
                        $remaining = 0;
                    } else {
                        $conn->query("UPDATE inventory_logs SET quantity = 0 WHERE id = $id");
                        $remaining -= $available;
                    }
                }
 
                $deducted = $qty - $remaining;
                if ($deducted > 0) {
                    // Record the OUT log
                    $conn->query("INSERT INTO inventory_logs (product_id, quantity, type, appointment_id, created_at)
                                  VALUES ($product_id, $deducted, 'OUT', $id, NOW())");
 
                    // Sync product quantity from remaining IN batches
                    $conn->query("
                        UPDATE products SET quantity = (
                            SELECT IFNULL(SUM(quantity), 0)
                            FROM inventory_logs
                            WHERE product_id = $product_id AND type = 'IN' AND quantity > 0
                        ) WHERE product_id = $product_id
                    ");
                }
            }
        }
    }
 
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* -------------------------
GET ALL BOOKINGS
--------------------------*/
$result = $conn->query("
    SELECT
        a.appointment_id,
        s.name AS service_name,
        CONCAT(p.firstName,' ',p.lastName) AS patient_name,
        CONCAT(d.firstName,' ',d.lastName) AS doctor_name,
        a.appointment_date,
        a.appointment_time,
        a.status
    FROM appointments a
    LEFT JOIN services s ON a.service_id = s.service_id
    LEFT JOIN users    p ON a.user_id    = p.user_id
    LEFT JOIN users    d ON a.doctor_id  = d.user_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$activeFilter = $_GET['filter'] ?? 'all';
?>
 
<!DOCTYPE html>
<html>
<head>
<title>SkinMedic - All Appointments</title>
<link rel="stylesheet" href="users_style.css">
<style>
body { display:flex; min-height:100vh; background:#f5f4f0; font-family:'DM Sans',sans-serif; }
.main { margin-left:260px; flex:1; padding:32px 36px; min-height:100vh; }
.topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
.topbar h2 { font-size:1.4rem; font-weight:700; color:#1a1f16; }
.date-box { background:#fff; border:1px solid #e2e6ea; border-radius:8px; padding:8px 16px; text-align:right; font-size:0.8rem; color:#666; }
.date-box strong { display:block; color:#1a1f16; font-size:0.9rem; }

.filter-tabs { display:flex; gap:8px; margin-bottom:18px; flex-wrap:wrap; }
.filter-tabs button {
    padding:7px 18px; border:2px solid #80a833; border-radius:20px;
    background:#fff; color:#80a833; cursor:pointer; font-size:0.85rem;
    font-family:'DM Sans',sans-serif; font-weight:500; transition:0.18s;
}
.filter-tabs button.active,
.filter-tabs button:hover { background:#80a833; color:#fff; }

table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.06); }
th { background:#80a833; color:#fff; padding:12px 14px; text-align:left; font-size:0.82rem; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; border-bottom:none; }
td { padding:12px 14px; border-bottom:1px solid #f0f0ee; font-size:0.88rem; color:#333; }
tr:last-child td { border-bottom:none; }
tr[data-status]:hover td { background:#fafff2; cursor:pointer; }

.badge { display:inline-block; padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600; color:#fff; }
.pending   { background:#f59e0b; }
.approved  { background:#80a833; }
.completed { background:#3b82f6; }
.cancelled { background:#ef4444; }

.modal { display:none; position:fixed; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:999; justify-content:center; align-items:center; }
.modal-content { background:white; width:440px; padding:28px; border-radius:14px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2); position:relative; }
.close { position:absolute; right:16px; top:12px; font-size:22px; cursor:pointer; color:#999; }
.close:hover { color:#333; }
.modal-content h3 { margin-bottom:16px; font-size:1rem; color:#1a1f16; }
.modal-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #f3f3f3; font-size:0.86rem; text-align:left; }
.modal-row:last-of-type { border-bottom:none; }
.modal-row span:first-child { color:#888; font-weight:500; }
.modal-row span:last-child  { color:#333; font-weight:600; }
.modal-actions { margin-top:18px; display:flex; gap:8px; justify-content:center; }
.approve-btn  { background:#28a745; color:white; border:none; border-radius:6px; padding:9px 18px; cursor:pointer; font-size:0.88rem; font-weight:500; }
.cancelled-btn { background:#ef4444; color:white; border:none; border-radius:6px; padding:9px 18px; cursor:pointer; font-size:0.88rem; font-weight:500; }
</style>
</head>

<body>
<?php include 'sidebar_admin.php'; ?>

<div class="main">
    <div class="topbar">
        <h2>All Appointments</h2>
        <div class="date-box"><p>Today's Date</p><strong><?= date("Y-m-d") ?></strong></div>
    </div>

    <div class="filter-tabs">
        <button class="<?= $activeFilter==='all'       ?'active':'' ?>" onclick="filterTable('all',this)">All</button>
        <button class="<?= $activeFilter==='Pending'   ?'active':'' ?>" onclick="filterTable('Pending',this)">Pending</button>
        <button class="<?= $activeFilter==='Approved'  ?'active':'' ?>" onclick="filterTable('Approved',this)">Approved</button>
        <button class="<?= $activeFilter==='Completed' ?'active':'' ?>" onclick="filterTable('Completed',this)">Completed</button>
        <button class="<?= $activeFilter==='Cancelled' ?'active':'' ?>" onclick="filterTable('Cancelled',this)">Cancelled</button>
    </div>

    <table id="bookingsTable">
        <thead>
            <tr><th>ID</th><th>Patient</th><th>Service</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()):
            $cls = strtolower($row['status']);
        ?>
        <tr data-status="<?= $row['status'] ?>" onclick="openModal(
            '<?= $row['appointment_id'] ?>',
            '<?= htmlspecialchars($row['patient_name'], ENT_QUOTES) ?>',
            '<?= htmlspecialchars($row['service_name'], ENT_QUOTES) ?>',
            '<?= htmlspecialchars($row['doctor_name'],  ENT_QUOTES) ?>',
            '<?= $row['appointment_date'] ?>',
            '<?= $row['appointment_time'] ?>',
            '<?= $row['status'] ?>'
        )">
            <td><?= $row['appointment_id'] ?></td>
            <td><?= htmlspecialchars($row['patient_name']) ?></td>
            <td><?= htmlspecialchars($row['service_name']) ?></td>
            <td><?= $row['doctor_name'] ? 'Dr. '.htmlspecialchars($row['doctor_name']) : 'Not Assigned' ?></td>
            <td><?= $row['appointment_date'] ?></td>
            <td><?= date("g:i A", strtotime($row['appointment_time'])) ?></td>
            <td><span class="badge <?= $cls ?>"><?= $row['status'] ?></span></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- BOOKING MODAL -->
<div id="bookingModal" class="modal">
<div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <h3>Booking Details</h3>
    <div class="modal-row"><span>ID</span><span id="m_id"></span></div>
    <div class="modal-row"><span>Patient</span><span id="m_patient"></span></div>
    <div class="modal-row"><span>Service</span><span id="m_service"></span></div>
    <div class="modal-row"><span>Doctor</span><span id="m_doctor"></span></div>
    <div class="modal-row"><span>Date</span><span id="m_date"></span></div>
    <div class="modal-row"><span>Time</span><span id="m_time"></span></div>
    <div class="modal-row"><span>Status</span><span id="m_status"></span></div>
    <form method="POST">
        <input type="hidden" name="appointment_id" id="appointment_id">
        <input type="hidden" name="status" id="status_value">
        <div id="actionButtons" class="modal-actions">
            <button type="submit" name="update_status" class="approve-btn"  onclick="setStatus('Approved')">Approve</button>
            <button type="submit" name="update_status" class="cancelled-btn" onclick="setStatus('Cancelled')">Cancelled</button>
        </div>
    </form>
</div>
</div>

<script>
function filterTable(status, btn) {
    document.querySelectorAll('.filter-tabs button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#bookingsTable tbody tr[data-status]').forEach(row => {
        row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
    });
}
function openModal(id,patient,service,doctor,date,time,status){
    document.getElementById('bookingModal').style.display='flex';
    document.getElementById('m_id').innerText=id;
    document.getElementById('m_patient').innerText=patient;
    document.getElementById('m_service').innerText=service;
    document.getElementById('m_doctor').innerText=doctor || 'Not Assigned';
    document.getElementById('m_date').innerText=date;
    document.getElementById('m_time').innerText=time;
    document.getElementById('m_status').innerText=status;
    document.getElementById('appointment_id').value=id;
    document.getElementById('actionButtons').style.display=
        (status==='Cancelled'||status==='Completed')?'none':'flex';
}
function closeModal(){ document.getElementById('bookingModal').style.display='none'; }
function setStatus(s){ document.getElementById('status_value').value=s; }
window.onclick = e => { if(e.target===document.getElementById('bookingModal')) closeModal(); }
window.addEventListener('DOMContentLoaded', function() {
    const filter = '<?= htmlspecialchars($activeFilter) ?>';
    if (filter && filter !== 'all') {
        const activeBtn = document.querySelector('.filter-tabs button.active');
        if (activeBtn) filterTable(filter, activeBtn);
    }
});
</script>
</body>
</html>