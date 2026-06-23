<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'parent') {
    header('Location: ../auth/login.php'); exit();
}

require_once __DIR__ . '/../classes/Database.php';

$db = new Database(); $conn = $db->connect();
$parent_id = $_SESSION['user_id'];

// Attendance summary
$stmt = $conn->prepare("SELECT attendance, COUNT(*) as cnt FROM session_reports WHERE parent_id = ? GROUP BY attendance");
$stmt->execute([$parent_id]);
$attendanceRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$present = isset($attendanceRows['present']) ? (int)$attendanceRows['present'] : 0;
$late = isset($attendanceRows['late']) ? (int)$attendanceRows['late'] : 0;
$absent = isset($attendanceRows['absent']) ? (int)$attendanceRows['absent'] : 0;

// Average rating
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating FROM session_reports WHERE parent_id = ? AND rating IS NOT NULL");
$stmt->execute([$parent_id]);
$avg_row = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating = $avg_row && $avg_row['avg_rating'] !== null ? number_format($avg_row['avg_rating'],2) : '—';

// Per-tutor summary
$stmt = $conn->prepare("SELECT t.tutor_id, u.fullname, AVG(t.rating) as avg_rating, ROUND(AVG(t.understanding_level),1) as avg_understanding, COUNT(*) as sessions FROM session_reports t JOIN users u ON t.tutor_id = u.id WHERE t.parent_id = ? GROUP BY t.tutor_id, u.fullname ORDER BY avg_rating DESC");
$stmt->execute([$parent_id]);
$perTutor = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent reports
$stmt = $conn->prepare("SELECT sr.*, u.fullname AS tutor_name FROM session_reports sr JOIN users u ON sr.tutor_id = u.id WHERE sr.parent_id = ? ORDER BY sr.created_at DESC LIMIT 20");
$stmt->execute([$parent_id]);
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Understanding level trend (chronological)
$stmt = $conn->prepare("SELECT created_at, understanding_level FROM session_reports WHERE parent_id = ? AND understanding_level IS NOT NULL ORDER BY created_at ASC");
$stmt->execute([$parent_id]);
$understandingTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Subject performance breakdown (via bookings, since quizzes/questions don't carry a populated subject_id)
$stmt = $conn->prepare("
    SELECT s.name, ROUND(AVG(sr.understanding_level),1) as avg_understanding, ROUND(AVG(sr.rating),1) as avg_rating, COUNT(*) as sessions
    FROM session_reports sr
    JOIN bookings b ON sr.booking_id = b.id
    JOIN subjects s ON b.subject_id = s.id
    WHERE sr.parent_id = ?
    GROUP BY s.id, s.name
    ORDER BY sessions DESC
");
$stmt->execute([$parent_id]);
$subjectBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Weaknesses
$stmt = $conn->prepare("
    SELECT w.*, u.fullname AS tutor_name, s.name AS subject_name
    FROM weaknesses w
    JOIN users u ON w.tutor_id = u.id
    LEFT JOIN subjects s ON w.subject_id = s.id
    WHERE w.student_id = ?
    ORDER BY (w.status='active') DESC, w.created_at DESC
");
$stmt->execute([$parent_id]);
$weaknesses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Goals
$stmt = $conn->prepare("
    SELECT g.*, u.fullname AS tutor_name, s.name AS subject_name
    FROM goals g
    LEFT JOIN users u ON g.tutor_id = u.id
    LEFT JOIN subjects s ON g.subject_id = s.id
    WHERE g.student_id = ?
    ORDER BY (g.status='active') DESC, g.target_date IS NULL, g.target_date ASC, g.created_at DESC
");
$stmt->execute([$parent_id]);
$goals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stagnation detection per tutor
$stagnantTutors = [];
$tutorIdsStmt = $conn->prepare("SELECT DISTINCT tutor_id FROM session_reports WHERE parent_id = ?");
$tutorIdsStmt->execute([$parent_id]);
foreach ($tutorIdsStmt->fetchAll(PDO::FETCH_COLUMN) as $tid) {
    $lvlStmt = $conn->prepare("SELECT understanding_level FROM session_reports WHERE tutor_id=? AND parent_id=? AND understanding_level IS NOT NULL ORDER BY created_at DESC LIMIT 3");
    $lvlStmt->execute([$tid, $parent_id]);
    $levels = array_map('intval', $lvlStmt->fetchAll(PDO::FETCH_COLUMN));
    if (count($levels) === 3 && max($levels) <= min($levels)) {
        $nameStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
        $nameStmt->execute([$tid]);
        $stagnantTutors[] = $nameStmt->fetchColumn();
    }
}

// This week mini-summary
$weekStart = date('Y-m-d 00:00:00', strtotime('monday this week'));
$weekEnd   = date('Y-m-d 23:59:59', strtotime('sunday this week'));
$stmt = $conn->prepare("SELECT COUNT(*) as sessions, ROUND(AVG(understanding_level),1) as avg_understanding,
       SUM(attendance='present') as wk_present, SUM(attendance='late') as wk_late, SUM(attendance='absent') as wk_absent
       FROM session_reports WHERE parent_id = ? AND created_at BETWEEN ? AND ?");
$stmt->execute([$parent_id, $weekStart, $weekEnd]);
$thisWeek = $stmt->fetch(PDO::FETCH_ASSOC);

$jsTrendLabels = json_encode(array_map(fn($r) => date('M j', strtotime($r['created_at'])), $understandingTrend));
$jsTrendVals   = json_encode(array_map(fn($r) => (int)$r['understanding_level'], $understandingTrend));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Progress — Brilliance</title>
    <link rel="stylesheet" href="/brilliance/assets/css/style.css">
    <style>
    .container{max-width:1100px;margin:0 auto;padding:140px 20px 40px}
    .card{background:#fff;padding:20px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.06);margin-bottom:18px;border:1px solid #eef2f7}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    @media (max-width:760px){.grid2{grid-template-columns:1fr}}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{text-align:left;padding:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
    td{padding:9px 8px;border-bottom:1px solid #f8fafc;color:#374151}
    .status-pill{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;text-transform:capitalize}
    .status-pill.active{background:#fee2e2;color:#991b1b}
    .status-pill.improving{background:#fef3c7;color:#92400e}
    .status-pill.resolved{background:#d1fae5;color:#065f46}
    .status-pill.achieved{background:#d1fae5;color:#065f46}
    .status-pill.missed{background:#fee2e2;color:#991b1b}
    .alert-box{background:#fff7ed;border-left:4px solid #f59e0b;color:#92400e;padding:12px 18px;border-radius:8px;margin-bottom:18px}
    .top-actions{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px}
    .mini-stat{display:inline-block;background:#f8fafc;border-radius:10px;padding:10px 16px;margin-right:10px;margin-bottom:8px}
    .mini-stat b{font-size:18px;display:block}
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="container">
    <div class="top-actions">
        <h2 style="margin:0">Student Progress & Performance</h2>
        <div style="display:flex;gap:10px">
            <a href="weekly-summary.php" class="btn-outline">📅 Weekly Summary</a>
            <a href="progress-report.php" class="btn-primary">🖨️ Print Monthly Report</a>
        </div>
    </div>

    <?php if (!empty($stagnantTutors)): ?>
    <div class="alert-box">
        ⚠️ <strong>Stagnation Alert:</strong> understanding level hasn't improved over the last 3 sessions with
        <?php echo htmlspecialchars(implode(', ', $stagnantTutors)); ?>. It may be worth a conversation about the approach being used.
    </div>
    <?php endif; ?>

    <div class="card">
        <h3>This Week</h3>
        <div class="mini-stat"><b><?php echo (int)($thisWeek['sessions'] ?? 0); ?></b>Sessions</div>
        <div class="mini-stat"><b><?php echo $thisWeek['avg_understanding'] ?? '—'; ?></b>Avg Understanding</div>
        <div class="mini-stat"><b><?php echo (int)($thisWeek['wk_present'] ?? 0); ?></b>Present</div>
        <div class="mini-stat"><b><?php echo (int)($thisWeek['wk_late'] ?? 0); ?></b>Late</div>
        <div class="mini-stat"><b><?php echo (int)($thisWeek['wk_absent'] ?? 0); ?></b>Absent</div>
    </div>

    <div class="grid2">
        <div class="card">
            <h3>Attendance Summary</h3>
            <p>Present: <?php echo $present; ?> — Late: <?php echo $late; ?> — Absent: <?php echo $absent; ?></p>
            <div style="margin-top:12px"><canvas id="parentAttendance" width="400" height="220"></canvas></div>
        </div>
        <div class="card">
            <h3>Understanding Level Trend</h3>
            <p>Average reported session rating: <?php echo $avg_rating; ?> ⭐</p>
            <?php if (!empty($understandingTrend)): ?>
                <canvas id="understandingTrend" width="400" height="220"></canvas>
            <?php else: ?>
                <p style="color:#94a3b8">No understanding-level data yet — it appears once your tutor starts submitting session reports.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h3>Performance by Subject</h3>
        <?php if (empty($subjectBreakdown)): ?>
            <p style="color:#94a3b8">No subject-linked sessions yet.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Subject</th><th>Sessions</th><th>Avg Understanding</th><th>Avg Rating</th></tr></thead>
            <tbody>
            <?php foreach($subjectBreakdown as $s): ?>
                <tr>
                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                    <td><?php echo (int)$s['sessions']; ?></td>
                    <td><?php echo $s['avg_understanding'] ? $s['avg_understanding'].'/5' : '—'; ?></td>
                    <td><?php echo $s['avg_rating'] ? $s['avg_rating'].' ⭐' : '—'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="grid2">
        <div class="card">
            <h3>🧩 Weaknesses</h3>
            <?php if (empty($weaknesses)): ?>
                <p style="color:#94a3b8">No weaknesses flagged.</p>
            <?php else: ?>
            <table>
                <thead><tr><th>Topic</th><th>Subject</th><th>Tutor</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach($weaknesses as $w): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($w['topic']); ?></td>
                        <td><?php echo htmlspecialchars($w['subject_name'] ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars($w['tutor_name']); ?></td>
                        <td><span class="status-pill <?php echo $w['status']; ?>"><?php echo $w['status']; ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <div class="card">
            <h3>🎯 Learning Goals</h3>
            <?php if (empty($goals)): ?>
                <p style="color:#94a3b8">No goals set yet.</p>
            <?php else: ?>
            <table>
                <thead><tr><th>Target</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach($goals as $g): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($g['target']); ?><?php if ($g['subject_name']): ?><div style="font-size:11px;color:#94a3b8"><?php echo htmlspecialchars($g['subject_name']); ?></div><?php endif; ?></td>
                        <td><?php echo $g['target_date'] ? date('M j, Y', strtotime($g['target_date'])) : '—'; ?></td>
                        <td><span class="status-pill <?php echo $g['status']; ?>"><?php echo $g['status']; ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <h3>Per-Tutor Summary</h3>
        <?php if (empty($perTutor)): ?>
            <p>No tutor sessions yet.</p>
        <?php else: ?>
            <ul>
                <?php foreach($perTutor as $p): ?>
                    <li><strong><?php echo htmlspecialchars($p['fullname']); ?></strong> — Avg Rating: <?php echo $p['avg_rating'] ? number_format($p['avg_rating'],2) : '—'; ?> — Avg Understanding: <?php echo $p['avg_understanding'] ?? '—'; ?> — Sessions: <?php echo (int)$p['sessions']; ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Recent Session Reports</h3>
        <?php if (empty($recent)): ?>
            <p>No reports yet.</p>
        <?php else: foreach($recent as $r): ?>
            <div style="border-bottom:1px solid #eee;padding:8px 0">
                <strong><?php echo htmlspecialchars($r['tutor_name']); ?></strong>
                <div style="font-size:12px;color:#666"><?php echo htmlspecialchars($r['created_at']); ?></div>
                <div>Topics: <?php echo htmlspecialchars(substr($r['topics'] ?? '',0,160)); ?></div>
                <div>Attendance: <?php echo htmlspecialchars($r['attendance']); ?> — Understanding: <?php echo $r['understanding_level'] ? $r['understanding_level'].'/5' : '—'; ?> — Rating: <?php echo htmlspecialchars($r['rating'] ?? '—'); ?></div>
            </div>
        <?php endforeach; endif; ?>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('parentAttendance').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Present','Late','Absent'],
            datasets: [{ data: [<?php echo $present; ?>, <?php echo $late; ?>, <?php echo $absent; ?>], backgroundColor: ['#10B981','#F59E0B','#EF4444'] }]
        },
        options: { responsive: true }
    });

    <?php if (!empty($understandingTrend)): ?>
    const tctx = document.getElementById('understandingTrend').getContext('2d');
    new Chart(tctx, {
        type: 'line',
        data: {
            labels: <?php echo $jsTrendLabels; ?>,
            datasets: [{
                label: 'Understanding Level',
                data: <?php echo $jsTrendVals; ?>,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37,99,235,0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: { responsive: true, scales: { y: { min: 0, max: 5, ticks: { stepSize: 1 } } } }
    });
    <?php endif; ?>
</script>
</body>
</html>
