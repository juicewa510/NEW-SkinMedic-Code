<?php
session_start();
include 'config.php';
 
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header('Location: index.php?login=true');
    exit();
}
 
$user_id = intval($_SESSION['user_id']);
 
/* ── Auto-create patient record if missing ── */
$chk = $conn->query("SELECT patient_id FROM Patient WHERE user_id = $user_id");
if ($chk->num_rows == 0) {
    $conn->query("INSERT INTO Patient (user_id) VALUES ($user_id)");
}
 
/* ── Upload Profile Picture ── */
if (isset($_POST['upload_pic'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $file    = $_FILES['profile_pic'];
        $allowed = ['jpg','jpeg','png'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = time() . '.' . $ext;
            move_uploaded_file($file['tmp_name'], 'uploads/' . $filename);
            $conn->query("UPDATE Patient SET profile_picture='$filename' WHERE user_id=$user_id");
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* ── Update Personal Details ── */
if (isset($_POST['update_personal'])) {
    $firstName = $conn->real_escape_string($_POST['firstName']);
    $lastName  = $conn->real_escape_string($_POST['lastName']);
    $gender    = $conn->real_escape_string($_POST['gender']);
    $address   = $conn->real_escape_string($_POST['address']);
    $phone_no  = $conn->real_escape_string($_POST['phone_no']);
 
    $conn->query("UPDATE users SET firstName='$firstName', lastName='$lastName', gender='$gender', address='$address', phone_no='$phone_no' WHERE user_id=$user_id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* ── Update Medical Details ── */
if (isset($_POST['update_medical'])) {
    $medical_history = $conn->real_escape_string($_POST['medical_history']);
    $allergies       = $conn->real_escape_string($_POST['allergies']);
    $ec_name         = $conn->real_escape_string($_POST['emergency_contact_name']);
    $ec_phone        = $conn->real_escape_string($_POST['emergency_contact_phone']);
 
    $conn->query("UPDATE Patient SET
        medical_history='$medical_history',
        allergies='$allergies',
        emergency_contact_name='$ec_name',
        emergency_contact_phone='$ec_phone'
        WHERE user_id=$user_id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* ── Fetch Data ── */
$q = $conn->prepare("
    SELECT u.user_id, u.firstName, u.lastName, u.email, u.gender, u.address, u.phone_no,
           p.patient_id, p.medical_history, p.allergies,
           p.emergency_contact_name, p.emergency_contact_phone, p.profile_picture
    FROM users u
    LEFT JOIN Patient p ON u.user_id = p.user_id
    WHERE u.user_id = ?
");
$q->bind_param("i", $user_id);
$q->execute();
$data = $q->get_result()->fetch_assoc();
 
if (!$data) $data = [
    'firstName'=>'','lastName'=>'','email'=>'','gender'=>'','address'=>'','phone_no'=>'',
    'patient_id'=>'','medical_history'=>'','allergies'=>'',
    'emergency_contact_name'=>'','emergency_contact_phone'=>'','profile_picture'=>''
];
 
$profile_pic = !empty($data['profile_picture']) && $data['profile_picture'] !== 'default.png'
    ? 'uploads/' . $data['profile_picture']
    : 'uploads/default.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile - SkinMedic</title>
<link rel="stylesheet" href="users_style.css">
<style>
body { display: flex; min-height: 100vh; }
.main { margin-left: 260px; flex: 1; padding: 32px 36px; min-height: 100vh; background: #f5f4f0; }
.topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
.topbar h2 { font-size: 1.4rem; font-weight: 700; color: #1a1f16; }
.date-box { background: #fff; border: 1px solid #e2e6ea; border-radius: 8px; padding: 8px 16px; text-align: right; font-size: 0.8rem; color: #666; }
.date-box strong { display: block; color: #1a1f16; font-size: 0.9rem; }
.page-title {
    font-size: 1.4rem; font-weight: 600;
    color: #2c3e50; margin-bottom: 20px;
}
 
/* ── Profile Header Card ── */
.profile-header-card {
    background: #fff; border: 1px solid #e2e6ea;
    border-radius: 10px; padding: 20px 24px;
    display: flex; align-items: center; gap: 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
}
 
.profile-pic-wrapper { position: relative; flex-shrink: 0; }
 
.profile-pic-wrapper img {
    width: 85px; height: 85px; border-radius: 50%;
    object-fit: cover; border: 3px solid #80a833; display: block;
}
 
.pic-upload-overlay {
    position: absolute; inset: 0; background: rgba(0,0,0,0.45);
    border-radius: 50%; display: flex; align-items: center;
    justify-content: center; opacity: 0; cursor: pointer;
    transition: opacity 0.2s; font-size: 0.65rem;
    color: #fff; font-weight: 600; letter-spacing: 0.4px;
    text-align: center; padding: 6px;
}
.profile-pic-wrapper:hover .pic-upload-overlay { opacity: 1; }
 
.profile-info h2 { font-size: 1.05rem; font-weight: 600; color: #2c3e50; margin-bottom: 3px; }
.profile-info p  { font-size: 0.82rem; color: #666; line-height: 1.65; margin: 0; }
 
/* ── Panels ── */
.panels-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}
 
.panel-card {
    background: #fff; border: 1px solid #e2e6ea;
    border-radius: 10px; overflow: hidden;
    box-shadow: 0 1px 4px rgba(0,0,0,0.05);
}
 
.panel-tab {
    display: inline-block;
    background: #f0f2f5; border: 1px solid #e2e6ea;
    border-bottom: 1px solid #fff; border-radius: 4px 4px 0 0;
    padding: 6px 16px; font-size: 0.81rem; font-weight: 600;
    color: #555; margin: 10px 0 0 12px; position: relative; z-index: 1;
}
 
.panel-body {
    border-top: 1px solid #e2e6ea;
    padding: 20px 22px 22px; margin-top: -1px;
}
 
/* ── Form Fields ── */
.field-row {
    display: grid;
    grid-template-columns: 145px 1fr;
    align-items: flex-start;
    margin-bottom: 13px; gap: 10px;
}
 
.field-row label {
    font-size: 0.82rem; color: #444;
    font-weight: 500; padding-top: 8px;
}
 
.field-row input[type="text"],
.field-row input[type="email"],
.field-row input[type="tel"],
.field-row select,
.field-row textarea {
    width: 100%; padding: 7px 10px;
    font-size: 0.83rem; font-family: inherit;
    border: 1px solid #cdd3da; border-radius: 6px;
    background: #f8f9fa; color: #333;
    transition: border-color 0.2s, background 0.2s;
    resize: vertical;
}
 
.field-row input:focus,
.field-row select:focus,
.field-row textarea:focus {
    outline: none; border-color: #80a833; background: #fff;
}
 
.field-row input[readonly] {
    background: #eef0f3; color: #777;
    cursor: default; border-color: #dde1e7;
}
 
.save-btn {
    margin-top: 16px; padding: 8px 20px;
    background: #80a833; color: #fff; border: none;
    border-radius: 6px; font-size: 0.84rem;
    font-weight: 500; cursor: pointer;
    transition: background 0.2s;
}
.save-btn:hover { background: #6d9228; }
 
@media (max-width: 800px) {
    .panels-row { grid-template-columns: 1fr; }
}
</style>
</head>
<body style="background:#f5f4f0;display:flex;min-height:100vh;">
 
<?php include 'sidebar_patient.php'; ?>
 
<div class="main" style="margin-left:260px;flex:1;padding:32px 36px;min-height:100vh;">
 
    <div class="topbar">
        <h2>My Profile</h2>
        <div class="date-box">
            <p>Today's Date</p>
            <strong><?= date("Y-m-d"); ?></strong>
        </div>
    </div>
 
    <!-- Profile Header -->
    <div class="profile-header-card">
        <div class="profile-pic-wrapper">
            <img src="<?= $profile_pic ?>" alt="Profile" onerror="this.src='uploads/default.png'">
            <form method="POST" enctype="multipart/form-data" id="picForm">
                <input type="hidden" name="upload_pic">
                <input type="file" name="profile_pic" id="picInput" hidden accept="image/jpg,image/jpeg,image/png"
                       onchange="document.getElementById('picForm').submit();">
                <div class="pic-upload-overlay" onclick="document.getElementById('picInput').click()">
                    CHANGE PHOTO
                </div>
            </form>
        </div>
        <div class="profile-info">
            <h2><?= htmlspecialchars(trim($data['firstName'] . ' ' . $data['lastName'])) ?: 'Patient' ?></h2>
            <p>
                Patient ID: #<?= htmlspecialchars($data['patient_id'] ?: '—') ?><br>
                <?= htmlspecialchars($data['email'] ?: '—') ?><br>
                <?= htmlspecialchars($data['phone_no'] ?: 'No phone on file') ?>
            </p>
        </div>
    </div>
 
    <!-- Two Panels -->
    <div class="panels-row">
 
        <!-- Personal Details -->
        <div class="panel-card">
            <div class="panel-tab">Personal Details</div>
            <div class="panel-body">
                <form method="POST">
                    <input type="hidden" name="update_personal">
 
                    <div class="field-row">
                        <label>First Name</label>
                        <input type="text" name="firstName" value="<?= htmlspecialchars($data['firstName']) ?>" required>
                    </div>
                    <div class="field-row">
                        <label>Last Name</label>
                        <input type="text" name="lastName" value="<?= htmlspecialchars($data['lastName']) ?>" required>
                    </div>
                    <div class="field-row">
                        <label>Email</label>
                        <input type="email" value="<?= htmlspecialchars($data['email']) ?>" readonly>
                    </div>
                    <div class="field-row">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="male"   <?= $data['gender']==='male'   ? 'selected':'' ?>>Male</option>
                            <option value="female" <?= $data['gender']==='female' ? 'selected':'' ?>>Female</option>
                            <option value="others" <?= $data['gender']==='others' ? 'selected':'' ?>>Others</option>
                        </select>
                    </div>
                    <div class="field-row">
                        <label>Phone No.</label>
                        <input type="tel" name="phone_no" value="<?= htmlspecialchars($data['phone_no']) ?>">
                    </div>
                    <div class="field-row">
                        <label>Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($data['address']) ?>">
                    </div>
 
                    <button type="submit" class="save-btn">Save Changes</button>
                </form>
            </div>
        </div>
 
        <!-- Medical Details -->
        <div class="panel-card">
            <div class="panel-tab">Medical Details</div>
            <div class="panel-body">
                <form method="POST">
                    <input type="hidden" name="update_medical">
 
                    <div class="field-row">
                        <label>Patient ID</label>
                        <input type="text" value="<?= htmlspecialchars($data['patient_id'] ?: '—') ?>" readonly>
                    </div>
                    <div class="field-row">
                        <label>Medical History</label>
                        <textarea name="medical_history" rows="3"><?= htmlspecialchars($data['medical_history']) ?></textarea>
                    </div>
                    <div class="field-row">
                        <label>Allergies</label>
                        <textarea name="allergies" rows="2"><?= htmlspecialchars($data['allergies']) ?></textarea>
                    </div>
                    <div class="field-row">
                        <label>Emergency Contact</label>
                        <input type="text" name="emergency_contact_name"
                               value="<?= htmlspecialchars($data['emergency_contact_name']) ?>"
                               placeholder="Contact name">
                    </div>
                    <div class="field-row">
                        <label>Emergency Phone</label>
                        <input type="tel" name="emergency_contact_phone"
                               value="<?= htmlspecialchars($data['emergency_contact_phone']) ?>"
                               placeholder="Contact phone">
                    </div>
 
                    <button type="submit" class="save-btn">Save Changes</button>
                </form>
            </div>
        </div>
 
    </div><!-- /panels-row -->
 
</div><!-- /main -->
 
</body>
</html>