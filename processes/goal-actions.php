<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'tutor') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
$tutor_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['_csrf'] ?? '')) {
    $_SESSION['error'] = 'Invalid request.'; header('Location: ../tutor/tutor-goals.php'); exit();
}

$do = $_POST['do'] ?? '';

if ($do === 'create') {
    $student_id  = (int)($_POST['student_id'] ?? 0);
    $subject_id  = isset($_POST['subject_id']) && $_POST['subject_id'] !== '' ? (int)$_POST['subject_id'] : null;
    $target      = trim($_POST['target'] ?? '');
    $target_date = trim($_POST['target_date'] ?? '');
    $target_date = $target_date !== '' ? $target_date : null;

    if (!$student_id || $target === '') {
        $_SESSION['error'] = 'Student and target are required.'; header('Location: ../tutor/tutor-goals.php'); exit();
    }

    $chk = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND parent_id=?");
    $chk->execute([$tutor_id, $student_id]);
    if ((int)$chk->fetchColumn() === 0) {
        $_SESSION['error'] = 'That student has no bookings with you.'; header('Location: ../tutor/tutor-goals.php'); exit();
    }

    try {
        $conn->prepare("INSERT INTO goals (student_id, tutor_id, subject_id, target, target_date, status) VALUES (?, ?, ?, ?, ?, 'active')")
             ->execute([$student_id, $tutor_id, $subject_id, $target, $target_date]);
        try {
            $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'goal_set', 'New Learning Goal', ?)")
                 ->execute([$student_id, 'Your tutor set a new goal: ' . $target]);
        } catch (Exception $e) {}
        $_SESSION['success'] = 'Goal set successfully.';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Could not save: ' . $e->getMessage();
    }
} elseif ($do === 'update_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['active','achieved','missed']) ? $_POST['status'] : null;
    if (!$id || !$status) { $_SESSION['error'] = 'Invalid update.'; header('Location: ../tutor/tutor-goals.php'); exit(); }

    $chk = $conn->prepare("SELECT id FROM goals WHERE id=? AND tutor_id=? LIMIT 1");
    $chk->execute([$id, $tutor_id]);
    if (!$chk->fetchColumn()) { $_SESSION['error'] = 'Not found.'; header('Location: ../tutor/tutor-goals.php'); exit(); }

    try {
        $conn->prepare("UPDATE goals SET status=? WHERE id=?")->execute([$status, $id]);
        $_SESSION['success'] = 'Status updated.';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Could not update: ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'Unknown action.';
}

header('Location: ../tutor/tutor-goals.php'); exit();
