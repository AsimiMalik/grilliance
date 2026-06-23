<?php
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: ../auth/login.php"); exit(); }
if(($_SESSION['role']??'')!=='tutor'){ header("Location: ../auth/login.php"); exit(); }

$fullname = $_SESSION['fullname'] ?? 'Tutor';
$tutor_id = $_SESSION['user_id'];

require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();

// Defensive check: if this account was suspended after the session started, log them out now
$activeCheck = $conn->prepare('SELECT is_active FROM users WHERE id=? LIMIT 1');
$activeCheck->execute([$tutor_id]);
$activeRow = $activeCheck->fetch(PDO::FETCH_ASSOC);
if ($activeRow && !$activeRow['is_active']) {
    session_unset(); session_destroy();
    session_start();
    $_SESSION['error'] = 'Your account has been suspended by an administrator. Please contact support if you believe this is a mistake.';
    header('Location: ../auth/login.php'); exit();
}

// Stats
$unread_count = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON m.conversation_id=c.id WHERE (c.participant_1_id=? OR c.participant_2_id=?) AND m.sender_id!=? AND m.is_read=0');
    $stmt->execute([$tutor_id,$tutor_id,$tutor_id]);
    $unread_count = (int)$stmt->fetchColumn();
} catch (Exception $e) { $unread_count = 0; }

$pending_bookings = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status="pending"');
    $stmt->execute([$tutor_id]); $pending_bookings = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

$completed_lessons = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status="completed"');
    $stmt->execute([$tutor_id]); $completed_lessons = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

$rating_avg = 0; $total_reviews = 0;
try {
    $stmt = $conn->prepare('SELECT rating_avg, total_reviews FROM tutor_profile WHERE user_id=? LIMIT 1');
    $stmt->execute([$tutor_id]); $prof = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($prof) { $rating_avg = number_format((float)$prof['rating_avg'],1); $total_reviews = (int)$prof['total_reviews']; }
} catch (Exception $e) {}

$is_verified = false;
try {
    $stmt = $conn->prepare('SELECT is_verified FROM tutor_profile WHERE user_id=? LIMIT 1');
    $stmt->execute([$tutor_id]); $p = $stmt->fetch(PDO::FETCH_ASSOC);
    $is_verified = $p && $p['is_verified'];
} catch (Exception $e) {}

$notif_unread = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $stmt->execute([$tutor_id]); $notif_unread = (int)$stmt->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tutor Dashboard | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
.dash-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
.stat-box{background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;text-align:center;position:relative;overflow:hidden}
.stat-box::before{content:'';position:absolute;top:0;left:0;right:0;height:3px}
.stat-box.blue::before{background:#2563eb}
.stat-box.green::before{background:#10b981}
.stat-box.amber::before{background:#f59e0b}
.stat-box.purple::before{background:#8b5cf6}
.stat-num{font-size:32px;font-weight:700;color:#0f172a}
.stat-lbl{font-size:12px;color:#64748b;font-weight:500;margin-top:4px}
.dash-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.dash-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;transition:transform .15s,box-shadow .15s}
.dash-card:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(0,0,0,.1)}
.dash-card h3{font-size:16px;font-weight:700;margin-bottom:8px;color:#0f172a}
.dash-card p{font-size:13px;color:#64748b;margin-bottom:16px;line-height:1.6}
.dash-card .icon{font-size:28px;margin-bottom:10px}
.verified-banner{background:linear-gradient(90deg,#d1fae5,#a7f3d0);border:1px solid #6ee7b7;border-radius:12px;padding:14px 20px;margin-bottom:24px;display:flex;align-items:center;gap:12px;font-size:14px;font-weight:600;color:#065f46}
.unverified-banner{background:#fef3c7;border:1px solid #fcd34d;border-radius:12px;padding:14px 20px;margin-bottom:24px;display:flex;align-items:center;gap:12px;font-size:14px;font-weight:600;color:#92400e}
@media(max-width:900px){.dash-stats{grid-template-columns:repeat(2,1fr)}.dash-grid{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.dash-stats{grid-template-columns:1fr 1fr}.dash-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php include '../includes/tutor-navbar.php'; ?>

<section style="padding:32px 0">
<div class="container">

  <div style="margin-bottom:22px">
    <h2 style="font-size:24px;font-weight:700;color:#0f172a">Welcome back, <?php echo htmlspecialchars($fullname); ?> 👋</h2>
    <p style="color:#64748b;font-size:14px">Here's your performance overview</p>
  </div>

  <?php if ($is_verified): ?>
  <div class="verified-banner">✅ Your account is verified. Students can find and book you.</div>
  <?php else: ?>
  <div class="unverified-banner">⚠️ Your account is pending verification. Complete your profile to get verified faster.</div>
  <?php endif; ?>

  <!-- STATS -->
  <div class="dash-stats">
    <div class="stat-box blue">
      <div class="stat-num"><?php echo $completed_lessons; ?></div>
      <div class="stat-lbl">Lessons Completed</div>
    </div>
    <div class="stat-box amber">
      <div class="stat-num"><?php echo $pending_bookings; ?></div>
      <div class="stat-lbl">Pending Bookings</div>
    </div>
    <div class="stat-box green">
      <div class="stat-num"><?php echo $rating_avg ?: '—'; ?></div>
      <div class="stat-lbl">Avg Rating (<?php echo $total_reviews; ?> reviews)</div>
    </div>
    <div class="stat-box purple">
      <div class="stat-num"><?php echo $unread_count + $notif_unread; ?></div>
      <div class="stat-lbl">Unread Alerts</div>
    </div>
  </div>

  <!-- CARDS GRID -->
  <div class="dash-grid">
    <div class="dash-card">
      <div class="icon">👤</div>
      <h3>My Profile</h3>
      <p>Update your subjects, qualifications, hourly rate and bio.</p>
      <a href="/brilliance/tutor/tutor-edit-profile.php" class="btn-primary">Edit Profile</a>
    </div>

    <div class="dash-card">
      <div class="icon">📅</div>
      <h3>Bookings</h3>
      <p>View and manage student session requests. <?php if ($pending_bookings>0) echo '<strong style="color:#f59e0b">'.$pending_bookings.' pending!</strong>'; ?></p>
      <a href="/brilliance/tutor/tutor-bookings.php" class="btn-primary">View Bookings</a>
    </div>

    <div class="dash-card">
      <div class="icon">📊</div>
      <h3>Performance</h3>
      <p>Track your ratings, attendance, response rate and session stats.</p>
      <a href="/brilliance/tutor/tutor-performance.php" class="btn-primary">View Performance</a>
    </div>

    <div class="dash-card">
      <div class="icon">💬</div>
      <h3>Messages</h3>
      <p>Chat with parents and students directly.</p>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <a href="/brilliance/messages/inbox.php" class="btn-primary">Open Inbox</a>
        <?php if ($unread_count>0): ?><span style="background:#ef4444;color:#fff;padding:4px 10px;border-radius:16px;font-size:12px;font-weight:700"><?php echo $unread_count; ?> new</span><?php endif; ?>
      </div>
    </div>

    <div class="dash-card">
      <div class="icon">🎯</div>
      <h3>Learning Goals</h3>
      <p>Set targets for your students and track whether they're on track.</p>
      <a href="/brilliance/tutor/tutor-goals.php" class="btn-primary">Manage Goals</a>
    </div>

    <div class="dash-card">
      <div class="icon">🧩</div>
      <h3>Weaknesses Tracker</h3>
      <p>Flag topics a student struggles with and track improvement over time.</p>
      <a href="/brilliance/tutor/tutor-weaknesses.php" class="btn-primary">View Weaknesses</a>
    </div>

    <div class="dash-card">
      <div class="icon">🔔</div>
      <h3>Notifications</h3>
      <p>Check system and admin notifications. <?php if ($notif_unread>0) echo '<strong style="color:#f59e0b">'.$notif_unread.' unread</strong>'; ?></p>
      <a href="/brilliance/notifications.php" class="btn-outline">View All</a>
    </div>

    <div class="dash-card">
      <div class="icon">📄</div>
      <h3>Session Reports</h3>
      <p>Write and submit detailed reports for completed sessions.</p>
      <a href="/brilliance/tutor/tutor-session-report.php" class="btn-outline">Session Reports</a>
    </div>

    <div class="dash-card">
      <div class="icon">⭐</div>
      <h3>My Reviews</h3>
      <p>See what parents say about your teaching sessions.</p>
      <a href="/brilliance/reviews/view_reviews.php" class="btn-outline">View Reviews</a>
    </div>
  </div>

</div>
</section>
</body>
</html>
