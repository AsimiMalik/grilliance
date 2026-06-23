<?php
session_start();
require_once __DIR__ . '/classes/Database.php';

$db = new Database();
$conn = $db->connect();

// read search parameters (GET)
$subject  = isset($_GET['subject']) ? trim($_GET['subject']) : '';
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$level    = isset($_GET['level']) ? trim($_GET['level']) : '';
$sort     = isset($_GET['sort']) ? trim($_GET['sort']) : 'rating';

// build dynamic query with safe parameters
$params = [];
$joins = '';
$where = "u.role = 'tutor' AND u.is_active = 1";

if ($subject !== '') {
  $joins .= " LEFT JOIN tutor_subjects ts ON u.id = ts.tutor_id LEFT JOIN subjects s ON ts.subject_id = s.id";
  $where .= " AND (s.name LIKE ? OR u.fullname LIKE ? OR t.bio LIKE ? )";
  $like = "%" . $subject . "%";
  $params[] = $like;
  $params[] = $like;
  $params[] = $like;
}

if ($location !== '') {
  $where .= " AND t.location LIKE ?";
  $params[] = "%" . $location . "%";
}

$orderBy = "t.rating_avg DESC, t.total_reviews DESC";
if ($sort === 'reviews')      $orderBy = "t.total_reviews DESC, t.rating_avg DESC";
elseif ($sort === 'price_low')  $orderBy = "t.hourly_rate ASC, t.rating_avg DESC";
elseif ($sort === 'price_high') $orderBy = "t.hourly_rate DESC, t.rating_avg DESC";
elseif ($sort === 'name')       $orderBy = "u.fullname ASC";

$sql = "SELECT DISTINCT u.id, u.fullname, t.profile_pic, t.rating_avg, t.total_reviews, t.hourly_rate, t.location, t.is_verified, t.bio
    FROM users u
    LEFT JOIN tutor_profile t ON u.id = t.user_id
    " . $joins . "
    WHERE " . $where . "
    ORDER BY " . $orderBy . "
    LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$tutors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pull subjects for all tutors in one query (avoids N+1 per-row queries)
$subjectsByTutor = [];
if (!empty($tutors)) {
    $ids = array_column($tutors, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $sq = $conn->prepare("SELECT ts.tutor_id, s.name FROM tutor_subjects ts JOIN subjects s ON ts.subject_id = s.id WHERE ts.tutor_id IN ($in) ORDER BY s.name");
    $sq->execute($ids);
    foreach ($sq->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $subjectsByTutor[$row['tutor_id']][] = $row['name'];
    }
}

// Distinct subject list for the quick-filter chips
try {
    $allSubjects = $conn->query("SELECT name FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) { $allSubjects = []; }

function tutorInitials($name) {
    $parts = preg_split('/\s+/', trim($name));
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) { $i .= mb_substr($p, 0, 1); }
    return mb_strtoupper($i ?: '?');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Find Tutors | Brilliance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>

/* ── PAGE HEADER ── */
.ft-header{
  background: linear-gradient(135deg, #0a0f1e 0%, #0f172a 50%, #1a1f3a 100%);
  position: relative;
  overflow: hidden;
  padding: 64px 0 110px;
}
.ft-header::before{
  content:'';
  position:absolute; inset:0;
  background:
    radial-gradient(ellipse at 15% 30%, rgba(37,99,235,.25) 0%, transparent 55%),
    radial-gradient(ellipse at 85% 70%, rgba(245,158,11,.15) 0%, transparent 50%);
}
.ft-header-inner{ position:relative; z-index:2; text-align:center; }
.ft-eyebrow{
  display:inline-flex; align-items:center; gap:8px;
  background: rgba(37,99,235,.15); border:1px solid rgba(37,99,235,.3);
  color:#93c5fd; padding:7px 16px; border-radius:30px;
  font-size:13px; font-weight:600; margin-bottom:18px;
}
.ft-header h1{ font-size:clamp(28px,3.6vw,42px); font-weight:800; color:#fff; margin-bottom:10px; }
.ft-header p{ font-size:15px; color:rgba(255,255,255,.6); max-width:520px; margin:0 auto; }

/* ── SEARCH CARD (overlaps header) ── */
.ft-search-wrap{ position:relative; z-index:3; margin-top:-58px; margin-bottom:36px; }
.ft-search-card{
  background:#fff; border-radius:20px; padding:10px;
  box-shadow:0 12px 50px rgba(0,0,0,.12);
  border:1px solid #e2e8f0;
  display:flex; gap:8px; flex-wrap:wrap;
}
.ft-field{
  flex:1; min-width:170px;
  display:flex; align-items:center; gap:10px;
  padding:13px 16px; border-radius:12px;
  border:1.5px solid transparent;
  background:#f8fafc; transition:.15s;
}
.ft-field:focus-within{ border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px rgba(37,99,235,.08); }
.ft-field i{ color:#94a3b8; font-size:14px; flex-shrink:0; }
.ft-field input{
  border:none; background:transparent; width:100%;
  font-family:'Poppins',sans-serif; font-size:14px; color:#0f172a; outline:none;
}
.ft-field input::placeholder{ color:#94a3b8; }
.ft-search-btn{
  background:linear-gradient(135deg,var(--primary),var(--primary-dark));
  color:#fff; border:none; padding:13px 28px; border-radius:12px;
  font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; cursor:pointer;
  display:flex; align-items:center; gap:8px; flex-shrink:0; transition:.2s;
}
.ft-search-btn:hover{ transform:translateY(-1px); box-shadow:0 8px 24px rgba(37,99,235,.3); }

/* ── SUBJECT CHIPS ── */
.ft-chips{ display:flex; gap:8px; flex-wrap:wrap; margin-bottom:32px; }
.ft-chip{
  display:inline-flex; align-items:center; gap:6px;
  background:#fff; border:1.5px solid #e2e8f0; color:#475569;
  padding:7px 16px; border-radius:30px; font-size:13px; font-weight:600;
  text-decoration:none; transition:.15s;
}
.ft-chip:hover{ border-color:var(--primary); color:var(--primary); }
.ft-chip.active{ background:var(--primary); border-color:var(--primary); color:#fff; }

/* ── RESULTS BAR ── */
.ft-results-bar{
  display:flex; justify-content:space-between; align-items:center;
  flex-wrap:wrap; gap:12px; margin-bottom:22px;
}
.ft-count{ font-size:14px; color:#64748b; }
.ft-count strong{ color:#0f172a; }
.ft-sort{
  display:flex; align-items:center; gap:8px;
}
.ft-sort label{ font-size:13px; color:#64748b; font-weight:600; }
.ft-sort select{
  background:#fff; border:1px solid #e2e8f0; border-radius:10px;
  padding:9px 14px; font-size:13px; color:#0f172a;
  font-family:'Poppins',sans-serif; cursor:pointer;
}

/* ── TUTOR GRID & CARDS (matches homepage tc-new language) ── */
.ft-grid{
  display:grid; grid-template-columns:repeat(3,1fr); gap:22px;
  margin-bottom:50px;
}
.ft-card{
  background:#fff; border:1px solid #e2e8f0; border-radius:20px;
  overflow:hidden; box-shadow:0 4px 16px rgba(0,0,0,.06);
  transition:.2s; display:flex; flex-direction:column;
}
.ft-card:hover{ transform:translateY(-5px); box-shadow:0 14px 40px rgba(0,0,0,.1); border-color:#bfdbfe; }
.ft-banner{
  height:84px;
  background:linear-gradient(135deg,#0f172a,#1e3a8a);
  position:relative;
}
.ft-verified-badge{
  position:absolute; top:12px; right:12px;
  background:rgba(16,185,129,.95); color:#fff;
  font-size:11px; font-weight:700; padding:4px 10px;
  border-radius:20px; display:flex; align-items:center; gap:4px;
  backdrop-filter:blur(4px);
}
.ft-avatar-wrap{ position:absolute; bottom:-34px; left:20px; }
.ft-avatar{
  width:70px; height:70px; border-radius:50%; object-fit:cover;
  border:3px solid #fff; box-shadow:0 4px 16px rgba(0,0,0,.15);
  display:block; background:#e2e8f0;
}
.ft-avatar-ph{
  width:70px; height:70px; border-radius:50%;
  background:linear-gradient(135deg,var(--primary),var(--primary-dark));
  border:3px solid #fff; color:#fff;
  display:flex; align-items:center; justify-content:center;
  font-size:22px; font-weight:700; box-shadow:0 4px 16px rgba(0,0,0,.15);
}
.ft-body{ padding:44px 20px 20px; display:flex; flex-direction:column; flex:1; }
.ft-name{ font-size:16px; font-weight:700; color:#0f172a; margin-bottom:2px; }
.ft-loc{ font-size:12px; color:#94a3b8; margin-bottom:10px; display:flex; align-items:center; gap:4px; }
.ft-rating{ display:flex; align-items:center; gap:6px; margin-bottom:12px; }
.ft-stars{ color:#f59e0b; font-size:13px; letter-spacing:1px; }
.ft-score{ font-size:14px; font-weight:700; color:#0f172a; }
.ft-reviews{ font-size:12px; color:#94a3b8; }
.ft-subjects{ display:flex; flex-wrap:wrap; gap:6px; margin-bottom:12px; min-height:26px; }
.ft-subject-tag{
  background:#eff6ff; color:var(--primary); border:1px solid #bfdbfe;
  padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600;
  text-decoration:none; transition:.15s;
}
.ft-subject-tag:hover{ background:var(--primary); color:#fff; border-color:var(--primary); }
.ft-bio{ font-size:12.5px; color:#64748b; line-height:1.6; margin-bottom:14px; flex:1; }
.ft-card-footer{
  display:flex; justify-content:space-between; align-items:center;
  gap:10px; margin-top:auto;
}
.ft-rate{ font-size:13px; font-weight:700; color:#0f172a; }
.ft-rate span{ font-size:11px; color:#94a3b8; font-weight:500; }
.ft-view-btn{
  background:#eff6ff; color:var(--primary); border:1.5px solid #bfdbfe;
  border-radius:10px; padding:9px 16px; font-size:13px; font-weight:700;
  text-decoration:none; transition:.15s; white-space:nowrap;
}
.ft-view-btn:hover{ background:var(--primary); color:#fff; border-color:var(--primary); }

/* ── EMPTY STATE ── */
.ft-empty{
  grid-column:1/-1; text-align:center; padding:70px 24px;
  background:#fff; border:1px dashed #e2e8f0; border-radius:20px; color:#94a3b8;
}
.ft-empty .icon{ font-size:42px; margin-bottom:12px; }
.ft-empty h3{ font-size:17px; color:#0f172a; margin-bottom:6px; }
.ft-empty p{ font-size:14px; }

/* ── RESPONSIVE ── */
@media(max-width:1000px){
  .ft-grid{ grid-template-columns:repeat(2,1fr); }
}
@media(max-width:700px){
  .ft-header{ padding:48px 0 130px; }
  .ft-search-card{ flex-direction:column; }
  .ft-field{ min-width:auto; }
  .ft-grid{ grid-template-columns:1fr; }
  .ft-results-bar{ flex-direction:column; align-items:flex-start; }
}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<!-- ══════════════════ HEADER ══════════════════ -->
<section class="ft-header">
  <div class="container ft-header-inner">
    <div class="ft-eyebrow"><i class="fa-solid fa-graduation-cap"></i> Nigeria's Trusted Tutoring Platform</div>
    <h1>Find Your Perfect Tutor</h1>
    <p>Browse verified, qualified tutors by subject, location, or rating — and book your first session today.</p>
  </div>
</section>

<div class="container">

  <!-- ══════════════════ SEARCH CARD ══════════════════ -->
  <div class="ft-search-wrap">
    <form method="get" action="/brilliance/view-tutors.php" class="ft-search-card">
      <div class="ft-field">
        <i class="fa-solid fa-book"></i>
        <input type="text" name="subject" placeholder="Subject (e.g. Mathematics)" value="<?php echo htmlspecialchars($subject); ?>">
      </div>
      <div class="ft-field">
        <i class="fa-solid fa-location-dot"></i>
        <input type="text" name="location" placeholder="Location (e.g. Lagos)" value="<?php echo htmlspecialchars($location); ?>">
      </div>
      <div class="ft-field">
        <i class="fa-solid fa-school"></i>
        <input type="text" name="level" placeholder="Class Level (optional)" value="<?php echo htmlspecialchars($level); ?>">
      </div>
      <button type="submit" class="ft-search-btn"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </form>
  </div>

  <!-- ══════════════════ QUICK SUBJECT CHIPS ══════════════════ -->
  <?php if (!empty($allSubjects)): ?>
  <div class="ft-chips">
    <a href="/brilliance/view-tutors.php" class="ft-chip <?php echo $subject === '' ? 'active' : ''; ?>">All Subjects</a>
    <?php foreach (array_slice($allSubjects, 0, 8) as $sub): ?>
      <a href="/brilliance/view-tutors.php?subject=<?php echo urlencode($sub); ?>" class="ft-chip <?php echo strcasecmp($subject, $sub) === 0 ? 'active' : ''; ?>"><?php echo htmlspecialchars($sub); ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- ══════════════════ RESULTS BAR ══════════════════ -->
  <div class="ft-results-bar">
    <div class="ft-count"><strong><?php echo count($tutors); ?></strong> tutor<?php echo count($tutors) === 1 ? '' : 's'; ?> found<?php if ($subject !== '' || $location !== ''): ?> for your search<?php endif; ?></div>
    <form method="get" class="ft-sort" id="sortForm">
      <input type="hidden" name="subject" value="<?php echo htmlspecialchars($subject); ?>">
      <input type="hidden" name="location" value="<?php echo htmlspecialchars($location); ?>">
      <input type="hidden" name="level" value="<?php echo htmlspecialchars($level); ?>">
      <label for="sortSelect">Sort by</label>
      <select name="sort" id="sortSelect" onchange="document.getElementById('sortForm').submit()">
        <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
        <option value="reviews" <?php echo $sort === 'reviews' ? 'selected' : ''; ?>>Most Reviewed</option>
        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
        <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name (A–Z)</option>
      </select>
    </form>
  </div>

  <!-- ══════════════════ TUTOR GRID ══════════════════ -->
  <div class="ft-grid">
    <?php if (empty($tutors)): ?>
      <div class="ft-empty">
        <div class="icon">🔍</div>
        <h3>No tutors found</h3>
        <p>Try a different subject or location, or <a href="/brilliance/view-tutors.php">clear your search</a>.</p>
      </div>
    <?php endif; ?>

    <?php foreach ($tutors as $t): ?>
      <?php
        $rating  = number_format((float)($t['rating_avg'] ?? 0), 1);
        $stars   = str_repeat('★', min(5, (int)round($t['rating_avg'] ?? 0))) . str_repeat('☆', 5 - min(5, (int)round($t['rating_avg'] ?? 0)));
        $bio     = !empty($t['bio']) ? htmlspecialchars(mb_substr($t['bio'], 0, 90)) . (mb_strlen($t['bio']) > 90 ? '…' : '') : 'Experienced tutor ready to help your child succeed.';
        $tsubjects = $subjectsByTutor[$t['id']] ?? [];
        $img     = !empty($t['profile_pic']) ? '/brilliance/uploads/' . htmlspecialchars($t['profile_pic']) : '';
      ?>
      <div class="ft-card">
        <div class="ft-banner">
          <?php if (!empty($t['is_verified'])): ?>
            <div class="ft-verified-badge"><i class="fa-solid fa-circle-check"></i> Verified</div>
          <?php endif; ?>
          <div class="ft-avatar-wrap">
            <?php if ($img): ?>
              <img src="<?php echo $img; ?>" class="ft-avatar" alt="<?php echo htmlspecialchars($t['fullname']); ?>" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'ft-avatar-ph',textContent:'<?php echo tutorInitials($t['fullname']); ?>'}))">
            <?php else: ?>
              <div class="ft-avatar-ph"><?php echo htmlspecialchars(tutorInitials($t['fullname'])); ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="ft-body">
          <div class="ft-name"><?php echo htmlspecialchars($t['fullname'] ?? 'Tutor'); ?></div>
          <div class="ft-loc"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($t['location'] ?? 'Nigeria'); ?></div>
          <div class="ft-rating">
            <span class="ft-stars"><?php echo $stars; ?></span>
            <span class="ft-score"><?php echo $rating; ?></span>
            <span class="ft-reviews">(<?php echo (int)($t['total_reviews'] ?? 0); ?> reviews)</span>
          </div>
          <div class="ft-subjects">
            <?php foreach (array_slice($tsubjects, 0, 3) as $sub): ?>
              <a class="ft-subject-tag" href="/brilliance/view-tutors.php?subject=<?php echo urlencode($sub); ?>"><?php echo htmlspecialchars($sub); ?></a>
            <?php endforeach; ?>
          </div>
          <div class="ft-bio"><?php echo $bio; ?></div>
          <div class="ft-card-footer">
            <div class="ft-rate">
              <?php if (!empty($t['hourly_rate'])): ?>
                ₦<?php echo number_format((float)$t['hourly_rate']); ?> <span>/ hour</span>
              <?php else: ?>
                <span>Rate not set</span>
              <?php endif; ?>
            </div>
            <a class="ft-view-btn" href="/brilliance/tutor/view-tutor.php?id=<?php echo (int)$t['id']; ?>">View Profile</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
