<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Brilliance | Connecting Parents With Trusted Tutors</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>

/* ── HERO ── */
.hero {
  position: relative;
  min-height: 92vh;
  margin-top: -140px;
  padding-top: 140px;
  display: flex;
  align-items: center;
  background: linear-gradient(135deg, #0a0f1e 0%, #0f172a 50%, #1a1f3a 100%);
  overflow: hidden;
}
.hero::before {
  content: '';
  position: absolute; inset: 0;
  background:
    radial-gradient(ellipse at 20% 50%, rgba(37,99,235,.25) 0%, transparent 60%),
    radial-gradient(ellipse at 80% 20%, rgba(245,158,11,.15) 0%, transparent 50%);
}
.hero-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 60px;
  align-items: center;
  position: relative; z-index: 2;
  padding: 60px 0;
}
.hero-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(37,99,235,.15);
  border: 1px solid rgba(37,99,235,.3);
  color: #93c5fd;
  padding: 7px 16px;
  border-radius: 30px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 22px;
}
.hero h1 {
  font-size: clamp(32px, 4vw, 52px);
  font-weight: 800;
  color: #fff;
  line-height: 1.15;
  margin-bottom: 20px;
}
.hero h1 span {
  background: linear-gradient(90deg, #f59e0b, #fbbf24);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.hero-desc {
  font-size: 16px;
  color: rgba(255,255,255,.65);
  line-height: 1.8;
  margin-bottom: 32px;
  max-width: 480px;
}
.hero-cta {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 44px;
}
.btn-hero-primary {
  display: inline-flex; align-items: center; gap: 8px;
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #fff; font-weight: 700; font-size: 15px;
  padding: 14px 28px; border-radius: 12px; text-decoration: none;
  box-shadow: 0 8px 30px rgba(37,99,235,.4); transition: .2s;
}
.btn-hero-primary:hover { transform: translateY(-2px); box-shadow: 0 12px 40px rgba(37,99,235,.5); }
.btn-hero-outline {
  display: inline-flex; align-items: center; gap: 8px;
  background: rgba(255,255,255,.07);
  border: 1.5px solid rgba(255,255,255,.2);
  color: #fff; font-weight: 600; font-size: 15px;
  padding: 14px 28px; border-radius: 12px; text-decoration: none;
  transition: .2s; backdrop-filter: blur(4px);
}
.btn-hero-outline:hover { background: rgba(255,255,255,.12); border-color: rgba(255,255,255,.4); }
.hero-stats {
  display: flex;
  gap: 32px;
  flex-wrap: wrap;
}
.hero-stat .num {
  font-size: 26px; font-weight: 800; color: #fff; line-height: 1;
}
.hero-stat .lbl { font-size: 12px; color: rgba(255,255,255,.5); margin-top: 3px; }

/* Hero visual (right side) */
.hero-visual {
  display: flex; flex-direction: column; gap: 14px;
}
.hv-card {
  background: rgba(255,255,255,.07);
  border: 1px solid rgba(255,255,255,.12);
  border-radius: 16px; padding: 18px 20px;
  backdrop-filter: blur(10px);
  color: #fff; transition: .2s;
}
.hv-card:hover { background: rgba(255,255,255,.1); transform: translateX(4px); }
.hv-card-top { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
.hv-icon {
  width: 40px; height: 40px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; flex-shrink: 0;
}
.hv-title { font-size: 14px; font-weight: 700; }
.hv-sub   { font-size: 12px; color: rgba(255,255,255,.55); }
.hv-bar-bg { height: 5px; background: rgba(255,255,255,.1); border-radius: 3px; margin-top: 8px; overflow: hidden; }
.hv-bar-fill { height: 100%; border-radius: 3px; }

/* ── SEARCH ── */
.search-section {
  padding: 70px 0;
  background: #f8fafc;
}
.search-section .section-title h2 { font-size: 32px; font-weight: 800; color: #0f172a; }
.search-section .section-title p  { color: #64748b; font-size: 15px; margin-top: 6px; }
.search-card-new {
  background: #fff;
  border-radius: 20px;
  padding: 10px;
  box-shadow: 0 8px 40px rgba(0,0,0,.08);
  border: 1px solid #e2e8f0;
  display: flex; gap: 8px; flex-wrap: wrap;
  margin-top: 28px;
}
.sf-new {
  flex: 1; min-width: 180px;
  display: flex; align-items: center; gap: 10px;
  padding: 12px 16px;
  border-radius: 12px; border: 1.5px solid transparent;
  background: #f8fafc; transition: .15s;
}
.sf-new:focus-within { border-color: #2563eb; background: #fff; box-shadow: 0 0 0 3px rgba(37,99,235,.08); }
.sf-new i { color: #94a3b8; font-size: 15px; flex-shrink: 0; }
.sf-new input {
  border: none; background: transparent;
  font-family: 'Poppins', sans-serif;
  font-size: 14px; color: #0f172a; outline: none; width: 100%;
}
.sf-new input::placeholder { color: #94a3b8; }
.search-go-btn {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #fff; border: none;
  padding: 14px 26px; border-radius: 12px;
  font-family: 'Poppins', sans-serif;
  font-size: 14px; font-weight: 700; cursor: pointer;
  display: flex; align-items: center; gap: 8px; transition: .2s;
  flex-shrink: 0;
}
.search-go-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(37,99,235,.3); }

/* ── TOP TUTORS ── */
.top-tutors-section { padding: 70px 0; background: #fff; }
.tutors-grid-new {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
  margin-top: 32px;
}
.tc-new {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 4px 16px rgba(0,0,0,.06);
  transition: .2s;
}
.tc-new:hover { transform: translateY(-5px); box-shadow: 0 12px 40px rgba(0,0,0,.1); }
.tc-banner {
  height: 90px;
  background: linear-gradient(135deg, #0f172a, #1e3a8a);
  position: relative;
}
.tc-avatar-wrap { position: absolute; bottom: -36px; left: 20px; }
.tc-avatar {
  width: 72px; height: 72px; border-radius: 50%;
  object-fit: cover; border: 3px solid #fff;
  box-shadow: 0 4px 16px rgba(0,0,0,.15);
}
.tc-avatar-ph {
  width: 72px; height: 72px; border-radius: 50%;
  background: #e2e8f0; border: 3px solid #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 28px; box-shadow: 0 4px 16px rgba(0,0,0,.1);
}
.tc-body { padding: 46px 20px 20px; }
.tc-name  { font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 3px; }
.tc-loc   { font-size: 12px; color: #94a3b8; margin-bottom: 10px; }
.tc-rating { display: flex; align-items: center; gap: 6px; margin-bottom: 10px; }
.tc-stars  { color: #f59e0b; font-size: 13px; }
.tc-score  { font-size: 14px; font-weight: 700; color: #0f172a; }
.tc-reviews{ font-size: 12px; color: #94a3b8; }
.tc-bio   { font-size: 13px; color: #475569; line-height: 1.6; margin-bottom: 16px; min-height: 40px; }
.tc-btn {
  display: block; text-align: center;
  background: #eff6ff; color: #2563eb;
  border: 1.5px solid #bfdbfe; border-radius: 10px;
  padding: 10px; font-size: 13px; font-weight: 700;
  text-decoration: none; transition: .15s;
}
.tc-btn:hover { background: #2563eb; color: #fff; border-color: #2563eb; }

/* ── HOW IT WORKS ── */
.how-section { padding: 70px 0; background: #f8fafc; }
.how-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 22px; margin-top: 32px;
}
.how-step {
  text-align: center;
  background: #fff; border-radius: 18px;
  border: 1px solid #e2e8f0;
  padding: 28px 22px;
  box-shadow: 0 2px 10px rgba(0,0,0,.05);
  position: relative;
}
.how-num {
  width: 44px; height: 44px; border-radius: 50%;
  background: #eff6ff; color: #2563eb;
  display: flex; align-items: center; justify-content: center;
  font-size: 18px; font-weight: 800; margin: 0 auto 14px;
  border: 2px solid #bfdbfe;
}
.how-icon  { font-size: 32px; margin-bottom: 10px; }
.how-title { font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
.how-desc  { font-size: 13px; color: #64748b; line-height: 1.6; }

/* ── FEATURES ── */
.features-section { padding: 70px 0; background: #fff; }
.features-grid-new {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px; margin-top: 32px;
}
.feat-card {
  padding: 26px 24px; border-radius: 16px;
  border: 1px solid #e2e8f0; background: #fff;
  box-shadow: 0 2px 10px rgba(0,0,0,.04); transition: .2s;
}
.feat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(0,0,0,.08); border-color: #bfdbfe; }
.feat-icon-wrap {
  width: 50px; height: 50px; border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 22px; margin-bottom: 14px;
}
.feat-card h3 { font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 7px; }
.feat-card p  { font-size: 13px; color: #64748b; line-height: 1.65; }

/* ── CTA ── */
.cta-section-new { padding: 70px 0; }
.cta-box-new {
  background: linear-gradient(135deg, #0f172a, #1e3a8a);
  border-radius: 24px; padding: 56px 48px;
  text-align: center;
  position: relative; overflow: hidden;
}
.cta-box-new::before {
  content: '';
  position: absolute; inset: 0;
  background: radial-gradient(ellipse at 50% 0%, rgba(245,158,11,.2) 0%, transparent 60%);
}
.cta-box-new h2 { font-size: 34px; font-weight: 800; color: #fff; margin-bottom: 14px; position: relative; }
.cta-box-new p  { font-size: 16px; color: rgba(255,255,255,.65); margin-bottom: 32px; position: relative; }
.cta-btns-new   { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; position: relative; }

/* ── SECTION TITLES ── */
.section-title-new { text-align: center; margin-bottom: 10px; }
.section-title-new .eyebrow {
  display: inline-block;
  background: #eff6ff; color: #2563eb;
  border: 1px solid #bfdbfe;
  padding: 5px 14px; border-radius: 20px;
  font-size: 12px; font-weight: 700;
  letter-spacing: .5px; margin-bottom: 12px;
}
.section-title-new h2 { font-size: 32px; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
.section-title-new p  { font-size: 15px; color: #64748b; max-width: 520px; margin: 0 auto; }

/* ── RESPONSIVE ── */
@media (max-width: 900px) {
  .hero-grid { grid-template-columns: 1fr; gap: 30px; }
  .hero-visual { display: none; }
  .tutors-grid-new { grid-template-columns: repeat(2,1fr); }
  .how-grid { grid-template-columns: repeat(2,1fr); }
  .features-grid-new { grid-template-columns: repeat(2,1fr); }
  .cta-box-new { padding: 36px 24px; }
}
@media (max-width: 600px) {
  .tutors-grid-new, .features-grid-new, .how-grid { grid-template-columns: 1fr; }
  .search-card-new { flex-direction: column; }
  .sf-new { min-width: auto; }
}
  </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- ══════════════════════ HERO ══════════════════════ -->
<section class="hero">
  <div class="container">
    <div class="hero-grid">

      <!-- Left: Text -->
      <div>
        <div class="hero-eyebrow">
          <i class="fa-solid fa-graduation-cap"></i>
          Nigeria's Trusted Tutoring Platform
        </div>
        <h1>
          Find the Right Tutor,<br>
          <span>Faster & Smarter</span>
        </h1>
        <p class="hero-desc">
          Brilliance connects parents with verified, qualified tutors. Book sessions, track your child's progress, and see real results — all in one place.
        </p>
        <div class="hero-cta">
          <a href="view-tutors.php" class="btn-hero-primary"><i class="fa-solid fa-magnifying-glass"></i> Browse Tutors</a>
          <a href="auth/register.php" class="btn-hero-outline"><i class="fa-solid fa-user-plus"></i> Become a Tutor</a>
        </div>
        <div class="hero-stats">
          <div class="hero-stat"><div class="num">500+</div><div class="lbl">Verified Tutors</div></div>
          <div class="hero-stat"><div class="num">2,000+</div><div class="lbl">Students</div></div>
          <div class="hero-stat"><div class="num">4.9 ★</div><div class="lbl">Avg Rating</div></div>
        </div>
      </div>

      <!-- Right: Visual cards -->
      <div class="hero-visual">
        <div class="hv-card">
          <div class="hv-card-top">
            <div class="hv-icon" style="background:rgba(37,99,235,.2)">📊</div>
            <div><div class="hv-title">Progress Tracking</div><div class="hv-sub">Real-time understanding scores</div></div>
          </div>
          <div class="hv-bar-bg"><div class="hv-bar-fill" style="width:82%;background:#2563eb"></div></div>
        </div>
        <div class="hv-card">
          <div class="hv-card-top">
            <div class="hv-icon" style="background:rgba(245,158,11,.2)">✅</div>
            <div><div class="hv-title">Verified Profiles</div><div class="hv-sub">Qualification documents checked</div></div>
          </div>
          <div class="hv-bar-bg"><div class="hv-bar-fill" style="width:95%;background:#f59e0b"></div></div>
        </div>
        <div class="hv-card">
          <div class="hv-card-top">
            <div class="hv-icon" style="background:rgba(16,185,129,.2)">🎯</div>
            <div><div class="hv-title">Learning Goals</div><div class="hv-sub">Tutor-set targets per student</div></div>
          </div>
          <div class="hv-bar-bg"><div class="hv-bar-fill" style="width:70%;background:#10b981"></div></div>
        </div>
        <div class="hv-card">
          <div class="hv-card-top">
            <div class="hv-icon" style="background:rgba(139,92,246,.2)">🧩</div>
            <div><div class="hv-title">Weakness Tracker</div><div class="hv-sub">Identify and fix knowledge gaps</div></div>
          </div>
          <div class="hv-bar-bg"><div class="hv-bar-fill" style="width:60%;background:#8b5cf6"></div></div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ══════════════════════ SEARCH ══════════════════════ -->
<section class="search-section">
  <div class="container">
    <div class="section-title-new">
      <div class="eyebrow">FIND A TUTOR</div>
      <h2>Search Our Tutor Directory</h2>
      <p>Filter by subject, location, or class level to find exactly the right match.</p>
    </div>
    <div class="search-card-new">
      <form action="/brilliance/view-tutors.php" method="get" style="display:contents">
        <div class="sf-new">
          <i class="fa-solid fa-book"></i>
          <input type="text" name="subject" placeholder="Subject (e.g. Mathematics)" value="<?php echo htmlspecialchars($_GET['subject'] ?? ''); ?>">
        </div>
        <div class="sf-new">
          <i class="fa-solid fa-location-dot"></i>
          <input type="text" name="location" placeholder="Location (e.g. Lagos)" value="<?php echo htmlspecialchars($_GET['location'] ?? ''); ?>">
        </div>
        <div class="sf-new">
          <i class="fa-solid fa-school"></i>
          <input type="text" name="level" placeholder="Class Level (optional)" value="<?php echo htmlspecialchars($_GET['level'] ?? ''); ?>">
        </div>
        <button type="submit" class="search-go-btn"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
      </form>
    </div>
  </div>
</section>

<!-- ══════════════════════ TOP TUTORS ══════════════════════ -->
<section class="top-tutors-section">
  <div class="container">
    <div class="section-title-new">
      <div class="eyebrow">TOP RATED</div>
      <h2>Meet Our Best Tutors</h2>
      <p>Highest-rated educators trusted by parents across Nigeria.</p>
    </div>
    <div class="tutors-grid-new">
      <?php
      require_once __DIR__ . '/classes/Database.php';
      try {
        $db = new Database(); $conn = $db->connect();
        $stmt = $conn->query("SELECT u.id, u.fullname, t.profile_pic, COALESCE(t.rating_avg,0) AS rating_avg, COALESCE(t.total_reviews,0) AS total_reviews, t.location, t.bio FROM users u LEFT JOIN tutor_profile t ON u.id=t.user_id WHERE u.role='tutor' AND u.is_active=1 ORDER BY t.rating_avg DESC, t.total_reviews DESC LIMIT 3");
        $top = $stmt->fetchAll(PDO::FETCH_ASSOC);
      } catch (Exception $e) { $top = []; }

      if (empty($top)) {
        echo '<p style="color:#94a3b8;grid-column:1/-1;text-align:center">No tutors yet.</p>';
      } else {
        foreach ($top as $t) {
          $img    = !empty($t['profile_pic']) ? '/brilliance/uploads/'.htmlspecialchars($t['profile_pic']) : '';
          $rating = number_format((float)$t['rating_avg'], 1);
          $stars  = str_repeat('★', min(5, (int)round($t['rating_avg'])));
          $bio    = !empty($t['bio']) ? htmlspecialchars(substr($t['bio'], 0, 90)).'…' : 'Experienced tutor ready to help your child succeed.';
          $link   = '/brilliance/tutor/view-tutor.php?id='.(int)$t['id'];
          echo '<div class="tc-new">';
          echo '  <div class="tc-banner"><div class="tc-avatar-wrap">';
          if ($img) echo '<img src="'.$img.'" class="tc-avatar" alt="'.htmlspecialchars($t['fullname']).'">';
          else echo '<div class="tc-avatar-ph">👤</div>';
          echo '  </div></div>';
          echo '  <div class="tc-body">';
          echo '    <div class="tc-name">'.htmlspecialchars($t['fullname']).'</div>';
          echo '    <div class="tc-loc"><i class="fa-solid fa-location-dot" style="font-size:11px;margin-right:4px"></i>'.htmlspecialchars($t['location'] ?? 'Nigeria').'</div>';
          echo '    <div class="tc-rating"><span class="tc-stars">'.$stars.'</span><span class="tc-score">'.$rating.'</span><span class="tc-reviews">('.(int)$t['total_reviews'].' reviews)</span></div>';
          echo '    <div class="tc-bio">'.$bio.'</div>';
          echo '    <a href="'.$link.'" class="tc-btn">View Profile →</a>';
          echo '  </div></div>';
        }
      }
      ?>
    </div>
    <div style="text-align:center;margin-top:28px">
      <a href="view-tutors.php" class="btn-hero-outline" style="display:inline-flex;color:#0f172a;border-color:#e2e8f0;background:#fff">Browse All Tutors <i class="fa-solid fa-arrow-right" style="margin-left:6px"></i></a>
    </div>
  </div>
</section>

<!-- ══════════════════════ HOW IT WORKS ══════════════════════ -->
<section class="how-section">
  <div class="container">
    <div class="section-title-new">
      <div class="eyebrow">HOW IT WORKS</div>
      <h2>Get Started in 4 Simple Steps</h2>
      <p>From registration to your first session in minutes.</p>
    </div>
    <div class="how-grid">
      <div class="how-step">
        <div class="how-num">1</div>
        <div class="how-icon">📝</div>
        <div class="how-title">Create Account</div>
        <div class="how-desc">Sign up as a parent or tutor in under 2 minutes. Free to join.</div>
      </div>
      <div class="how-step">
        <div class="how-num">2</div>
        <div class="how-icon">🔍</div>
        <div class="how-title">Find a Tutor</div>
        <div class="how-desc">Search by subject, location, or rating to find the perfect match.</div>
      </div>
      <div class="how-step">
        <div class="how-num">3</div>
        <div class="how-icon">📅</div>
        <div class="how-title">Book a Session</div>
        <div class="how-desc">Pick your date and time. The tutor accepts and you're confirmed.</div>
      </div>
      <div class="how-step">
        <div class="how-num">4</div>
        <div class="how-icon">📈</div>
        <div class="how-title">Track Progress</div>
        <div class="how-desc">Get session reports, understanding scores, and weekly summaries.</div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════ FEATURES ══════════════════════ -->
<section class="features-section">
  <div class="container">
    <div class="section-title-new">
      <div class="eyebrow">FEATURES</div>
      <h2>Why Parents Choose Brilliance</h2>
      <p>Everything you need to support your child's education in one place.</p>
    </div>
    <div class="features-grid-new">
      <?php
      $features = [
        ['icon'=>'✅','color'=>'#d1fae5','title'=>'Verified Tutors','desc'=>'Every tutor submits qualification documents that are reviewed and approved by our admin team before parents can book.'],
        ['icon'=>'📊','color'=>'#dbeafe','title'=>'Progress Tracking','desc'=>'After every session, tutors submit reports with attendance, understanding levels (1–5), and topics covered.'],
        ['icon'=>'🎯','color'=>'#ede9fe','title'=>'Learning Goals','desc'=>'Tutors set specific, measurable goals for each student and mark them as achieved — keeping everyone accountable.'],
        ['icon'=>'🧩','color'=>'#fef3c7','title'=>'Weakness Tracker','desc'=>'Topics students struggle with are flagged automatically from session reports and tracked until resolved.'],
        ['icon'=>'⭐','color'=>'#fef3c7','title'=>'Reviews & Ratings','desc'=>'Parents leave honest star ratings after every completed session, giving other parents reliable feedback.'],
        ['icon'=>'💬','color'=>'#d1fae5','title'=>'Direct Messaging','desc'=>'Chat with tutors before booking and stay in contact throughout the tutoring relationship.'],
      ];
      foreach ($features as $f):
      ?>
      <div class="feat-card">
        <div class="feat-icon-wrap" style="background:<?php echo $f['color']; ?>"><?php echo $f['icon']; ?></div>
        <h3><?php echo $f['title']; ?></h3>
        <p><?php echo $f['desc']; ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══════════════════════ CTA ══════════════════════ -->
<section class="cta-section-new">
  <div class="container">
    <div class="cta-box-new">
      <h2>Ready to Get Started?</h2>
      <p>Join thousands of parents and tutors already on Brilliance. It's free to sign up.</p>
      <div class="cta-btns-new">
        <a href="auth/register.php" class="btn-hero-primary" style="box-shadow:0 8px 30px rgba(0,0,0,.3)"><i class="fa-solid fa-user-plus"></i> Create Free Account</a>
        <a href="view-tutors.php" class="btn-hero-outline">Browse Tutors →</a>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>

</body>
</html>
