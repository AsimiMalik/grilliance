<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();

// Stats
$totalUsers   = (int)$conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalTutors  = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='tutor'")->fetchColumn();
$totalParents = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='parent'")->fetchColumn();
$totalAdmins  = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$verifiedTutors  = (int)$conn->query("SELECT COUNT(*) FROM tutor_profile WHERE is_verified=1")->fetchColumn();
$pendingTutors   = $totalTutors - $verifiedTutors;
$totalBookings   = (int)$conn->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$completedBookings = (int)$conn->query("SELECT COUNT(*) FROM bookings WHERE status='completed'")->fetchColumn();
$pendingBookings = (int)$conn->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
$totalReviews    = (int)$conn->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$avgRating       = $conn->query("SELECT ROUND(AVG(rating),2) FROM reviews WHERE visibility='visible'")->fetchColumn();
$activeWeaknesses = (int)$conn->query("SELECT COUNT(*) FROM weaknesses WHERE status='active'")->fetchColumn();
$activeGoals     = (int)$conn->query("SELECT COUNT(*) FROM goals WHERE status='active'")->fetchColumn();
$activeUsers     = (int)$conn->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();

// Recent audit actions
$recentAudit = $conn->query("SELECT aa.action, aa.created_at, u.fullname as admin_name, tu.fullname as target_name FROM admin_audit aa LEFT JOIN users u ON aa.admin_user_id=u.id LEFT JOIN users tu ON aa.target_user_id=tu.id ORDER BY aa.created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Recent registrations
$recentUsers = $conn->query("SELECT id,fullname,email,role,created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body{background:#f1f5f9}
.admin-layout{display:flex;min-height:100vh;padding-top:0!important}
.sidebar{width:240px;background:#0f172a;min-height:100vh;position:fixed;top:0;left:0;z-index:3000;padding-top:0;display:flex;flex-direction:column}
.sidebar-logo{padding:22px 24px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
.sidebar-logo a{color:#fff;font-size:20px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:10px}
.sidebar-logo img{width:34px;border-radius:6px}
.sidebar-nav{padding:18px 0;flex:1}
.sidebar-nav a{display:flex;align-items:center;gap:12px;padding:11px 24px;color:rgba(255,255,255,0.72);text-decoration:none;font-size:14px;font-weight:500;transition:all .15s;border-left:3px solid transparent}
.sidebar-nav a:hover,.sidebar-nav a.active{color:#fff;background:rgba(255,255,255,0.07);border-left-color:#2563eb}
.sidebar-nav .nav-icon{font-size:16px;width:20px;text-align:center}
.sidebar-nav .section-label{font-size:10px;font-weight:700;letter-spacing:1.2px;color:rgba(255,255,255,0.35);padding:14px 24px 6px;text-transform:uppercase}
.sidebar-footer{padding:16px 24px;border-top:1px solid rgba(255,255,255,0.08)}
.sidebar-footer a{color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none;display:flex;align-items:center;gap:8px}
.main-content{margin-left:240px;flex:1;padding:32px 32px 40px;min-height:100vh}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:28px}
.topbar h1{font-size:22px;font-weight:700;color:#0f172a}
.topbar-right{display:flex;align-items:center;gap:12px}
.admin-badge{background:#2563eb;color:#fff;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:28px}
.stat-card{background:#fff;border-radius:14px;padding:20px 22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;position:relative;overflow:hidden}
.stat-card::before{content:'';position:absolute;top:0;left:0;width:4px;height:100%}
.stat-card.blue::before{background:#2563eb}
.stat-card.green::before{background:#10b981}
.stat-card.amber::before{background:#f59e0b}
.stat-card.red::before{background:#ef4444}
.stat-card.purple::before{background:#8b5cf6}
.stat-card.cyan::before{background:#06b6d4}
.stat-num{font-size:32px;font-weight:700;color:#0f172a;line-height:1}
.stat-label{font-size:13px;color:#64748b;margin-top:4px;font-weight:500}
.stat-sub{font-size:11px;color:#94a3b8;margin-top:2px}
.stat-icon{position:absolute;top:18px;right:18px;font-size:28px;opacity:.12}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:28px}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.panel h3{font-size:15px;font-weight:700;color:#0f172a;margin-bottom:16px;display:flex;align-items:center;gap:8px}
.panel h3 .pill{font-size:11px;background:#f1f5f9;color:#64748b;padding:2px 8px;border-radius:20px;font-weight:600}
.action-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:28px}
.action-btn{display:flex;flex-direction:column;align-items:center;gap:6px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px 12px;text-decoration:none;color:#0f172a;font-size:13px;font-weight:600;transition:all .15s;text-align:center}
.action-btn:hover{border-color:#2563eb;background:#f0f6ff;transform:translateY(-2px);box-shadow:0 6px 20px rgba(37,99,235,.1)}
.action-btn .icon{font-size:22px}
table.data-table{width:100%;border-collapse:collapse;font-size:13px}
table.data-table th{text-align:left;padding:8px 10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:1px solid #f1f5f9}
table.data-table td{padding:10px 10px;border-bottom:1px solid #f8fafc;color:#374151}
table.data-table tr:last-child td{border-bottom:none}
.role-badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700}
.role-badge.admin{background:#fef3c7;color:#92400e}
.role-badge.tutor{background:#dbeafe;color:#1d4ed8}
.role-badge.parent{background:#dcfce7;color:#166534}
.action-label{display:inline-block;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:600;background:#f1f5f9;color:#475569}
.action-label.verify{background:#d1fae5;color:#065f46}
.action-label.toggle{background:#fef3c7;color:#92400e}
.action-label.change{background:#dbeafe;color:#1e40af}
.action-label.send{background:#ede9fe;color:#5b21b6}
.action-label.delete{background:#fee2e2;color:#991b1b}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-logo">
    <a href="/brilliance/admin/dashboard.php">
      <img src="/brilliance/assets/images/logo.png" alt="Logo">
      <span>Brilliance</span>
    </a>
  </div>
  <nav class="sidebar-nav">
    <div class="section-label">Overview</div>
    <a href="dashboard.php" class="active"><span class="nav-icon">📊</span> Dashboard</a>
    <div class="section-label">Management</div>
    <a href="users.php"><span class="nav-icon">👥</span> All Users</a>
    <a href="tutors.php"><span class="nav-icon">🎓</span> Tutors</a>
    <a href="leaderboard.php"><span class="nav-icon">🏆</span> Leaderboard</a>
    <a href="bookings.php"><span class="nav-icon">📅</span> Bookings</a>
    <a href="reviews.php"><span class="nav-icon">⭐</span> Reviews</a>
    <a href="messages.php"><span class="nav-icon">✉️</span> Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php"><span class="nav-icon">🔍</span> Audit Logs</a>
    <a href="actions.php?action=export_logs"><span class="nav-icon">📤</span> Export Logs</a>
  </nav>
  <div class="sidebar-footer">
    <a href="/brilliance/auth/logout.php">🚪 Logout</a>
  </div>
</div>

<!-- MAIN -->
<div class="main-content">
  <div class="topbar">
    <h1>Admin Dashboard</h1>
    <div class="topbar-right">
      <span class="admin-badge">👤 <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Admin'); ?></span>
    </div>
  </div>

  <!-- STATS GRID -->
  <div class="stats-grid">
    <div class="stat-card blue">
      <div class="stat-num"><?php echo $totalUsers; ?></div>
      <div class="stat-label">Total Users</div>
      <div class="stat-sub"><?php echo $activeUsers; ?> active</div>
      <div class="stat-icon">👥</div>
    </div>
    <div class="stat-card green">
      <div class="stat-num"><?php echo $totalTutors; ?></div>
      <div class="stat-label">Tutors</div>
      <div class="stat-sub"><?php echo $verifiedTutors; ?> verified · <?php echo $pendingTutors; ?> pending</div>
      <div class="stat-icon">🎓</div>
    </div>
    <div class="stat-card amber">
      <div class="stat-num"><?php echo $totalParents; ?></div>
      <div class="stat-label">Parents</div>
      <div class="stat-sub">Registered families</div>
      <div class="stat-icon">👪</div>
    </div>
    <div class="stat-card purple">
      <div class="stat-num"><?php echo $totalBookings; ?></div>
      <div class="stat-label">Bookings</div>
      <div class="stat-sub"><?php echo $completedBookings; ?> completed · <?php echo $pendingBookings; ?> pending</div>
      <div class="stat-icon">📅</div>
    </div>
    <div class="stat-card cyan">
      <div class="stat-num"><?php echo $totalReviews; ?></div>
      <div class="stat-label">Reviews</div>
      <div class="stat-sub">Avg rating: <?php echo $avgRating ?: '—'; ?> ⭐</div>
      <div class="stat-icon">⭐</div>
    </div>
    <div class="stat-card green">
      <div class="stat-num"><?php echo $activeWeaknesses; ?></div>
      <div class="stat-label">Active Weaknesses Tracked</div>
      <div class="stat-sub"><?php echo $activeGoals; ?> active learning goals</div>
      <div class="stat-icon">🧩</div>
    </div>
    <div class="stat-card amber">
      <div class="stat-num"><?php echo $verifiedTutors; ?></div>
      <div class="stat-label">Verified Tutors</div>
      <div class="stat-sub">Out of <?php echo $totalTutors; ?> total</div>
      <div class="stat-icon">✅</div>
    </div>
    <div class="stat-card red">
      <div class="stat-num"><?php echo $pendingTutors; ?></div>
      <div class="stat-label">Pending Verification</div>
      <div class="stat-sub">Tutors awaiting review</div>
      <div class="stat-icon">⏳</div>
    </div>
  </div>

  <!-- QUICK ACTIONS -->
  <div style="margin-bottom:10px"><strong style="font-size:14px;color:#0f172a">Quick Actions</strong></div>
  <div class="action-grid">
    <a class="action-btn" href="users.php"><span class="icon">👥</span>Manage Users</a>
    <a class="action-btn" href="tutors.php"><span class="icon">🎓</span>Manage Tutors</a>
    <a class="action-btn" href="bookings.php"><span class="icon">📅</span>All Bookings</a>
    <a class="action-btn" href="reviews.php"><span class="icon">⭐</span>Reviews</a>
    <a class="action-btn" href="messages.php"><span class="icon">✉️</span>Send Message</a>
    <a class="action-btn" href="audit.php"><span class="icon">🔍</span>Audit Logs</a>
  </div>

  <!-- ROW 2: CHARTS + RECENT -->
  <div class="row2">
    <!-- Booking Status Chart -->
    <div class="panel">
      <h3>📊 Booking Breakdown <span class="pill"><?php echo $totalBookings; ?> total</span></h3>
      <canvas id="bookingChart" height="180"></canvas>
    </div>
    <!-- User Role Chart -->
    <div class="panel">
      <h3>👥 User Roles</h3>
      <canvas id="userChart" height="180"></canvas>
    </div>
  </div>

  <div class="row2">
    <!-- Recent Registrations -->
    <div class="panel">
      <h3>🆕 Recent Registrations</h3>
      <table class="data-table">
        <tr><th>Name</th><th>Role</th><th>Joined</th></tr>
        <?php foreach($recentUsers as $u): ?>
        <tr>
          <td><?php echo htmlspecialchars($u['fullname']); ?><br><small style="color:#94a3b8"><?php echo htmlspecialchars($u['email']); ?></small></td>
          <td><span class="role-badge <?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
          <td style="color:#64748b;font-size:12px"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <div style="margin-top:12px"><a href="users.php" class="btn-outline" style="font-size:13px;padding:8px 16px">View All Users →</a></div>
    </div>
    <!-- Recent Audit -->
    <div class="panel">
      <h3>🔍 Recent Admin Actions</h3>
      <table class="data-table">
        <tr><th>Admin</th><th>Action</th><th>Target</th><th>When</th></tr>
        <?php foreach($recentAudit as $r):
          $cls = str_contains($r['action'],'verify') ? 'verify' : (str_contains($r['action'],'toggle') ? 'toggle' : (str_contains($r['action'],'change') ? 'change' : (str_contains($r['action'],'send') ? 'send' : 'delete')));
        ?>
        <tr>
          <td><?php echo htmlspecialchars($r['admin_name'] ?? '—'); ?></td>
          <td><span class="action-label <?php echo $cls; ?>"><?php echo htmlspecialchars($r['action']); ?></span></td>
          <td><?php echo htmlspecialchars($r['target_name'] ?? '—'); ?></td>
          <td style="color:#94a3b8;font-size:11px"><?php echo date('M j H:i', strtotime($r['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <div style="margin-top:12px"><a href="audit.php" class="btn-outline" style="font-size:13px;padding:8px 16px">Full Audit Log →</a></div>
    </div>
  </div>
</div>

<script>
<?php
$bkStmt = $conn->query("SELECT status, COUNT(*) as cnt FROM bookings GROUP BY status");
$bkData = $bkStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$bkLabels = json_encode(array_map('ucfirst', array_keys($bkData)));
$bkVals   = json_encode(array_values($bkData));
?>
new Chart(document.getElementById('bookingChart'), {
  type: 'doughnut',
  data: {
    labels: <?php echo $bkLabels; ?>,
    datasets: [{ data: <?php echo $bkVals; ?>, backgroundColor: ['#10b981','#2563eb','#f59e0b','#ef4444','#8b5cf6'] }]
  },
  options: { responsive:true, plugins: { legend: { position:'right' } } }
});
new Chart(document.getElementById('userChart'), {
  type: 'bar',
  data: {
    labels: ['Tutors','Parents','Admins'],
    datasets: [{ label:'Users', data: [<?php echo $totalTutors; ?>, <?php echo $totalParents; ?>, <?php echo $totalAdmins; ?>], backgroundColor: ['#2563eb','#10b981','#f59e0b'], borderRadius:6 }]
  },
  options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{stepSize:1}}} }
});
</script>
</body>
</html>
