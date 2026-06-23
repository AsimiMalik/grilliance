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
    $row = $conn->prepare("SELECT is_active FROM users WHERE id=? LIMIT 1");
    $row->execute([$uid]); $cur = $row->fetch(PDO::FETCH_ASSOC);
    $new = ($cur && $cur['is_active']) ? 0 : 1;
    $conn->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$new,$uid]);
    try { $conn->prepare("INSERT INTO admin_audit (admin_user_id,action,target_user_id,details) VALUES (?,?,?,?)")->execute([$_SESSION['user_id'],'toggle_active',$uid,json_encode(['new'=>$new])]); } catch(Exception $e) {}
    $_SESSION['success'] = $new ? 'Tutor reactivated.' : 'Tutor suspended.';
}
header('Location: tutors.php'); exit();
