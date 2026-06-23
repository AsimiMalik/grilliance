<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'unauthenticated']); exit(); }
$other = isset($_GET['user']) ? (int)$_GET['user'] : 0;
if ($other <= 0) { http_response_code(400); echo json_encode(['error'=>'invalid_user']); exit(); }

require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Message.php';
$db = new Database(); $conn = $db->connect();
$msg = new Message($conn);

$userId = (int)$_SESSION['user_id'];
$conversationId = $msg->getConversationIdBetween($userId, $other);

if (!$conversationId) {
    // No messages exchanged yet — nothing to show, but not an error.
    echo json_encode(['messages' => []]);
    exit();
}

$rows = $msg->getMessages($conversationId, $userId);
if ($rows === null) {
    // Shouldn't happen since we just resolved the conversation for this user, but guard anyway.
    http_response_code(403); echo json_encode(['error' => 'forbidden']); exit();
}

echo json_encode(['messages' => $rows]);
