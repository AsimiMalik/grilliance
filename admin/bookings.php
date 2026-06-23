<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

// Filter
$status = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

$where = []; $params = [];
if ($status) { $where[] = 'b.status = ?'; $params[] = $status; }
if ($search) { $where[] = '(p.fullname LIKE ? OR t.fullname LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $conn->prepare("SELECT b.id, b.session_date, b.status, b.created_at, p.fullname AS parent_name, t.fullname AS tutor_name, s.name AS subject_name FROM bookings b JOIN users p ON b.parent_id=p.id JOIN users t ON b.tutor_id=t.id LEFT JOIN subjects s ON b.subject_id=s.id $whereSQL ORDER BY b.created_at DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusColors = ['pending'=>'#f59e0b','accepted'=>'#2563eb','completed'=>'#10b981','cancelled'=>'#94a3b8','declined'=>'#ef4444'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bookings | Admin — Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
body{background:#f1f5f9}
.sidebar{width:240px;background:#0f172a;min-height:100vh;position:fixed;top:0;left:0;z-index:3000;padding-top:0;display:flex;flex-direction:column}
.sidebar-logo{padding:22px 24px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
.sidebar-logo a{color:#fff;font-size:20px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:10px}
.sidebar-logo img{width:34px;border-radius:6px}
.sidebar-nav{padding:18px 0;flex:1}
.sidebar-nav a{display:flex;align-items:center;gap:12px;padding:11px 24px;color:rgba(255,255,255,0.72);text-decoration:none;font-size:14px;font-weight:500;transition:all .15s;border-left:3px solid transparent}
.sidebar-nav a:hover,.sidebar-nav a.active{color:#fff;background:rgba(255,255,255,0.07);border-left-color:#2563eb}
.sidebar-nav .section-label{font-size:10px;font-weight:700;letter-spacing:1.2px;color:rgba(255,255,255,0.35);padding:14px 24px 6px;text-transform:uppercase}
.sidebar-footer{padding:16px 24px;border-top:1px solid rgba(255,255,255,0.08)}
.sidebar-footer a{color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none}
.main-content{margin-left:240px;padding:32px}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.filters{display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap}
.filters input,.filters select{padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:Poppins,sans-serif}
.filters button{padding:8px 16px;border-radius:8px;border:none;background:#2563eb;color:#fff;font-weight:600;cursor:pointer;font-size:13px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:12px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
tr:hover td{background:#fafbff}
.status-pill{display:inline-block;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;color:#fff}
.btn-sm{padding:5px 12px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer}
.btn-sm.blue{background:#2563eb;color:#fff}
.btn-sm.red{background:#ef4444;color:#fff}
.btn-sm.green{background:#10b981;color:#fff}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-logo"><a href="dashboard.php"><img src="/brilliance/assets/images/logo.png" alt="">Brilliance</a></div>
  <nav class="sidebar-nav">
    <div class="section-label">Overview</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <div class="section-label">Management</div>
    <a href="users.php">👥 All Users</a>
    <a href="tutors.php">🎓 Tutors</a>
    <a href="leaderboard.php">🏆 Leaderboard</a>
    <a href="bookings.php" class="active">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>

<div class="main-content">
  <div class="topbar">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">📅 All Bookings</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:14px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?><div style="background:#fee2e2;color:#991b1b;padding:12px 18px;border-radius:8px;margin-bottom:14px"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

  <div class="panel">
    <form method="get" class="filters">
      <input type="text" name="q" placeholder="Search parent or tutor…" value="<?php echo htmlspecialchars($search); ?>">
      <select name="status">
        <option value="">All Statuses</option>
        <?php foreach(['pending','accepted','completed','cancelled','declined'] as $s): ?>
        <option value="<?php echo $s; ?>" <?php echo $status===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit">Filter</button>
      <a href="bookings.php" style="padding:8px 14px;font-size:13px;color:#64748b;text-decoration:none">Clear</a>
    </form>

    <table>
      <thead><tr><th>#</th><th>Parent</th><th>Tutor</th><th>Subject</th><th>Session Date</th><th>Status</th><th>Booked</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($bookings)): ?>
        <tr><td colspan="8" style="text-align:center;padding:30px;color:#94a3b8">No bookings found.</td></tr>
      <?php else: foreach($bookings as $b): $color = $statusColors[$b['status']] ?? '#94a3b8'; ?>
        <tr>
          <td style="color:#94a3b8">#<?php echo $b['id']; ?></td>
          <td><?php echo htmlspecialchars($b['parent_name']); ?></td>
          <td><?php echo htmlspecialchars($b['tutor_name']); ?></td>
          <td><?php echo htmlspecialchars($b['subject_name'] ?? '—'); ?></td>
          <td><?php echo htmlspecialchars(date('M j, Y H:i', strtotime($b['session_date']))); ?></td>
          <td><span class="status-pill" style="background:<?php echo $color; ?>"><?php echo ucfirst($b['status']); ?></span></td>
          <td style="color:#94a3b8;font-size:12px"><?php echo date('M j, Y', strtotime($b['created_at'])); ?></td>
          <td style="display:flex;gap:6px;flex-wrap:wrap">
            <a href="view-booking.php?id=<?php echo $b['id']; ?>" class="btn-sm blue">View</a>
            <?php if ($b['status'] === 'pending'): ?>
            <form method="post" action="cancel-booking.php" style="display:inline" onsubmit="return confirm('Cancel this booking?')">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
              <button class="btn-sm red" type="submit">Cancel</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
    <div style="margin-top:12px;color:#64748b;font-size:13px">Showing <?php echo count($bookings); ?> bookings</div>
  </div>
</div>
</body></html>
