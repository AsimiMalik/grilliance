<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: tutors.php'); exit(); }

$stmt = $conn->prepare('SELECT u.id, u.fullname, u.email, u.role, u.is_active, u.created_at, tp.bio, tp.qualification, tp.qualification_file, tp.experience, tp.location, tp.hourly_rate, tp.profile_pic, tp.is_verified, tp.rating_avg, tp.total_reviews FROM users u LEFT JOIN tutor_profile tp ON u.id=tp.user_id WHERE u.id=? AND u.role="tutor" LIMIT 1');
$stmt->execute([$id]); $tutor = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$tutor) { header('Location: tutors.php'); exit(); }

// Subjects
$subStmt = $conn->prepare('SELECT s.name FROM tutor_subjects ts JOIN subjects s ON ts.subject_id=s.id WHERE ts.tutor_id=?');
$subStmt->execute([$id]); $subjects = $subStmt->fetchAll(PDO::FETCH_COLUMN);

// Bookings summary
$bkStmt = $conn->prepare('SELECT status, COUNT(*) as cnt FROM bookings WHERE tutor_id=? GROUP BY status');
$bkStmt->execute([$id]); $bkSummary = $bkStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Recent bookings
$recBk = $conn->prepare('SELECT b.*, u.fullname AS parent_name, s.name AS subject_name FROM bookings b JOIN users u ON b.parent_id=u.id LEFT JOIN subjects s ON b.subject_id=s.id WHERE b.tutor_id=? ORDER BY b.created_at DESC LIMIT 8');
$recBk->execute([$id]); $recentBookings = $recBk->fetchAll(PDO::FETCH_ASSOC);

// Reviews
$revStmt = $conn->prepare('SELECT r.*, u.fullname AS reviewer_name FROM reviews r JOIN users u ON r.reviewer_id=u.id WHERE r.reviewee_id=? ORDER BY r.created_at DESC LIMIT 5');
$revStmt->execute([$id]); $reviews = $revStmt->fetchAll(PDO::FETCH_ASSOC);

// Weaknesses flagged by this tutor
$wkStmt = $conn->prepare('SELECT w.id, w.topic, w.status, w.created_at, u.fullname AS student_name FROM weaknesses w JOIN users u ON w.student_id=u.id WHERE w.tutor_id=? ORDER BY w.created_at DESC LIMIT 5');
$wkStmt->execute([$id]); $weaknesses = $wkStmt->fetchAll(PDO::FETCH_ASSOC);

// Audit history for this tutor
$auditStmt = $conn->prepare('SELECT aa.action, aa.created_at, u.fullname AS admin_name FROM admin_audit aa LEFT JOIN users u ON aa.admin_user_id=u.id WHERE aa.target_user_id=? ORDER BY aa.created_at DESC LIMIT 10');
$auditStmt->execute([$id]); $auditLog = $auditStmt->fetchAll(PDO::FETCH_ASSOC);

$statusColors = ['pending'=>'#f59e0b','accepted'=>'#2563eb','completed'=>'#10b981','cancelled'=>'#94a3b8','declined'=>'#ef4444'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>View Tutor: <?php echo htmlspecialchars($tutor['fullname']); ?> | Admin</title>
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
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-bottom:20px}
.grid3{display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start}
.stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
.stat-box{background:#fff;border-radius:12px;padding:16px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.stat-num{font-size:26px;font-weight:700;color:#0f172a}
.stat-lbl{font-size:11px;color:#64748b;margin-top:3px}
.profile-pic{width:100%;border-radius:12px;object-fit:cover;max-height:200px}
.no-pic{width:100%;height:140px;background:#f1f5f9;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:48px;color:#cbd5e1}
.info-row{display:flex;gap:8px;margin-bottom:10px;align-items:flex-start}
.info-label{font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;min-width:110px;padding-top:2px}
.info-val{font-size:14px;color:#0f172a}
.subject-tag{display:inline-block;padding:4px 12px;background:#dbeafe;color:#1d4ed8;border-radius:20px;font-size:12px;font-weight:600;margin:2px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:8px 10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
.status-pill{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;color:#fff}
.btn-sm{padding:6px 13px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer;margin:3px}
.action-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px}
.star{color:#f59e0b}
.verified-badge{background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;display:inline-block}
.unverified-badge{background:#fee2e2;color:#991b1b;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;display:inline-block}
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
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <div>
      <h1 style="font-size:20px;font-weight:700;color:#0f172a"><?php echo htmlspecialchars($tutor['fullname']); ?></h1>
      <div style="font-size:13px;color:#64748b"><?php echo htmlspecialchars($tutor['email']); ?> · Joined <?php echo date('M j, Y', strtotime($tutor['created_at'])); ?></div>
    </div>
    <a href="tutors.php" class="btn-outline" style="font-size:13px">← Back to Tutors</a>
  </div>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:16px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>

  <!-- QUICK STATS -->
  <div class="stat-row">
    <div class="stat-box">
      <div class="stat-num"><?php echo array_sum($bkSummary); ?></div>
      <div class="stat-lbl">Total Bookings</div>
    </div>
    <div class="stat-box">
      <div class="stat-num"><?php echo $bkSummary['completed'] ?? 0; ?></div>
      <div class="stat-lbl">Completed</div>
    </div>
    <div class="stat-box">
      <div class="stat-num"><?php echo number_format((float)($tutor['rating_avg'] ?? 0),1); ?></div>
      <div class="stat-lbl">Avg Rating</div>
    </div>
    <div class="stat-box">
      <div class="stat-num"><?php echo (int)($tutor['total_reviews'] ?? 0); ?></div>
      <div class="stat-lbl">Reviews</div>
    </div>
  </div>

  <!-- ACTION BAR -->
  <div class="action-bar">
    <?php if (!(int)($tutor['is_verified'] ?? 0)): ?>
    <form method="post" action="approve-tutor.php" style="display:inline">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="user_id" value="<?php echo $id; ?>">
      <button class="btn-sm" style="background:#10b981;color:#fff">✓ Verify Tutor</button>
    </form>
    <?php endif; ?>
    <form method="post" action="suspend-tutor.php" style="display:inline" onsubmit="return confirm('Toggle suspension?')">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="user_id" value="<?php echo $id; ?>">
      <button class="btn-sm" style="background:#f59e0b;color:#fff"><?php echo (int)($tutor['is_active']??1) ? 'Suspend Tutor' : 'Reactivate Tutor'; ?></button>
    </form>
    <a href="messages.php?prefill=<?php echo $id; ?>" class="btn-sm" style="background:#2563eb;color:#fff">✉️ Send Message</a>
    <form method="post" action="delete-tutor.php" style="display:inline" onsubmit="return confirm('Delete this tutor permanently?')">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="user_id" value="<?php echo $id; ?>">
      <button class="btn-sm" style="background:#ef4444;color:#fff">🗑 Delete Tutor</button>
    </form>
  </div>

  <!-- PROFILE + INFO -->
  <div class="grid3">
    <!-- LEFT: PHOTO + STATUS -->
    <div>
      <div class="panel" style="text-align:center">
        <?php if (!empty($tutor['profile_pic'])): ?>
          <img src="/brilliance/uploads/<?php echo htmlspecialchars($tutor['profile_pic']); ?>" class="profile-pic" alt="Profile">
        <?php else: ?><div class="no-pic">👤</div><?php endif; ?>
        <div style="margin-top:14px">
          <?php echo (int)($tutor['is_verified']??0) ? '<span class="verified-badge">✓ Verified</span>' : '<span class="unverified-badge">⏳ Pending Verification</span>'; ?>
        </div>
        <div style="margin-top:8px">
          <span style="background:<?php echo (int)($tutor['is_active']??1)?'#d1fae5':'#fee2e2'; ?>;color:<?php echo (int)($tutor['is_active']??1)?'#065f46':'#991b1b'; ?>;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700">
            <?php echo (int)($tutor['is_active']??1) ? 'Active' : 'Suspended'; ?>
          </span>
        </div>
        <?php if (!empty($tutor['qualification_file'])): ?>
        <div style="margin-top:14px">
          <a href="/brilliance/uploads/qualifications/<?php echo htmlspecialchars($tutor['qualification_file']); ?>" target="_blank" class="btn-sm" style="background:#e2e8f0;color:#374151">📄 View Qualification</a>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- RIGHT: DETAILS -->
    <div>
      <div class="panel">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">Profile Information</h3>
        <div class="info-row"><span class="info-label">Location</span><span class="info-val"><?php echo htmlspecialchars($tutor['location'] ?? '—'); ?></span></div>
        <div class="info-row"><span class="info-label">Hourly Rate</span><span class="info-val">₦<?php echo number_format((float)($tutor['hourly_rate']??0)); ?></span></div>
        <div class="info-row"><span class="info-label">Experience</span><span class="info-val"><?php echo htmlspecialchars($tutor['experience'] ?? '—'); ?></span></div>
        <div class="info-row"><span class="info-label">Qualification</span><span class="info-val"><?php echo htmlspecialchars($tutor['qualification'] ?? '—'); ?></span></div>
        <div class="info-row"><span class="info-label">Bio</span><span class="info-val"><?php echo htmlspecialchars($tutor['bio'] ?? '—'); ?></span></div>
     <div class="info-row">
    <span class="info-label">Subjects</span>
    <span class="info-val">
        <?php if (!empty($subjects)): ?>
            <?php foreach ($subjects as $s): ?>
                <span class="subject-tag"><?php echo htmlspecialchars($s); ?></span>
            <?php endforeach; ?>
        <?php else: ?>
            —
        <?php endif; ?>
    </span>
</div>
        <div class="info-row"><span class="info-label">Rating</span><span class="info-val"><span class="star">★</span> <?php echo number_format((float)($tutor['rating_avg']??0),2); ?> (<?php echo (int)($tutor['total_reviews']??0); ?> reviews)</span></div>
      </div>
    </div>
  </div>

  <!-- RECENT BOOKINGS -->
  <div class="panel">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:14px">📅 Recent Bookings <span style="font-size:12px;color:#64748b;font-weight:400">(latest 8)</span></h3>
    <?php if (empty($recentBookings)): ?><p style="color:#94a3b8">No bookings yet.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>Parent</th><th>Subject</th><th>Session Date</th><th>Status</th><th>Booked</th></tr></thead>
      <tbody>
      <?php foreach($recentBookings as $b): $c = $statusColors[$b['status']]??'#94a3b8'; ?>
        <tr>
          <td><?php echo htmlspecialchars($b['parent_name']); ?></td>
          <td><?php echo htmlspecialchars($b['subject_name']??'—'); ?></td>
          <td><?php echo date('M j, Y H:i', strtotime($b['session_date'])); ?></td>
          <td><span class="status-pill" style="background:<?php echo $c; ?>"><?php echo ucfirst($b['status']); ?></span></td>
          <td style="color:#94a3b8;font-size:12px"><?php echo date('M j, Y', strtotime($b['created_at'])); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- REVIEWS -->
  <div class="panel">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:14px">⭐ Reviews</h3>
    <?php if (empty($reviews)): ?><p style="color:#94a3b8">No reviews yet.</p>
    <?php else: foreach($reviews as $r): ?>
      <div style="border-bottom:1px solid #f1f5f9;padding:12px 0">
        <div style="display:flex;justify-content:space-between">
          <strong><?php echo htmlspecialchars($r['reviewer_name']); ?></strong>
          <span class="star"><?php echo str_repeat('★',(int)$r['rating']); ?><span style="color:#e2e8f0"><?php echo str_repeat('★',5-(int)$r['rating']); ?></span></span>
        </div>
        <?php if ($r['title']): ?><div style="font-weight:600;margin-top:4px"><?php echo htmlspecialchars($r['title']); ?></div><?php endif; ?>
        <div style="color:#475569;font-size:13px;margin-top:4px"><?php echo htmlspecialchars($r['body']); ?></div>
        <div style="font-size:11px;color:#94a3b8;margin-top:4px"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- WEAKNESSES FLAGGED -->
  <?php if (!empty($weaknesses)): ?>
  <div class="panel">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:14px">🧩 Weaknesses Flagged</h3>
    <table>
      <thead><tr><th>Student</th><th>Topic</th><th>Status</th><th>Flagged</th></tr></thead>
      <tbody>
      <?php foreach($weaknesses as $w): ?>
        <tr><td><?php echo htmlspecialchars($w['student_name']); ?></td><td><?php echo htmlspecialchars($w['topic']); ?></td><td style="text-transform:capitalize"><?php echo htmlspecialchars($w['status']); ?></td><td style="color:#94a3b8;font-size:12px"><?php echo date('M j, Y', strtotime($w['created_at'])); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- AUDIT HISTORY -->
  <?php if (!empty($auditLog)): ?>
  <div class="panel">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:14px">🔍 Admin Action History</h3>
    <table>
      <thead><tr><th>Action</th><th>By Admin</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach($auditLog as $a): ?>
        <tr>
          <td><span style="background:#f1f5f9;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600"><?php echo htmlspecialchars($a['action']); ?></span></td>
          <td><?php echo htmlspecialchars($a['admin_name']??'—'); ?></td>
          <td style="color:#94a3b8;font-size:12px"><?php echo date('M j, Y H:i', strtotime($a['created_at'])); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
</body></html>
