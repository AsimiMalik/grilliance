<?php
session_start();
require_once __DIR__ . '/../includes/csrf.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../messages/inbox.php'); exit(); }
if (!isset($_POST['_csrf']) || !verify_csrf($_POST['_csrf'])) { $_SESSION['flash_error']='Invalid CSRF token'; header('Location: ../messages/inbox.php'); exit(); }

$receiver_id = (int)($_POST['receiver_id'] ?? 0);
$body = trim($_POST['body'] ?? '');
// normalize booking_id: treat empty or zero as null to avoid FK violations
$booking_id = isset($_POST['booking_id']) && $_POST['booking_id'] !== '' ? (int)$_POST['booking_id'] : null;
if ($booking_id !== null && $booking_id <= 0) $booking_id = null;

if ($receiver_id <= 0 || $body === '') { $_SESSION['flash_error']='Recipient and message body required'; header('Location: ../messages/compose.php?receiver_id=' . $receiver_id); exit(); }
if ($receiver_id === (int)$_SESSION['user_id']) { $_SESSION['flash_error']='You cannot message yourself'; header('Location: ../messages/inbox.php'); exit(); }

// validate receiver exists to avoid FK errors
require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();
$u = $conn->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
$u->execute([$receiver_id]);
$exists = $u->fetchColumn();
if (!$exists) {
	$_SESSION['flash_error'] = 'Recipient not found';
	header('Location: ../messages/compose.php?receiver_id=' . $receiver_id);
	exit();
}

// if a booking_id was provided, ensure it exists (avoid FK constraint errors)
if ($booking_id !== null) {
	try {
		$b = $conn->prepare('SELECT id FROM bookings WHERE id = ? LIMIT 1');
		$b->execute([$booking_id]);
		$bk = $b->fetchColumn();
		if (!$bk) {
			$booking_id = null;
		}
	} catch (Exception $e) {
		$booking_id = null;
	}
}

require_once __DIR__ . '/../classes/Message.php';
$msg = new Message($conn);
try {
	$ok = $msg->send((int)$_SESSION['user_id'], $receiver_id, $body, $booking_id);
	if ($ok) {
		header('Location: ../messages/chat.php?user=' . $receiver_id);
		exit();
	} else {
		$err = method_exists($msg,'getErrorInfo') ? $msg->getErrorInfo() : null;
		$_SESSION['flash_error'] = 'Unable to send message' . ($err ? (': ' . implode(' | ', $err)) : '');
	}
} catch (Exception $e) {
	$logDir = __DIR__ . '/../logs';
	if (!is_dir($logDir)) @mkdir($logDir,0755,true);
	$logFile = $logDir . '/message_errors.log';
	$logMsg = date('c') . " - exception sending message - receiver={$receiver_id} sender={$_SESSION['user_id']}\n" . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n\n";
	file_put_contents($logFile, $logMsg, FILE_APPEND | LOCK_EX);
	$_SESSION['flash_error'] = 'Exception sending message: ' . $e->getMessage();
}
header('Location: ../messages/compose.php?receiver_id=' . $receiver_id);
exit();
