<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
  header("Location: index.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role']; // patient / staff / doctor

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {

  $file = $_FILES['profile_image'];
  $targetDir = "uploads/profile_pictures/";

  // Create folder if not exists
  if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
  }

  $fileName = uniqid() . "_" . basename($file["name"]);
  $targetFile = $targetDir . $fileName;
  $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

  $allowed = ["jpg", "jpeg", "png", "gif"];

  if (!in_array($fileType, $allowed)) {
    die("❌ Invalid file type. Only JPG, PNG, GIF allowed.");
  }

  if (move_uploaded_file($file["tmp_name"], $targetFile)) {

    /* ===============================
    DYNAMIC TABLE UPDATE
    ================================ */
    if ($role === "patient") {
        $stmt = $conn->prepare("UPDATE Patient SET profile_picture=? WHERE user_id=?");
    } 
    elseif ($role === "staff") {
        $stmt = $conn->prepare("UPDATE Staff SET profile_picture=? WHERE user_id=?");
    } 
    elseif ($role === "doctor") {
        $stmt = $conn->prepare("UPDATE Doctor SET profile_picture=? WHERE user_id=?");
    } 
    else {
        die("Invalid role.");
    }

    $stmt->bind_param("si", $targetFile, $user_id);
    $stmt->execute();

    // Save in session (optional but useful)
    $_SESSION['profile_picture'] = $targetFile;

    header("Location: profile.php?success=1");
    exit();

  } else {
    echo "⚠️ Error uploading file.";
  }
}
?>