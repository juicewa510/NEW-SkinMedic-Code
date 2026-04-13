<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php?login=true');
    exit();
}

$tab = $_GET['tab'] ?? 'doctor';

// ── ACTIONS ────────────────────────────────────────────────────

// Delete user
if (isset($_POST['delete_user'])) {
    $uid = intval($_POST['user_id']);
    $conn->prepare("DELETE FROM users WHERE user_id = ?")->bind_param("i",$uid) && true;
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    header("Location: " . $_SERVER['PHP_SELF'] . "?tab={$tab}");
    exit();
}

// Toggle regular-customer preferred time
if (isset($_POST['set_preferred_time'])) {
    $uid  = intval($_POST['user_id']);
    $time = $conn->real_escape_string($_POST['preferred_time']);
    $stmt = $conn->prepare("UPDATE users SET preferred_time = ?, is_regular = 1 WHERE user_id = ?");
    $stmt->bind_param("si", $time, $uid);
    $stmt->execute();
    header("Location: " . $_SERVER['PHP_SELF'] . "?tab=patient");
    exit();
}

// Remove regular status
if (isset($_POST['remove_regular'])) {
    $uid = intval($_POST['user_id']);
    $stmt = $conn->prepare("UPDATE users SET preferred_time = NULL, is_regular = 0 WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    header("Location: " . $_SERVER['PHP_SELF'] . "?tab=patient");
    exit();
}

// Edit user
if (isset($_POST['update_user'])) {
    $uid   = intval($_POST['user_id']);
    $first = $conn->real_escape_string($_POST['firstName']);
    $last  = $conn->real_escape_string($_POST['lastName']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone_no']);
    $gender= $conn->real_escape_string($_POST['gender']);
    $roleU = $conn->real_escape_string($_POST['role']);
    $conn->query("UPDATE users SET firstName='$first', lastName='$last', email='$email', phone_no='$phone', gender='$gender', role='$roleU' WHERE user_id=$uid");
    header("Location: " . $_SERVER['PHP_SELF'] . "?tab={$tab}");
    exit();
}

// ── FETCH USERS ────────────────────────────────────────────────
function fetchUsers($conn, $role) {
    $r = $conn->real_escape_string($role);
    if ($role === 'patient') {
        return $conn->query("
            SELECT u.*,
                   COUNT(DISTINCT a.appointment_id)  AS total_visits,
                   MAX(a.appointment_date)             AS last_visit,
                   u.is_regular,
                   u.preferred_time
            FROM users u
            LEFT JOIN appointments a ON a.user_id = u.user_id AND a.status = 'Completed'
            WHERE u.role = 'patient'
            GROUP BY u.user_id
            ORDER BY u.lastName ASC
        ");
    }
    return $conn->query("SELECT * FROM users WHERE role='$r' ORDER BY lastName ASC");
}

$users  = fetchUsers($conn, $tab);
$counts = [
    'doctor'  => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='doctor'")->fetch_assoc()['c'],
    'staff'   => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='staff'")->fetch_assoc()['c'],
    'patient' => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='patient'")->fetch_assoc()['c'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Users — SkinMedic</title>
<link rel="stylesheet" href="users_style.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Fraunces:wght@700&display=swap" rel="stylesheet">
<style>
:root { --accent:#80a833; --bg:#f5f4f0; --card:#ffffff; --border:#e8e6e0; --muted:#7a8070; }
body { background:var(--bg); font-family:'DM Sans',sans-serif; }

.main { margin-left:260px; padding:32px 36px; }

.page-title { font-family:'Fraunces',serif; font-size:28px; margin-bottom:6px; }
.page-sub   { font-size:13px; color:var(--muted); margin-bottom:28px; }

/* Tab pills */
.tab-bar {
  display: flex;
  gap: 10px;
  margin-bottom: 24px;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 6px;
  width: fit-content;
}

.tab-pill {
  padding: 9px 22px;
  border-radius: 8px;
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 500;
  color: var(--muted);
  transition: all .18s;
  display: flex;
  align-items: center;
  gap: 6px;
}

.tab-pill .count {
  background: #e8e6e0;
  color: var(--muted);
  border-radius: 20px;
  font-size: 11px;
  padding: 1px 7px;
}

.tab-pill:hover { color: var(--accent); }
.tab-pill.active { background: var(--accent); color: #fff; }
.tab-pill.active .count { background: rgba(255,255,255,0.25); color: #fff; }

/* Card */
.card { background:var(--card); border:1px solid var(--border); border-radius:14px; padding:24px; }
.card-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
.card-head h3 { font-size:15px; font-weight:600; }

/* Search */
.search-input {
  padding: 9px 14px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font-size: 13px;
  width: 220px;
  outline: none;
  font-family: 'DM Sans', sans-serif;
}
.search-input:focus { border-color: var(--accent); }

/* Table */
table { width:100%; border-collapse:collapse; font-size:13px; }
th {
  text-align:left; padding:9px 12px;
  font-size:11px; font-weight:600; text-transform:uppercase;
  letter-spacing:.8px; color:var(--muted);
  border-bottom:1px solid var(--border);
}
td { padding:12px 12px; border-bottom:1px solid #f0ede8; }
tr:last-child td { border-bottom:none; }
tr:hover td { background:#fafaf8; }

.avatar-cell { display:flex; align-items:center; gap:10px; }
.mini-avatar {
  width:34px; height:34px; border-radius:50%; object-fit:cover;
  background:#e8e6e0; flex-shrink:0;
  border:1px solid var(--border);
}

.badge { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.badge-doctor   { background:#dbeafe; color:#1e40af; }
.badge-staff    { background:#f3e8ff; color:#6b21a8; }
.badge-patient  { background:#dcfce7; color:#166534; }
.badge-regular  { background:#fef9c3; color:#854d0e; }

/* Action buttons */
.btn { border:none; border-radius:6px; padding:6px 12px; font-size:12px; cursor:pointer; font-family:'DM Sans',sans-serif; transition:.15s; }
.btn-edit   { background:#f0f7e0; color:#4a6e10; }
.btn-edit:hover { background:#dcfce7; }
.btn-del    { background:#fee2e2; color:#991b1b; }
.btn-del:hover { background:#fca5a5; color:#fff; }
.btn-pref   { background:#fef9c3; color:#854d0e; font-size:11px; }

/* Modal */
.modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:200; justify-content:center; align-items:center; }
.modal.open { display:flex; }
.modal-box {
  background:#fff; border-radius:16px;
  width:90%; max-width:480px;
  max-height:90vh; overflow:hidden;
  display:flex; flex-direction:column;
  box-shadow:0 20px 60px rgba(0,0,0,0.15);
  animation:slideUp .25s ease;
}
@keyframes slideUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
.modal-head { padding:18px 24px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
.modal-head h3 { font-size:16px; font-weight:600; }
.modal-close { font-size:20px; cursor:pointer; color:var(--muted); background:none; border:none; }
.modal-body { padding:20px 24px; overflow-y:auto; }
.modal-body label { display:block; font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.8px; margin-bottom:5px; margin-top:14px; }
.modal-body input, .modal-body select {
  width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px;
  font-size:13px; font-family:'DM Sans',sans-serif; outline:none; box-sizing:border-box;
}
.modal-body input:focus, .modal-body select:focus { border-color:var(--accent); }
.modal-foot { padding:16px 24px; border-top:1px solid var(--border); display:flex; justify-content:flex-end; gap:10px; }
.btn-primary { background:var(--accent); color:#fff; padding:10px 22px; border-radius:8px; font-size:13px; border:none; cursor:pointer; }
.btn-cancel  { background:var(--border); color:var(--text,#333); padding:10px 22px; border-radius:8px; font-size:13px; border:none; cursor:pointer; }

.info-tag { font-size:11px; color:var(--muted); }
.regular-star { color:#f59e0b; font-size:14px; }
</style>
</head>
<body>

<?php include 'sidebar_admin.php'; ?>

<div class="main">
  <div class="page-title">Manage Users</div>
  <div class="page-sub">View, edit, and manage doctors, staff, and patients</div>

  <!-- Tabs -->
  <div class="tab-bar">
    <a href="?tab=doctor"  class="tab-pill <?= $tab==='doctor'  ? 'active':'' ?>">👨‍⚕️ Doctors  <span class="count"><?= $counts['doctor']  ?></span></a>
    <a href="?tab=staff"   class="tab-pill <?= $tab==='staff'   ? 'active':'' ?>">🧑‍💼 Staff   <span class="count"><?= $counts['staff']   ?></span></a>
    <a href="?tab=patient" class="tab-pill <?= $tab==='patient' ? 'active':'' ?>">🧑 Patients <span class="count"><?= $counts['patient'] ?></span></a>
  </div>

  <!-- Table card -->
  <div class="card">
    <div class="card-head">
      <h3>
        <?= $tab === 'doctor' ? '👨‍⚕️ Doctors' : ($tab === 'staff' ? '🧑‍💼 Staff Members' : '🧑 Patients') ?>
      </h3>
      <input class="search-input" type="text" id="searchInput" placeholder="Search by name or email…" oninput="filterTable()">
    </div>

    <table id="usersTable">
      <thead>
        <tr>
          <th>User</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Gender</th>
          <?php if ($tab === 'patient'): ?>
          <th>Visits</th>
          <th>Last Visit</th>
          <th>Regular</th>
          <?php endif; ?>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($u = $users->fetch_assoc()):
          $img = !empty($u['profile_image'])
            ? "uploads/profiles/" . $u['profile_image']
            : "https://ui-avatars.com/api/?name=" . urlencode($u['firstName'].' '.$u['lastName']) . "&background=80a833&color=fff&size=64";
        ?>
        <tr>
          <td>
            <div class="avatar-cell">
              <img src="<?= htmlspecialchars($img) ?>" class="mini-avatar" alt="">
              <div>
                <div style="font-weight:500"><?= htmlspecialchars($u['firstName'] . ' ' . $u['lastName']) ?></div>
                <div class="info-tag">#<?= $u['user_id'] ?></div>
              </div>
            </div>
          </td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= htmlspecialchars($u['phone_no'] ?? '—') ?></td>
          <td><?= htmlspecialchars($u['gender'] ?? '—') ?></td>

          <?php if ($tab === 'patient'): ?>
          <td><?= $u['total_visits'] ?></td>
          <td><?= $u['last_visit'] ?? '—' ?></td>
          <td>
            <?php if ($u['is_regular']): ?>
              <span class="regular-star">⭐</span>
              <span class="badge badge-regular">Regular</span>
              <?php if ($u['preferred_time']): ?>
                <div class="info-tag">Pref: <?= htmlspecialchars($u['preferred_time']) ?></div>
              <?php endif; ?>
            <?php else: ?>
              <span style="color:var(--muted);font-size:12px;">—</span>
            <?php endif; ?>
          </td>
          <?php endif; ?>

          <td style="white-space:nowrap">
            <button class="btn btn-edit" onclick="openEdit(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)">✏ Edit</button>

            <?php if ($tab === 'patient'): ?>
              <button class="btn btn-pref" onclick="openPref(<?= $u['user_id'] ?>, '<?= htmlspecialchars($u['preferred_time'] ?? '') ?>')">⭐ Preferred Time</button>
              <?php if ($u['is_regular']): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                <button type="submit" name="remove_regular" class="btn" style="background:#f3e8ff;color:#6b21a8;font-size:11px" onclick="return confirm('Remove regular status?')">Remove Regular</button>
              </form>
              <?php endif; ?>
            <?php endif; ?>

            <form method="POST" style="display:inline">
              <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
              <button type="submit" name="delete_user" class="btn btn-del" onclick="return confirm('Delete this user permanently?')">🗑</button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal" id="editModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3>Edit User</h3>
      <button class="modal-close" onclick="closeEdit()">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="user_id"  id="e_id">
        <input type="hidden" name="tab"      value="<?= htmlspecialchars($tab) ?>">
        <label>First Name</label>
        <input type="text" name="firstName" id="e_first" required>
        <label>Last Name</label>
        <input type="text" name="lastName"  id="e_last"  required>
        <label>Email</label>
        <input type="email" name="email"    id="e_email" required>
        <label>Phone</label>
        <input type="text" name="phone_no"  id="e_phone">
        <label>Gender</label>
        <select name="gender" id="e_gender">
          <option value="male">Male</option>
          <option value="female">Female</option>
          <option value="others">Others</option>
          <option value="Not specified">Not specified</option>
        </select>
        <label>Role</label>
        <select name="role" id="e_role">
          <option value="doctor">Doctor</option>
          <option value="staff">Staff</option>
          <option value="patient">Patient</option>
        </select>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn-cancel" onclick="closeEdit()">Cancel</button>
        <button type="submit" name="update_user" class="btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- PREFERRED TIME MODAL -->
<div class="modal" id="prefModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3>⭐ Set Regular Customer Preferred Time</h3>
      <button class="modal-close" onclick="closePref()">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="user_id" id="pref_uid">
        <p style="font-size:13px;color:var(--muted);margin-bottom:12px;">
          Setting a preferred time marks this patient as a <strong>Regular Customer</strong>.
          Their preferred time slot will be automatically pre-filled when booking on any date.
        </p>
        <label>Preferred Appointment Time</label>
        <input type="time" name="preferred_time" id="pref_time" required>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn-cancel" onclick="closePref()">Cancel</button>
        <button type="submit" name="set_preferred_time" class="btn-primary">Save & Mark Regular</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEdit(u) {
  document.getElementById('e_id').value     = u.user_id;
  document.getElementById('e_first').value  = u.firstName;
  document.getElementById('e_last').value   = u.lastName;
  document.getElementById('e_email').value  = u.email;
  document.getElementById('e_phone').value  = u.phone_no || '';
  document.getElementById('e_gender').value = u.gender   || 'Not specified';
  document.getElementById('e_role').value   = u.role;
  document.getElementById('editModal').classList.add('open');
}
function closeEdit() { document.getElementById('editModal').classList.remove('open'); }

function openPref(uid, time) {
  document.getElementById('pref_uid').value  = uid;
  document.getElementById('pref_time').value = time || '';
  document.getElementById('prefModal').classList.add('open');
}
function closePref() { document.getElementById('prefModal').classList.remove('open'); }

// Close on backdrop click
document.querySelectorAll('.modal').forEach(m => {
  m.addEventListener('click', e => { if(e.target === m) m.classList.remove('open'); });
});

// Search/filter
function filterTable() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#usersTable tbody tr').forEach(row => {
    row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
</body>
</html>