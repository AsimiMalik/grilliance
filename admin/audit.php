<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();

$rows = $conn->query("SELECT aa.id, aa.action, aa.details, aa.created_at, u.fullname AS admin_name, tu.fullname AS target_name FROM admin_audit aa LEFT JOIN users u ON aa.admin_user_id=u.id LEFT JOIN users tu ON aa.target_user_id=tu.id ORDER BY aa.created_at DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);

$actionColors = ['verify_tutor'=>'#10b981','toggle_active'=>'#f59e0b','change_role'=>'#2563eb','send_admin_message'=>'#8b5cf6','delete_user'=>'#ef4444','delete_tutor'=>'#ef4444','cancel_booking'=>'#f59e0b','promote_admin'=>'#06b6d4'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Audit Logs | Admin — Brilliance</title>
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
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:11px 10px;border-bottom:1px solid #f8fafc;color:#374151}
tr:hover td{background:#fafbff}
.action-tag{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;color:#fff}
</style>
</head><body>
<div class="sidebar">
  <div class="sidebar-logo"><a href="dashboard.php"><img src="/brilliance/assets/images/logo.png" alt="">Brilliance</a></div>
  <nav class="sidebar-nav">
    <div class="section-label">Overview</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <div class="section-label">Management</div>
    <a href="users.php">👥 All Users</a>
    <a href="tutors.php">🎓 Tutors</a>
    <a href="leaderboard.php">🏆 Leaderboard</a>
    <a href="bookings.php">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php" class="active">🔍 Audit Logs</a>
    <a href="actions.php?action=export_logs">📤 Export CSV</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>

<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">🔍 Admin Audit Logs</h1>
    <div style="display:flex;gap:10px">
      <a href="actions.php?action=export_logs" class="btn-outline" style="font-size:13px">📤 Export CSV</a>
      <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
    </div>
  </div>

  <div class="panel">
    <table>
      <thead><tr><th>#</th><th>Admin</th><th>Action</th><th>Target User</th><th>Details</th><th>Date & Time</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r): $color = $actionColors[$r['action']] ?? '#94a3b8'; ?>
      <tr>
        <td style="color:#94a3b8"><?php echo $r['id']; ?></td>
        <td><strong><?php echo htmlspecialchars($r['admin_name'] ?? 'Unknown'); ?></strong></td>
        <td><span class="action-tag" style="background:<?php echo $color; ?>"><?php echo htmlspecialchars($r['action']); ?></span></td>
        <td><?php echo htmlspecialchars($r['target_name'] ?? '—'); ?></td>
        <td style="color:#64748b;font-size:12px">
          <?php if ($r['details']): $d = json_decode($r['details'], true);
            if ($d) echo implode(' · ', array_map(fn($k,$v)=>"$k: $v", array_keys($d), array_values($d)));
            else echo htmlspecialchars($r['details']); endif; ?>
        </td>
        <td style="color:#64748b;font-size:12px;white-space:nowrap"><?php echo date('M j, Y H:i:s', strtotime($r['created_at'])); ?></td>
      </tr>
      <?php endforeach; if (empty($rows)): ?>
      <tr><td colspan="6" style="text-align:center;padding:30px;color:#94a3b8">No audit logs yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body></html>
