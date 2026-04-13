<?php
session_start();
include 'config.php';

// Check if logged in as patient
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header('Location: index.php?login=true');
    exit();
}

if (!isset($_SESSION['user_id'])) {
    die("User ID not found in session.");
}

$user_id = intval($_SESSION['user_id']);
$activeFilter = $_GET['filter'] ?? 'all';

// Get all appointments (past and upcoming) for the patient
$query = "
    SELECT 
        a.appointment_id,
        s.name AS service_name,
        CONCAT(d.firstName, ' ', d.lastName) AS doctor_name,
        a.appointment_date,
        a.appointment_time,
        a.status
    FROM appointments a
    LEFT JOIN services s ON a.service_id = s.service_id
    LEFT JOIN users d ON a.doctor_id = d.user_id
    WHERE a.user_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>SkinMedic - My Appointments</title>
    <link rel="stylesheet" href="users_style.css">
    <style>
        body { display:flex; min-height:100vh; background:#f5f4f0; }
        .main { margin-left:260px; flex:1; padding:32px 36px; min-height:100vh; }
        .topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; }
        .topbar h2 { font-size:1.4rem; font-weight:700; color:#1a1f16; }
        .date-box { background:#fff; border:1px solid #e2e6ea; border-radius:8px; padding:8px 16px; text-align:right; font-size:0.8rem; color:#666; }
        .date-box strong { display:block; color:#1a1f16; font-size:0.9rem; }
        .filter-tabs { display:flex; gap:8px; margin-bottom:18px; flex-wrap:wrap; }
        .filter-tabs button { padding:7px 18px; border:2px solid #80a833; border-radius:20px; background:#fff; color:#80a833; cursor:pointer; font-size:0.85rem; font-family:inherit; font-weight:500; transition:0.18s; }
        .filter-tabs button.active, .filter-tabs button:hover { background:#80a833; color:#fff; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.06); }
        th { background:#80a833; color:#fff; padding:12px 14px; text-align:left; font-size:0.82rem; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; border-bottom:none; }
        td { padding:12px 14px; border-bottom:1px solid #f0f0ee; font-size:0.88rem; color:#333; }
        tr:last-child td { border-bottom:none; }
        .badge { display:inline-block; padding:4px 10px; border-radius:12px; font-size:0.75rem; font-weight:600; color:#fff; }
        .pending   { background:#f59e0b; }
        .approved  { background:#80a833; }
        .completed { background:#3b82f6; }
        .cancelled { background:#ef4444; }
    </style>
</head>
<body>

<?php include 'sidebar_patient.php'; ?>

<div class="main">
    <div class="topbar">
        <h2>My Appointments</h2>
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
            <tr>
                <th>Appointment #</th>
                <th>Service</th>
                <th>Doctor</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()):
                $cls = strtolower($row['status']);
            ?>
            <tr data-status="<?= $row['status'] ?>">
                <td><?= $row['appointment_id'] ?></td>
                <td><?= htmlspecialchars($row['service_name']) ?></td>
                <td><?= $row['doctor_name'] ? "Dr. ".htmlspecialchars($row['doctor_name']) : "Not Assigned" ?></td>
                <td><?= $row['appointment_date'] ?></td>
                <td><?= date("g:i A", strtotime($row['appointment_time'])) ?></td>
                <td><span class="badge <?= $cls ?>"><?= $row['status'] ?></span></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="6" style="text-align:center;color:#999;padding:32px;">No appointments found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function filterTable(status, btn) {
    document.querySelectorAll('.filter-tabs button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#bookingsTable tbody tr[data-status]').forEach(row => {
        row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
    });
}
window.addEventListener('DOMContentLoaded', function() {
    const filter = '<?= htmlspecialchars($activeFilter) ?>';
    if (filter && filter !== 'all') {
        const btn = document.querySelector('.filter-tabs button.active');
        if (btn) filterTable(filter, btn);
    }
});
</script>
</body>
</html>