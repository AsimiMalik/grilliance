<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'parent') {
    header('Location: ../auth/login.php'); exit();
}
require_once __DIR__ . '/../classes/Database.php';
$db = new Database(); $conn = $db->connect();
$parent_id = $_SESSION['user_id'];

$month = isset($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', $_GET['month']) ? $_GET['month'] : date('Y-m');
$monthStart = $month . '-01 00:00:00';
$monthEnd   = date('Y-m-t 23:59:59', strtotime($monthStart));
$monthLabel = date('F Y', strtotime($monthStart));
$prevMonth  = date('Y-m', strtotime('-1 month', strtotime($monthStart)));
$nextMonth  = date('Y-m', strtotime('+1 month', strtotime($monthStart)));

$parentName = $_SESSION['fullname'] ?? '';
if (!$parentName) {
    $pStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
    $pStmt->execute([$parent_id]);
    $parentName = $pStmt->fetchColumn();
}

$stmt = $conn->prepare("
    SELECT sr.*, u.fullname AS tutor_name, s.name AS subject_name
    FROM session_reports sr
    JOIN users u ON sr.tutor_id = u.id
    LEFT JOIN bookings b ON sr.booking_id = b.id
    LEFT JOIN subjects s ON b.subject_id = s.id
    WHERE sr.parent_id = ? AND sr.created_at BETWEEN ? AND ?
    ORDER BY sr.created_at ASC
");
$stmt->execute([$parent_id, $monthStart, $monthEnd]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSessions = count($sessions);
$present = count(array_filter($sessions, fn($s) => $s['attendance'] === 'present'));
$late = count(array_filter($sessions, fn($s) => $s['attendance'] === 'late'));
$absent = count(array_filter($sessions, fn($s) => $s['attendance'] === 'absent'));
$totalMinutes = array_sum(array_map(fn($s) => (int)$s['duration_minutes'], $sessions));
$understandingVals = array_values(array_filter(array_map(fn($s) => $s['understanding_level'], $sessions), fn($v) => $v !== null));
$avgUnderstanding = !empty($understandingVals) ? round(array_sum($understandingVals) / count($understandingVals), 1) : null;
$ratingVals = array_values(array_filter(array_map(fn($s) => $s['rating'], $sessions), fn($v) => $v !== null));
$avgRating = !empty($ratingVals) ? round(array_sum($ratingVals) / count($ratingVals), 1) : null;

// Weaknesses and goals active/created during this period (or still active overall)
$stmt = $conn->prepare("
    SELECT w.topic, w.status, w.created_at, s.name AS subject_name, u.fullname AS tutor_name
    FROM weaknesses w
    LEFT JOIN subjects s ON w.subject_id = s.id
    JOIN users u ON w.tutor_id = u.id
    WHERE w.student_id = ? AND w.status != 'resolved'
    ORDER BY w.created_at DESC
");
$stmt->execute([$parent_id]);
$weaknesses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("
    SELECT g.target, g.status, g.target_date, s.name AS subject_name
    FROM goals g
    LEFT JOIN subjects s ON g.subject_id = s.id
    WHERE g.student_id = ? AND g.status = 'active'
    ORDER BY g.target_date IS NULL, g.target_date ASC
");
$stmt->execute([$parent_id]);
$goals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tutors involved this month
$tutorNames = array_values(array_unique(array_map(fn($s) => $s['tutor_name'], $sessions)));
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Monthly Progress Report — <?php echo htmlspecialchars($monthLabel); ?></title>
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
body{background:#f1f5f9}
.report-wrap{max-width:800px;margin:0 auto;background:#fff;padding:40px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.06)}
.toolbar{max-width:800px;margin:140px auto 0;display:flex;justify-content:space-between;align-items:center}
h1{font-size:22px;color:#0f172a;margin-bottom:4px}
.subtitle{color:#64748b;font-size:14px;margin-bottom:24px}
.section{margin-bottom:24px}
.section h2{font-size:14px;text-transform:uppercase;letter-spacing:.5px;color:#2563eb;border-bottom:2px solid #eef2f7;padding-bottom:6px;margin-bottom:12px}
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:8px}
.stat-box{background:#f8fafc;border-radius:8px;padding:12px;text-align:center}
.stat-box b{font-size:20px;display:block;color:#0f172a}
.stat-box span{font-size:11px;color:#64748b;text-transform:uppercase}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:6px;font-size:11px;font-weight:700;text-transform:uppercase;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:8px 6px;border-bottom:1px solid #f8fafc}
.sig-line{margin-top:50px;display:flex;justify-content:space-between}
.sig-box{width:45%;border-top:1px solid #94a3b8;padding-top:6px;font-size:12px;color:#64748b;text-align:center}
@media print {
  body{background:#fff}
  .toolbar{display:none}
  .report-wrap{box-shadow:none;margin:0;padding:0}
}
</style>
</head><body>
<div class="toolbar">
    <a href="parent-progress.php" class="btn-outline">← Back to Progress</a>
    <div style="display:flex;gap:10px;align-items:center">
        <a href="?month=<?php echo $prevMonth; ?>" class="btn-outline">← <?php echo date('M', strtotime($prevMonth.'-01')); ?></a>
        <a href="?month=<?php echo $nextMonth; ?>" class="btn-outline"><?php echo date('M', strtotime($nextMonth.'-01')); ?> →</a>
        <button onclick="window.print()" class="btn-primary">🖨️ Print / Save as PDF</button>
    </div>
</div>

<div class="report-wrap">
    <h1>Brilliance — Monthly Progress Report</h1>
    <div class="subtitle">Student: <?php echo htmlspecialchars($parentName); ?> &nbsp;·&nbsp; Period: <?php echo htmlspecialchars($monthLabel); ?></div>

    <div class="section">
        <h2>Summary</h2>
        <div class="stat-grid">
            <div class="stat-box"><b><?php echo $totalSessions; ?></b><span>Sessions</span></div>
            <div class="stat-box"><b><?php echo $totalMinutes; ?></b><span>Minutes</span></div>
            <div class="stat-box"><b><?php echo $avgUnderstanding ?? '—'; ?></b><span>Avg Understanding</span></div>
            <div class="stat-box"><b><?php echo $avgRating ?? '—'; ?></b><span>Avg Rating</span></div>
        </div>
        <p style="font-size:13px;color:#374151">Attendance: <?php echo $present; ?> present, <?php echo $late; ?> late, <?php echo $absent; ?> absent.
        <?php if (!empty($tutorNames)): ?>Tutor(s): <?php echo htmlspecialchars(implode(', ', $tutorNames)); ?>.<?php endif; ?></p>
    </div>

    <div class="section">
        <h2>Session Log</h2>
        <?php if (empty($sessions)): ?>
            <p style="color:#94a3b8">No sessions recorded this month.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Date</th><th>Tutor</th><th>Subject</th><th>Attendance</th><th>Understanding</th><th>Topics</th></tr></thead>
            <tbody>
            <?php foreach($sessions as $s): ?>
                <tr>
                    <td><?php echo date('M j', strtotime($s['created_at'])); ?></td>
                    <td><?php echo htmlspecialchars($s['tutor_name']); ?></td>
                    <td><?php echo htmlspecialchars($s['subject_name'] ?: '—'); ?></td>
                    <td style="text-transform:capitalize"><?php echo htmlspecialchars($s['attendance']); ?></td>
                    <td><?php echo $s['understanding_level'] ? $s['understanding_level'].'/5' : '—'; ?></td>
                    <td><?php echo htmlspecialchars(mb_strimwidth($s['topics'] ?? '', 0, 60, '...')); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>Active Weaknesses</h2>
        <?php if (empty($weaknesses)): ?>
            <p style="color:#94a3b8">None flagged.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Topic</th><th>Subject</th><th>Tutor</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach($weaknesses as $w): ?>
                <tr><td><?php echo htmlspecialchars($w['topic']); ?></td><td><?php echo htmlspecialchars($w['subject_name'] ?: '—'); ?></td><td><?php echo htmlspecialchars($w['tutor_name']); ?></td><td style="text-transform:capitalize"><?php echo htmlspecialchars($w['status']); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>Active Learning Goals</h2>
        <?php if (empty($goals)): ?>
            <p style="color:#94a3b8">None set.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Target</th><th>Subject</th><th>Due</th></tr></thead>
            <tbody>
            <?php foreach($goals as $g): ?>
                <tr><td><?php echo htmlspecialchars($g['target']); ?></td><td><?php echo htmlspecialchars($g['subject_name'] ?: '—'); ?></td><td><?php echo $g['target_date'] ? date('M j, Y', strtotime($g['target_date'])) : '—'; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="sig-line">
        <div class="sig-box">Parent / Guardian Signature</div>
        <div class="sig-box">Date</div>
    </div>
</div>
</body></html>
