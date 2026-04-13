<?php
include 'config.php';
$query = "SELECT name, description, price, image FROM services LIMIT 6";
$result = $conn->query($query);
$year = date("Y");
$nav = [
  'Book Appointment','AR Skin Analysis','Treatment and services',
  'Shop','My profile','Reviews','Settings'
];

session_start();
if (isset($_SESSION['email']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'doctor':
            header('Location: doctor_page.php');
            exit();
        case 'staff':
            header('Location: staff_page.php');
            exit();
        case 'patient':
            header('Location: patient_page.php');
            exit();
    }
}
$showLoginPopup = isset($_GET['login']); // ?login=true triggers client popup
$showAdminPopup = isset($_GET['admin']); // ?admin=true triggers admin popup

$servicesQuery = "SELECT * FROM services ORDER BY service_id DESC LIMIT 6";
$servicesResult = $conn->query($servicesQuery);

// Fetch latest available products for Shop
$shopQuery = "SELECT * FROM products WHERE status='available' AND quantity > 0 ORDER BY date_added DESC LIMIT 6";
$shopResult = $conn->query($shopQuery);

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Skin Medic — Home</title>

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="index.css">
</head>
<body>
  <aside class="sidebar">
    <div class="logo-wrap">
      <!-- use local asset if available -->
      <img src="skintransparent.png" alt="Skin Medic logo" onerror="this.src='https://i.ibb.co/1bZ1kRS/lotus.png'"/>
      <div class="brand">
      </div>
    </div>

    <nav class="menu">
  <a href="#book-appointment">Book Appointment</a>
  <a href="#ar-skin-analysis">AR Skin Analysis</a>
  <a href="#treatments">Treatment and Services</a>
  <a href="#shop">Shop</a>
  <a href="#reviews">Reviews</a>
  <a href="#locations">Location</a>
</nav>
  </aside>

  <main class="main-content">
    <header class="topbar">
      <div class="top-actions">
      </div>
      <a class="login-pill" href="index.php?login=true">Log in/Sign up</a>
    </header>

    <section id="book-appointment" class="hero">
      <h4 class="pre">Welcome to</h4>
      <h1 class="title">Skin Medic</h1>
      <p class="subtitle">Your journey to radiant, healthy skin begins here</p>

      <div class="hero-cta">
        <a class="cta cta-primary" href="#">Book a Session</a>
        <a class="cta cta-secondary" href="#">AR Skin Analysis</a>
      </div>
    </section>

<!-- ═══════════════════ POPUP STYLES ═══════════════════ -->
<style>
/* --- shared pw-field wrapper --- */
.pw-field { position: relative; }
.pw-field input { padding-right: 42px !important; width: 100%; }
.pw-toggle {
  position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
  background: none; border: none; cursor: pointer; font-size: 17px;
  color: #888; padding: 0; line-height: 1;
}
.pw-toggle:hover { color: #333; }

/* --- strength bar --- */
.strength-wrap { margin: 4px 0 2px; }
.strength-bar { height: 5px; border-radius: 4px; background: #e5e7eb; overflow: hidden; }
.strength-fill { height: 100%; width: 0; border-radius: 4px; transition: width .35s, background .35s; }
.strength-label { font-size: 11px; color: #888; margin-top: 3px; min-height: 15px; }

/* --- checklist --- */
.pw-checklist {
  list-style: none; display: grid; grid-template-columns: 1fr 1fr;
  gap: 3px 12px; margin: 8px 0 4px; padding: 0;
}
.pw-checklist li {
  font-size: 11.5px; color: #aaa; display: flex; align-items: center; gap: 5px;
  transition: color .2s;
}
.pw-checklist li.ok { color: #80a833; }
.pw-checklist li .ci { font-size: 13px; }

/* --- match indicator --- */
.match-msg { font-size: 11px; min-height: 15px; margin-top: 3px; }
.match-ok  { color: #80a833; }
.match-no  { color: #ef4444; }

/* --- forgot password steps --- */
.fp-step { display: none; }
.fp-step.active { display: block; }

.otp-inputs { display: flex; gap: 10px; justify-content: center; margin: 18px 0 10px; }
.otp-inputs input {
  width: 46px; height: 54px; text-align: center; font-size: 22px; font-weight: 700;
  border: 2px solid #ddd; border-radius: 10px; outline: none; transition: .2s;
}
.otp-inputs input:focus { border-color: #80a833; box-shadow: 0 0 0 3px rgba(128,168,51,.15); }
.otp-inputs input.filled { border-color: #80a833; background: #f0f7e0; }

.resend-row { text-align: center; font-size: 12.5px; color: #888; margin-top: 6px; }
.resend-row button {
  background: none; border: none; color: #80a833; cursor: pointer;
  font-weight: 600; text-decoration: underline; font-size: 12.5px;
}
.resend-row button:disabled { color: #bbb; cursor: default; text-decoration: none; }

.fp-success { background: #f0f7e0; border: 1px solid #b5d45a; border-radius: 8px;
  padding: 10px 14px; font-size: 13px; color: #4a6e10; margin-bottom: 12px; display: none; }

.step-dots { display: flex; gap: 6px; justify-content: center; margin-bottom: 16px; }
.step-dot { width: 8px; height: 8px; border-radius: 50%; background: #e5e7eb; transition: background .3s; }
.step-dot.active { background: #80a833; }
#signupPopup .popup-content {
  max-width: 780px;
  width: 95vw;
}
#signupPopup .popup-right {
  overflow-y: auto;
  max-height: 90vh;
  padding: 28px 30px;
}

/* --- two-column signup grid --- */
.signup-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0 18px;
}
.signup-grid .full { grid-column: 1 / -1; }

.sg-group { margin-bottom: 13px; }
.sg-group label {
  display: block; font-size: 11px; font-weight: 600;
  color: #666; text-transform: uppercase; letter-spacing: .6px;
  margin-bottom: 4px;
}
.sg-group input,
.sg-group select {
  width: 100%; padding: 9px 12px;
  border: 1.5px solid #ddd; border-radius: 8px;
  font-size: 13.5px; background: #fafafa; color: #333;
  outline: none; transition: border-color .2s, background .2s;
  box-sizing: border-box;
}
.sg-group input:focus,
.sg-group select:focus { border-color: #80a833; background: #fff; }

.signup-divider {
  grid-column: 1 / -1;
  font-size: 10.5px; font-weight: 700; text-transform: uppercase;
  letter-spacing: 1px; color: #aaa; padding: 8px 0 4px;
  border-bottom: 1px solid #f0f0f0; margin-bottom: 4px;
}

.sg-submit {
  grid-column: 1 / -1;
  width: 100%; padding: 11px;
  background: #80a833; color: #fff; border: none;
  border-radius: 8px; font-size: 14px; font-weight: 600;
  cursor: pointer; margin-top: 6px; transition: background .2s;
}
.sg-submit:hover { background: #6b9228; }
</style>

<!-- ═══════════ CLIENT LOGIN POPUP ═══════════ -->
<div id="loginPopup" class="popup">
  <div class="popup-content">
    <div class="popup-left">
      <img src="skintransparent.png" alt="Skin Medic Logo" class="logo">
      <h2>Skin Medic</h2>
      <p>A Complete Skin Care Clinic</p>
    </div>
    <div class="popup-right">
      <span class="close" onclick="closePopup()">&times;</span>
      <h3>Login</h3>
      <div id="loginError" style="color:red;margin-bottom:10px;font-size:13px;"></div>
      <form id="loginForm">
        <div class="input-group">
          <input type="email" name="email" placeholder="Email" required>
        </div>
        <div class="input-group pw-field">
          <input type="password" name="password" id="loginPw" placeholder="Password" required>
          <button type="button" class="pw-toggle" onclick="togglePw('loginPw',this)">👁</button>
        </div>
        <button type="submit" class="login-btn">Login</button>
        <a href="#" class="create-link" onclick="openSignupPopup()">Create an Account</a>
        <a href="#" class="create-link" style="color:#888;font-size:12px;" onclick="closePopup();openForgotPopup();">Forgot Password?</a>
      </form>
      <button class="admin-btn" onclick="openAdminPopup()">Are you an admin?</button>
    </div>
  </div>
</div>

<!-- ═══════════ ADMIN LOGIN POPUP ═══════════ -->
<div id="adminPopup" class="popup">
  <div class="popup-content">
    <div class="popup-left">
      <img src="skintransparent.png" alt="Skin Medic Logo" class="logo">
      <h2>Skin Medic</h2>
      <p>Admin Access</p>
    </div>
    <div class="popup-right">
      <span class="close" onclick="closeAdminPopup()">&times;</span>
      <h3>Admin Login</h3>
      <div id="adminError" style="color:red;margin-bottom:10px;font-size:13px;"></div>
      <form id="adminForm">
        <div class="input-group">
          <input type="email" name="email" placeholder="Email" required>
        </div>
        <div class="input-group pw-field">
          <input type="password" name="password" id="adminPw" placeholder="Password" required>
          <button type="button" class="pw-toggle" onclick="togglePw('adminPw',this)">👁</button>
        </div>
        <button type="submit" class="login-btn">Login</button>
      </form>
      <button class="back-btn" onclick="closeAdminPopup(); openPopup();">← Back to Client Login</button>
    </div>
  </div>
</div>

<!-- ═══════════ FORGOT PASSWORD POPUP ═══════════ -->
<div id="forgotPopup" class="popup">
  <div class="popup-content">
    <div class="popup-left">
      <img src="skintransparent.png" alt="Skin Medic Logo" class="logo">
      <h2>Skin Medic</h2>
      <p>Password Recovery</p>
    </div>
    <div class="popup-right">
      <span class="close" onclick="closeForgotPopup()">&times;</span>

      <!-- Step dots -->
      <div class="step-dots">
        <div class="step-dot active" id="dot1"></div>
        <div class="step-dot" id="dot2"></div>
        <div class="step-dot" id="dot3"></div>
      </div>

      <!-- Step 1: Enter Email -->
      <div class="fp-step active" id="fpStep1">
        <h3 style="margin-bottom:6px;">Forgot Password?</h3>
        <p style="font-size:13px;color:#777;margin-bottom:16px;">Enter your registered email and we'll send you a 6-digit reset code.</p>
        <div id="fpError1" style="color:red;font-size:13px;margin-bottom:10px;"></div>
        <div class="fp-success" id="fpSuccess1"></div>
        <form id="fpForm1">
          <div class="input-group">
            <input type="email" name="fp_email" id="fpEmail" placeholder="your@email.com" required>
          </div>
          <button type="submit" class="login-btn">Send Reset Code</button>
        </form>
        <p style="text-align:center;font-size:12.5px;margin-top:12px;">
          <a href="#" onclick="closeForgotPopup();openPopup();" style="color:#80a833;font-weight:600;text-decoration:none;">← Back to Login</a>
        </p>
      </div>

      <!-- Step 2: Enter OTP -->
      <div class="fp-step" id="fpStep2">
        <h3 style="margin-bottom:6px;">Enter Reset Code</h3>
        <p style="font-size:13px;color:#777;margin-bottom:4px;">A 6-digit code was sent to <strong id="fpEmailDisplay"></strong></p>
        <div id="fpError2" style="color:red;font-size:13px;margin-bottom:10px;"></div>
        <form id="fpForm2">
          <div class="otp-inputs" id="fpOtpBoxes"></div>
          <div class="resend-row">
            Didn't receive it?
            <button type="button" id="fpResendBtn" onclick="fpResendOTP()" disabled>
              Resend (<span id="fpTimer">60</span>s)
            </button>
          </div>
          <button type="submit" class="login-btn" style="margin-top:14px;">Verify Code</button>
        </form>
        <p style="text-align:center;font-size:12.5px;margin-top:12px;">
          <a href="#" onclick="fpGoToStep(1);" style="color:#80a833;font-weight:600;text-decoration:none;">← Back</a>
        </p>
      </div>

      <!-- Step 3: New Password -->
      <div class="fp-step" id="fpStep3">
        <h3 style="margin-bottom:6px;">Set New Password</h3>
        <p style="font-size:13px;color:#777;margin-bottom:14px;">Choose a strong password for your account.</p>
        <div id="fpError3" style="color:red;font-size:13px;margin-bottom:10px;"></div>
        <div class="fp-success" id="fpSuccess3"></div>
        <form id="fpForm3">
          <div class="sg-group" style="margin-bottom:10px;">
            <label>New Password</label>
            <div class="pw-field">
              <input type="password" name="new_password" id="fpNewPw"
                     placeholder="New password" required
                     oninput="checkStrengthFp(this.value)">
              <button type="button" class="pw-toggle" onclick="togglePw('fpNewPw',this)">👁</button>
            </div>
            <div class="strength-wrap">
              <div class="strength-bar"><div class="strength-fill" id="fpSFill"></div></div>
              <div class="strength-label" id="fpSLabel"></div>
            </div>
            <ul class="pw-checklist" style="margin-top:6px;">
              <li id="fp-req-len"><span class="ci">○</span> 8+ characters</li>
              <li id="fp-req-up"><span class="ci">○</span> Uppercase (A–Z)</li>
              <li id="fp-req-lo"><span class="ci">○</span> Lowercase (a–z)</li>
              <li id="fp-req-num"><span class="ci">○</span> Number (0–9)</li>
              <li id="fp-req-sp"><span class="ci">○</span> Special (!@#$…)</li>
            </ul>
          </div>
          <div class="sg-group" style="margin-bottom:14px;">
            <label>Confirm New Password</label>
            <div class="pw-field">
              <input type="password" name="confirm_new_password" id="fpConfirmPw"
                     placeholder="Confirm new password" required
                     oninput="fpCheckMatch()">
              <button type="button" class="pw-toggle" onclick="togglePw('fpConfirmPw',this)">👁</button>
            </div>
            <div class="match-msg" id="fpMatchMsg"></div>
          </div>
          <button type="submit" class="login-btn">Reset Password</button>
        </form>
      </div>

    </div>
  </div>
</div>

<!-- ═══════════ SIGNUP POPUP ═══════════ -->
<div id="signupPopup" class="popup">
  <div class="popup-content">
    <div class="popup-left">
      <img src="skintransparent.png" alt="Skin Medic Logo" class="logo">
      <h2>Skin Medic</h2>
      <p>Join Our Community</p>
    </div>
    <div class="popup-right">
      <span class="close" onclick="closeSignupPopup()">&times;</span>
      <h3 style="margin-bottom:4px;">Create Account</h3>
      <p style="font-size:12px;color:#888;margin-bottom:14px;">Fill in your details to get started</p>
      <div id="signupError" style="color:red;margin-bottom:10px;font-size:13px;"></div>

      <form id="signupForm">
        <div class="signup-grid">

          <!-- Personal Info -->
          <div class="signup-divider">👤 Personal Information</div>

          <div class="sg-group">
            <label>First Name *</label>
            <input type="text" name="firstname" placeholder="e.g. Maria" required>
          </div>
          <div class="sg-group">
            <label>Last Name *</label>
            <input type="text" name="lastname" placeholder="e.g. Santos" required>
          </div>
          <div class="sg-group">
            <label>Email Address *</label>
            <input type="email" name="email" placeholder="email@example.com" required>
          </div>
          <div class="sg-group">
            <label>Gender *</label>
            <select name="gender" required>
              <option value="">Select gender</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="others">Others</option>
            </select>
          </div>
          <div class="sg-group">
            <label>Phone Number</label>
            <input type="text" name="phone_no" placeholder="09XXXXXXXXX">
          </div>
          <div class="sg-group">
            <label>Address</label>
            <input type="text" name="address" placeholder="City, Province">
          </div>

          <!-- Password -->
          <div class="signup-divider">🔒 Set Password</div>

          <div class="sg-group full">
            <label>Password *</label>
            <div class="pw-field">
              <input type="password" name="password" id="signup_password"
                     placeholder="Create a strong password" required
                     oninput="checkStrength(this.value)">
              <button type="button" class="pw-toggle" onclick="togglePw('signup_password',this)">👁</button>
            </div>
            <!-- strength bar -->
            <div class="strength-wrap">
              <div class="strength-bar"><div class="strength-fill" id="sFill"></div></div>
              <div class="strength-label" id="sLabel"></div>
            </div>
            <!-- requirements checklist -->
            <ul class="pw-checklist">
              <li id="req-len"><span class="ci">○</span> 8+ characters</li>
              <li id="req-up"><span class="ci">○</span>  Uppercase (A–Z)</li>
              <li id="req-lo"><span class="ci">○</span>  Lowercase (a–z)</li>
              <li id="req-num"><span class="ci">○</span> Number (0–9)</li>
              <li id="req-sp"><span class="ci">○</span>  Special (!@#$…)</li>
            </ul>
          </div>

          <div class="sg-group full">
            <label>Confirm Password *</label>
            <div class="pw-field">
              <input type="password" name="confirm_password" id="confirm_password"
                     placeholder="Re-enter your password" required
                     oninput="checkMatch()">
              <button type="button" class="pw-toggle" onclick="togglePw('confirm_password',this)">👁</button>
            </div>
            <div class="match-msg" id="matchMsg"></div>
          </div>

          <button type="submit" class="sg-submit">Create Account →</button>
        </div><!-- /signup-grid -->
      </form>

      <p style="text-align:center;font-size:12.5px;margin-top:14px;color:#666;">
        Already have an account?
        <a href="#" onclick="closeSignupPopup();openPopup();"
           style="color:#80a833;font-weight:600;text-decoration:none;">Log in</a>
      </p>
    </div>
  </div>
</div>

<!-- ═══════════ SCRIPTS ═══════════ -->
<script>
/* ── popup open/close ── */
function closePopup()       { document.getElementById('loginPopup').style.display='none';  document.getElementById('loginError').textContent=''; }
function openPopup()        { document.getElementById('loginPopup').style.display='flex'; }
function closeAdminPopup()  { document.getElementById('adminPopup').style.display='none';  document.getElementById('adminError').textContent=''; }
function openAdminPopup()   { closePopup(); document.getElementById('adminPopup').style.display='flex'; }
function closeSignupPopup() { document.getElementById('signupPopup').style.display='none'; document.getElementById('signupError').textContent=''; }
function openSignupPopup()  { closePopup(); document.getElementById('signupPopup').style.display='flex'; }

/* ── show/hide password ── */
function togglePw(id, btn) {
  const inp = document.getElementById(id);
  const show = inp.type === 'password';
  inp.type = show ? 'text' : 'password';
  btn.textContent = show ? '🙈' : '👁';
}

/* ── password strength ── */
function checkStrength(pw) {
  const rules = {
    len:  pw.length >= 8,
    up:   /[A-Z]/.test(pw),
    lo:   /[a-z]/.test(pw),
    num:  /[0-9]/.test(pw),
    sp:   /[\W_]/.test(pw),
  };
  const map = { len:'req-len', up:'req-up', lo:'req-lo', num:'req-num', sp:'req-sp' };
  Object.entries(rules).forEach(([k,v]) => {
    const li = document.getElementById(map[k]);
    li.classList.toggle('ok', v);
    li.querySelector('.ci').textContent = v ? '✓' : '○';
  });
  const score = Object.values(rules).filter(Boolean).length;
  const colors = ['#ef4444','#f97316','#eab308','#80a833','#22c55e'];
  const labels = ['Very Weak','Weak','Fair','Strong','Very Strong'];
  const fill  = document.getElementById('sFill');
  const label = document.getElementById('sLabel');
  fill.style.width      = (score * 20) + '%';
  fill.style.background = colors[score - 1] || '#e5e7eb';
  label.textContent     = pw ? (labels[score - 1] || '') : '';
  label.style.color     = colors[score - 1] || '#888';
  checkMatch();
}

/* ── password match ── */
function checkMatch() {
  const pw  = document.getElementById('signup_password').value;
  const cpw = document.getElementById('confirm_password').value;
  const el  = document.getElementById('matchMsg');
  if (!cpw) { el.textContent = ''; return; }
  if (pw === cpw) { el.textContent = '✓ Passwords match'; el.className = 'match-msg match-ok'; }
  else            { el.textContent = '✗ Passwords do not match'; el.className = 'match-msg match-no'; }
}

/* ── AJAX helpers ── */
function doPost(formData, errElId, onSuccess) {
  fetch('skinmedic.php', { method:'POST', body:formData, headers:{'X-Requested-With':'XMLHttpRequest'} })
    .then(r => r.json())
    .then(d => { if (d.success) onSuccess(d); else document.getElementById(errElId).textContent = d.error; })
    .catch(() => { document.getElementById(errElId).textContent = 'Network error. Please try again.'; });
}

/* ── client login ── */
document.getElementById('loginForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(this); fd.append('login','1');
  doPost(fd, 'loginError', d => { closePopup(); location.href = d.redirect; });
});

/* ── admin login ── */
document.getElementById('adminForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const fd = new FormData(this); fd.append('admin_login','1');
  doPost(fd, 'adminError', d => { closeAdminPopup(); location.href = d.redirect; });
});

/* ── signup ── */
document.getElementById('signupForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const pw  = document.getElementById('signup_password').value;
  const cpw = document.getElementById('confirm_password').value;
  const err = document.getElementById('signupError');
  err.textContent = '';

  /* validate client-side before sending */
  if (pw !== cpw)                    { err.textContent = 'Passwords do not match.'; return; }
  if (pw.length < 8)                 { err.textContent = 'Password must be at least 8 characters.'; return; }
  if (!/[A-Z]/.test(pw))            { err.textContent = 'Password needs an uppercase letter.'; return; }
  if (!/[a-z]/.test(pw))            { err.textContent = 'Password needs a lowercase letter.'; return; }
  if (!/[0-9]/.test(pw))            { err.textContent = 'Password needs a number.'; return; }
  if (!/[\W_]/.test(pw))            { err.textContent = 'Password needs a special character (!@#$…).'; return; }

  const fd = new FormData(this); fd.append('signup','1'); fd.append('role','patient');
  doPost(fd, 'signupError', d => { closeSignupPopup(); location.href = d.redirect; });
});

/* ── auto-open on URL param ── */
if (location.search.includes('login=true'))  openPopup();
else if (location.search.includes('admin=true')) openAdminPopup();

/* ══════════════════════════════════════
   FORGOT PASSWORD
══════════════════════════════════════ */
let fpTimerInterval = null;
let fpCurrentEmail  = '';

function openForgotPopup()  { document.getElementById('forgotPopup').style.display = 'flex'; fpGoToStep(1); }
function closeForgotPopup() {
  document.getElementById('forgotPopup').style.display = 'none';
  clearInterval(fpTimerInterval);
  ['fpError1','fpError2','fpError3'].forEach(id => document.getElementById(id).textContent = '');
  ['fpSuccess1','fpSuccess3'].forEach(id => { const el = document.getElementById(id); el.style.display='none'; el.textContent=''; });
  document.getElementById('fpForm1').reset();
  document.getElementById('fpForm3').reset();
}

function fpGoToStep(n) {
  [1,2,3].forEach(i => {
    document.getElementById('fpStep'+i).classList.toggle('active', i===n);
    document.getElementById('dot'+i).classList.toggle('active', i<=n);
  });
}

/* ── build OTP input boxes ── */
function fpBuildOtp() {
  const wrap = document.getElementById('fpOtpBoxes');
  wrap.innerHTML = '';
  for (let i = 0; i < 6; i++) {
    const inp = document.createElement('input');
    inp.type = 'text'; inp.maxLength = 1; inp.inputMode = 'numeric';
    inp.setAttribute('pattern','[0-9]');
    inp.addEventListener('input', function() {
      this.classList.toggle('filled', this.value !== '');
      if (this.value && this.nextElementSibling) this.nextElementSibling.focus();
    });
    inp.addEventListener('keydown', function(e) {
      if (e.key === 'Backspace' && !this.value && this.previousElementSibling)
        this.previousElementSibling.focus();
    });
    wrap.appendChild(inp);
  }
}

function fpGetOtp() {
  return [...document.querySelectorAll('#fpOtpBoxes input')].map(i=>i.value).join('');
}

/* ── resend timer ── */
function fpStartTimer() {
  clearInterval(fpTimerInterval);
  let t = 60;
  const btn  = document.getElementById('fpResendBtn');
  const span = document.getElementById('fpTimer');
  btn.disabled = true;
  span.textContent = t;
  fpTimerInterval = setInterval(() => {
    span.textContent = --t;
    if (t <= 0) { clearInterval(fpTimerInterval); btn.disabled = false; }
  }, 1000);
}

function fpResendOTP() {
  const fd = new FormData();
  fd.append('forgot_password', '1');
  fd.append('fp_email', fpCurrentEmail);
  doPost(fd, 'fpError2', () => {
    fpStartTimer();
    document.getElementById('fpError2').textContent = '';
  });
}

/* ── step 1: send OTP ── */
document.getElementById('fpForm1').addEventListener('submit', function(e) {
  e.preventDefault();
  fpCurrentEmail = document.getElementById('fpEmail').value.trim();
  const fd = new FormData();
  fd.append('forgot_password', '1');
  fd.append('fp_email', fpCurrentEmail);
  doPost(fd, 'fpError1', d => {
    const suc = document.getElementById('fpSuccess1');
    suc.textContent = d.message || 'OTP sent! Check your inbox.';
    suc.style.display = 'block';
    setTimeout(() => {
      document.getElementById('fpEmailDisplay').textContent = fpCurrentEmail;
      fpBuildOtp();
      fpStartTimer();
      fpGoToStep(2);
    }, 800);
  });
});

/* ── step 2: verify OTP ── */
document.getElementById('fpForm2').addEventListener('submit', function(e) {
  e.preventDefault();
  const otp = fpGetOtp();
  if (otp.length < 6) { document.getElementById('fpError2').textContent = 'Please enter all 6 digits.'; return; }
  const fd = new FormData();
  fd.append('verify_reset_otp', '1');
  fd.append('otp', otp);
  doPost(fd, 'fpError2', () => {
    clearInterval(fpTimerInterval);
    fpGoToStep(3);
  });
});

/* ── step 3: reset password ── */
document.getElementById('fpForm3').addEventListener('submit', function(e) {
  e.preventDefault();
  const pw  = document.getElementById('fpNewPw').value;
  const cpw = document.getElementById('fpConfirmPw').value;
  const err = document.getElementById('fpError3');
  err.textContent = '';

  if (pw !== cpw)           { err.textContent = 'Passwords do not match.'; return; }
  if (pw.length < 8)        { err.textContent = 'Password must be at least 8 characters.'; return; }
  if (!/[A-Z]/.test(pw))   { err.textContent = 'Password needs an uppercase letter.'; return; }
  if (!/[a-z]/.test(pw))   { err.textContent = 'Password needs a lowercase letter.'; return; }
  if (!/[0-9]/.test(pw))   { err.textContent = 'Password needs a number.'; return; }
  if (!/[\W_]/.test(pw))   { err.textContent = 'Password needs a special character.'; return; }

  const fd = new FormData();
  fd.append('reset_password', '1');
  fd.append('password', pw);
  fd.append('confirm_password', cpw);
  doPost(fd, 'fpError3', d => {
    const suc = document.getElementById('fpSuccess3');
    suc.textContent = d.message || '✓ Password reset! You can now log in.';
    suc.style.display = 'block';
    document.getElementById('fpForm3').style.display = 'none';
    setTimeout(() => { closeForgotPopup(); openPopup(); }, 2200);
  });
});

/* ── strength checker for forgot-pw step 3 ── */
function checkStrengthFp(pw) {
  const rules = { len:pw.length>=8, up:/[A-Z]/.test(pw), lo:/[a-z]/.test(pw), num:/[0-9]/.test(pw), sp:/[\W_]/.test(pw) };
  const map = { len:'fp-req-len', up:'fp-req-up', lo:'fp-req-lo', num:'fp-req-num', sp:'fp-req-sp' };
  Object.entries(rules).forEach(([k,v]) => {
    const li = document.getElementById(map[k]);
    li.classList.toggle('ok', v);
    li.querySelector('.ci').textContent = v ? '✓' : '○';
  });
  const score = Object.values(rules).filter(Boolean).length;
  const colors = ['#ef4444','#f97316','#eab308','#80a833','#22c55e'];
  const labels = ['Very Weak','Weak','Fair','Strong','Very Strong'];
  document.getElementById('fpSFill').style.width = (score*20)+'%';
  document.getElementById('fpSFill').style.background = colors[score-1]||'#e5e7eb';
  document.getElementById('fpSLabel').textContent = pw?(labels[score-1]||''):'';
  fpCheckMatch();
}

function fpCheckMatch() {
  const pw = document.getElementById('fpNewPw').value;
  const cpw = document.getElementById('fpConfirmPw').value;
  const el = document.getElementById('fpMatchMsg');
  if (!cpw) { el.textContent=''; return; }
  if (pw===cpw) { el.textContent='✓ Passwords match'; el.className='match-msg match-ok'; }
  else          { el.textContent='✗ Passwords do not match'; el.className='match-msg match-no'; }
}
</script>

    <!-- AR card -->
    <section id="ar-skin-analysis" class="ar-card">
      <div class="ar-left">
        <h2>AR Skin Analysis</h2>
        <p class="lead">
          Experience our advanced AR skin analysis technology. Get instant insights about your skin type,
          concerns, and personalized treatment recommendations.
        </p>
        <ul class="ar-list">
          <li>Instant skin type detection</li>
          <li>Identify skin concerns and issues</li>
          <li>Personalized treatment recommendations</li>
        </ul>
        <div class="ar-cta-row">
          <a class="small-pill" href="#">Start Analysis</a>
        </div>
      </div>

      <div class="ar-right">
        <div class="ar-image">
          <img src="skin-analysis.jpg" alt="Skin analysis" onerror="this.src='https://i.ibb.co/FhGvxFY/skin-analysis.jpg'"/>
        </div>
      </div>
    </section>

    <!-- Signature treatments -->
<section id="treatments" class="section treatments-section">
  <div class="section-header">
    <p class="kicker">OUR EXPERTISE</p>
    <h2 class="section-title">Signature Treatments</h2>
    <p class="section-sub">DISCOVER TRANSFORMATIVE TREATMENTS DESIGNED FOR YOUR UNIQUE SKINCARE NEEDS</p>
  </div>

  <div class="treatments-grid">
    <?php if ($servicesResult && $servicesResult->num_rows > 0): ?>
      <?php while ($row = $servicesResult->fetch_assoc()): ?>
        <article class="treatment-card">
          <div class="treatment-image">
            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" 
                 onerror="this.src='https://i.ibb.co/2s7sG4v/placeholder.png'"/>
          </div>
          <h3><?= htmlspecialchars($row['name']) ?></h3>
          <p><?= htmlspecialchars($row['description']) ?></p>
          <p class="price">₱<?= number_format($row['price'], 2) ?></p>
        </article>
      <?php endwhile; ?>
    <?php else: ?>
      <p style="text-align:center; color:#666;">No services found.</p>
    <?php endif; ?>
  </div>

  <div class="center-btn">
    <a class="view-all" href="#">View All Treatments</a>
  </div>
</section>

<!-- Shop -->
<section id="shop" class="shop-products">
  <div class="section-header">
    <p class="kicker">OUR PRODUCTS</p>
    <h2 class="section-title">PRODUCTS</h2>
    <p class="section-sub">Check out our latest skincare products available for purchase</p>
  </div>

  <div class="shop-grid">
    <?php if ($shopResult && $shopResult->num_rows > 0): ?>
      <?php while ($product = $shopResult->fetch_assoc()): ?>
        <article class="shop-card">
          <div class="shop-image">
            <img src="uploads/<?= htmlspecialchars($product['image']) ?>" 
                 alt="<?= htmlspecialchars($product['product_name']) ?>" 
                 onerror="this.src='https://i.ibb.co/2s7sG4v/placeholder.png'"/>
          </div>
          <h3><?= htmlspecialchars($product['product_name']) ?></h3>
          <p>₱<?= number_format($product['selling_price'], 2) ?></p>
        </article>
      <?php endwhile; ?>
    <?php else: ?>
      <p style="text-align:center; color:#666;">No products available.</p>
    <?php endif; ?>
  </div>
</section>