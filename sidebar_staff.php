<?php
// sidebar_staff.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Reuse $conn from parent page — do NOT include config.php here
$_sidebar_user_id = $_SESSION['user_id'] ?? 0;

$_sidebar_query = $conn->prepare("
    SELECT u.firstName, u.lastName, u.email, s.profile_picture
    FROM users u
    LEFT JOIN staff s ON u.user_id = s.user_id
    WHERE u.user_id = ?
");
$_sidebar_query->bind_param("i", $_sidebar_user_id);
$_sidebar_query->execute();
$_sidebar_data = $_sidebar_query->get_result()->fetch_assoc();

$_sidebar_firstName = $_sidebar_data['firstName'] ?? 'User';
$_sidebar_lastName  = $_sidebar_data['lastName']  ?? '';
$_sidebar_email     = $_sidebar_data['email']     ?? '';
$_sidebar_profile   = !empty($_sidebar_data['profile_picture'])
                        ? "uploads/" . $_sidebar_data['profile_picture']
                        : "uploads/default.png";
$_sidebar_role      = ucfirst($_SESSION['role'] ?? 'staff');
$_sidebar_current   = basename($_SERVER['PHP_SELF']);
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Fraunces:ital,wght@0,700;1,400&display=swap');
:root{--sb-bg:#1a1f16;--sb-w:260px;--accent:#80a833;--accent-light:#b5d45a;--accent-muted:rgba(128,168,51,0.15);--tx:#f0f0ec;--tm:#8a9080;--bd:rgba(255,255,255,0.06);--hv:rgba(128,168,51,0.12);}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:#f5f4f0;color:#1a1f16;display:flex;min-height:100vh;}
.sidebar{width:var(--sb-w);min-height:100vh;background:var(--sb-bg);position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:100;border-right:1px solid var(--bd);}
.sb-profile{padding:24px 22px 18px;border-bottom:1px solid var(--bd);text-align:center;}
.sb-pic-wrap{position:relative;width:64px;height:64px;margin:0 auto 12px;cursor:pointer;}
.sb-pic-wrap img{width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--accent);display:block;}
.sb-pic-overlay{position:absolute;inset:0;background:rgba(0,0,0,0.55);border-radius:50%;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity 0.2s;font-size:18px;}
.sb-pic-wrap:hover .sb-pic-overlay{opacity:1;}
.sb-name{font-weight:600;font-size:14px;color:var(--tx);margin-bottom:3px;}
.sb-email{font-size:11px;color:var(--tm);margin-bottom:8px;word-break:break-all;}
.sb-badge{display:inline-block;background:var(--accent-muted);color:var(--accent-light);font-size:10px;font-weight:600;letter-spacing:1px;text-transform:uppercase;padding:3px 10px;border-radius:20px;border:1px solid rgba(128,168,51,0.3);}
.sb-nav{flex:1;padding:16px 12px;overflow-y:auto;}
.sb-label{font-size:10px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--tm);padding:10px 10px 5px;display:block;}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;text-decoration:none;color:var(--tm);font-size:13.5px;font-weight:400;transition:all 0.18s;margin-bottom:2px;}
.sb-nav a .ni{width:20px;text-align:center;font-size:15px;flex-shrink:0;}
.sb-nav a:hover{background:var(--hv);color:var(--tx);}
.sb-nav a.active{background:var(--accent);color:#fff;font-weight:600;}
.sb-footer{padding:16px 12px;border-top:1px solid var(--bd);}
.sb-logout{display:flex;align-items:center;gap:10px;width:100%;padding:10px 12px;background:rgba(220,38,38,0.1);border:1px solid rgba(220,38,38,0.2);border-radius:8px;color:#f87171;font-size:13.5px;font-weight:500;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all 0.18s;}
.sb-logout:hover{background:rgba(220,38,38,0.2);color:#fca5a5;}
.main,main.content{margin-left:var(--sb-w);flex:1;min-height:100vh;}
</style>

<aside class="sidebar">
  <div class="sb-profile">
    <form method="POST" enctype="multipart/form-data" id="staffPicForm" style="display:none">
      <input type="hidden" name="upload_pic">
      <input type="file" name="profile_pic" id="staffPicInput" accept="image/*"
             onchange="document.getElementById('staffPicForm').submit();">
    </form>
    <div class="sb-pic-wrap" onclick="document.getElementById('staffPicInput').click()" title="Click to change photo">
      <img src="<?= htmlspecialchars($_sidebar_profile) ?>" alt="Profile" onerror="this.src='uploads/default.png'">
      <div class="sb-pic-overlay">📷</div>
    </div>
    <div class="sb-name"><?= htmlspecialchars($_sidebar_firstName . ' ' . $_sidebar_lastName) ?></div>
    <div class="sb-email"><?= htmlspecialchars($_sidebar_email) ?></div>
    <span class="sb-badge"><?= htmlspecialchars($_sidebar_role) ?></span>
  </div>

  <nav class="sb-nav">
    <span class="sb-label">Overview</span>
    <a href="staff_page.php" class="<?= $_sidebar_current === 'staff_page.php' ? 'active' : '' ?>">
      <span class="ni">🏠</span> Home
    </a>

    <span class="sb-label">Clinic</span>
    <a href="staff_services.php" class="<?= $_sidebar_current === 'staff_services.php' ? 'active' : '' ?>">
      <span class="ni">💆</span> Services
    </a>
    <a href="staff_bookings.php" class="<?= $_sidebar_current === 'staff_bookings.php' ? 'active' : '' ?>">
      <span class="ni">🧾</span> Bookings
    </a>

    <span class="sb-label">Inventory</span>
    <a href="staff_products.php" class="<?= $_sidebar_current === 'staff_products.php' ? 'active' : '' ?>">
      <span class="ni">🧴</span> Products
    </a>
    <a href="staff_inventory.php" class="<?= $_sidebar_current === 'staff_inventory.php' ? 'active' : '' ?>">
      <span class="ni">📦</span> Inventory
    </a>

    <span class="sb-label">Account</span>
    <a href="staff_profile.php" class="<?= $_sidebar_current === 'staff_profile.php' ? 'active' : '' ?>">
      <span class="ni">👤</span> Profile
    </a>
  </nav>

  <div class="sb-footer">
    <button class="sb-logout" onclick="window.location.href='logout.php'">
      <span></span> Sign Out
    </button>
  </div>
</aside>