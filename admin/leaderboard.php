<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();

// Base stats per tutor: profile + booking outcomes
$stmt = $conn->query("
    SELECT u.id, u.fullname, u.email, u.is_active,
           tp.is_verified, tp.rating_avg, tp.total_reviews,
           COUNT(DISTINCT CASE WHEN b.status='completed' THEN b.id END) AS completed_sessions,
           COUNT(DISTINCT b.id) AS total_bookings,
           COUNT(DISTINCT CASE WHEN b.status='declined' THEN b.id END) AS declined_bookings,
           COUNT(DISTINCT CASE WHEN b.status='pending' THEN b.id END) AS pending_bookings
    FROM users u
    LEFT JOIN tutor_profile tp ON tp.user_id = u.id
    LEFT JOIN bookings b ON b.tutor_id = u.id
    WHERE u.role = 'tutor'
    GROUP BY u.id, u.fullname, u.email, u.is_active, tp.is_verified, tp.rating_avg, tp.total_reviews
");
$tutors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Response-rate per tutor (parents messaged vs parents replied to) — same logic as tutor-performance.php
function getResponseRate(PDO $conn, int $tutorId): float {
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(DISTINCT m.sender_id)
            FROM messages m
            JOIN conversations c ON m.conversation_id = c.id
            JOIN users u ON m.sender_id = u.id
            WHERE (c.participant_1_id = ? OR c.participant_2_id = ?)
              AND m.sender_id != ? AND u.role = 'parent'
        ");
        $stmt->execute([$tutorId, $tutorId, $tutorId]);
        $received = (int)$stmt->fetchColumn();
        if ($received === 0) return 0.0;

        $stmt = $conn->prepare("
            SELECT COUNT(DISTINCT u.id)
            FROM messages m
            JOIN conversations c ON m.conversation_id = c.id
            JOIN users u ON (CASE WHEN c.participant_1_id = ? THEN u.id = c.participant_2_id ELSE u.id = c.participant_1_id END)
            WHERE (c.participant_1_id = ? OR c.participant_2_id = ?)
              AND m.sender_id = ? AND u.role = 'parent'
        ");
        $stmt->execute([$tutorId, $tutorId, $tutorId, $tutorId]);
        $replied = (int)$stmt->fetchColumn();
        return round(($replied / $received) * 100, 1);
    } catch (Exception $e) {
        return 0.0;
    }
}

// Avg understanding level reported across this tutor's session reports
function getAvgUnderstanding(PDO $conn, int $tutorId) {
    try {
        $stmt = $conn->prepare("SELECT AVG(understanding_level) FROM session_reports WHERE tutor_id = ? AND understanding_level IS NOT NULL");
        $stmt->execute([$tutorId]);
        $val = $stmt->fetchColumn();
        return $val !== null ? round((float)$val, 1) : null;
    } catch (Exception $e) {
        return null;
    }
}

foreach ($tutors as &$t) {
    $t['completion_rate'] = $t['total_bookings'] > 0 ? round(($t['completed_sessions'] / $t['total_bookings']) * 100, 1) : 0.0;
    $t['decline_rate'] = $t['total_bookings'] > 0 ? round(($t['declined_bookings'] / $t['total_bookings']) * 100, 1) : 0.0;
    $t['response_rate'] = getResponseRate($conn, (int)$t['id']);
    $t['avg_understanding'] = getAvgUnderstanding($conn, (int)$t['id']);

    $ratingComponent = $t['rating_avg'] !== null ? ((float)$t['rating_avg'] / 5) * 30 : 0;
    $completionComponent = ($t['completion_rate'] / 100) * 20;
    $responseComponent = ($t['response_rate'] / 100) * 20;
    $understandingComponent = $t['avg_understanding'] !== null ? ($t['avg_understanding'] / 5) * 30 : 0;
    $t['score'] = round($ratingComponent + $completionComponent + $responseComponent + $understandingComponent, 1);
}
unset($t);

usort($tutors, function($a, $b) { return $b['score'] <=> $a['score']; });

$medals = ['🥇', '🥈', '🥉'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tutor Leaderboard | Admin — Brilliance</title>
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
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.legend{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:18px;line-height:1.6}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:12px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
tr:hover td{background:#fafbff}
.badge-v{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700}
.badge-v.yes{background:#d1fae5;color:#065f46}
.badge-v.no{background:#fee2e2;color:#991b1b}
.badge-v.suspended{background:#fef3c7;color:#92400e}
.btn-sm{padding:5px 11px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none;display:inline-block;border:none;cursor:pointer}
.score-bar{width:80px;height:8px;background:#f1f5f9;border-radius:4px;overflow:hidden;display:inline-block;vertical-align:middle;margin-left:8px}
.score-bar-fill{height:100%;background:linear-gradient(90deg,#2563eb,#10b981)}
.rank-cell{font-size:16px;font-weight:700;color:#94a3b8;text-align:center}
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
    <a href="leaderboard.php" class="active">🏆 Leaderboard</a>
    <a href="bookings.php">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
    <a href="run_migrations.php">⚙️ Migrations</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>

<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">🏆 Tutor Leaderboard</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>

  <div class="legend">
    <strong>Performance Score</strong> = 30% average rating + 20% booking completion rate + 20% message response rate + 30% average understanding level.
    Use this to spot your most reliable tutors and any who may need a nudge or support — that's the accountability this is built for.
  </div>

  <div class="panel">
    <table>
      <thead>
        <tr>
          <th>Rank</th><th>Tutor</th><th>Verified</th><th>Rating</th><th>Completed</th>
          <th>Completion Rate</th><th>Response Rate</th><th>Avg Understanding</th><th>Score</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tutors)): ?>
          <tr><td colspan="11" style="text-align:center;padding:30px;color:#94a3b8">No tutors yet.</td></tr>
        <?php else: foreach ($tutors as $i => $t): ?>
          <tr>
            <td class="rank-cell"><?php echo $medals[$i] ?? ($i + 1); ?></td>
            <td><strong><?php echo htmlspecialchars($t['fullname']); ?></strong><div style="color:#94a3b8;font-size:12px"><?php echo htmlspecialchars($t['email']); ?></div></td>
            <td><?php if ((int)($t['is_verified'] ?? 0)): ?><span class="badge-v yes">✓ Verified</span><?php else: ?><span class="badge-v no">Pending</span><?php endif; ?></td>
            <td><?php echo $t['rating_avg'] ? '⭐ ' . number_format((float)$t['rating_avg'], 2) . ' (' . (int)$t['total_reviews'] . ')' : '—'; ?></td>
            <td><?php echo (int)$t['completed_sessions']; ?> / <?php echo (int)$t['total_bookings']; ?></td>
            <td><?php echo $t['completion_rate']; ?>%</td>
            <td><?php echo $t['response_rate']; ?>%</td>
            <td><?php echo $t['avg_understanding'] !== null ? $t['avg_understanding'].'/5' : '—'; ?></td>
            <td>
              <?php echo $t['score']; ?>
              <span class="score-bar"><span class="score-bar-fill" style="width:<?php echo min(100, $t['score']); ?>%"></span></span>
            </td>
            <td><span class="badge-v <?php echo (int)$t['is_active'] ? 'yes' : 'suspended'; ?>"><?php echo (int)$t['is_active'] ? 'Active' : 'Suspended'; ?></span></td>
            <td><a href="view-tutor.php?id=<?php echo (int)$t['id']; ?>" class="btn-sm" style="background:#2563eb;color:#fff">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
    <div style="margin-top:12px;color:#64748b;font-size:13px">Ranking <?php echo count($tutors); ?> tutor(s)</div>
  </div>
</div>
</body></html>
