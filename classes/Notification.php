<?php
class Notification {
    private $conn;
    public function __construct($pdo){
        $this->conn = $pdo;
    }

    /**
     * Create a notification for a user.
     * Matches the real `notifications` table: id, user_id, type, title, message, related_id, is_read, created_at
     */
    public function create($user_id, $type, $message, $title = null, $related_id = null){
        $stmt = $this->conn->prepare("INSERT INTO notifications (user_id, type, title, message, related_id) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$user_id, $type, $title, $message, $related_id]);
    }
}
