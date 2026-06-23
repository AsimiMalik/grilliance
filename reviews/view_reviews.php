<?php
session_start();
require_once __DIR__ . '/../classes/Review.php';
require_once __DIR__ . '/../classes/Database.php';
$review = new Review();
$db = new Database(); $conn = $db->connect();

$target = isset($_GET['tutor_id']) ? (int)$_GET['tutor_id'] : 0;
$rows   = [];
$avg    = null;
$tutor  = null;

if ($target > 0) {
    $rows  = $review->getForUser($target);
    $avg   = $review->getAverage($target);
    $t = $conn->prepare("SELECT u.fullname, tp.profile_pic, tp.location, tp.experience FROM users u LEFT JOIN tutor_profile tp ON u.id=tp.user_id WHERE u.id=? LIMIT 1");
    $t->execute([$target]); $tutor = $t->fetch(PDO::FETCH_ASSOC);
}

$role = $_SESSION['role'] ?? 'parent';
$navInclude = $role === 'tutor' ? '../includes/tutor-navbar.php' : '../includes/parent-navbar.php';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reviews | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
<style>
.rv-wrap { max-width:820px; margin:0 auto; padding:32px 24px 60px; }
.tutor-hero {
  display:flex; align-items:center; gap:20px;
  background:linear-gradient(135deg,#0f172a,#1e3a8a);
  border-radius:16px; padding:24px 26px; margin-bottom:22px; flex-wrap:wrap;
}
.th-avatar { width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.3);flex-shrink:0; }
.th-placeholder { width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:28px;flex-shrink:0; }
.th-info h2 { color:#fff;font-size:19px;font-weight:700;margin-bottom:4px; }
.th-info p  { color:rgba(255,255,255,.65);font-size:13px; }

/* Rating summary */
.rating-summary {
  display:flex; align-items:center; gap:28px; flex-wrap:wrap;
  background:#fff; border:1px solid var(--border);
  border-radius:14px; padding:20px 24px; margin-bottom:20px;
  box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.big-score { font-size:52px; font-weight:800; color:var(--dark); line-height:1; }
.stars-large { font-size:26px; color:#f59e0b; margin:4px 0; }
.bar-list { flex:1; min-width:160px; display:flex; flex-direction:column; gap:6px; }
.bar-row { display:flex; align-items:center; gap:10px; font-size:12px; }
.bar-lbl { min-width:36px; color:#64748b; font-weight:600; }
.bar-bg  { flex:1; height:7px; background:var(--bg); border-radius:4px; overflow:hidden; }
.bar-fill{ height:100%; border-radius:4px; background:#f59e0b; }
.bar-cnt { min-width:24px; text-align:right; color:#94a3b8; font-size:11px; }

/* Review cards */
.rv-card {
  background:#fff; border:1px solid var(--border); border-radius:14px;
  padding:20px 22px; margin-bottom:12px; box-shadow:0 2px 8px rgba(0,0,0,.04);
}
.rv-card-top { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px; }
.rv-author  { font-size:15px; font-weight:700; color:var(--dark); }
.rv-date    { font-size:12px; color:#94a3b8; }
.rv-stars   { color:#f59e0b; font-size:16px; }
.rv-empty-stars { color:#e2e8f0; font-size:16px; }
.rv-title   { font-size:14px; font-weight:600; color:var(--dark); margin-bottom:5px; }
.rv-body    { font-size:13px; color:var(--text); line-height:1.7; }
</style>
</head><body>
<?php include $navInclude; ?>

<div class="rv-wrap">

  <!-- Tutor hero -->
  <?php if ($tutor): ?>
  <div class="tutor-hero">
    <?php if (!empty($tutor['profile_pic'])): ?>
      <img src="/brilliance/uploads/<?php echo htmlspecialchars($tutor['profile_pic']); ?>" class="th-avatar" alt="">
    <?php else: ?>
      <div class="th-placeholder">👤</div>
    <?php endif; ?>
    <div class="th-info">
      <h2><?php echo htmlspecialchars($tutor['fullname']); ?></h2>
      <p>📍 <?php echo htmlspecialchars($tutor['location'] ?? 'No location'); ?> &nbsp;·&nbsp; <?php echo htmlspecialchars($tutor['experience'] ?? ''); ?></p>
    </div>
  </div>
  <?php endif; ?>

  <!-- Rating summary -->
  <?php if ($avg): 
    $avgVal = (float)$avg['avg_rating'];
    $total  = (int)$avg['total'];
    // Per-star counts
    $starCounts = [5=>0,4=>0,3=>0,2=>0,1=>0];
    foreach ($rows as $r) { $s = (int)$r['rating']; if (isset($starCounts[$s])) $starCounts[$s]++; }
  ?>
  <div class="rating-summary">
    <div style="text-align:center">
      <div class="big-score"><?php echo number_format($avgVal,1); ?></div>
      <div class="stars-large"><?php echo str_repeat('★', round($avgVal)); ?><span style="color:#e2e8f0"><?php echo str_repeat('★', 5-round($avgVal)); ?></span></div>
      <div style="font-size:12px;color:#94a3b8"><?php echo $total; ?> review<?php echo $total!=1?'s':''; ?></div>
    </div>
    <div class="bar-list">
      <?php for ($s=5;$s>=1;$s--): $cnt=$starCounts[$s]; $pct=$total>0?round(($cnt/$total)*100):0; ?>
      <div class="bar-row">
        <span class="bar-lbl"><?php echo $s; ?> ★</span>
        <div class="bar-bg"><div class="bar-fill" style="width:<?php echo $pct; ?>%"></div></div>
        <span class="bar-cnt"><?php echo $cnt; ?></span>
      </div>
      <?php endfor; ?>
    </div>
    <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'parent' && $target): ?>
    <a href="submit_review.php?tutor_id=<?php echo $target; ?>" class="ds-btn ds-btn-amber" style="align-self:center">⭐ Write a Review</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Review list -->
  <?php if (empty($rows)): ?>
    <div style="text-align:center;padding:50px 20px;color:#94a3b8">
      <div style="font-size:40px;margin-bottom:12px">⭐</div>
      <p>No reviews yet. Be the first to leave one!</p>
      <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'parent' && $target): ?>
        <a href="submit_review.php?tutor_id=<?php echo $target; ?>" class="ds-btn ds-btn-primary" style="margin-top:16px;display:inline-flex">Write Review</a>
      <?php endif; ?>
    </div>
  <?php else: foreach ($rows as $r):
    $rating = (int)$r['rating'];
  ?>
    <div class="rv-card">
      <div class="rv-card-top">
        <div>
          <div class="rv-author"><?php echo htmlspecialchars($r['reviewer_name']); ?></div>
          <div class="rv-date"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></div>
        </div>
        <div>
          <span class="rv-stars"><?php echo str_repeat('★',$rating); ?></span><span class="rv-empty-stars"><?php echo str_repeat('★',5-$rating); ?></span>
        </div>
      </div>
      <?php if (!empty($r['title'])): ?><div class="rv-title"><?php echo htmlspecialchars($r['title']); ?></div><?php endif; ?>
      <div class="rv-body"><?php echo htmlspecialchars($r['body'] ?? ''); ?></div>
    </div>
  <?php endforeach; endif; ?>

</div>
</body></html>
