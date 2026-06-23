<?php
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: ../auth/login.php"); exit(); }
if(($_SESSION['role']??'')!=='parent'){ header("Location: ../auth/login.php"); exit(); }

$fullname = $_SESSION['fullname'] ?? 'Parent';
$parent_id = $_SESSION['user_id'];

require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();

// Defensive check: if this account was suspended after the session started, log them out now
$activeCheck = $conn->prepare('SELECT is_active FROM users WHERE id=? LIMIT 1');
$activeCheck->execute([$parent_id]);
$activeRow = $activeCheck->fetch(PDO::FETCH_ASSOC);
if ($activeRow && !$activeRow['is_active']) {
    session_unset(); session_destroy();
    session_start();
    $_SESSION['error'] = 'Your account has been suspended by an administrator. Please contact support if you believe this is a mistake.';
    header('Location: ../auth/login.php'); exit();
}

$unread = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON m.conversation_id=c.id WHERE (c.participant_1_id=? OR c.participant_2_id=?) AND m.sender_id!=? AND m.is_read=0');
    $stmt->execute([$parent_id,$parent_id,$parent_id]);
    $unread = (int)$stmt->fetchColumn();
} catch (Exception $e) { $unread = 0; }

$total_bookings = 0; $pending_bookings = 0; $completed_bookings = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE parent_id=?');
    $stmt->execute([$parent_id]); $total_bookings = (int)$stmt->fetchColumn();
    $stmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE parent_id=? AND status="pending"');
    $stmt->execute([$parent_id]); $pending_bookings = (int)$stmt->fetchColumn();
    $stmt = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE parent_id=? AND status="completed"');
    $stmt->execute([$parent_id]); $completed_bookings = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

$active_weaknesses = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM weaknesses WHERE student_id=? AND status="active"');
    $stmt->execute([$parent_id]); $active_weaknesses = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

$notif_unread = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $stmt->execute([$parent_id]); $notif_unread = (int)$stmt->fetchColumn();
} catch (Exception $e) {}

// Admin messages (unread)
$admin_msgs = 0;
try {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM admin_messages WHERE recipient_user_id=? AND is_read=0');
    $stmt->execute([$parent_id]); $admin_msgs = (int)$stmt->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Parent Dashboard | Brilliance</title>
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
@media(max-width:900px){.dash-stats{grid-template-columns:repeat(2,1fr)}.dash-grid{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.dash-stats{grid-template-columns:1fr 1fr}.dash-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php include '../includes/parent-navbar.php'; ?>
<section style="padding:32px 0">
<div class="container">

  <div style="margin-bottom:22px">
    <h2 style="font-size:24px;font-weight:700;color:#0f172a">Welcome, <?php echo htmlspecialchars($fullname); ?> 👋</h2>
    <p style="color:#64748b;font-size:14px">Manage your child's tutoring sessions and progress</p>
  </div>

  <!-- STATS -->
  <div class="dash-stats">
    <div class="stat-box blue">
      <div class="stat-num"><?php echo $total_bookings; ?></div>
      <div class="stat-lbl">Total Bookings</div>
    </div>
    <div class="stat-box green">
      <div class="stat-num"><?php echo $completed_bookings; ?></div>
      <div class="stat-lbl">Completed Sessions</div>
    </div>
    <div class="stat-box amber">
      <div class="stat-num"><?php echo $active_weaknesses; ?></div>
      <div class="stat-lbl">Active Weaknesses</div>
    </div>
    <div class="stat-box purple">
      <div class="stat-num"><?php echo $unread + $notif_unread; ?></div>
      <div class="stat-lbl">Unread Alerts</div>
    </div>
  </div>

  <!-- CARDS -->
  <div class="dash-grid">
    <div class="dash-card">
      <div class="icon">🔍</div>
      <h3>Find Tutors</h3>
      <p>Search for qualified, verified tutors by subject and location.</p>
      <a href="/brilliance/view-tutors.php" class="btn-primary">Search Tutors</a>
    </div>

    <div class="dash-card">
      <div class="icon">📅</div>
      <h3>My Bookings</h3>
      <p>View scheduled and past sessions. <?php if ($pending_bookings>0) echo '<strong style="color:#f59e0b">'.$pending_bookings.' pending</strong>'; ?></p>
      <a href="/brilliance/parent/parent-bookings.php" class="btn-primary">View Bookings</a>
    </div>

    <div class="dash-card">
      <div class="icon">📈</div>
      <h3>Progress & Attendance</h3>
      <p>Track your child's session attendance and performance ratings.</p>
      <a href="/brilliance/parent/parent-progress.php" class="btn-primary">View Progress</a>
    </div>

    <div class="dash-card">
      <div class="icon">🎯</div>
      <h3>Goals & Weaknesses</h3>
      <p>See learning targets your tutor has set and topics flagged for extra attention. <?php if ($active_weaknesses>0) echo '<strong style="color:#f59e0b">'.$active_weaknesses.' need attention</strong>'; ?></p>
      <a href="/brilliance/parent/parent-progress.php" class="btn-primary">View Progress</a>
    </div>

    <div class="dash-card">
      <div class="icon">💬</div>
      <h3>Messages</h3>
      <p>Chat with tutors directly.</p>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <a href="/brilliance/messages/inbox.php" class="btn-primary">Open Chat</a>
        <?php if ($unread>0): ?><span style="background:#ef4444;color:#fff;padding:4px 10px;border-radius:16px;font-size:12px;font-weight:700"><?php echo $unread; ?> new</span><?php endif; ?>
      </div>
    </div>

    <div class="dash-card">
      <div class="icon">👤</div>
      <h3>My Profile</h3>
      <p>View and update your parent profile and location details.</p>
      <a href="/brilliance/parent/parent-profile.php" class="btn-outline">My Profile</a>
    </div>

    <div class="dash-card">
      <div class="icon">🔔</div>
      <h3>Notifications</h3>
      <p>Admin notices and system updates. <?php if ($notif_unread>0) echo '<strong style="color:#f59e0b">'.$notif_unread.' unread</strong>'; ?></p>
      <a href="/brilliance/notifications.php" class="btn-outline">View All</a>
    </div>

    <div class="dash-card">
      <div class="icon">📋</div>
      <h3>Session Reports</h3>
      <p>See what your tutors reported after each completed session.</p>
      <a href="/brilliance/parent/view-session-reports.php" class="btn-outline">View Reports</a>
    </div>

    <div class="dash-card">
      <div class="icon">⭐</div>
      <h3>Write a Review</h3>
      <p>Rate and review your tutors to help other parents choose well.</p>
      <a href="/brilliance/reviews/submit_review.php" class="btn-outline">Leave Review</a>
    </div>
  </div>

</div>
</section>
</body>
</html>
