<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../config/db-connect.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

$cfg = include __DIR__ . '/../config/db-connect.php';
$dbName = $cfg['dbname'];
$colCheck = $conn->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=? AND table_name='users' AND column_name='is_active'");
$colCheck->execute([$dbName]); $hasIsActive = (bool)$colCheck->fetchColumn();

$q = trim($_GET['q'] ?? '');
$role = trim($_GET['role'] ?? '');
$selectFields = $hasIsActive ? 'id,fullname,email,role,is_active,created_at' : 'id,fullname,email,role,1 AS is_active,created_at';
$where = []; $params = [];
if ($q) { $where[] = '(fullname LIKE ? OR email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($role) { $where[] = 'role=?'; $params[] = $role; }
$whereSQL = $where ? 'WHERE '.implode(' AND ',$where) : '';
$stmt = $conn->prepare("SELECT $selectFields FROM users $whereSQL ORDER BY id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Users | Admin — Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
body{background:#f1f5f9}
.sidebar{width:240px;background:#0f172a;min-height:100vh;position:fixed;top:0;left:0;z-index:3000;display:flex;flex-direction:column}
.sidebar-logo{padding:22px 24px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
.sidebar-logo a{color:#fff;font-size:20px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:10px}
.sidebar-logo img{width:34px;border-radius:6px}
.sidebar-nav{padding:18px 0;flex:1}
.sidebar-nav a{display:flex;align-items:center;gap:12px;padding:11px 24px;color:rgba(255,255,255,0.72);text-decoration:none;font-size:14px;font-weight:500;border-left:3px solid transparent;transition:all .15s}
.sidebar-nav a:hover,.sidebar-nav a.active{color:#fff;background:rgba(255,255,255,0.07);border-left-color:#2563eb}
.sidebar-nav .section-label{font-size:10px;font-weight:700;letter-spacing:1.2px;color:rgba(255,255,255,0.35);padding:14px 24px 6px;text-transform:uppercase}
.sidebar-footer{padding:16px 24px;border-top:1px solid rgba(255,255,255,0.08)}
.sidebar-footer a{color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none}
.main-content{margin-left:240px;padding:32px}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.filters{display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap}
.filters input,.filters select{padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:Poppins,sans-serif}
.filters button{padding:8px 16px;border-radius:8px;border:none;background:#2563eb;color:#fff;font-weight:600;cursor:pointer;font-size:13px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:12px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
tr:hover td{background:#fafbff}
.role-badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700}
.role-badge.admin{background:#fef3c7;color:#92400e}
.role-badge.tutor{background:#dbeafe;color:#1d4ed8}
.role-badge.parent{background:#dcfce7;color:#166534}
.status-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}
.status-dot.active{background:#10b981}
.status-dot.inactive{background:#ef4444}
.btn-sm{padding:5px 11px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer;margin:2px}
</style>
</head><body>
<div class="sidebar">
  <div class="sidebar-logo"><a href="dashboard.php"><img src="/brilliance/assets/images/logo.png" alt="">Brilliance</a></div>
  <nav class="sidebar-nav">
    <div class="section-label">Overview</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <div class="section-label">Management</div>
    <a href="users.php" class="active">👥 All Users</a>
    <a href="tutors.php">🎓 Tutors</a>
    <a href="leaderboard.php">🏆 Leaderboard</a>
    <a href="bookings.php">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
    <a href="actions.php?action=export_logs">📤 Export Logs</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>

<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">👥 All Users</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:14px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?><div style="background:#fee2e2;color:#991b1b;padding:12px 18px;border-radius:8px;margin-bottom:14px"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

  <div class="panel">
    <form method="get" class="filters">
      <input type="text" name="q" placeholder="Search name or email…" value="<?php echo htmlspecialchars($q); ?>">
      <select name="role">
        <option value="">All Roles</option>
        <option value="tutor" <?php echo $role==='tutor'?'selected':''; ?>>Tutor</option>
        <option value="parent" <?php echo $role==='parent'?'selected':''; ?>>Parent</option>
        <option value="admin" <?php echo $role==='admin'?'selected':''; ?>>Admin</option>
      </select>
      <button type="submit">Filter</button>
      <a href="users.php" style="padding:8px 14px;font-size:13px;color:#64748b;text-decoration:none">Clear</a>
    </form>

    <table>
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($users as $u): ?>
      <tr>
        <td style="color:#94a3b8"><?php echo $u['id']; ?></td>
        <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
        <td style="color:#64748b"><?php echo htmlspecialchars($u['email']); ?></td>
        <td><span class="role-badge <?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
        <td><span class="status-dot <?php echo ($u['is_active'] ?? 1) ? 'active' : 'inactive'; ?>"></span><?php echo ($u['is_active'] ?? 1) ? 'Active' : 'Inactive'; ?></td>
        <td style="font-size:12px;color:#94a3b8"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
        <td>
          <form method="post" action="actions.php" style="display:inline">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
            <button class="btn-sm" style="background:#f59e0b;color:#fff" name="suspend" value="1" onclick="return confirm('Toggle active status?')">
              <?php echo ($u['is_active'] ?? 1) ? 'Suspend' : 'Activate'; ?>
            </button>
          </form>
          <form method="post" action="actions.php" style="display:inline">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
            <select name="new_role" style="padding:4px 8px;font-size:12px;border:1px solid #e2e8f0;border-radius:6px">
              <option value="parent" <?php echo $u['role']==='parent'?'selected':''; ?>>Parent</option>
              <option value="tutor" <?php echo $u['role']==='tutor'?'selected':''; ?>>Tutor</option>
              <option value="admin" <?php echo $u['role']==='admin'?'selected':''; ?>>Admin</option>
            </select>
            <button class="btn-sm" style="background:#2563eb;color:#fff" name="change_role" value="1" onclick="return confirm('Change role?')">Set Role</button>
          </form>
          <form method="post" action="actions.php" style="display:inline" onsubmit="return confirm('Permanently delete this user?')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
            <button class="btn-sm" style="background:#ef4444;color:#fff" name="delete_user" value="1">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="margin-top:12px;color:#64748b;font-size:13px">Showing <?php echo count($users); ?> user(s)</div>
  </div>
</div>
</body></html>
