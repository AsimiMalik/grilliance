<?php
session_start();

require_once "../classes/Database.php";
require_once "../classes/User.php";
require_once "../classes/Validate.php";

$db = new Database();
$conn = $db->connect();
$user = new User($conn);

if (isset($_POST['login'])) {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $error = Validate::validateEmail($email);
    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../auth/login.php"); exit();
    }

    $loginUser = $user->login($email, $password);

    if (!$loginUser) {
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: ../auth/login.php"); exit();
    }

    if (isset($loginUser['is_active']) && !(int)$loginUser['is_active']) {
        $_SESSION['error'] = "Your account has been suspended. Please contact support.";
        header("Location: ../auth/login.php"); exit();
    }

    $_SESSION['user_id']  = $loginUser['id'];
    $_SESSION['fullname'] = $loginUser['fullname'];
    $_SESSION['role']     = $loginUser['role'];
    $_SESSION['success']  = "Welcome back, " . htmlspecialchars($loginUser['fullname']) . "!";

    if ($loginUser['role'] === 'tutor') {
        $stmtPic = $conn->prepare("SELECT profile_pic FROM tutor_profile WHERE user_id = ? LIMIT 1");
        $stmtPic->execute([$loginUser['id']]);
        $picRow = $stmtPic->fetch(PDO::FETCH_ASSOC);
        $_SESSION['profile_pic'] = $picRow['profile_pic'] ?? '';

        $stmtP = $conn->prepare("SELECT id FROM tutor_profile WHERE user_id = ? LIMIT 1");
        $stmtP->execute([$loginUser['id']]);
        $hasProfile = (bool)$stmtP->fetch();
        header($hasProfile ? "Location: ../tutor/tutor-dashboard.php" : "Location: ../tutor/tutor-edit-profile.php");
        exit();
    }

    if ($loginUser['role'] === 'parent') {
        $stmtPic = $conn->prepare("SELECT profile_pic FROM parent_profile WHERE user_id = ? LIMIT 1");
        $stmtPic->execute([$loginUser['id']]);
        $picRow = $stmtPic->fetch(PDO::FETCH_ASSOC);
        $_SESSION['profile_pic'] = $picRow['profile_pic'] ?? '';

        $stmtP = $conn->prepare("SELECT id FROM parent_profile WHERE user_id = ? LIMIT 1");
        $stmtP->execute([$loginUser['id']]);
        $hasProfile = (bool)$stmtP->fetch();
        header($hasProfile ? "Location: ../parent/parent-dashboard.php" : "Location: ../parent/parent-edit-profile.php");
        exit();
    }

    if ($loginUser['role'] === 'admin') {
        header("Location: ../admin/dashboard.php"); exit();
    }

    $_SESSION['error'] = "Unknown user role.";
    header("Location: ../auth/login.php"); exit();
}

header("Location: ../auth/login.php"); exit();
