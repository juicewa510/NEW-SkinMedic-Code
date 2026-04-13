<?php
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    header('Location: index.php?login=true');
    exit();
}

$user_id = $_SESSION['user_id'];

/* =====================
AUTO-CREATE DOCTOR RECORD IF MISSING
===================== */
$check = $conn->query("SELECT * FROM doctor WHERE user_id = $user_id");
if ($check->num_rows == 0) {
    $conn->query("INSERT INTO doctor (user_id) VALUES ($user_id)");
}

/* =====================
UPLOAD PROFILE PICTURE
===================== */
if (isset($_POST['upload_pic'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $file    = $_FILES['profile_pic'];
        $allowed = ['jpg','jpeg','png'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $filename = time() . "." . $ext;
            move_uploaded_file($file['tmp_name'], "uploads/" . $filename);

            // Save to doctor table
            $conn->query("UPDATE doctor SET profile_picture='$filename' WHERE user_id=$user_id");
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* =====================
UPDATE PERSONAL INFO (users table)
===================== */
if (isset($_POST['update_personal'])) {
    $firstName = $conn->real_escape_string($_POST['firstName']);
    $lastName  = $conn->real_escape_string($_POST['lastName']);
    $gender    = $conn->real_escape_string($_POST['gender']);
    $phone     = $conn->real_escape_string($_POST['phone_no']);
    $address   = $conn->real_escape_string($_POST['address']);

    $conn->query("
        UPDATE users
        SET firstName='$firstName', lastName='$lastName',
            gender='$gender', phone_no='$phone', address='$address'
        WHERE user_id=$user_id
    ");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* =====================
UPDATE DOCTOR DETAILS (doctor table)
===================== */
if (isset($_POST['update_doctor'])) {
    $license       = $conn->real_escape_string($_POST['license_number']);
    $specialization = $conn->real_escape_string($_POST['specialization']);
    $experience    = intval($_POST['years_of_experience']);
    $fee           = floatval($_POST['consultation_fee']);
    $schedule      = $conn->real_escape_string($_POST['availability_schedule']);

    $conn->query("
        UPDATE doctor
        SET license_number='$license',
            specialization='$specialization',
            years_of_experience='$experience',
            consultation_fee='$fee',
            availability_schedule='$schedule'
        WHERE user_id=$user_id
    ");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* =====================
FETCH DATA
===================== */
$query = $conn->prepare("
    SELECT u.firstName, u.lastName, u.email, u.gender, u.phone_no, u.address,
           d.doctor_id, d.license_number, d.specialization,
           d.years_of_experience, d.consultation_fee,
           d.availability_schedule, d.profile_picture
    FROM users u
    LEFT JOIN doctor d ON u.user_id = d.user_id
    WHERE u.user_id = ?
");
$query->bind_param("i", $user_id);
$query->execute();
$doctor = $query->get_result()->fetch_assoc();

if (!$doctor) {
    $doctor = [
        'firstName'=>'','lastName'=>'','email'=>'','gender'=>'',
        'phone_no'=>'','address'=>'','doctor_id'=>'',
        'license_number'=>'','specialization'=>'',
        'years_of_experience'=>'','consultation_fee'=>'',
        'availability_schedule'=>'','profile_picture'=>''
    ];
}

$profile_pic = !empty($doctor['profile_picture'])
    ? "uploads/" . $doctor['profile_picture']
    : "uploads/default.png";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Profile - SkinMedic</title>
    <link rel="stylesheet" href="users_style.css">
    <style>
        /* ---- Top info banner ---- */
        .profile-banner {
            background: #fff;
            border-radius: 12px;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.07);
            margin-bottom: 22px;
        }
        .profile-banner img.banner-pic {
            width: 80px; height: 80px; border-radius: 50%;
            object-fit: cover; border: 3px solid #80a833;
        }
        .profile-banner .banner-info h3 { margin: 0 0 4px; font-size: 1.2rem; color: #333; }
        .profile-banner .banner-info p  { margin: 2px 0; font-size: 0.88rem; color: #666; }

        /* ---- Two-column form layout ---- */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .two-col { grid-template-columns: 1fr; } }

        /* ---- Form cards ---- */
        .form-card {
            background: #fff;
            border-radius: 12px;
            padding: 22px 24px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.07);
        }
        .form-card h4 {
            margin: 0 0 16px;
            color: #555;
            font-size: 0.95rem;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 8px;
        }
        .form-row { margin-bottom: 14px; }
        .form-row label {
            display: block;
            font-size: 0.82rem;
            color: #777;
            margin-bottom: 4px;
            font-weight: 600;
        }
        .form-row input, .form-row select, .form-row textarea {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.9rem;
            box-sizing: border-box;
            background: #fafafa;
        }
        .form-row input:focus, .form-row select:focus, .form-row textarea:focus {
            outline: none;
            border-color: #80a833;
            background: #fff;
        }
        .form-row input[readonly] {
            background: #f0f0f0;
            color: #999;
            cursor: not-allowed;
        }
        .save-btn {
            background: #80a833; color: white; border: none;
            padding: 10px 22px; border-radius: 8px;
            cursor: pointer; font-size: 0.9rem;
            transition: background 0.2s; margin-top: 6px;
        }
        .save-btn:hover { background: #629b2a; }
    </style>
</head>
<body style="background:#f5f6fa;">

<?php include 'sidebar_doctor.php'; ?>

<div class="main">

    <div class="topbar"><h2>My Profile</h2></div>

    <!-- Profile Banner -->
    <div class="profile-banner">
        <!-- Click pic to upload -->
        <form method="POST" enctype="multipart/form-data">
            <label for="fileUpload" title="Click to change photo" style="cursor:pointer;">
                <img src="<?= $profile_pic ?>"
                     class="banner-pic"
                     onerror="this.src='uploads/default.png'">
            </label>
            <input type="file" name="profile_pic" id="fileUpload" hidden
                   accept="image/jpeg,image/png"
                   onchange="this.form.submit();">
            <input type="hidden" name="upload_pic">
        </form>

        <div class="banner-info">
            <h3>Dr. <?= htmlspecialchars($doctor['firstName'] . ' ' . $doctor['lastName']) ?></h3>
            <p><?= htmlspecialchars($doctor['specialization'] ?: 'Physician') ?></p>
            <p><?= htmlspecialchars($doctor['email']) ?></p>
        </div>
    </div>

    <!-- Two-column forms -->
    <div class="two-col">

        <!-- Personal Details -->
        <div class="form-card">
            <h4>Personal Details</h4>
            <form method="POST">
                <div class="form-row">
                    <label>First Name</label>
                    <input type="text" name="firstName" value="<?= htmlspecialchars($doctor['firstName']) ?>" required>
                </div>
                <div class="form-row">
                    <label>Last Name</label>
                    <input type="text" name="lastName" value="<?= htmlspecialchars($doctor['lastName']) ?>" required>
                </div>
                <div class="form-row">
                    <label>Email</label>
                    <input type="email" value="<?= htmlspecialchars($doctor['email']) ?>" readonly>
                </div>
                <div class="form-row">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="male"   <?= $doctor['gender']==='male'   ? 'selected':'' ?>>Male</option>
                        <option value="female" <?= $doctor['gender']==='female' ? 'selected':'' ?>>Female</option>
                        <option value="others" <?= $doctor['gender']==='others' ? 'selected':'' ?>>Others</option>
                    </select>
                </div>
                <div class="form-row">
                    <label>Phone No.</label>
                    <input type="text" name="phone_no" value="<?= htmlspecialchars($doctor['phone_no']) ?>">
                </div>
                <div class="form-row">
                    <label>Address</label>
                    <input type="text" name="address" value="<?= htmlspecialchars($doctor['address']) ?>">
                </div>
                <button type="submit" name="update_personal" class="save-btn">Save Changes</button>
            </form>
        </div>

        <!-- Doctor / Employment Details -->
        <div class="form-card">
            <h4>Doctor Details</h4>
            <form method="POST">
                <div class="form-row">
                    <label>Doctor ID</label>
                    <input type="text" value="<?= htmlspecialchars($doctor['doctor_id']) ?>" readonly>
                </div>
                <div class="form-row">
                    <label>License Number</label>
                    <input type="text" name="license_number" value="<?= htmlspecialchars($doctor['license_number']) ?>">
                </div>
                <div class="form-row">
                    <label>Specialization</label>
                    <input type="text" name="specialization" value="<?= htmlspecialchars($doctor['specialization']) ?>">
                </div>
                <div class="form-row">
                    <label>Years of Experience</label>
                    <input type="number" name="years_of_experience" min="0" value="<?= htmlspecialchars($doctor['years_of_experience']) ?>">
                </div>
                <div class="form-row">
                    <label>Consultation Fee (₱)</label>
                    <input type="number" step="0.01" name="consultation_fee" value="<?= htmlspecialchars($doctor['consultation_fee']) ?>">
                </div>
                <div class="form-row">
                    <label>Availability Schedule</label>
                    <input type="text" name="availability_schedule" placeholder="e.g. Mon-Fri 9:00AM-5:00PM"
                           value="<?= htmlspecialchars($doctor['availability_schedule']) ?>">
                </div>
                <button type="submit" name="update_doctor" class="save-btn">Save Changes</button>
            </form>
        </div>

    </div>

</div><!-- .main -->

</body>
</html>