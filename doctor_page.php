<?php
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    header('Location: index.php?login=true');
    exit();
}

$doctor_id = intval($_SESSION['user_id']);
$today     = date('Y-m-d');
$next_week = date('Y-m-d', strtotime('+7 days'));

/* =====================
GET DOCTOR NAME FROM DB (safe — not from session)
===================== */
$doc = $conn->prepare("SELECT u.firstName, u.lastName, d.specialization FROM users u LEFT JOIN doctor d ON u.user_id = d.user_id WHERE u.user_id = ?");
$doc->bind_param("i", $doctor_id);
$doc->execute();
$docData = $doc->get_result()->fetch_assoc();
$docName = ($docData['firstName'] ?? '') . ' ' . ($docData['lastName'] ?? '');
$docSpec = $docData['specialization'] ?? '';

/* =====================
STATS
===================== */
$total_appt   = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ?");
$total_appt->bind_param("i", $doctor_id);
$total_appt->execute();
$total = $total_appt->get_result()->fetch_assoc()['cnt'];

$today_appt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ? AND appointment_date = ?");
$today_appt->bind_param("is", $doctor_id, $today);
$today_appt->execute();
$today_count = $today_appt->get_result()->fetch_assoc()['cnt'];

$pending_appt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ? AND status = 'Pending'");
$pending_appt->bind_param("i", $doctor_id);
$pending_appt->execute();
$pending_count = $pending_appt->get_result()->fetch_assoc()['cnt'];

$completed_appt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE doctor_id = ? AND status = 'Completed'");
$completed_appt->bind_param("i", $doctor_id);
$completed_appt->execute();
$completed_count = $completed_appt->get_result()->fetch_assoc()['cnt'];

/* =====================
TODAY'S SESSIONS
===================== */
$sess = $conn->prepare("
    SELECT a.appointment_id,
           CONCAT(p.firstName,' ',p.lastName) AS patient_name,
           s.name AS service_name,
           a.appointment_time, a.status
    FROM appointments a
    LEFT JOIN users    p ON a.user_id    = p.user_id
    LEFT JOIN services s ON a.service_id = s.service_id
    WHERE a.doctor_id = ? AND a.appointment_date = ?
    ORDER BY a.appointment_time ASC
");
$sess->bind_param("is", $doctor_id, $today);
$sess->execute();
$today_sessions = $sess->get_result();

/* =====================
UPCOMING (next 7 days, excluding today)
===================== */
$upcoming_start = date('Y-m-d', strtotime('+1 day'));
$upco = $conn->prepare("
    SELECT a.appointment_id,
           CONCAT(p.firstName,' ',p.lastName) AS patient_name,
           s.name AS service_name,
           a.appointment_date, a.appointment_time, a.status
    FROM appointments a
    LEFT JOIN users    p ON a.user_id    = p.user_id
    LEFT JOIN services s ON a.service_id = s.service_id
    WHERE a.doctor_id = ?
      AND a.appointment_date BETWEEN ? AND ?
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 10
");
$upco->bind_param("iss", $doctor_id, $upcoming_start, $next_week);
$upco->execute();
$upcoming_appts = $upco->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkinMedic - Doctor Dashboard</title>
    <link rel="stylesheet" href="users_style.css">
    <style>
        /* ---- Stats cards ---- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin: 20px 0;
        }
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px 16px;
            text-align: center;
            box-shadow: 0 3px 8px rgba(0,0,0,0.08);
            border-left: 5px solid #80a833;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.18s, box-shadow 0.18s;
            cursor: pointer;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.13);
        }
        .stat-card.orange { border-left-color: #f59e0b; }
        .stat-card.blue   { border-left-color: #3b82f6; }
        .stat-card.green  { border-left-color: #22c55e; }
        .stat-card h2 { font-size: 2rem; margin: 0 0 6px; color: #333; }
        .stat-card p  { margin: 0; font-size: 0.85rem; color: #666; }

        /* ---- Welcome banner ---- */
        .welcome-banner {
            background: linear-gradient(135deg, #80a833 0%, #a8c44a 100%);
            border-radius: 14px;
            padding: 22px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #fff;
            margin-bottom: 4px;
        }
        .welcome-banner h3 { margin: 0 0 6px; font-size: 1.3rem; }
        .welcome-banner p  { margin: 0; opacity: 0.9; font-size: 0.9rem; }
        .welcome-banner img { width: 90px; opacity: 0.9; }

        /* ---- Section boxes ---- */
        .section-box {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.07);
        }
        .section-box h3 {
            margin: 0 0 14px;
            color: #333;
            font-size: 1.05rem;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 8px;
        }

        /* ---- Table ---- */
        table { border-collapse: collapse; width: 100%; font-size: 0.9rem; }
        th, td { border: 1px solid #eee; padding: 9px 10px; text-align: center; }
        th { background: #80a833; color: white; font-weight: 600; }
        tr:nth-child(even) { background: #fafafa; }

        /* ---- Status badges ---- */
        .badge { padding: 3px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; color: #fff; }
        .badge.pending   { background: #f59e0b; }
        .badge.approved  { background: #22c55e; }
        .badge.completed { background: #3b82f6; }
        .badge.cancelled { background: #ef4444; }

        /* ---- Two-column layout ---- */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .two-col { grid-template-columns: 1fr; } }
    </style>
</head>
<body style="background:#f5f6fa;">

<?php include 'sidebar_doctor.php'; ?>

<div class="main">

    <div class="topbar">
        <h2>Doctor Dashboard</h2>
        <div class="date-box">
            <p>Today's Date</p>
            <strong><?= date("F j, Y"); ?></strong>
        </div>
    </div>

    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <div>
            <h3>Welcome back, Dr. <?= htmlspecialchars(trim($docName)); ?>!</h3>
            <p><?= $docSpec ? htmlspecialchars($docSpec) : 'SkinMedic Physician'; ?> &nbsp;|&nbsp; <?= date("l"); ?></p>
        </div>
        <img src="skintransparent.png" onerror="this.style.display='none'" alt="">
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <a href="doctor_bookings.php?filter=all" class="stat-card">
            <h2><?= $total ?></h2>
            <p>Total Appointments</p>
        </a>
        <a href="doctor_bookings.php?filter=Pending" class="stat-card orange">
            <h2><?= $today_count ?></h2>
            <p>Today's Appointments</p>
        </a>
        <a href="doctor_bookings.php?filter=Pending" class="stat-card blue">
            <h2><?= $pending_count ?></h2>
            <p>Pending</p>
        </a>
        <a href="doctor_bookings.php?filter=Completed" class="stat-card green">
            <h2><?= $completed_count ?></h2>
            <p>Completed</p>
        </a>
    </div>

    <!-- Two column: Today + Upcoming -->
    <div class="two-col">

        <!-- Today's Sessions -->
        <div class="section-box">
            <h3>📅 Today's Sessions</h3>
            <?php if ($today_sessions->num_rows > 0): ?>
            <table>
                <tr><th>Patient</th><th>Service</th><th>Time</th><th>Status</th></tr>
                <?php while ($row = $today_sessions->fetch_assoc()):
                    $cls = strtolower($row['status']);
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                    <td><?= htmlspecialchars($row['service_name']) ?></td>
                    <td><?= date("g:i A", strtotime($row['appointment_time'])) ?></td>
                    <td><span class="badge <?= $cls ?>"><?= $row['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
            </table>
            <?php else: ?>
                <p style="color:#888;text-align:center;padding:20px 0;">No sessions today.</p>
            <?php endif; ?>
        </div>

        <!-- Upcoming Appointments -->
        <div class="section-box">
            <h3>🗓 Upcoming (Next 7 Days)</h3>
            <?php if ($upcoming_appts->num_rows > 0): ?>
            <table>
                <tr><th>Date</th><th>Patient</th><th>Service</th><th>Status</th></tr>
                <?php while ($row = $upcoming_appts->fetch_assoc()):
                    $cls = strtolower($row['status']);
                ?>
                <tr>
                    <td><?= date("M j", strtotime($row['appointment_date'])) ?><br><small><?= date("g:i A", strtotime($row['appointment_time'])) ?></small></td>
                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                    <td><?= htmlspecialchars($row['service_name']) ?></td>
                    <td><span class="badge <?= $cls ?>"><?= $row['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
            </table>
            <?php else: ?>
                <p style="color:#888;text-align:center;padding:20px 0;">No upcoming appointments.</p>
            <?php endif; ?>
        </div>

    </div>

    <!-- View All button -->
    <div style="text-align:right;margin-bottom:20px;">
        <button onclick="window.location.href='doctor_bookings.php'"
                style="background:#80a833;color:#fff;border:none;padding:10px 22px;border-radius:8px;cursor:pointer;font-size:0.95rem;">
            View All Bookings →
        </button>
    </div>

</div><!-- .main -->

</body>
</html>