<?php 
session_start();
require_once 'config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header("Location: index.php");
    exit();
}

if (isset($_POST['create_user'])) {
    $email           = trim($_POST['email']);
    $password        = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $firstName       = trim($_POST['firstname']);
    $lastName        = trim($_POST['lastname']);
    $gender          = $_POST['gender'] ?? 'Not specified';
    $address         = trim($_POST['address']);
    $phone_no        = trim($_POST['phone_no']);
    $role            = $_POST['role'] ?? '';

    $errors = [];

    if (empty($email) || empty($password) || empty($firstName) || empty($lastName) || empty($role))
        $errors[] = "All required fields must be filled.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = "Invalid email format.";
    if ($password !== $confirmPassword)
        $errors[] = "Passwords do not match.";
    if (strlen($password) < 8)              $errors[] = "Password must be at least 8 characters.";
    if (!preg_match('/[A-Z]/', $password))  $errors[] = "Password needs an uppercase letter.";
    if (!preg_match('/[a-z]/', $password))  $errors[] = "Password needs a lowercase letter.";
    if (!preg_match('/[0-9]/', $password))  $errors[] = "Password needs a number.";
    if (!preg_match('/[\W_]/', $password))  $errors[] = "Password needs a special character.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = "This email is already registered.";
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (email, firstName, lastName, password_hash, gender, address, phone_no, role, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("ssssssss", $email, $firstName, $lastName, $hash, $gender, $address, $phone_no, $role);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Account for <strong>" . htmlspecialchars($firstName . ' ' . $lastName) . "</strong> created!";
        } else {
            $errors[] = "Database error. Please try again.";
        }
    }

    if (!empty($errors)) $_SESSION['errors'] = $errors;
    header("Location: admin_add-account.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Account — SkinMedic</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Fraunces:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="users_style.css">
<style>
:root { --accent:#80a833; --bg:#f5f4f0; --card:#ffffff; --border:#e8e6e0; --muted:#7a8070; --text:#1a1f16; }
body  { background:var(--bg); font-family:'DM Sans',sans-serif; color:var(--text); display:flex; min-height:100vh; }
.main { margin-left:260px; padding:32px 36px; flex:1; min-height:100vh; }
.page-title { font-family:'Fraunces',serif; font-size:28px; margin-bottom:4px; }
.page-sub   { font-size:13px; color:var(--muted); margin-bottom:28px; }

.create-layout { display:grid; grid-template-columns:1fr 340px; gap:24px; align-items:start; }

.card { background:var(--card); border:1px solid var(--border); border-radius:16px; overflow:hidden; }
.card-head { padding:20px 28px; border-bottom:1px solid var(--border); background:#fafaf8; display:flex; align-items:center; gap:12px; }
.card-head-icon { width:38px;height:38px;background:var(--accent);border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:18px; }
.card-head h3 { font-size:15px;font-weight:600;margin:0; }
.card-head p  { font-size:12px;color:var(--muted);margin:2px 0 0; }
.card-body { padding:28px; }

.form-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.form-group { margin-bottom:18px; }
.form-group label { display:block;font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);margin-bottom:6px; }
.form-group input,.form-group select {
  width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;
  font-size:14px;font-family:'DM Sans',sans-serif;background:#fff;color:var(--text);
  outline:none;transition:border-color .2s,box-shadow .2s;box-sizing:border-box;
}
.form-group input:focus,.form-group select:focus { border-color:var(--accent);box-shadow:0 0 0 3px rgba(128,168,51,.12); }

.section-divider { font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--muted);padding:4px 0 12px;border-bottom:1px solid var(--border);margin-bottom:18px; }

.pw-wrap { position:relative; }
.pw-toggle { position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:14px;color:var(--muted); }
.strength-bar { height:4px;border-radius:4px;background:#e8e6e0;margin-top:6px;overflow:hidden; }
.strength-fill { height:100%;width:0%;border-radius:4px;transition:width .35s,background .35s; }
.strength-label { font-size:11px;color:var(--muted);margin-top:4px;min-height:15px; }

.pw-checklist { list-style:none;margin-top:8px;display:grid;grid-template-columns:1fr 1fr;gap:3px 16px; }
.pw-checklist li { font-size:12px;color:var(--muted);display:flex;align-items:center;gap:5px;transition:color .2s; }
.pw-checklist li.ok { color:var(--accent); }
.pw-checklist li .chk { width:14px;text-align:center; }

.role-grid { display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:6px; }
.role-card { border:2px solid var(--border);border-radius:10px;padding:14px 10px;cursor:pointer;transition:all .18s;text-align:center; }
.role-card input[type="radio"] { display:none; }
.role-card .role-icon { font-size:24px;margin-bottom:6px; }
.role-card .role-name { font-size:12px;font-weight:600;color:var(--muted); }
.role-card:hover  { border-color:#b5d45a; }
.role-card.selected { border-color:var(--accent);background:#f0f7e0; }
.role-card.selected .role-name { color:var(--accent); }

.submit-btn { width:100%;padding:13px;background:var(--accent);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer;transition:background .2s;margin-top:8px; }
.submit-btn:hover { background:#6b8f28; }

.info-card { background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;margin-bottom:16px; }
.info-card-head { padding:18px 22px; }
.info-card-head h3 { font-family:'Fraunces',serif;font-size:16px;margin-bottom:3px; }
.info-card-head p  { font-size:12px;opacity:.8;margin:0; }
.info-card-body { padding:18px 22px; }
.info-rule { display:flex;gap:10px;align-items:flex-start;margin-bottom:14px; }
.info-rule-icon { font-size:17px;flex-shrink:0;margin-top:1px; }
.info-rule-text { font-size:13px;color:var(--text); }
.info-rule-text strong { display:block;font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px; }

.alert { border-radius:10px;padding:14px 18px;margin-bottom:20px;font-size:13.5px;display:flex;gap:10px;align-items:flex-start; }
.alert-success { background:#dcfce7;border:1px solid #86efac;color:#166534; }
.alert-error   { background:#fee2e2;border:1px solid #fca5a5;color:#991b1b; }
.alert-icon    { font-size:17px;flex-shrink:0; }

@media(max-width:1000px){ .create-layout{grid-template-columns:1fr;} .form-row{grid-template-columns:1fr;} }
</style>
</head>
<body>
<?php include 'sidebar_admin.php'; ?>
<div class="main">
  <div class="page-title">Create Account</div>
  <div class="page-sub">Register a new doctor, staff member, or patient</div>

  <?php if (!empty($_SESSION['success'])): ?>
    <div class="alert alert-success"><span class="alert-icon">✅</span><div><?= $_SESSION['success'] ?></div></div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>
  <?php if (!empty($_SESSION['errors'])): ?>
    <div class="alert alert-error"><span class="alert-icon">⚠</span><div><?php foreach($_SESSION['errors'] as $e) echo "<div>".htmlspecialchars($e)."</div>"; unset($_SESSION['errors']); ?></div></div>
  <?php endif; ?>

  <div class="create-layout">
    <div class="card">
      <div class="card-head">
        <div class="card-head-icon">👤</div>
        <div><h3>Account Details</h3><p>Fill in the information below</p></div>
      </div>
      <div class="card-body">
        <form action="admin_add-account.php" method="POST" id="createForm">

          <div class="section-divider">👤 Personal Information</div>
          <div class="form-row">
            <div class="form-group">
              <label>First Name *</label>
              <input type="text" name="firstname" placeholder="e.g. Maria" required value="<?= htmlspecialchars($_SESSION['old']['firstname'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Last Name *</label>
              <input type="text" name="lastname" placeholder="e.g. Santos" required value="<?= htmlspecialchars($_SESSION['old']['lastname'] ?? '') ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Gender</label>
              <select name="gender">
                <option value="Not specified">Prefer not to say</option>
                <option value="male"   <?= (($_SESSION['old']['gender']??'')==='male')  ?'selected':'' ?>>Male</option>
                <option value="female" <?= (($_SESSION['old']['gender']??'')==='female')?'selected':'' ?>>Female</option>
                <option value="others" <?= (($_SESSION['old']['gender']??'')==='others')?'selected':'' ?>>Others</option>
              </select>
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone_no" placeholder="09XX XXX XXXX" value="<?= htmlspecialchars($_SESSION['old']['phone_no'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" placeholder="Street, City, Province" value="<?= htmlspecialchars($_SESSION['old']['address'] ?? '') ?>">
          </div>

          <div class="section-divider" style="margin-top:8px;">🔐 Login Credentials</div>
          <div class="form-group">
            <label>Email Address *</label>
            <input type="email" name="email" placeholder="e.g. maria@clinic.com" required value="<?= htmlspecialchars($_SESSION['old']['email'] ?? '') ?>">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Password *</label>
              <div class="pw-wrap">
                <input type="password" name="password" id="pw" placeholder="Create password" required oninput="checkPw()">
                <button type="button" class="pw-toggle" onclick="togglePw('pw',this)">👁</button>
              </div>
              <div class="strength-bar"><div class="strength-fill" id="sFill"></div></div>
              <div class="strength-label" id="sLabel">—</div>
            </div>
            <div class="form-group">
              <label>Confirm Password *</label>
              <div class="pw-wrap">
                <input type="password" name="confirm_password" id="cpw" placeholder="Repeat password" required oninput="checkMatch()">
                <button type="button" class="pw-toggle" onclick="togglePw('cpw',this)">👁</button>
              </div>
              <div class="strength-label" id="mLabel"></div>
            </div>
          </div>
          <ul class="pw-checklist">
            <li id="c-len"><span class="chk">○</span> 8+ characters</li>
            <li id="c-up"><span class="chk">○</span> Uppercase (A–Z)</li>
            <li id="c-lo"><span class="chk">○</span> Lowercase (a–z)</li>
            <li id="c-nu"><span class="chk">○</span> Number (0–9)</li>
            <li id="c-sp"><span class="chk">○</span> Special char (!@#…)</li>
          </ul>

          <div class="section-divider" style="margin-top:22px;">🏷 Select Role *</div>
          <div class="role-grid">
            <label class="role-card" onclick="pickRole(this)">
              <input type="radio" name="role" value="admin">
              <div class="role-icon">👑</div><div class="role-name">Admin</div>
            </label>
            <label class="role-card" onclick="pickRole(this)">
              <input type="radio" name="role" value="staff">
              <div class="role-icon">🧑‍💼</div><div class="role-name">Staff</div>
            </label>
            <label class="role-card" onclick="pickRole(this)">
              <input type="radio" name="role" value="doctor">
              <div class="role-icon">👨‍⚕️</div><div class="role-name">Doctor</div>
            </label>
          </div>

          <div id="fErr" style="color:#ef4444;font-size:13px;margin-top:12px;min-height:15px;"></div>
          <button type="submit" name="create_user" class="submit-btn" style="margin-top:20px;">➕ Create Account</button>
        </form>
      </div>
    </div>

    <!-- Sidebar info -->
    <div>
      <div class="info-card">
        <div class="info-card-head" style="background:var(--accent);color:#fff;">
          <h3>Role Permissions</h3>
          <p>What each role can do</p>
        </div>
        <div class="info-card-body">
          <div class="info-rule"><span class="info-rule-icon">👑</span><div class="info-rule-text"><strong>Admin</strong>Full system access — users, reports, all modules.</div></div>
          <div class="info-rule"><span class="info-rule-icon">🧑‍💼</span><div class="info-rule-text"><strong>Staff</strong>Manage bookings, services, and products.</div></div>
          <div class="info-rule"><span class="info-rule-icon">👨‍⚕️</span><div class="info-rule-text"><strong>Doctor</strong>View and complete assigned appointments.</div></div>
        </div>
      </div>
      <div class="info-card">
        <div class="info-card-head" style="background:#3b82f6;color:#fff;">
          <h3>Password Rules</h3>
          <p>Must meet all requirements</p>
        </div>
        <div class="info-card-body">
          <div class="info-rule"><span class="info-rule-icon">🔒</span><div class="info-rule-text">Minimum 8 characters</div></div>
          <div class="info-rule"><span class="info-rule-icon">🔠</span><div class="info-rule-text">Uppercase AND lowercase letters</div></div>
          <div class="info-rule"><span class="info-rule-icon">🔢</span><div class="info-rule-text">At least one number</div></div>
          <div class="info-rule"><span class="info-rule-icon">✳️</span><div class="info-rule-text">At least one special character</div></div>
        </div>
      </div>
      <div class="card">
        <div style="padding:16px 20px;">
          <div style="font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:10px;">Quick Links</div>
          <a href="admin_manage_users.php?tab=doctor"  style="display:flex;align-items:center;gap:8px;padding:9px 0;border-bottom:1px solid var(--border);text-decoration:none;color:var(--text);font-size:13px;">👨‍⚕️ Manage Doctors</a>
          <a href="admin_manage_users.php?tab=staff"   style="display:flex;align-items:center;gap:8px;padding:9px 0;border-bottom:1px solid var(--border);text-decoration:none;color:var(--text);font-size:13px;">🧑‍💼 Manage Staff</a>
          <a href="admin_manage_users.php?tab=patient" style="display:flex;align-items:center;gap:8px;padding:9px 0;text-decoration:none;color:var(--text);font-size:13px;">🧑 Manage Patients</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function pickRole(card) {
  document.querySelectorAll('.role-card').forEach(c=>c.classList.remove('selected'));
  card.classList.add('selected');
  card.querySelector('input').checked = true;
}
function togglePw(id,btn) {
  const i=document.getElementById(id);
  i.type=i.type==='password'?'text':'password';
  btn.textContent=i.type==='password'?'👁':'🙈';
}
function checkPw() {
  const pw=document.getElementById('pw').value;
  const c={len:pw.length>=8,up:/[A-Z]/.test(pw),lo:/[a-z]/.test(pw),nu:/[0-9]/.test(pw),sp:/[\W_]/.test(pw)};
  const sc=Object.values(c).filter(Boolean).length;
  const cols=['#ef4444','#f97316','#eab308','#80a833','#22c55e'];
  const labs=['Very Weak','Weak','Fair','Strong','Very Strong'];
  document.getElementById('sFill').style.width=(sc*20)+'%';
  document.getElementById('sFill').style.background=cols[sc-1]||'#e8e6e0';
  const sl=document.getElementById('sLabel');
  sl.textContent=pw?(labs[sc-1]||''):'—';
  sl.style.color=cols[sc-1]||'var(--muted)';
  const map={len:'c-len',up:'c-up',lo:'c-lo',nu:'c-nu',sp:'c-sp'};
  Object.entries(c).forEach(([k,v])=>{
    const el=document.getElementById(map[k]);
    el.classList.toggle('ok',v);
    el.querySelector('.chk').textContent=v?'✓':'○';
  });
  checkMatch();
}
function checkMatch(){
  const pw=document.getElementById('pw').value;
  const cpw=document.getElementById('cpw').value;
  const ml=document.getElementById('mLabel');
  if(!cpw){ml.textContent='';return;}
  if(pw===cpw){ml.textContent='✓ Match';ml.style.color='var(--accent)';}
  else{ml.textContent='✗ No match';ml.style.color='#ef4444';}
}
document.getElementById('createForm').addEventListener('submit',function(e){
  const pw=document.getElementById('pw').value;
  const cpw=document.getElementById('cpw').value;
  const role=document.querySelector('input[name="role"]:checked');
  const err=document.getElementById('fErr');
  err.textContent='';
  if(!role){e.preventDefault();err.textContent='Please select a role.';return;}
  if(pw!==cpw){e.preventDefault();err.textContent='Passwords do not match.';return;}
  if(pw.length<8||!/[A-Z]/.test(pw)||!/[a-z]/.test(pw)||!/[0-9]/.test(pw)||!/[\W_]/.test(pw)){
    e.preventDefault();err.textContent='Password does not meet all requirements.';
  }
});
</script>
</body>
</html>
<?php unset($_SESSION['old']); ?>