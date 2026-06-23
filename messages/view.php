<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit(); }
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = (int)$_SESSION['user_id'];

if ($id > 0) {
    require_once __DIR__ . '/../classes/Database.php';
    $db = new Database(); $conn = $db->connect();
    $stmt = $conn->prepare("SELECT m.conversation_id, c.participant_1_id, c.participant_2_id
                             FROM messages m JOIN conversations c ON m.conversation_id = c.id
                             WHERE m.id = ? AND (c.participant_1_id = ? OR c.participant_2_id = ?) LIMIT 1");
    $stmt->execute([$id, $userId, $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $other = ((int)$row['participant_1_id'] === $userId) ? $row['participant_2_id'] : $row['participant_1_id'];
        header('Location: chat.php?user=' . (int)$other);
        exit();
    }
}

// Fallback: no valid message/conversation found for this user.
header('Location: inbox.php');
exit();
