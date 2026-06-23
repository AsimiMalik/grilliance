<?php
require_once __DIR__ . '/Database.php';

/**
 * Message class — rebuilt to match the ACTUAL database schema:
 *   conversations(id, participant_1_id, participant_2_id, booking_id, last_message_id, last_message_at, created_at)
 *   messages(id, conversation_id, sender_id, body, message_type, is_read, deleted_at_sender, deleted_at_receiver, created_at)
 *
 * The old version of this class assumed messages had receiver_id/subject columns directly on it.
 * That schema no longer exists, so every query in the old class would fail. Everything below
 * works through the conversations table instead.
 */
class Message {
    private $conn;

    public function __construct($pdo = null) {
        if ($pdo) {
            $this->conn = $pdo;
        } else {
            $db = new Database();
            $this->conn = $db->connect();
        }
    }

    /**
     * Find the conversation between two users, creating it if it doesn't exist yet.
     * participant_1_id is always stored as the smaller user id so the UNIQUE(participant_1_id, participant_2_id)
     * constraint can't be violated by the same pair being inserted in reverse order.
     */
    public function findOrCreateConversation(int $userA, int $userB, $booking_id = null): int {
        $p1 = min($userA, $userB);
        $p2 = max($userA, $userB);

        $stmt = $this->conn->prepare("SELECT id FROM conversations WHERE participant_1_id = ? AND participant_2_id = ? LIMIT 1");
        $stmt->execute([$p1, $p2]);
        $id = $stmt->fetchColumn();
        if ($id) return (int)$id;

        $ins = $this->conn->prepare("INSERT INTO conversations (participant_1_id, participant_2_id, booking_id, created_at) VALUES (?, ?, ?, NOW())");
        $ins->execute([$p1, $p2, $booking_id]);
        return (int)$this->conn->lastInsertId();
    }

    /** Look up an existing conversation id between two users without creating one. Returns null if none exists. */
    public function getConversationIdBetween(int $userA, int $userB) {
        $p1 = min($userA, $userB);
        $p2 = max($userA, $userB);
        $stmt = $this->conn->prepare("SELECT id FROM conversations WHERE participant_1_id = ? AND participant_2_id = ? LIMIT 1");
        $stmt->execute([$p1, $p2]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : null;
    }

    /** Send a message from one user to another. Creates the conversation on first contact. */
    public function send(int $sender_id, int $receiver_id, string $body, $booking_id = null): bool {
        $body = trim($body);
        if ($sender_id === $receiver_id || $body === '') return false;

        $conversationId = $this->findOrCreateConversation($sender_id, $receiver_id, $booking_id);

        $stmt = $this->conn->prepare("INSERT INTO messages (conversation_id, sender_id, body, created_at) VALUES (?, ?, ?, NOW())");
        $ok = $stmt->execute([$conversationId, $sender_id, $body]);

        if ($ok) {
            $msgId = $this->conn->lastInsertId();
            $this->conn->prepare("UPDATE conversations SET last_message_id = ?, last_message_at = NOW() WHERE id = ?")
                        ->execute([$msgId, $conversationId]);
        }
        return (bool)$ok;
    }

    /**
     * List every conversation a user is part of, with the other participant's details,
     * a preview of the last message, and how many messages in that thread are unread.
     */
    public function getConversations(int $userId): array {
        $sql = "SELECT c.id AS conversation_id,
                       CASE WHEN c.participant_1_id = ? THEN c.participant_2_id ELSE c.participant_1_id END AS other_id,
                       u.fullname AS other_name,
                       u.role AS other_role,
                       COALESCE(tp.profile_pic, pp.profile_pic) AS other_pic,
                       lm.body AS last_body,
                       lm.sender_id AS last_sender_id,
                       COALESCE(c.last_message_at, c.created_at) AS last_at,
                       (SELECT COUNT(*) FROM messages m2 WHERE m2.conversation_id = c.id AND m2.sender_id != ? AND m2.is_read = 0) AS unread_count
                FROM conversations c
                JOIN users u ON u.id = (CASE WHEN c.participant_1_id = ? THEN c.participant_2_id ELSE c.participant_1_id END)
                LEFT JOIN tutor_profile tp ON tp.user_id = u.id
                LEFT JOIN parent_profile pp ON pp.user_id = u.id
                LEFT JOIN messages lm ON lm.id = c.last_message_id
                WHERE c.participant_1_id = ? OR c.participant_2_id = ?
                ORDER BY COALESCE(c.last_message_at, c.created_at) DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * All messages in a conversation, oldest first. Marks any message not sent by $userId as read.
     * Returns null if $userId isn't a participant in that conversation (access control).
     */
    public function getMessages(int $conversationId, int $userId) {
        $check = $this->conn->prepare("SELECT id FROM conversations WHERE id = ? AND (participant_1_id = ? OR participant_2_id = ?) LIMIT 1");
        $check->execute([$conversationId, $userId, $userId]);
        if (!$check->fetchColumn()) return null;

        $this->conn->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ? AND is_read = 0")
                    ->execute([$conversationId, $userId]);

        $stmt = $this->conn->prepare("SELECT m.id, m.conversation_id, m.sender_id, m.body, m.is_read, m.created_at,
                       u.fullname AS sender_name,
                       COALESCE(tp.profile_pic, pp.profile_pic) AS sender_pic
                FROM messages m
                JOIN users u ON u.id = m.sender_id
                LEFT JOIN tutor_profile tp ON tp.user_id = u.id
                LEFT JOIN parent_profile pp ON pp.user_id = u.id
                WHERE m.conversation_id = ?
                ORDER BY m.created_at ASC, m.id ASC");
        $stmt->execute([$conversationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Total unread messages across every conversation a user is part of. */
    public function getUnreadCount(int $userId): int {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM messages m JOIN conversations c ON m.conversation_id = c.id WHERE (c.participant_1_id = ? OR c.participant_2_id = ?) AND m.sender_id != ? AND m.is_read = 0");
        $stmt->execute([$userId, $userId, $userId]);
        return (int)$stmt->fetchColumn();
    }

    /** Used by send-message.php / send-message-ajax.php to surface DB errors for debugging. */
    public function getErrorInfo() {
        if (!$this->conn) return null;
        try {
            return $this->conn->errorInfo();
        } catch (Exception $e) {
            return null;
        }
    }
}
