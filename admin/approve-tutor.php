<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: tutors.php'); exit(); }
if (!verify_csrf($_POST['_csrf'] ?? '')) { $_SESSION['error'] = 'Invalid request (CSRF check failed).'; header('Location: tutors.php'); exit(); }
$uid = (int)($_POST['user_id'] ?? 0);
if ($uid) {
    $conn->prepare("UPDATE tutor_profile SET is_verified=1 WHERE user_id=?")->execute([$uid]);
    try { $conn->prepare("INSERT INTO admin_audit (admin_user_id,action,target_user_id) VALUES (?,?,?)")->execute([$_SESSION['user_id'],'verify_tutor',$uid]); } catch(Exception $e) {}
    $_SESSION['success'] = 'Tutor verified.';
}
header('Location: tutors.php'); exit();
