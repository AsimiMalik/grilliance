<?php
session_start();

require_once "../classes/Database.php";
require_once "../classes/User.php";
require_once "../classes/Validate.php";
$db = new Database();
$conn = $db->connect();

$user = new User($conn);

if (isset($_POST['register'])) {

    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'] ?? '';

    // Tutor agreement must be ticked
    if ($role === 'tutor' && empty($_POST['tutor_agree'])) {
        $_SESSION['error'] = 'You must read and agree to the tutor accountability standards before registering.';
        header('Location: ../auth/register.php'); exit();
    }


    // Validate fullname
    $error = Validate::validateFullName($fullname);

    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../auth/register.php");
        exit();
    }

    // Validate email
    $error = Validate::validateEmail($email);

    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../auth/register.php");
        exit();
    }

    // Validate password
    $error = Validate::validatePassword($password);

    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../auth/register.php");
        exit();
    }

    // Validate confirm password
    $error = Validate::validateConfirmPassword(
        $password,
        $confirm_password
    );

    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../auth/register.php");
        exit();
    }

    // Validate role
    $error = Validate::validateRole($role);

    if ($error) {
        $_SESSION['error'] = $error;
        header("Location: ../auth/register.php");
        exit();
    }

    $result = $user->register(
        $fullname,
        $email,
        $password,
        $role
    );

    if ($result) {

        $_SESSION['success'] =
            "Account created successfully! Please login.";

        header("Location: ../auth/login.php");
        exit();
    }

    $_SESSION['error'] =
        "Registration failed! Email may already exist.";

    header("Location: ../auth/register.php");
    exit();
}