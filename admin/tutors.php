<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

$q = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$params = [];
$where = ["u.role = 'tutor'"];
if ($q) { $where[] = '(u.fullname LIKE ? OR u.email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($filter === 'verified') { $where[] = 'tp.is_verified = 1'; }
if ($filter === 'pending')  { $where[] = '(tp.is_verified = 0 OR tp.is_verified IS NULL)'; }
if ($filter === 'suspended') { $where[] = 'u.is_active = 0'; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$stmt = $conn->prepare("SELECT u.id, u.fullname, u.email, u.is_active, u.created_at, tp.is_verified, tp.rating_avg, tp.total_reviews, tp.qualification_file, tp.hourly_rate FROM users u LEFT JOIN tutor_profile tp ON u.id=tp.user_id $whereSQL ORDER BY u.created_at DESC");
$stmt->execute($params);
$tutors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tutors | Admin — Brilliance</title>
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
.filters{display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;align-items:center}
.filters input,.filters select{padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:Poppins,sans-serif}
.filters button,.filters a.f-btn{padding:8px 16px;border-radius:8px;border:none;background:#2563eb;color:#fff;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-block}
.filters a.f-btn{background:#e2e8f0;color:#374151}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:12px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
tr:hover td{background:#fafbff}
.badge-v{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700}
.badge-v.yes{background:#d1fae5;color:#065f46}
.badge-v.no{background:#fee2e2;color:#991b1b}
.badge-v.suspended{background:#fef3c7;color:#92400e}
.btn-sm{padding:5px 11px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer;margin:2px}
</style>
</head><body>
<div class="sidebar">
  <div class="sidebar-logo"><a href="dashboard.php"><img src="/brilliance/assets/images/logo.png" alt="">Brilliance</a></div>
  <nav class="sidebar-nav">
    <div class="section-label">Overview</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <div class="section-label">Management</div>
    <a href="users.php">👥 All Users</a>
    <a href="tutors.php" class="active">🎓 Tutors</a>
    <a href="leaderboard.php">🏆 Leaderboard</a>
    <a href="bookings.php">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>

<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">🎓 Manage Tutors</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:14px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>

  <div class="panel">
    <form method="get" class="filters">
      <input type="text" name="q" placeholder="Search name or email…" value="<?php echo htmlspecialchars($q); ?>">
      <select name="filter">
        <option value="">All Tutors</option>
        <option value="verified" <?php echo $filter==='verified'?'selected':''; ?>>Verified</option>
        <option value="pending" <?php echo $filter==='pending'?'selected':''; ?>>Pending</option>
        <option value="suspended" <?php echo $filter==='suspended'?'selected':''; ?>>Suspended</option>
      </select>
      <button type="submit">Filter</button>
      <a href="tutors.php" class="f-btn">Clear</a>
    </form>

    <table>
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Verified</th><th>Rating</th><th>Rate/hr</th><th>Status</th><th>Joined</th><th>Qualification</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($tutors)): ?>
        <tr><td colspan="10" style="text-align:center;padding:30px;color:#94a3b8">No tutors found.</td></tr>
      <?php else: foreach($tutors as $t): $active = (int)($t['is_active'] ?? 1); ?>
        <tr>
          <td style="color:#94a3b8"><?php echo $t['id']; ?></td>
          <td><strong><?php echo htmlspecialchars($t['fullname']); ?></strong></td>
          <td style="color:#64748b"><?php echo htmlspecialchars($t['email']); ?></td>
          <td>
            <?php if ((int)($t['is_verified'] ?? 0)): ?>
              <span class="badge-v yes">✓ Verified</span>
            <?php else: ?>
              <span class="badge-v no">Pending</span>
            <?php endif; ?>
          </td>
          <td><?php echo $t['rating_avg'] ? '⭐ '.$t['rating_avg'].' ('.$t['total_reviews'].')' : '—'; ?></td>
          <td><?php echo $t['hourly_rate'] ? '₦'.number_format((float)$t['hourly_rate']) : '—'; ?></td>
          <td><span class="badge-v <?php echo $active ? 'yes' : 'suspended'; ?>"><?php echo $active ? 'Active' : 'Suspended'; ?></span></td>
          <td style="font-size:12px;color:#94a3b8"><?php echo date('M j, Y', strtotime($t['created_at'])); ?></td>
          <td><?php echo !empty($t['qualification_file']) ? '<a href="/brilliance/uploads/qualifications/'.htmlspecialchars($t['qualification_file']).'" target="_blank" class="btn-sm" style="background:#e2e8f0;color:#374151">📄 View</a>' : '—'; ?></td>
          <td>
            <a href="view-tutor.php?id=<?php echo $t['id']; ?>" class="btn-sm" style="background:#2563eb;color:#fff">View</a>
            <?php if (!(int)($t['is_verified'] ?? 0)): ?>
            <form method="post" action="approve-tutor.php" style="display:inline">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="user_id" value="<?php echo $t['id']; ?>">
              <button class="btn-sm" style="background:#10b981;color:#fff" type="submit">✓ Verify</button>
            </form>
            <?php endif; ?>
            <form method="post" action="suspend-tutor.php" style="display:inline" onsubmit="return confirm('Toggle suspension for this tutor?')">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="user_id" value="<?php echo $t['id']; ?>">
              <button class="btn-sm" style="background:#f59e0b;color:#fff" type="submit"><?php echo $active ? 'Suspend' : 'Reactivate'; ?></button>
            </form>
            <form method="post" action="delete-tutor.php" style="display:inline" onsubmit="return confirm('Permanently delete this tutor? This cannot be undone.')">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="user_id" value="<?php echo $t['id']; ?>">
              <button class="btn-sm" style="background:#ef4444;color:#fff" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
    <div style="margin-top:12px;color:#64748b;font-size:13px">Showing <?php echo count($tutors); ?> tutor(s)</div>
  </div>
</div>
</body></html>
