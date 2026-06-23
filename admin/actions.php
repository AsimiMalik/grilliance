<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php'); exit();
}
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
$admin_id = $_SESSION['user_id'];

// ── GET: export audit logs as CSV ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_logs') {
    $rows = $conn->query("
        SELECT aa.id, aa.action, aa.created_at,
               u.fullname AS admin_name, u.email AS admin_email,
               tu.fullname AS target_name, aa.target_user_id, aa.details
        FROM admin_audit aa
        LEFT JOIN users u  ON aa.admin_user_id  = u.id
        LEFT JOIN users tu ON aa.target_user_id = tu.id
        ORDER BY aa.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="brilliance_audit_log_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Action','Admin','Admin Email','Target User','Target User ID','Details','Date']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'],$r['action'],$r['admin_name'],$r['admin_email'],
                       $r['target_name'],$r['target_user_id'],$r['details'],$r['created_at']]);
    }
    fclose($out);
    exit();
}

// ── All write actions require POST ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php'); exit();
}

if (!verify_csrf($_POST['_csrf'] ?? '')) {
    $_SESSION['error'] = 'Invalid request (CSRF check failed). Please try again.';
    header('Location: users.php'); exit();
}

$uid = (int)($_POST['user_id'] ?? 0);
if (!$uid) {
    $_SESSION['error'] = 'No user specified.';
    header('Location: users.php'); exit();
}

// ── Suspend / Reactivate ─────────────────────────────────────────────────────
if (isset($_POST['suspend'])) {
    if ($uid === $admin_id) {
        $_SESSION['error'] = 'You cannot suspend your own account.';
    } else {
        $row = $conn->prepare("SELECT is_active FROM users WHERE id = ? LIMIT 1");
        $row->execute([$uid]);
        $cur = $row->fetch(PDO::FETCH_ASSOC);
        if ($cur) {
            $new = (int)$cur['is_active'] ? 0 : 1;
            $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$new, $uid]);
            try {
                $conn->prepare("INSERT INTO admin_audit (admin_user_id, action, target_user_id, details) VALUES (?,?,?,?)")
                     ->execute([$admin_id, 'toggle_active', $uid, json_encode(['new' => $new])]);
            } catch (Exception $e) {}
            $_SESSION['success'] = $new ? 'User reactivated successfully.' : 'User suspended successfully.';
        } else {
            $_SESSION['error'] = 'User not found.';
        }
    }
    header('Location: users.php'); exit();
}

// ── Change role ───────────────────────────────────────────────────────────────
if (isset($_POST['change_role'])) {
    $newRole = $_POST['new_role'] ?? '';
    if (!in_array($newRole, ['parent','tutor','admin'], true)) {
        $_SESSION['error'] = 'Invalid role.';
    } elseif ($uid === $admin_id && $newRole !== 'admin') {
        $_SESSION['error'] = 'You cannot remove your own admin role.';
    } else {
        $conn->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$newRole, $uid]);
        try {
            $conn->prepare("INSERT INTO admin_audit (admin_user_id, action, target_user_id, details) VALUES (?,?,?,?)")
                 ->execute([$admin_id, 'change_role', $uid, json_encode(['role' => $newRole])]);
        } catch (Exception $e) {}
        $_SESSION['success'] = 'Role updated successfully.';
    }
    header('Location: users.php'); exit();
}

// ── Delete user ───────────────────────────────────────────────────────────────
if (isset($_POST['delete_user'])) {
    if ($uid === $admin_id) {
        $_SESSION['error'] = 'You cannot delete your own account.';
    } else {
        try {
            $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
            try {
                $conn->prepare("INSERT INTO admin_audit (admin_user_id, action, target_user_id) VALUES (?,?,?)")
                     ->execute([$admin_id, 'delete_user', $uid]);
            } catch (Exception $e) {}
            $_SESSION['success'] = 'User deleted successfully.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Could not delete: ' . $e->getMessage();
        }
    }
    header('Location: users.php'); exit();
}

$_SESSION['error'] = 'Unknown action.';
header('Location: users.php'); exit();
