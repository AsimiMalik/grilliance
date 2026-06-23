<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['_csrf'] ?? '')) { $_SESSION['error']='Invalid request'; header('Location: bookings.php'); exit(); }
$bid = (int)($_POST['booking_id'] ?? 0);
if ($bid) {
    $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$bid]);
    try {
        $conn->prepare("INSERT INTO admin_audit (admin_user_id,action,target_user_id,details) VALUES (?,?,?,?)")->execute([$_SESSION['user_id'],'cancel_booking',null,json_encode(['booking_id'=>$bid])]);
    } catch(Exception $e) {}
    $_SESSION['success'] = "Booking #$bid cancelled.";
}
header('Location: bookings.php'); exit();
