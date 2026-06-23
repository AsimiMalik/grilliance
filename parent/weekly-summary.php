<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'parent') {
    header('Location: ../auth/login.php'); exit();
}
require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();
$parent_id = $_SESSION['user_id'];

// Which week to show — any date string in that week, defaults to today
$refDate = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d');
$refTs = strtotime($refDate) ?: time();
$weekStart = date('Y-m-d 00:00:00', strtotime('monday this week', $refTs));
$weekEnd   = date('Y-m-d 23:59:59', strtotime('sunday this week', $refTs));
$prevWeek  = date('Y-m-d', strtotime('-7 days', $refTs));
$nextWeek  = date('Y-m-d', strtotime('+7 days', $refTs));
$weekLabel = date('M j', strtotime($weekStart)) . ' – ' . date('M j, Y', strtotime($weekEnd));

$stmt = $conn->prepare("
    SELECT sr.*, u.fullname AS tutor_name, s.name AS subject_name
    FROM session_reports sr
    JOIN users u ON sr.tutor_id = u.id
    LEFT JOIN bookings b ON sr.booking_id = b.id
    LEFT JOIN subjects s ON b.subject_id = s.id
    WHERE sr.parent_id = ? AND sr.created_at BETWEEN ? AND ?
    ORDER BY sr.created_at ASC
");
$stmt->execute([$parent_id, $weekStart, $weekEnd]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSessions = count($sessions);
$understandingVals = array_filter(array_map(fn($s) => $s['understanding_level'], $sessions), fn($v) => $v !== null);
$avgUnderstanding = !empty($understandingVals) ? round(array_sum($understandingVals) / count($understandingVals), 1) : null;
$present = count(array_filter($sessions, fn($s) => $s['attendance'] === 'present'));
$late = count(array_filter($sessions, fn($s) => $s['attendance'] === 'late'));
$absent = count(array_filter($sessions, fn($s) => $s['attendance'] === 'absent'));
$totalMinutes = array_sum(array_map(fn($s) => (int)$s['duration_minutes'], $sessions));
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Weekly Summary | Brilliance</title>
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
.container{max-width:900px;margin:0 auto;padding:140px 20px 40px}
.card{background:#fff;padding:20px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.06);margin-bottom:18px;border:1px solid #eef2f7}
.week-nav{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
.mini-stat{display:inline-block;background:#f8fafc;border-radius:10px;padding:10px 16px;margin-right:10px;margin-bottom:8px}
.mini-stat b{font-size:18px;display:block}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:9px 8px;border-bottom:1px solid #f8fafc;color:#374151}
.att-pill{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;text-transform:capitalize}
.att-pill.present{background:#d1fae5;color:#065f46}
.att-pill.late{background:#fef3c7;color:#92400e}
.att-pill.absent{background:#fee2e2;color:#991b1b}
</style>
</head><body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="container">
    <div class="week-nav">
        <h2 style="margin:0">📅 Weekly Performance Summary</h2>
        <a href="parent-progress.php" class="btn-outline">← Progress</a>
    </div>

    <div class="week-nav">
        <a class="btn-outline" href="?week=<?php echo $prevWeek; ?>">← Previous Week</a>
        <strong><?php echo $weekLabel; ?></strong>
        <a class="btn-outline" href="?week=<?php echo $nextWeek; ?>">Next Week →</a>
    </div>

    <div class="card">
        <div class="mini-stat"><b><?php echo $totalSessions; ?></b>Sessions</div>
        <div class="mini-stat"><b><?php echo $avgUnderstanding ?? '—'; ?></b>Avg Understanding</div>
        <div class="mini-stat"><b><?php echo $totalMinutes; ?></b>Minutes Tutored</div>
        <div class="mini-stat"><b><?php echo $present; ?></b>Present</div>
        <div class="mini-stat"><b><?php echo $late; ?></b>Late</div>
        <div class="mini-stat"><b><?php echo $absent; ?></b>Absent</div>
    </div>

    <div class="card">
        <h3>Sessions This Week</h3>
        <?php if (empty($sessions)): ?>
            <p style="color:#94a3b8">No sessions reported for this week.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Date</th><th>Tutor</th><th>Subject</th><th>Attendance</th><th>Understanding</th><th>Topics</th></tr></thead>
            <tbody>
            <?php foreach($sessions as $s): ?>
                <tr>
                    <td><?php echo date('D, M j', strtotime($s['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars($s['tutor_name']); ?></td>
                    <td><?php echo htmlspecialchars($s['subject_name'] ?: '—'); ?></td>
                    <td><span class="att-pill <?php echo $s['attendance']; ?>"><?php echo ucfirst($s['attendance']); ?></span></td>
                    <td><?php echo $s['understanding_level'] ? $s['understanding_level'].'/5' : '—'; ?></td>
                    <td style="max-width:220px"><?php echo htmlspecialchars(mb_strimwidth($s['topics'] ?? '', 0, 80, '...')); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
</body></html>
