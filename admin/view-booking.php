<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: bookings.php'); exit(); }

$stmt = $conn->prepare("SELECT b.*, p.fullname AS parent_name, p.email AS parent_email, t.fullname AS tutor_name, t.email AS tutor_email, s.name AS subject_name FROM bookings b JOIN users p ON b.parent_id=p.id JOIN users t ON b.tutor_id=t.id LEFT JOIN subjects s ON b.subject_id=s.id WHERE b.id=? LIMIT 1");
$stmt->execute([$id]);
$b = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$b) { header('Location: bookings.php'); exit(); }

// Get review for this booking
$rev = $conn->prepare("SELECT r.*, u.fullname AS reviewer_name FROM reviews r JOIN users u ON r.reviewer_id=u.id WHERE r.booking_id=? LIMIT 1");
$rev->execute([$id]);
$review = $rev->fetch(PDO::FETCH_ASSOC);

$statusColors = ['pending'=>'#f59e0b','accepted'=>'#2563eb','completed'=>'#10b981','cancelled'=>'#94a3b8','declined'=>'#ef4444'];
$color = $statusColors[$b['status']] ?? '#94a3b8';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Booking #<?php echo $id; ?> | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
body{background:#f1f5f9}
.sidebar{width:240px;background:#0f172a;min-height:100vh;position:fixed;top:0;left:0;z-index:3000;display:flex;flex-direction:column}
.sidebar-logo{padding:22px 24px 16px;border-bottom:1px solid rgba(255,255,255,0.08)}
.sidebar-logo a{color:#fff;font-size:20px;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:10px}
.sidebar-logo img{width:34px;border-radius:6px}
.sidebar-nav{padding:18px 0;flex:1}
.sidebar-nav a{display:flex;align-items:center;gap:12px;padding:11px 24px;color:rgba(255,255,255,0.72);text-decoration:none;font-size:14px;font-weight:500;transition:all .15s;border-left:3px solid transparent}
.sidebar-nav a:hover,.sidebar-nav a.active{color:#fff;background:rgba(255,255,255,0.07);border-left-color:#2563eb}
.sidebar-nav .section-label{font-size:10px;font-weight:700;letter-spacing:1.2px;color:rgba(255,255,255,0.35);padding:14px 24px 6px;text-transform:uppercase}
.sidebar-footer{padding:16px 24px;border-top:1px solid rgba(255,255,255,0.08)}
.sidebar-footer a{color:rgba(255,255,255,0.6);font-size:13px;text-decoration:none}
.main-content{margin-left:240px;padding:32px;max-width:960px}
.panel{background:#fff;border-radius:14px;padding:26px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-bottom:20px}
.info-row{display:flex;gap:40px;flex-wrap:wrap;margin-bottom:10px}
.info-item label{font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;display:block}
.info-item span{font-size:15px;color:#0f172a;font-weight:600}
.status-pill{display:inline-block;padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700;color:#fff}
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
    <a href="bookings.php" class="active">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>
<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:20px;font-weight:700;color:#0f172a">📅 Booking #<?php echo $id; ?></h1>
    <a href="bookings.php" class="btn-outline" style="font-size:13px">← All Bookings</a>
  </div>

  <div class="panel">
    <div style="margin-bottom:18px"><span class="status-pill" style="background:<?php echo $color; ?>"><?php echo ucfirst($b['status']); ?></span></div>
    <div class="info-row">
      <div class="info-item"><label>Parent</label><span><?php echo htmlspecialchars($b['parent_name']); ?></span><div style="font-size:12px;color:#94a3b8"><?php echo htmlspecialchars($b['parent_email']); ?></div></div>
      <div class="info-item"><label>Tutor</label><span><?php echo htmlspecialchars($b['tutor_name']); ?></span><div style="font-size:12px;color:#94a3b8"><?php echo htmlspecialchars($b['tutor_email']); ?></div></div>
      <div class="info-item"><label>Subject</label><span><?php echo htmlspecialchars($b['subject_name'] ?? '—'); ?></span></div>
      <div class="info-item"><label>Session Date</label><span><?php echo date('D, M j Y — H:i', strtotime($b['session_date'])); ?></span></div>
      <div class="info-item"><label>Booked On</label><span><?php echo date('M j, Y H:i', strtotime($b['created_at'])); ?></span></div>
    </div>
  </div>

  <?php if ($review): ?>
  <div class="panel">
    <h3 style="margin-bottom:14px;font-size:15px">⭐ Review for this Booking</h3>
    <div><strong><?php echo htmlspecialchars($review['reviewer_name']); ?></strong> rated <span style="color:#f59e0b"><?php echo str_repeat('★',(int)$review['rating']); ?></span></div>
    <?php if ($review['title']): ?><div style="margin-top:6px;font-weight:600"><?php echo htmlspecialchars($review['title']); ?></div><?php endif; ?>
    <div style="margin-top:6px;color:#475569"><?php echo htmlspecialchars($review['body']); ?></div>
    <div style="margin-top:8px;font-size:12px;color:#94a3b8">Visibility: <?php echo $review['visibility']; ?></div>
  </div>
  <?php endif; ?>

  <?php if ($b['status'] === 'pending'): ?>
  <div class="panel">
    <h3 style="margin-bottom:14px;font-size:15px">Admin Actions</h3>
    <form method="post" action="cancel-booking.php" onsubmit="return confirm('Cancel this booking?')">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="booking_id" value="<?php echo $id; ?>">
      <button class="btn-primary" style="background:#ef4444;border:none">Cancel Booking</button>
    </form>
  </div>
  <?php endif; ?>
</div>
</body></html>
