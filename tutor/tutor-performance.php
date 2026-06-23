<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'tutor') {
    header('Location: ../auth/login.php'); exit();
}

require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();
$tutor_id = $_SESSION['user_id'];

// ── Bookings ────────────────────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status='completed'");
$stmt->execute([$tutor_id]); $total_completed = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=?");
$stmt->execute([$tutor_id]); $total_requests = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status='accepted'");
$stmt->execute([$tutor_id]); $accepted = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status='declined'");
$stmt->execute([$tutor_id]); $declined = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id=? AND status='pending'");
$stmt->execute([$tutor_id]); $pending_bookings = (int)$stmt->fetchColumn();

$acceptance_rate = $total_requests > 0 ? round(($accepted / $total_requests) * 100, 1) : 0;
$completion_rate = $total_requests > 0 ? round(($total_completed / $total_requests) * 100, 1) : 0;

// ── Rating ──────────────────────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT rating_avg, total_reviews FROM tutor_profile WHERE user_id=? LIMIT 1");
$stmt->execute([$tutor_id]);
$prof = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating    = $prof && $prof['rating_avg'] !== null ? number_format((float)$prof['rating_avg'], 2) : '0.00';
$total_reviews = $prof ? (int)$prof['total_reviews'] : 0;

// Rating breakdown (1–5 stars)
$stmt = $conn->prepare("SELECT rating, COUNT(*) as cnt FROM reviews WHERE reviewee_id=? AND visibility='visible' GROUP BY rating ORDER BY rating DESC");
$stmt->execute([$tutor_id]);
$ratingBreakdown = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// ── Attendance ───────────────────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT attendance, COUNT(*) as cnt FROM session_reports WHERE tutor_id=? GROUP BY attendance");
$stmt->execute([$tutor_id]);
$attRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$present = (int)($attRows['present'] ?? 0);
$late    = (int)($attRows['late']    ?? 0);
$absent  = (int)($attRows['absent']  ?? 0);
$total_sessions = $present + $late + $absent;
$attendance_rate = $total_sessions > 0 ? round(($present / $total_sessions) * 100, 1) : 0;

// ── Message response rate — FIXED to use conversations table ────────────────
$msgs_received = 0;
$msgs_sent     = 0;
$response_rate = 0;
try {
    // Count unique parents who sent the tutor a message
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT m.sender_id)
        FROM messages m
        JOIN conversations c ON m.conversation_id = c.id
        JOIN users u ON m.sender_id = u.id
        WHERE (c.participant_1_id = ? OR c.participant_2_id = ?)
          AND m.sender_id != ?
          AND u.role = 'parent'
    ");
    $stmt->execute([$tutor_id, $tutor_id, $tutor_id]);
    $msgs_received = (int)$stmt->fetchColumn();

    // Count unique parents the tutor replied back to
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT u.id)
        FROM messages m
        JOIN conversations c ON m.conversation_id = c.id
        JOIN users u ON (
            CASE WHEN c.participant_1_id = ? THEN u.id = c.participant_2_id
                 ELSE u.id = c.participant_1_id END
        )
        WHERE (c.participant_1_id = ? OR c.participant_2_id = ?)
          AND m.sender_id = ?
          AND u.role = 'parent'
    ");
    $stmt->execute([$tutor_id, $tutor_id, $tutor_id, $tutor_id]);
    $msgs_sent = (int)$stmt->fetchColumn();

    $response_rate = $msgs_received > 0 ? round(($msgs_sent / $msgs_received) * 100, 1) : 0;
} catch (Exception $e) {
    // conversations table may be empty — zero is fine
}

// ── Recent session reports ───────────────────────────────────────────────────
$stmt = $conn->prepare("
    SELECT sr.*, u.fullname AS parent_name, s.name AS subject_name
    FROM session_reports sr
    JOIN users u ON sr.parent_id = u.id
    LEFT JOIN bookings b ON sr.booking_id = b.id
    LEFT JOIN subjects s ON b.subject_id = s.id
    WHERE sr.tutor_id = ?
    ORDER BY sr.created_at DESC LIMIT 10
");
$stmt->execute([$tutor_id]);
$recent_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Rating trend over last 10 reviews ───────────────────────────────────────
$stmt = $conn->prepare("
    SELECT rating, created_at FROM reviews
    WHERE reviewee_id=? AND visibility='visible' AND rating IS NOT NULL
    ORDER BY created_at ASC LIMIT 10
");
$stmt->execute([$tutor_id]);
$reviewTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Bookings trend — last 6 months ──────────────────────────────────────────
$stmt = $conn->prepare("
    SELECT DATE_FORMAT(created_at,'%b %Y') as month, COUNT(*) as cnt
    FROM bookings WHERE tutor_id=?
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY MIN(created_at) ASC
");
$stmt->execute([$tutor_id]);
$bookingTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Subject breakdown ────────────────────────────────────────────────────────
$stmt = $conn->prepare("
    SELECT s.name, COUNT(*) as cnt
    FROM bookings b
    JOIN subjects s ON b.subject_id = s.id
    WHERE b.tutor_id=? AND b.status='completed'
    GROUP BY s.id, s.name ORDER BY cnt DESC LIMIT 6
");
$stmt->execute([$tutor_id]);
$subjectBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Understanding level & weakness stats ───────────────────────────────────
$stmt = $conn->prepare("
    SELECT ROUND(AVG(understanding_level),1) as avg_understanding,
           COUNT(CASE WHEN understanding_level IS NOT NULL THEN 1 END) as rated_sessions
    FROM session_reports
    WHERE tutor_id = ?
");
$stmt->execute([$tutor_id]);
$understandingStats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("SELECT COUNT(*) FROM weaknesses WHERE tutor_id=? AND status='active'");
$stmt->execute([$tutor_id]);
$activeWeaknessCount = (int)$stmt->fetchColumn();

// Encode data for JS
$jsAttendance   = json_encode([$present, $late, $absent]);
$jsRatingLabels = json_encode(array_map(fn($r) => date('M j', strtotime($r['created_at'])), $reviewTrend));
$jsRatingVals   = json_encode(array_map(fn($r) => (float)$r['rating'], $reviewTrend));
$jsBkLabels     = json_encode(array_column($bookingTrend, 'month'));
$jsBkVals       = json_encode(array_column($bookingTrend, 'cnt'));
$jsSubLabels    = json_encode(array_column($subjectBreakdown, 'name'));
$jsSubVals      = json_encode(array_column($subjectBreakdown, 'cnt'));
$jsRatingBars   = json_encode([
    (int)($ratingBreakdown[5] ?? 0),
    (int)($ratingBreakdown[4] ?? 0),
    (int)($ratingBreakdown[3] ?? 0),
    (int)($ratingBreakdown[2] ?? 0),
    (int)($ratingBreakdown[1] ?? 0),
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Performance Dashboard | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
.perf-wrap{max-width:1100px;margin:0 auto;padding:140px 20px 40px}
.page-title{font-size:24px;font-weight:700;color:#0f172a;margin-bottom:6px}
.page-sub{font-size:14px;color:#64748b;margin-bottom:28px}

/* Stat cards row */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:26px}
.stat-card{background:#fff;border-radius:14px;padding:20px 22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;position:relative;overflow:hidden}
.stat-card::before{content:'';position:absolute;top:0;left:0;width:4px;height:100%}
.stat-card.blue::before{background:#2563eb}
.stat-card.green::before{background:#10b981}
.stat-card.amber::before{background:#f59e0b}
.stat-card.purple::before{background:#8b5cf6}
.stat-card.teal::before{background:#06b6d4}
.stat-card.red::before{background:#ef4444}
.stat-num{font-size:34px;font-weight:700;color:#0f172a;line-height:1}
.stat-label{font-size:13px;color:#64748b;margin-top:5px;font-weight:500}
.stat-sub{font-size:11px;color:#94a3b8;margin-top:2px}
.stat-icon{position:absolute;top:18px;right:16px;font-size:26px;opacity:.1}

/* Charts grid */
.charts-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:26px}
.chart-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.chart-card h3{font-size:15px;font-weight:700;color:#0f172a;margin-bottom:16px}
.chart-card.full{grid-column:1/-1}

/* Response rate visual */
.rate-circle-wrap{display:flex;align-items:center;justify-content:center;gap:30px;padding:10px 0}
.rate-circle{width:120px;height:120px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;font-weight:700}
.rate-num{font-size:30px;color:#0f172a}
.rate-lbl{font-size:11px;color:#64748b}
.rate-details{font-size:13px;color:#475569;display:flex;flex-direction:column;gap:8px}
.rate-row{display:flex;align-items:center;gap:10px}
.rate-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0}

/* Progress bars for rating breakdown */
.rating-bars{display:flex;flex-direction:column;gap:8px}
.rating-row{display:flex;align-items:center;gap:10px;font-size:13px}
.rating-row .star-lbl{min-width:32px;color:#64748b;font-weight:600}
.rating-bar-bg{flex:1;background:#f1f5f9;border-radius:4px;height:8px;overflow:hidden}
.rating-bar-fill{height:100%;border-radius:4px;background:#f59e0b;transition:width .4s ease}
.rating-count{min-width:24px;text-align:right;color:#94a3b8;font-size:12px}

/* Session reports table */
.reports-table{width:100%;border-collapse:collapse;font-size:13px}
.reports-table th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
.reports-table td{padding:11px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
.reports-table tr:hover td{background:#fafbff}
.att-pill{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700}
.att-pill.present{background:#d1fae5;color:#065f46}
.att-pill.late{background:#fef3c7;color:#92400e}
.att-pill.absent{background:#fee2e2;color:#991b1b}

/* Verified badge */
.verified-pill{display:inline-block;background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;margin-left:12px;vertical-align:middle}
.unverified-pill{display:inline-block;background:#fef3c7;color:#92400e;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700;margin-left:12px;vertical-align:middle}

@media(max-width:800px){
    .stats-row{grid-template-columns:repeat(2,1fr)}
    .charts-grid{grid-template-columns:1fr}
    .chart-card.full{grid-column:auto}
}
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/tutor-navbar.php'; ?>

<div class="perf-wrap">

  <div class="page-title">
    📊 Performance Dashboard
    <?php if (isset($prof['is_verified']) && $prof['is_verified'] == 1): ?>
      <span class="verified-pill">✓ Verified Tutor</span>
    <?php else: ?>
      <span class="unverified-pill">⏳ Pending Verification</span>
    <?php endif; ?>
  </div>
  <p class="page-sub">Your complete accountability and performance overview</p>

  <!-- ── TOP STATS ── -->
  <div class="stats-row">
    <div class="stat-card green">
      <div class="stat-num"><?php echo $total_completed; ?></div>
      <div class="stat-label">Lessons Completed</div>
      <div class="stat-sub"><?php echo $completion_rate; ?>% completion rate</div>
      <div class="stat-icon">✅</div>
    </div>
    <div class="stat-card blue">
      <div class="stat-num"><?php echo $avg_rating; ?></div>
      <div class="stat-label">Average Rating</div>
      <div class="stat-sub"><?php echo $total_reviews; ?> review<?php echo $total_reviews!=1?'s':''; ?></div>
      <div class="stat-icon">⭐</div>
    </div>
    <div class="stat-card amber">
      <div class="stat-num"><?php echo $acceptance_rate; ?>%</div>
      <div class="stat-label">Acceptance Rate</div>
      <div class="stat-sub"><?php echo $accepted; ?> of <?php echo $total_requests; ?> requests</div>
      <div class="stat-icon">📋</div>
    </div>
    <div class="stat-card purple">
      <div class="stat-num"><?php echo $attendance_rate; ?>%</div>
      <div class="stat-label">Attendance Rate</div>
      <div class="stat-sub"><?php echo $present; ?> present · <?php echo $late; ?> late · <?php echo $absent; ?> absent</div>
      <div class="stat-icon">🗓️</div>
    </div>
  </div>

  <!-- SECOND STATS ROW -->
  <div class="stats-row">
    <div class="stat-card teal">
      <div class="stat-num"><?php echo $response_rate; ?>%</div>
      <div class="stat-label">Message Response Rate</div>
      <div class="stat-sub">Replied to <?php echo $msgs_sent; ?> of <?php echo $msgs_received; ?> parents</div>
      <div class="stat-icon">💬</div>
    </div>
    <div class="stat-card blue">
      <div class="stat-num"><?php echo $understandingStats['avg_understanding'] ?? '—'; ?><?php echo $understandingStats['avg_understanding'] ? '/5' : ''; ?></div>
      <div class="stat-label">Avg Understanding Level</div>
      <div class="stat-sub"><?php echo (int)($understandingStats['rated_sessions'] ?? 0); ?> sessions rated · <?php echo $activeWeaknessCount; ?> active weaknesses</div>
      <div class="stat-icon">🧠</div>
    </div>
    <div class="stat-card red">
      <div class="stat-num"><?php echo $declined; ?></div>
      <div class="stat-label">Declined Bookings</div>
      <div class="stat-sub"><?php echo $pending_bookings; ?> still pending</div>
      <div class="stat-icon">❌</div>
    </div>
    <div class="stat-card green">
      <div class="stat-num"><?php echo $total_reviews; ?></div>
      <div class="stat-label">Total Reviews</div>
      <div class="stat-sub">Avg <?php echo $avg_rating; ?> / 5.00</div>
      <div class="stat-icon">🌟</div>
    </div>
  </div>

  <!-- ── CHARTS ROW 1 ── -->
  <div class="charts-grid">

    <!-- Attendance doughnut -->
    <div class="chart-card">
      <h3>🗓️ Attendance Breakdown</h3>
      <?php if ($total_sessions === 0): ?>
        <p style="color:#94a3b8;text-align:center;padding:30px 0">No session reports yet.</p>
      <?php else: ?>
        <canvas id="attendanceChart" height="200"></canvas>
        <div style="display:flex;justify-content:center;gap:20px;margin-top:14px;font-size:12px;color:#64748b">
          <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#10b981;margin-right:4px"></span>Present (<?php echo $present; ?>)</span>
          <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#f59e0b;margin-right:4px"></span>Late (<?php echo $late; ?>)</span>
          <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#ef4444;margin-right:4px"></span>Absent (<?php echo $absent; ?>)</span>
        </div>
      <?php endif; ?>
    </div>

    <!-- Rating breakdown bars -->
    <div class="chart-card">
      <h3>⭐ Rating Breakdown</h3>
      <?php if ($total_reviews === 0): ?>
        <p style="color:#94a3b8;text-align:center;padding:30px 0">No reviews yet.</p>
      <?php else: ?>
        <div class="rating-bars" style="margin-bottom:20px">
          <?php foreach([5,4,3,2,1] as $star):
            $cnt = (int)($ratingBreakdown[$star] ?? 0);
            $pct = $total_reviews > 0 ? round(($cnt/$total_reviews)*100) : 0;
          ?>
          <div class="rating-row">
            <span class="star-lbl"><?php echo $star; ?> ★</span>
            <div class="rating-bar-bg">
              <div class="rating-bar-fill" style="width:<?php echo $pct; ?>%"></div>
            </div>
            <span class="rating-count"><?php echo $cnt; ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="display:flex;align-items:center;gap:8px;padding:14px;background:#fef3c7;border-radius:10px">
          <span style="font-size:28px;font-weight:700;color:#92400e"><?php echo $avg_rating; ?></span>
          <div>
            <div style="font-size:13px;font-weight:600;color:#92400e">Average Rating</div>
            <div style="font-size:12px;color:#b45309">Based on <?php echo $total_reviews; ?> review<?php echo $total_reviews!=1?'s':''; ?></div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Message response rate -->
    <div class="chart-card">
      <h3>💬 Message Response Rate</h3>
      <div class="rate-circle-wrap">
        <div>
          <?php
            $rate_color = $response_rate >= 80 ? '#10b981' : ($response_rate >= 50 ? '#f59e0b' : '#ef4444');
            $rate_bg = $response_rate >= 80 ? '#d1fae5' : ($response_rate >= 50 ? '#fef3c7' : '#fee2e2');
          ?>
          <div class="rate-circle" style="background:<?php echo $rate_bg; ?>;border:4px solid <?php echo $rate_color; ?>">
            <div class="rate-num" style="color:<?php echo $rate_color; ?>"><?php echo $response_rate; ?>%</div>
            <div class="rate-lbl">response</div>
          </div>
        </div>
        <div class="rate-details">
          <div class="rate-row">
            <div class="rate-dot" style="background:#2563eb"></div>
            <span><?php echo $msgs_received; ?> parent<?php echo $msgs_received!=1?'s':''; ?> messaged you</span>
          </div>
          <div class="rate-row">
            <div class="rate-dot" style="background:#10b981"></div>
            <span><?php echo $msgs_sent; ?> you replied to</span>
          </div>
          <div class="rate-row">
            <div class="rate-dot" style="background:<?php echo $rate_color; ?>"></div>
            <span style="font-weight:600"><?php echo $response_rate >= 80 ? '🟢 Excellent' : ($response_rate >= 50 ? '🟡 Good' : '🔴 Needs improvement'); ?></span>
          </div>
          <?php if ($msgs_received === 0): ?>
          <p style="font-size:12px;color:#94a3b8;margin-top:6px">No messages received yet. Response rate will appear once parents contact you.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Booking status pie -->
    <div class="chart-card">
      <h3>📅 Booking Breakdown</h3>
      <?php if ($total_requests === 0): ?>
        <p style="color:#94a3b8;text-align:center;padding:30px 0">No bookings yet.</p>
      <?php else: ?>
        <canvas id="bookingChart" height="200"></canvas>
      <?php endif; ?>
    </div>

  </div>

  <!-- ── CHARTS ROW 2 ── -->
  <div class="charts-grid">

    <!-- Rating trend line -->
    <div class="chart-card">
      <h3>📈 Rating Trend</h3>
      <?php if (empty($reviewTrend)): ?>
        <p style="color:#94a3b8;text-align:center;padding:30px 0">No reviews yet to show a trend.</p>
      <?php else: ?>
        <canvas id="ratingTrendChart" height="200"></canvas>
      <?php endif; ?>
    </div>

    <!-- Bookings per month bar -->
    <div class="chart-card">
      <h3>📊 Bookings — Last 6 Months</h3>
      <?php if (empty($bookingTrend)): ?>
        <p style="color:#94a3b8;text-align:center;padding:30px 0">No booking data yet.</p>
      <?php else: ?>
        <canvas id="bookingTrendChart" height="200"></canvas>
      <?php endif; ?>
    </div>

    <!-- Subject breakdown -->
    <?php if (!empty($subjectBreakdown)): ?>
    <div class="chart-card">
      <h3>📚 Completed Sessions by Subject</h3>
      <canvas id="subjectChart" height="200"></canvas>
    </div>
    <?php endif; ?>

  </div>

  <!-- ── RECENT SESSION REPORTS ── -->
  <div class="chart-card" style="background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0">
    <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin-bottom:16px">📋 Recent Session Reports</h3>
    <?php if (empty($recent_reports)): ?>
      <p style="color:#94a3b8">No session reports submitted yet. <a href="/brilliance/tutor/tutor-session-report.php" style="color:#2563eb">Submit one →</a></p>
    <?php else: ?>
    <table class="reports-table">
      <thead>
        <tr>
          <th>Parent</th>
          <th>Subject</th>
          <th>Topics</th>
          <th>Duration</th>
          <th>Attendance</th>
          <th>Rating</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($recent_reports as $r): ?>
        <tr>
          <td><strong><?php echo htmlspecialchars($r['parent_name']); ?></strong></td>
          <td><?php echo htmlspecialchars($r['subject_name'] ?? '—'); ?></td>
          <td style="max-width:180px;color:#64748b"><?php echo htmlspecialchars(substr($r['topics'] ?? '—', 0, 60)).(strlen($r['topics'] ?? '')>60?'…':''); ?></td>
          <td><?php echo (int)$r['duration_minutes']; ?> min</td>
          <td><span class="att-pill <?php echo $r['attendance']; ?>"><?php echo ucfirst($r['attendance']); ?></span></td>
          <td>
            <?php if ($r['rating']): ?>
              <span style="color:#f59e0b"><?php echo str_repeat('★',(int)$r['rating']); ?></span><span style="color:#e2e8f0"><?php echo str_repeat('★',5-(int)$r['rating']); ?></span>
            <?php else: echo '<span style="color:#94a3b8">—</span>'; endif; ?>
          </td>
          <td style="font-size:12px;color:#94a3b8;white-space:nowrap"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="margin-top:14px">
      <a href="/brilliance/tutor/tutor-session-report.php" class="btn-primary" style="font-size:13px;padding:9px 18px;border:none">+ Submit New Report</a>
    </div>
    <?php endif; ?>
  </div>

</div>

<script>
// ── Chart defaults ──────────────────────────────────────────────────────────
Chart.defaults.font.family = "'Poppins', sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#94a3b8';

// Attendance doughnut
<?php if ($total_sessions > 0): ?>
new Chart(document.getElementById('attendanceChart'), {
  type: 'doughnut',
  data: {
    labels: ['Present','Late','Absent'],
    datasets: [{ data: <?php echo $jsAttendance; ?>, backgroundColor: ['#10b981','#f59e0b','#ef4444'], borderWidth: 2, borderColor: '#fff' }]
  },
  options: { responsive: true, plugins: { legend: { display: false } }, cutout: '65%' }
});
<?php endif; ?>

// Booking status pie
<?php if ($total_requests > 0): ?>
new Chart(document.getElementById('bookingChart'), {
  type: 'doughnut',
  data: {
    labels: ['Completed','Accepted','Pending','Declined','Cancelled'],
    datasets: [{ data: [<?php echo $total_completed; ?>,<?php echo $accepted; ?>,<?php echo $pending_bookings; ?>,<?php echo $declined; ?>,<?php echo $total_requests - $total_completed - $accepted - $pending_bookings - $declined; ?>], backgroundColor: ['#10b981','#2563eb','#f59e0b','#ef4444','#94a3b8'], borderWidth: 2, borderColor: '#fff' }]
  },
  options: { responsive: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 }, boxWidth: 12 } } }, cutout: '55%' }
});
<?php endif; ?>

// Rating trend line
<?php if (!empty($reviewTrend)): ?>
new Chart(document.getElementById('ratingTrendChart'), {
  type: 'line',
  data: {
    labels: <?php echo $jsRatingLabels; ?>,
    datasets: [{
      label: 'Rating',
      data: <?php echo $jsRatingVals; ?>,
      borderColor: '#f59e0b',
      backgroundColor: 'rgba(245,158,11,0.08)',
      borderWidth: 2.5,
      pointBackgroundColor: '#f59e0b',
      pointRadius: 5,
      tension: 0.35,
      fill: true
    }]
  },
  options: {
    responsive: true,
    scales: {
      y: { min: 0, max: 5, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } },
      x: { grid: { display: false } }
    },
    plugins: { legend: { display: false } }
  }
});
<?php endif; ?>

// Booking trend bar
<?php if (!empty($bookingTrend)): ?>
new Chart(document.getElementById('bookingTrendChart'), {
  type: 'bar',
  data: {
    labels: <?php echo $jsBkLabels; ?>,
    datasets: [{
      label: 'Bookings',
      data: <?php echo $jsBkVals; ?>,
      backgroundColor: '#2563eb',
      borderRadius: 6,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true,
    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } },
    plugins: { legend: { display: false } }
  }
});
<?php endif; ?>

// Subject breakdown bar
<?php if (!empty($subjectBreakdown)): ?>
new Chart(document.getElementById('subjectChart'), {
  type: 'bar',
  data: {
    labels: <?php echo $jsSubLabels; ?>,
    datasets: [{
      label: 'Completed sessions',
      data: <?php echo $jsSubVals; ?>,
      backgroundColor: ['#2563eb','#10b981','#f59e0b','#8b5cf6','#06b6d4','#ef4444'],
      borderRadius: 6,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true,
    indexAxis: 'y',
    scales: { x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } }, y: { grid: { display: false } } },
    plugins: { legend: { display: false } }
  }
});
<?php endif; ?>
</script>
</body>
</html>
