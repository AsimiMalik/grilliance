<?php
require_once __DIR__ . '/../processes/tutor-profile-processes.php';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
</head>
<body>
<?php include '../includes/tutor-navbar.php'; ?>

<div class="ds-page">

  <?php if (!empty($_SESSION['success'])): ?><div class="ds-alert success">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?><div class="ds-alert error">❌ <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

  <!-- Profile hero banner -->
  <div class="profile-hero">
    <?php if (!empty($data['profile_pic'])): ?>
      <img src="../uploads/<?php echo htmlspecialchars($data['profile_pic']); ?>" class="profile-avatar" alt="Profile">
    <?php else: ?>
      <div class="profile-avatar-placeholder">👤</div>
    <?php endif; ?>
    <div class="profile-hero-info" style="flex:1">
      <h2><?php echo htmlspecialchars($data['fullname'] ?? 'Tutor'); ?></h2>
      <div class="subtitle">
        📍 <?php echo htmlspecialchars($data['location'] ?? 'No location set'); ?>
        &nbsp;·&nbsp;
        ₦<?php echo number_format((float)($data['hourly_rate'] ?? 0)); ?> / hour
      </div>
      <div class="profile-hero-badges">
        <?php if (!empty($data['is_verified'])): ?>
          <span class="hero-badge verified">✓ Verified Tutor</span>
        <?php else: ?>
          <span class="hero-badge pending">⏳ Pending Verification</span>
        <?php endif; ?>
        <span class="hero-badge">⭐ <?php echo number_format((float)($data['rating_avg'] ?? 0), 1); ?> rating</span>
        <span class="hero-badge"><?php echo (int)($data['total_reviews'] ?? 0); ?> reviews</span>
      </div>
    </div>
    <a href="tutor-edit-profile.php" class="ds-btn ds-btn-outline" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.3);color:#fff">✏️ Edit Profile</a>
  </div>

  <!-- Stats row -->
  <?php
  require_once __DIR__ . '/../classes/Database.php';
  $db2 = new Database(); $c2 = $db2->connect();
  $uid = $data['user_id'] ?? $_SESSION['user_id'];
  $total_bk = (int)$c2->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=?")->execute([$uid]) ? $c2->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=?")->execute([$uid]) : 0;
  $s1 = $c2->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=?"); $s1->execute([$uid]); $total_bk = (int)$s1->fetchColumn();
  $s2 = $c2->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status='completed'"); $s2->execute([$uid]); $completed_bk = (int)$s2->fetchColumn();
  $s3 = $c2->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status='pending'"); $s3->execute([$uid]); $pending_bk = (int)$s3->fetchColumn();
  $s4 = $c2->prepare("SELECT COUNT(*) FROM session_reports WHERE tutor_id=?"); $s4->execute([$uid]); $total_reports = (int)$s4->fetchColumn();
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
      <div class="num"><?php echo number_format((float)($data['rating_avg'] ?? 0), 2); ?></div>
      <div class="lbl">Avg Rating</div>
    </div>
  </div>

  <!-- Details + reviews -->
  <div class="profile-grid">

    <!-- Left: details -->
    <div>
      <div class="ds-card">
        <div class="ds-card-title">📋 Profile Details</div>
        <div class="info-list">
          <div class="info-row"><span class="info-label">Experience</span><span class="info-value"><?php echo htmlspecialchars($data['experience'] ?? '—'); ?></span></div>
          <div class="info-row"><span class="info-label">Qualification</span><span class="info-value"><?php echo htmlspecialchars($data['qualification'] ?? '—'); ?></span></div>
          <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($data['location'] ?? '—'); ?></span></div>
          <div class="info-row"><span class="info-label">Rate / Hour</span><span class="info-value">₦<?php echo number_format((float)($data['hourly_rate'] ?? 0)); ?></span></div>
          <div class="info-row">
            <span class="info-label">Subjects</span>
            <span class="info-value">
              <?php
              $subs = $c2->prepare("SELECT s.name FROM tutor_subjects ts JOIN subjects s ON ts.subject_id=s.id WHERE ts.tutor_id=?");
              $subs->execute([$uid]);
              $subList = $subs->fetchAll(PDO::FETCH_COLUMN);
              if ($subList) foreach ($subList as $sub) echo '<span class="subject-tag">'.htmlspecialchars($sub).'</span>';
              else echo '<span style="color:#94a3b8">None set</span>';
              ?>
            </span>
          </div>
        </div>
        <?php if (!empty($data['bio'])): ?>
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--bg)">
          <div class="info-label" style="margin-bottom:6px">Bio</div>
          <p style="font-size:14px;color:var(--text);line-height:1.7"><?php echo nl2br(htmlspecialchars($data['bio'])); ?></p>
        </div>
        <?php endif; ?>
        <?php if (!empty($data['qualification_file'])): ?>
        <div style="margin-top:14px">
          <a href="../uploads/qualifications/<?php echo htmlspecialchars($data['qualification_file']); ?>" target="_blank" class="ds-btn ds-btn-outline ds-btn-sm">📄 View Qualification</a>
        </div>
        <?php endif; ?>
      </div>

      <div class="ds-card">
        <div class="ds-card-title">⚡ Quick Actions</div>
        <div style="display:flex;flex-direction:column;gap:10px">
          <a href="tutor-edit-profile.php" class="ds-btn ds-btn-outline">✏️ Edit Profile</a>
          <a href="tutor-bookings.php" class="ds-btn ds-btn-outline">📅 Manage Bookings</a>
          <a href="tutor-performance.php" class="ds-btn ds-btn-outline">📊 Performance</a>
          <a href="tutor-session-report.php" class="ds-btn ds-btn-outline">📋 Session Reports</a>
          <a href="tutor-weaknesses.php" class="ds-btn ds-btn-outline">🧩 Weakness Tracker</a>
          <a href="tutor-goals.php" class="ds-btn ds-btn-outline">🎯 Learning Goals</a>
        </div>
      </div>
    </div>

    <!-- Right: reviews -->
    <div>
      <div class="ds-card">
        <div class="ds-card-title">⭐ Reviews <span class="count-pill"><?php echo (int)($data['total_reviews'] ?? 0); ?></span></div>
        <?php
        $revs = $c2->prepare("SELECT r.*, u.fullname AS reviewer_name FROM reviews r JOIN users u ON r.reviewer_id=u.id WHERE r.reviewee_id=? AND r.visibility='visible' ORDER BY r.created_at DESC LIMIT 8");
        $revs->execute([$uid]);
        $reviews = $revs->fetchAll(PDO::FETCH_ASSOC);
        if (empty($reviews)): ?>
          <p style="color:#94a3b8;text-align:center;padding:20px">No reviews yet.</p>
        <?php else: foreach ($reviews as $r): ?>
        <div class="review-item">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <strong style="font-size:14px"><?php echo htmlspecialchars($r['reviewer_name']); ?></strong>
            <span class="review-stars"><?php echo str_repeat('★',(int)$r['rating']); ?><span style="color:#e2e8f0"><?php echo str_repeat('★',5-(int)$r['rating']); ?></span></span>
          </div>
          <?php if ($r['title']): ?><div style="font-size:13px;font-weight:600;margin-top:4px"><?php echo htmlspecialchars($r['title']); ?></div><?php endif; ?>
          <div class="review-text"><?php echo htmlspecialchars($r['body']); ?></div>
          <div class="review-meta"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

</div>
</body></html>
