<?php
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    header('Location: index.php?login=true');
    exit();
}

$doctor_id = intval($_SESSION['user_id']);
$activeFilter = $_GET['filter'] ?? 'all';

$stmt = $conn->prepare("
    SELECT
        a.appointment_id,
        CONCAT(p.firstName, ' ', p.lastName) AS patient_name,
        s.name AS service_name,
        a.appointment_date,
        a.appointment_time,
        a.status
    FROM appointments a
    LEFT JOIN users    p ON a.user_id    = p.user_id
    LEFT JOIN services s ON a.service_id = s.service_id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - SkinMedic</title>
    <link rel="stylesheet" href="users_style.css">
    <style>
        table { border-collapse: collapse; width: 100%; font-size: 0.9rem; }
        th, td { border: 1px solid #eee; padding: 10px; text-align: center; }
        th { background: #80a833; color: white; }
        tr:nth-child(even) { background: #fafafa; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; color: #fff; }
        .badge.pending   { background: #f59e0b; }
        .badge.approved  { background: #22c55e; }
        .badge.completed { background: #3b82f6; }
        .badge.cancelled { background: #ef4444; }

        /* Filter tabs */
        .filter-tabs { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
        .filter-tabs button {
            padding: 7px 16px; border: 2px solid #80a833; border-radius: 20px;
            background: #fff; color: #80a833; cursor: pointer; font-size: 0.85rem;
            transition: 0.2s;
        }
        .filter-tabs button.active,
        .filter-tabs button:hover {
            background: #80a833; color: #fff;
        }
    </style>
</head>
<body style="background:#f5f6fa;">

<?php include 'sidebar_doctor.php'; ?>

<div class="main">

    <div class="topbar">
        <h2>My Bookings</h2>
        <div class="date-box">
            <p>Today's Date</p>
            <strong><?= date("Y-m-d") ?></strong>
        </div>
    </div>

    <!-- Filter buttons -->
    <div class="filter-tabs">
        <button class="<?= $activeFilter==='all'       ?'active':'' ?>" onclick="filterTable('all',this)">All</button>
        <button class="<?= $activeFilter==='Pending'   ?'active':'' ?>" onclick="filterTable('Pending',this)">Pending</button>
        <button class="<?= $activeFilter==='Approved'  ?'active':'' ?>" onclick="filterTable('Approved',this)">Approved</button>
        <button class="<?= $activeFilter==='Completed' ?'active':'' ?>" onclick="filterTable('Completed',this)">Completed</button>
        <button class="<?= $activeFilter==='Cancelled' ?'active':'' ?>" onclick="filterTable('Cancelled',this)">Cancelled</button>
    </div>

    <?php if ($result->num_rows > 0): ?>
    <table id="bookingsTable">
        <tr>
            <th>#</th>
            <th>Patient</th>
            <th>Service</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()):
            $cls = strtolower($row['status']);
        ?>
        <tr data-status="<?= $row['status'] ?>">
            <td><?= $row['appointment_id'] ?></td>
            <td><?= htmlspecialchars($row['patient_name']) ?></td>
            <td><?= htmlspecialchars($row['service_name']) ?></td>
            <td><?= $row['appointment_date'] ?></td>
            <td><?= date("g:i A", strtotime($row['appointment_time'])) ?></td>
            <td><span class="badge <?= $cls ?>"><?= $row['status'] ?></span></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p style="text-align:center;color:#888;padding:40px 0;">No appointments found.</p>
    <?php endif; ?>

</div><!-- .main -->

<script>
function filterTable(status, btn) {
    document.querySelectorAll('.filter-tabs button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#bookingsTable tr[data-status]').forEach(row => {
        row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
    });
}
// Auto-apply filter from URL param on load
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