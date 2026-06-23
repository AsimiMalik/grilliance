<?php
require_once __DIR__ . '/../processes/parent-profile-processes.php';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
</head>
<body>
<?php include '../includes/parent-navbar.php'; ?>

<div class="ds-page">

  <?php if (!empty($_SESSION['success'])): ?><div class="ds-alert success">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?><div class="ds-alert error">❌ <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

  <!-- Profile hero -->
  <div class="profile-hero">
    <?php if (!empty($data['profile_pic'])): ?>
      <img src="../uploads/<?php echo htmlspecialchars($data['profile_pic']); ?>" class="profile-avatar" alt="Profile">
    <?php else: ?>
      <div class="profile-avatar-placeholder">👤</div>
    <?php endif; ?>
    <div class="profile-hero-info" style="flex:1">
      <h2><?php echo htmlspecialchars($data['fullname'] ?? 'Parent'); ?></h2>
      <div class="subtitle">
        📍 <?php echo htmlspecialchars($data['location'] ?? 'No location set'); ?>
        &nbsp;·&nbsp;
        <?php echo htmlspecialchars($data['email'] ?? ''); ?>
      </div>
      <div class="profile-hero-badges">
        <span class="hero-badge">Parent Account</span>
      </div>
    </div>
    <a href="parent-edit-profile.php" class="ds-btn ds-btn-outline" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.3);color:#fff">✏️ Edit Profile</a>
  </div>

  <!-- Stats -->
  <?php
  require_once __DIR__ . '/../classes/Database.php';
  $db2 = new Database(); $c2 = $db2->connect();
  $uid = $data['user_id'] ?? $_SESSION['user_id'];
  $s1 = $c2->prepare("SELECT COUNT(*) FROM bookings WHERE parent_id=?"); $s1->execute([$uid]); $total_bk = (int)$s1->fetchColumn();
  $s2 = $c2->prepare("SELECT COUNT(*) FROM bookings WHERE parent_id=? AND status='completed'"); $s2->execute([$uid]); $completed_bk = (int)$s2->fetchColumn();
  $s3 = $c2->prepare("SELECT COUNT(*) FROM bookings WHERE parent_id=? AND status='pending'"); $s3->execute([$uid]); $pending_bk = (int)$s3->fetchColumn();
  $s4 = $c2->prepare("SELECT COUNT(*) FROM reviews WHERE reviewer_id=?"); $s4->execute([$uid]); $review_count = (int)$s4->fetchColumn();
  ?>
  <div class="profile-stats-row">
    <div class="profile-stat">
      <div class="num"><?php echo $total_bk; ?></div>
      <div class="lbl">Total Bookings</div>
    </div>
    <div class="profile-stat">
      <div class="num"><?php echo $completed_bk; ?></div>
      <div class="lbl">Completed</div>
    </div>
    <div class="profile-stat">
      <div class="num"><?php echo $pending_bk; ?></div>
      <div class="lbl">Pending</div>
    </div>
    <div class="profile-stat">
      <div class="num"><?php echo $review_count; ?></div>
      <div class="lbl">Reviews Left</div>
    </div>
  </div>

  <!-- Details + actions -->
  <div class="profile-grid">
    <div>
      <div class="ds-card">
        <div class="ds-card-title">📋 Profile Details</div>
        <div class="info-list">
          <div class="info-row"><span class="info-label">Full Name</span><span class="info-value"><?php echo htmlspecialchars($data['fullname'] ?? '—'); ?></span></div>
          <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($data['email'] ?? '—'); ?></span></div>
          <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($data['location'] ?? '—'); ?></span></div>
        </div>
        <?php if (!empty($data['bio'])): ?>
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--bg)">
          <div class="info-label" style="margin-bottom:6px">Bio</div>
          <p style="font-size:14px;color:var(--text);line-height:1.7"><?php echo nl2br(htmlspecialchars($data['bio'])); ?></p>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div>
      <div class="ds-card">
        <div class="ds-card-title">⚡ Quick Actions</div>
        <div style="display:flex;flex-direction:column;gap:10px">
          <a href="parent-edit-profile.php" class="ds-btn ds-btn-outline">✏️ Edit Profile</a>
          <a href="parent-bookings.php" class="ds-btn ds-btn-outline">📅 My Bookings</a>
          <a href="parent-progress.php" class="ds-btn ds-btn-outline">📈 Progress</a>
          <a href="weekly-summary.php" class="ds-btn ds-btn-outline">📅 Weekly Summary</a>
          <a href="progress-report.php" class="ds-btn ds-btn-outline">🖨️ Monthly Report</a>
          <a href="/brilliance/view-tutors.php" class="ds-btn ds-btn-primary">🔍 Find Tutors</a>
        </div>
      </div>

      <!-- Recent bookings mini -->
      <div class="ds-card">
        <div class="ds-card-title">📅 Recent Bookings</div>
        <?php
        $rb = $c2->prepare("SELECT b.status, b.session_date, u.fullname AS tutor_name, s.name AS subject_name FROM bookings b JOIN users u ON b.tutor_id=u.id JOIN subjects s ON b.subject_id=s.id WHERE b.parent_id=? ORDER BY b.created_at DESC LIMIT 5");
        $rb->execute([$uid]);
        $recentBk = $rb->fetchAll(PDO::FETCH_ASSOC);
        $spMap = ['pending'=>'sp-pending','accepted'=>'sp-accepted','completed'=>'sp-completed','cancelled'=>'sp-cancelled','declined'=>'sp-declined'];
        if (empty($recentBk)): ?>
          <p style="color:#94a3b8;font-size:13px">No bookings yet.</p>
        <?php else: foreach ($recentBk as $bk): $st = strtolower($bk['status']); ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--bg)">
            <div>
              <div style="font-size:13px;font-weight:600;color:var(--dark)"><?php echo htmlspecialchars($bk['tutor_name']); ?></div>
              <div style="font-size:12px;color:#94a3b8"><?php echo htmlspecialchars($bk['subject_name']); ?> · <?php echo date('M j', strtotime($bk['session_date'])); ?></div>
            </div>
            <span class="status-pill <?php echo $spMap[$st] ?? 'sp-pending'; ?>"><?php echo ucfirst($st); ?></span>
          </div>
        <?php endforeach; endif; ?>
        <div style="margin-top:12px"><a href="parent-bookings.php" class="ds-btn ds-btn-outline ds-btn-sm">View All →</a></div>
      </div>
    </div>
  </div>

</div>
</body></html>
