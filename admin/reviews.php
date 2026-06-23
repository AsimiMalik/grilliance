<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

// Toggle visibility
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_visibility'], $_POST['review_id'])) {
    if (!verify_csrf($_POST['_csrf'] ?? '')) { $_SESSION['error']='Invalid CSRF'; header('Location: reviews.php'); exit(); }
    $rid = (int)$_POST['review_id'];
    $newVis = $_POST['toggle_visibility'] === 'visible' ? 'hidden' : 'visible';
    $conn->prepare("UPDATE reviews SET visibility=? WHERE id=?")->execute([$newVis, $rid]);
    $_SESSION['success'] = "Review visibility updated.";
    header('Location: reviews.php'); exit();
}
// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'], $_POST['review_id'])) {
    if (!verify_csrf($_POST['_csrf'] ?? '')) { $_SESSION['error']='Invalid CSRF'; header('Location: reviews.php'); exit(); }
    $rid = (int)$_POST['review_id'];
    $conn->prepare("DELETE FROM reviews WHERE id=?")->execute([$rid]);
    $_SESSION['success'] = "Review deleted.";
    header('Location: reviews.php'); exit();
}

$reviews = $conn->query("SELECT r.*, rv.fullname AS reviewer_name, re.fullname AS reviewee_name FROM reviews r JOIN users rv ON r.reviewer_id=rv.id JOIN users re ON r.reviewee_id=re.id ORDER BY r.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reviews | Admin — Brilliance</title>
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
.main-content{margin-left:240px;padding:32px}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:12px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:top}
.star{color:#f59e0b}
.vis-pill{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700}
.vis-pill.visible{background:#d1fae5;color:#065f46}
.vis-pill.hidden{background:#fee2e2;color:#991b1b}
.vis-pill.pending{background:#fef3c7;color:#92400e}
.btn-sm{padding:5px 12px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer;margin:2px}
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
    <a href="reviews.php" class="active">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>

<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">⭐ Reviews</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:14px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>

  <div class="panel">
    <table>
      <thead><tr><th>#</th><th>Reviewer</th><th>Reviewee (Tutor)</th><th>Rating</th><th>Title</th><th>Body</th><th>Visibility</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($reviews as $r): ?>
      <tr>
        <td style="color:#94a3b8"><?php echo $r['id']; ?></td>
        <td><?php echo htmlspecialchars($r['reviewer_name']); ?></td>
        <td><?php echo htmlspecialchars($r['reviewee_name']); ?></td>
        <td><span class="star"><?php echo str_repeat('★', (int)$r['rating']); ?></span><span style="color:#ddd"><?php echo str_repeat('★', 5-(int)$r['rating']); ?></span></td>
        <td><?php echo htmlspecialchars($r['title'] ?: '—'); ?></td>
        <td style="max-width:220px"><?php echo htmlspecialchars(substr($r['body'],0,120)).(strlen($r['body'])>120?'…':''); ?></td>
        <td><span class="vis-pill <?php echo $r['visibility']; ?>"><?php echo ucfirst($r['visibility']); ?></span></td>
        <td style="font-size:12px;color:#94a3b8"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></td>
        <td>
          <form method="post" style="display:inline">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="review_id" value="<?php echo $r['id']; ?>">
            <button class="btn-sm" style="background:#e2e8f0;color:#374151" name="toggle_visibility" value="<?php echo $r['visibility']; ?>"><?php echo $r['visibility']==='visible'?'Hide':'Show'; ?></button>
          </form>
          <form method="post" style="display:inline" onsubmit="return confirm('Delete this review?')">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="review_id" value="<?php echo $r['id']; ?>">
            <button class="btn-sm" style="background:#ef4444;color:#fff" name="delete_review" value="1">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (empty($reviews)): ?><p style="text-align:center;padding:30px;color:#94a3b8">No reviews yet.</p><?php endif; ?>
  </div>
</div>
</body></html>
