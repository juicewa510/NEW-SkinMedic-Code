<?php
session_start();
include 'config.php';
 
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header('Location: index.php?login=true');
    exit();
}
 
$user_id = $_SESSION['user_id'];
 
/* Auto-create staff record if missing */
$check = $conn->query("SELECT * FROM staff WHERE user_id = $user_id");
if ($check->num_rows == 0) {
    $conn->query("INSERT INTO staff (user_id) VALUES ($user_id)");
}
 
/* --- UPDATE PERSONAL DETAILS --- */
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
 
/* --- UPDATE EMPLOYMENT DETAILS --- */
if (isset($_POST['update_employment'])) {
    $position   = $conn->real_escape_string($_POST['position']);
    $department = $conn->real_escape_string($_POST['department']);
    $shift      = $conn->real_escape_string($_POST['shift_schedule']);
    $hire_date  = $conn->real_escape_string($_POST['hire_date']);
 
    $conn->query("UPDATE staff SET position='$position', department='$department', shift_schedule='$shift', hire_date='$hire_date' WHERE user_id=$user_id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* --- UPLOAD PROFILE PICTURE --- */
if (isset($_POST['upload_pic'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $file    = $_FILES['profile_pic'];
        $allowed = ['jpg','jpeg','png'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = time() . "." . $ext;
            move_uploaded_file($file['tmp_name'], "uploads/" . $filename);
            $conn->query("UPDATE staff SET profile_picture='$filename' WHERE user_id=$user_id");
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
 
/* --- GET DATA --- */
$query = $conn->prepare("
    SELECT u.user_id, u.firstName, u.lastName, u.email, u.gender, u.address, u.phone_no,
           s.staff_id, s.position, s.department, s.hire_date, s.shift_schedule, s.profile_picture
    FROM users u
    LEFT JOIN staff s ON u.user_id = s.user_id
    WHERE u.user_id = ?
");
$query->bind_param("i", $user_id);
$query->execute();
$staff = $query->get_result()->fetch_assoc();
 
if (!$staff) {
    $staff = [
        'user_id'=>'','firstName'=>'','lastName'=>'','email'=>'','gender'=>'',
        'address'=>'','phone_no'=>'','staff_id'=>'','position'=>'','department'=>'',
        'hire_date'=>'','shift_schedule'=>'','profile_picture'=>''
    ];
}
 
$profile_pic = !empty($staff['profile_picture']) ? "uploads/" . $staff['profile_picture'] : "uploads/default.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile - SkinMedic</title>
<link rel="stylesheet" href="users_style.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ── Reset & Base ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
.main {
    font-family: 'DM Sans', sans-serif;
    background: #f0f2f5;
    min-height: 100vh;
    padding: 30px 35px;
}
 
/* ── Page Title ── */
.page-title {
    font-size: 1.85rem;
    font-weight: 300;
    color: #2c3e50;
    letter-spacing: -0.5px;
    margin-bottom: 25px;
}
 
/* ── Profile Header Card ── */
.profile-header-card {
    background: #fff;
    border: 1px solid #e2e6ea;
    border-radius: 6px;
    padding: 22px 28px;
    display: flex;
    align-items: center;
    gap: 24px;
    margin-bottom: 22px;
}
 
.profile-pic-wrapper {
    position: relative;
    flex-shrink: 0;
}
 
.profile-pic-wrapper img {
    width: 90px;
    height: 90px;
    border-radius: 4px;
    object-fit: cover;
    border: 1px solid #ddd;
    display: block;
}
 
.pic-upload-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.45);
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    cursor: pointer;
    transition: opacity 0.2s;
    font-size: 0.7rem;
    color: #fff;
    font-weight: 500;
    letter-spacing: 0.5px;
}
 
.profile-pic-wrapper:hover .pic-upload-overlay { opacity: 1; }
 
.profile-info h2 {
    font-size: 1.1rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 4px;
}
 
.profile-info p {
    font-size: 0.85rem;
    color: #666;
    line-height: 1.7;
}
 
/* ── Tab Panels Row ── */
.panels-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}
 
/* ── Panel Card ── */
.panel-card {
    background: #fff;
    border: 1px solid #e2e6ea;
    border-radius: 6px;
    overflow: hidden;
}
 
.panel-tab {
    display: inline-block;
    background: #f0f2f5;
    border: 1px solid #e2e6ea;
    border-bottom: 1px solid #fff;
    border-radius: 4px 4px 0 0;
    padding: 7px 18px;
    font-size: 0.82rem;
    font-weight: 500;
    color: #555;
    margin: 12px 0 0 14px;
    position: relative;
    z-index: 1;
}
 
.panel-body {
    border-top: 1px solid #e2e6ea;
    padding: 22px 24px 24px;
    margin-top: -1px;
}
 
/* ── Form Fields ── */
.field-row {
    display: grid;
    grid-template-columns: 140px 1fr;
    align-items: center;
    margin-bottom: 14px;
    gap: 10px;
}
 
.field-row label {
    font-size: 0.83rem;
    color: #444;
    font-weight: 500;
}
 
.field-row input[type="text"],
.field-row input[type="email"],
.field-row input[type="tel"],
.field-row input[type="date"],
.field-row select {
    width: 100%;
    padding: 7px 10px;
    font-size: 0.84rem;
    font-family: 'DM Sans', sans-serif;
    border: 1px solid #cdd3da;
    border-radius: 4px;
    background: #f8f9fa;
    color: #333;
    appearance: auto;
    transition: border-color 0.2s, background 0.2s;
}
 
.field-row input:focus,
.field-row select:focus {
    outline: none;
    border-color: #80a833;
    background: #fff;
}
 
.field-row input[readonly] {
    background: #eef0f3;
    color: #777;
    cursor: default;
    border-color: #dde1e7;
}
 
/* ── Save Button ── */
.save-btn {
    margin-top: 18px;
    padding: 8px 22px;
    background: #80a833;
    color: #fff;
    border: none;
    border-radius: 4px;
    font-size: 0.85rem;
    font-family: 'DM Sans', sans-serif;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.2s;
}
 
.save-btn:hover { background: #6d9228; }
 
/* ── Responsive ── */
@media (max-width: 860px) {
    .panels-row { grid-template-columns: 1fr; }
    .main { padding: 20px 15px; }
}
</style>
</head>
<body>
 
<?php include 'sidebar_staff.php'; ?>
 
<div class="main">
 
    <h1 class="page-title">My Profile</h1>
 
    <!-- Profile Header -->
    <div class="profile-header-card">
        <div class="profile-pic-wrapper">
            <img src="<?= $profile_pic ?>" alt="Profile Photo" onerror="this.src='uploads/default.png'">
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
            <h2>
                <?= htmlspecialchars(trim($staff['firstName'] . ' ' . $staff['lastName'])) ?: 'Staff Member' ?>
            </h2>
            <p>
                <?= htmlspecialchars($staff['position'] ?: '—') ?><br>
                <?= htmlspecialchars($staff['department'] ?: '—') ?><br>
                <?= htmlspecialchars($staff['email'] ?: '—') ?>
            </p>
        </div>
    </div>
 
    <!-- Two-panel row -->
    <div class="panels-row">
 
        <!-- Personal Details -->
        <div class="panel-card">
            <div class="panel-tab">Personal Details</div>
            <div class="panel-body">
                <form method="POST">
                    <input type="hidden" name="update_personal">
 
                    <div class="field-row">
                        <label>First Name</label>
                        <input type="text" name="firstName" value="<?= htmlspecialchars($staff['firstName']) ?>" required>
                    </div>
                    <div class="field-row">
                        <label>Last Name</label>
                        <input type="text" name="lastName" value="<?= htmlspecialchars($staff['lastName']) ?>" required>
                    </div>
                    <div class="field-row">
                        <label>Email</label>
                        <input type="email" value="<?= htmlspecialchars($staff['email']) ?>" readonly>
                    </div>
                    <div class="field-row">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="male"   <?= $staff['gender']==='male'   ? 'selected':'' ?>>Male</option>
                            <option value="female" <?= $staff['gender']==='female' ? 'selected':'' ?>>Female</option>
                            <option value="others" <?= $staff['gender']==='others' ? 'selected':'' ?>>Others</option>
                        </select>
                    </div>
                    <div class="field-row">
                        <label>Phone No.</label>
                        <input type="tel" name="phone_no" value="<?= htmlspecialchars($staff['phone_no']) ?>">
                    </div>
                    <div class="field-row">
                        <label>Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($staff['address']) ?>">
                    </div>
 
                    <button type="submit" class="save-btn">Save Changes</button>
                </form>
            </div>
        </div>
 
        <!-- Employment Details -->
        <div class="panel-card">
            <div class="panel-tab">Employment Details</div>
            <div class="panel-body">
                <form method="POST">
                    <input type="hidden" name="update_employment">
 
                    <div class="field-row">
                        <label>Staff ID</label>
                        <input type="text" value="<?= htmlspecialchars($staff['staff_id']) ?>" readonly>
                    </div>
                    <div class="field-row">
                        <label>Hire Date</label>
                        <input type="date" name="hire_date" value="<?= htmlspecialchars($staff['hire_date'] ?: '') ?>">
                    </div>
                    <div class="field-row">
                        <label>Position</label>
                        <input type="text" name="position" value="<?= htmlspecialchars($staff['position']) ?>">
                    </div>
                    <div class="field-row">
                        <label>Department</label>
                        <input type="text" name="department" value="<?= htmlspecialchars($staff['department']) ?>">
                    </div>
                    <div class="field-row">
                        <label>Shift Schedule</label>
                        <input type="text" name="shift_schedule" value="<?= htmlspecialchars($staff['shift_schedule']) ?>">
                    </div>
 
                    <button type="submit" class="save-btn">Save Changes</button>
                </form>
            </div>
        </div>
 
    </div><!-- /panels-row -->
 
</div><!-- /main -->
 
</body>
</html>