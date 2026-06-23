<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../includes/csrf.php';

$out = '';
$lockFile = __DIR__ . '/../db/migrations.lock';
if (file_exists($lockFile)) {
  $out = "Migrations are disabled (db/migrations.lock present). Remove the lock file to enable.";
} else {
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['_csrf']) || !verify_csrf($_POST['_csrf'])) { $out = "Invalid CSRF token. Migrations not run."; }
    else {
      ob_start();
      try { require_once __DIR__ . '/../scripts/apply_migrations.php'; } catch (Exception $e) { echo "Error: " . $e->getMessage(); }
      $out = ob_get_clean();
    }
  } else { $out = "Migrations ready. Press the button below to run."; }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Run Migrations | Admin</title>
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
.main-content{margin-left:240px;padding:32px;max-width:800px}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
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
    <div class="section-label">System</div>
    <a href="audit.php">🔍 Audit Logs</a>
    <a href="run_migrations.php" class="active">⚙️ Migrations</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>
<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">⚙️ Run Migrations</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>
  <div class="panel">
    <pre style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;white-space:pre-wrap;font-size:13px;margin-bottom:16px"><?php echo htmlspecialchars($out); ?></pre>
    <?php if (!file_exists($lockFile)): ?>
    <form method="post" style="display:inline">
      <?php echo csrf_field(); ?>
      <button class="btn-primary" style="background:#ef4444;border:none" type="submit" onclick="return confirm('Run migrations? This alters the database schema.')">⚡ Run Migrations</button>
    </form>
    <a class="btn-outline" href="../scripts/run_reconcile.php" style="margin-left:10px">🔄 Reconcile Uploads</a>
    <?php endif; ?>
  </div>
</div>
</body></html>
