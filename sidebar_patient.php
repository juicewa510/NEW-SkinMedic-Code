<?php
// sidebar_patient.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Reuse $conn from parent page — do NOT include config.php here
$_sbp_user_id = $_SESSION['user_id'] ?? 0;

$_sbp_query = $conn->prepare("
    SELECT u.firstName, u.lastName, u.email, p.profile_picture
    FROM users u
    LEFT JOIN Patient p ON u.user_id = p.user_id
    WHERE u.user_id = ?
");
$_sbp_query->bind_param("i", $_sbp_user_id);
$_sbp_query->execute();
$_sbp_data = $_sbp_query->get_result()->fetch_assoc();

$_sbp_firstName = $_sbp_data['firstName'] ?? 'Patient';
$_sbp_lastName  = $_sbp_data['lastName']  ?? '';
$_sbp_email     = $_sbp_data['email']     ?? '';
$_sbp_profile   = !empty($_sbp_data['profile_picture'])
                    ? "uploads/" . $_sbp_data['profile_picture']
                    : "uploads/default.png";
$_sbp_role      = ucfirst($_SESSION['role'] ?? 'patient');
$_sbp_current   = basename($_SERVER['PHP_SELF']);
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Fraunces:ital,wght@0,700;1,400&display=swap');
:root { --sb-w: 260px; }
.sidebar {
    width: var(--sb-w);
    min-height: 100vh;
    background: #1a1f16;
    position: fixed;
    top: 0; left: 0;
    display: flex;
    flex-direction: column;
    z-index: 100;
    border-right: 1px solid rgba(255,255,255,0.06);
    font-family: 'DM Sans', sans-serif;
}
.sb-profile { padding: 24px 22px 18px; border-bottom: 1px solid rgba(255,255,255,0.06); text-align: center; }
.sb-pic-wrap { position: relative; width: 64px; height: 64px; margin: 0 auto 12px; cursor: pointer; }
.sb-pic-wrap img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid #80a833; display: block; }
.sb-pic-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.55); border-radius: 50%; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.2s; font-size: 18px; }
.sb-pic-wrap:hover .sb-pic-overlay { opacity: 1; }
.sb-name  { font-weight: 600; font-size: 14px; color: #f0f0ec; margin-bottom: 3px; }
.sb-email { font-size: 11px; color: #8a9080; margin-bottom: 8px; word-break: break-all; }
.sb-badge { display: inline-block; background: rgba(128,168,51,0.15); color: #b5d45a; font-size: 10px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; padding: 3px 10px; border-radius: 20px; border: 1px solid rgba(128,168,51,0.3); }
.sb-nav   { flex: 1; padding: 16px 12px; overflow-y: auto; }
.sb-label { font-size: 10px; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; color: #8a9080; padding: 10px 10px 5px; display: block; }
.sb-nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; text-decoration: none; color: #8a9080; font-size: 13.5px; font-weight: 400; transition: all 0.18s; margin-bottom: 2px; }
.sb-nav a .ni { width: 20px; text-align: center; font-size: 15px; flex-shrink: 0; }
.sb-nav a:hover  { background: rgba(128,168,51,0.12); color: #f0f0ec; }
.sb-nav a.active { background: #80a833; color: #fff; font-weight: 600; }
.sb-footer  { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.06); }
.sb-logout  { display: flex; align-items: center; gap: 10px; width: 100%; padding: 10px 12px; background: rgba(220,38,38,0.1); border: 1px solid rgba(220,38,38,0.2); border-radius: 8px; color: #f87171; font-size: 13.5px; font-weight: 500; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.18s; }
.sb-logout:hover { background: rgba(220,38,38,0.2); color: #fca5a5; }
</style>

<aside class="sidebar">
  <div class="sb-profile">
    <div class="sb-pic-wrap" title="Profile Photo">
      <img src="<?= htmlspecialchars($_sbp_profile) ?>" alt="Profile" onerror="this.src='uploads/default.png'">
    </div>
    <div class="sb-name"><?= htmlspecialchars($_sbp_firstName . ' ' . $_sbp_lastName) ?></div>
    <div class="sb-email"><?= htmlspecialchars($_sbp_email) ?></div>
    <span class="sb-badge"><?= htmlspecialchars($_sbp_role) ?></span>
  </div>

  <nav class="sb-nav">
    <span class="sb-label">Overview</span>
    <a href="patient_page.php" class="<?= $_sbp_current === 'patient_page.php' ? 'active' : '' ?>">
      <span class="ni">🏠</span> Home
    </a>

    <span class="sb-label">Clinic</span>
    <a href="patient_services.php" class="<?= $_sbp_current === 'patient_services.php' ? 'active' : '' ?>">
      <span class="ni">💆</span> Services
    </a>
    <a href="patient_bookings.php" class="<?= $_sbp_current === 'patient_bookings.php' ? 'active' : '' ?>">
      <span class="ni">🧾</span> My Bookings
    </a>

    <span class="sb-label">Account</span>
    <a href="patient_profile.php" class="<?= $_sbp_current === 'patient_profile.php' ? 'active' : '' ?>">
      <span class="ni">👤</span> Profile
    </a>
  </nav>

  <div class="sb-footer">
    <button class="sb-logout" onclick="window.location.href='logout.php'">
      <span></span> Sign Out
    </button>
  </div>
</aside>