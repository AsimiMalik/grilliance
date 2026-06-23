<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tutor') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['_csrf'] ?? '')) {
    $_SESSION['error'] = 'Invalid request.'; header('Location: ../tutor/tutor-session-report.php'); exit();
}

$tutor_id        = $_SESSION['user_id'];
$booking_id      = (int)($_POST['booking_id'] ?? 0);
$topics          = trim($_POST['topics'] ?? '');
$duration        = max(1, (int)($_POST['duration_minutes'] ?? 60));
$attendance      = in_array($_POST['attendance'] ?? '', ['present','late','absent']) ? $_POST['attendance'] : 'present';
$homework        = trim($_POST['homework'] ?? '');
$rating          = isset($_POST['rating']) && $_POST['rating'] !== '' ? (int)$_POST['rating'] : null;
if ($rating !== null) $rating = max(1, min(5, $rating));

// Understanding level is required (Session Validation Rules)
$understanding = isset($_POST['understanding_level']) && $_POST['understanding_level'] !== '' ? (int)$_POST['understanding_level'] : null;
if ($understanding === null) { $_SESSION['error'] = 'Understanding level is required.'; header('Location: ../tutor/tutor-session-report.php'); exit(); }
$understanding = max(1, min(5, $understanding));

// Weak topics: comma-separated free text, trimmed and de-duplicated
$weakTopicsRaw = trim($_POST['weak_topics'] ?? '');
$weakTopics = [];
if ($weakTopicsRaw !== '') {
    $parts = array_map('trim', explode(',', $weakTopicsRaw));
    $weakTopics = array_values(array_unique(array_filter($parts, fn($t) => $t !== '')));
}

// Get parent_id + subject_id from booking, and confirm it belongs to this tutor and is completed
if (!$booking_id) { $_SESSION['error'] = 'Please select a booking.'; header('Location: ../tutor/tutor-session-report.php'); exit(); }
$bkStmt = $conn->prepare("SELECT parent_id, subject_id FROM bookings WHERE id=? AND tutor_id=? AND status='completed' LIMIT 1");
$bkStmt->execute([$booking_id, $tutor_id]);
$bk = $bkStmt->fetch(PDO::FETCH_ASSOC);
if (!$bk) { $_SESSION['error'] = 'Invalid booking selected.'; header('Location: ../tutor/tutor-session-report.php'); exit(); }
$parent_id = (int)$bk['parent_id'];
$subject_id = $bk['subject_id'] ? (int)$bk['subject_id'] : null;

try {
    $stmt = $conn->prepare("INSERT INTO session_reports (booking_id, tutor_id, parent_id, topics, duration_minutes, attendance, understanding_level, homework, rating) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$booking_id, $tutor_id, $parent_id, $topics, $duration, $attendance, $understanding, $homework, $rating]);
    $sessionReportId = (int)$conn->lastInsertId();

    // Log each struggling topic into the weaknesses table
    if (!empty($weakTopics)) {
        $wkStmt = $conn->prepare("INSERT INTO weaknesses (student_id, tutor_id, subject_id, session_report_id, topic, status) VALUES (?, ?, ?, ?, ?, 'active')");
        foreach ($weakTopics as $topic) {
            $wkStmt->execute([$parent_id, $tutor_id, $subject_id, $sessionReportId, $topic]);
        }
    }

    // Notify parent
    try {
        $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'session_report', 'Session Report Submitted', ?)")->execute([$parent_id, 'Your tutor has submitted a session report. Attendance: '.ucfirst($attendance).'. Understanding level: '.$understanding.'/5.']);
    } catch (Exception $e) {}

    // Stagnation detection: if the last 3 understanding_level scores for this student+tutor
    // never improved, alert the parent (checked fresh at submit time).
    try {
        $lvlStmt = $conn->prepare("SELECT understanding_level FROM session_reports WHERE tutor_id=? AND parent_id=? AND understanding_level IS NOT NULL ORDER BY created_at DESC LIMIT 3");
        $lvlStmt->execute([$tutor_id, $parent_id]);
        $levels = array_map('intval', $lvlStmt->fetchAll(PDO::FETCH_COLUMN));
        if (count($levels) === 3 && max($levels) <= min($levels)) {
            $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'stagnation_alert', 'Stagnation Alert', ?)")
                 ->execute([$parent_id, 'Understanding level hasn\'t improved over the last 3 sessions. You may want to discuss this with your tutor.']);
        }
    } catch (Exception $e) {}

    $_SESSION['success'] = 'Session report submitted successfully.';
} catch (Exception $e) {
    $_SESSION['error'] = 'Could not save report: ' . $e->getMessage();
}
header('Location: ../tutor/tutor-session-report.php'); exit();
