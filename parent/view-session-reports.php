<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<?php
require_once __DIR__ . '/../classes/Database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'parent') {
    header('Location: ../auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->connect();
$parent_id = $_SESSION['user_id'];

// Full report list with tutor + subject, newest first
$stmt = $conn->prepare("
    SELECT sr.*, u.fullname AS tutor_name, s.name AS subject_name
    FROM session_reports sr
    JOIN users u ON sr.tutor_id = u.id
    LEFT JOIN bookings b ON sr.booking_id = b.id
    LEFT JOIN subjects s ON b.subject_id = s.id
    WHERE sr.parent_id = ?
    ORDER BY sr.created_at DESC
");
$stmt->execute([$parent_id]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Weak topics flagged per report (so each card can show what was flagged that session)
$weakByReport = [];
if (!empty($reports)) {
    $reportIds = array_column($reports, 'id');
    $in = implode(',', array_fill(0, count($reportIds), '?'));
    $wq = $conn->prepare("SELECT session_report_id, topic FROM weaknesses WHERE session_report_id IN ($in)");
    $wq->execute($reportIds);
    foreach ($wq->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $weakByReport[$row['session_report_id']][] = $row['topic'];
    }
}

// Summary stats
$totalSessions = count($reports);
$present = count(array_filter($reports, fn($r) => $r['attendance'] === 'present'));
$late    = count(array_filter($reports, fn($r) => $r['attendance'] === 'late'));
$absent  = count(array_filter($reports, fn($r) => $r['attendance'] === 'absent'));
$understandingVals = array_values(array_filter(array_map(fn($r) => $r['understanding_level'], $reports), fn($v) => $v !== null));
$avgUnderstanding = !empty($understandingVals) ? round(array_sum($understandingVals) / count($understandingVals), 1) : null;
$totalMinutes = array_sum(array_map(fn($r) => (int)($r['duration_minutes'] ?? 0), $reports));

// Distinct tutors and subjects for filter dropdowns
$tutorOptions = [];
$subjectOptions = [];
foreach ($reports as $r) {
    if (!empty($r['tutor_name'])) $tutorOptions[$r['tutor_name']] = true;
    if (!empty($r['subject_name'])) $subjectOptions[$r['subject_name']] = true;
}
$tutorOptions = array_keys($tutorOptions);
$subjectOptions = array_keys($subjectOptions);
sort($tutorOptions);
sort($subjectOptions);

function initials($name) {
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
    <title>Session Reports — Brilliance</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/brilliance/assets/css/style.css">
    <style>
        .sr-wrap{ max-width:980px; margin:0 auto; padding:140px 20px 60px; }

        .sr-head{ display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:14px; margin-bottom:24px; }
        .sr-head h2{ font-size:24px; font-weight:700; color:var(--dark); margin-bottom:4px; }
        .sr-head p{ font-size:13px; color:#64748b; }

        /* Summary stat strip */
        .sr-stats{ display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:26px; }
        .sr-stat{ background:#fff; border:1px solid var(--border); border-radius:var(--radius-lg); padding:16px 14px; text-align:center; box-shadow:var(--shadow-sm); }
        .sr-stat .num{ font-size:22px; font-weight:700; color:var(--dark); line-height:1.2; }
        .sr-stat .lbl{ font-size:11px; color:#64748b; font-weight:600; margin-top:4px; text-transform:uppercase; letter-spacing:.4px; }
        .sr-stat.warn .num{ color:#92400e; }
        @media(max-width:760px){ .sr-stats{ grid-template-columns:repeat(2,1fr); } }

        /* Filter bar */
        .sr-filters{ display:flex; flex-wrap:wrap; gap:10px; margin-bottom:22px; align-items:center; }
        .sr-filters select{
            background:#fff; border:1px solid var(--border); border-radius:var(--radius-md);
            padding:9px 12px; font-size:13px; color:var(--dark); font-family:'Poppins',sans-serif; cursor:pointer;
        }
        .sr-filters .count{ font-size:12px; color:#94a3b8; margin-left:auto; }

        /* Report card */
        .sr-card{
            background:#fff; border:1px solid var(--border); border-radius:var(--radius-lg);
            padding:20px 22px; margin-bottom:16px; box-shadow:var(--shadow-sm); transition:box-shadow .15s;
        }
        .sr-card:hover{ box-shadow:var(--shadow-md); }
        .sr-card-top{ display:flex; justify-content:space-between; align-items:flex-start; gap:14px; margin-bottom:14px; flex-wrap:wrap; }
        .sr-tutor{ display:flex; align-items:center; gap:12px; }
        .sr-avatar{
            width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,var(--primary),var(--primary-dark));
            color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px; flex-shrink:0;
        }
        .sr-tutor-name{ font-size:15px; font-weight:700; color:var(--dark); }
        .sr-tutor-meta{ font-size:12px; color:#94a3b8; margin-top:2px; }
        .sr-date{ font-size:12px; color:#94a3b8; text-align:right; white-space:nowrap; }

        .sr-meta-row{ display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
        .sr-chip{
            display:flex; align-items:center; gap:6px; background:var(--bg); border-radius:999px;
            padding:6px 12px; font-size:12px; color:var(--text); font-weight:500;
        }
        .sr-chip strong{ color:var(--dark); }

        /* Understanding bar */
        .sr-understanding{ display:flex; align-items:center; gap:8px; }
        .sr-bar-track{ width:64px; height:6px; border-radius:4px; background:#e2e8f0; overflow:hidden; }
        .sr-bar-fill{ height:100%; border-radius:4px; background:linear-gradient(90deg,var(--primary),var(--primary-dark)); }

        .sr-section{ margin-bottom:12px; }
        .sr-section-label{ font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#94a3b8; margin-bottom:4px; }
        .sr-section-text{ font-size:13.5px; color:#374151; line-height:1.6; }

        .sr-weak-topics{ display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
        .sr-weak-pill{ background:#fee2e2; color:#991b1b; font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px; }

        .sr-card-footer{ display:flex; justify-content:flex-end; margin-top:14px; padding-top:14px; border-top:1px solid #f1f5f9; }

        /* Empty state */
        .sr-empty{ background:#fff; border:1px dashed var(--border); border-radius:var(--radius-lg); padding:60px 24px; text-align:center; color:#94a3b8; }
        .sr-empty .icon{ font-size:38px; margin-bottom:10px; }
        .sr-empty p{ font-size:14px; }

        @media(max-width:600px){
            .sr-wrap{ padding:120px 14px 50px; }
            .sr-date{ text-align:left; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="sr-wrap">

    <div class="sr-head">
        <div>
            <h2>📋 Session Reports</h2>
            <p>What your tutors recorded after each completed session</p>
        </div>
    </div>

    <!-- SUMMARY STATS -->
    <div class="sr-stats">
        <div class="sr-stat">
            <div class="num"><?php echo $totalSessions; ?></div>
            <div class="lbl">Total Reports</div>
        </div>
        <div class="sr-stat">
            <div class="num"><?php echo $present; ?></div>
            <div class="lbl">Present</div>
        </div>
        <div class="sr-stat <?php echo $late > 0 ? 'warn' : ''; ?>">
            <div class="num"><?php echo $late; ?></div>
            <div class="lbl">Late</div>
        </div>
        <div class="sr-stat <?php echo $absent > 0 ? 'warn' : ''; ?>">
            <div class="num"><?php echo $absent; ?></div>
            <div class="lbl">Absent</div>
        </div>
        <div class="sr-stat">
            <div class="num"><?php echo $avgUnderstanding !== null ? $avgUnderstanding.'/5' : '—'; ?></div>
            <div class="lbl">Avg Understanding</div>
        </div>
    </div>

    <?php if (empty($reports)): ?>
        <div class="sr-empty">
            <div class="icon">📭</div>
            <p>No session reports yet — they'll appear here once your tutor submits one after a completed session.</p>
        </div>
    <?php else: ?>

    <!-- FILTERS -->
    <div class="sr-filters">
        <select id="filterTutor">
            <option value="">All Tutors</option>
            <?php foreach ($tutorOptions as $t): ?>
                <option value="<?php echo htmlspecialchars($t); ?>"><?php echo htmlspecialchars($t); ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filterSubject">
            <option value="">All Subjects</option>
            <?php foreach ($subjectOptions as $s): ?>
                <option value="<?php echo htmlspecialchars($s); ?>"><?php echo htmlspecialchars($s); ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filterAttendance">
            <option value="">All Attendance</option>
            <option value="present">Present</option>
            <option value="late">Late</option>
            <option value="absent">Absent</option>
        </select>
        <span class="count" id="resultCount"><?php echo $totalSessions; ?> report<?php echo $totalSessions === 1 ? '' : 's'; ?></span>
    </div>

    <!-- REPORT CARDS -->
    <div id="reportList">
    <?php foreach ($reports as $r): ?>
        <?php
            $pct = $r['understanding_level'] ? ((int)$r['understanding_level'] / 5) * 100 : 0;
            $weakTopics = $weakByReport[$r['id']] ?? [];
        ?>
        <div class="sr-card"
             data-tutor="<?php echo htmlspecialchars($r['tutor_name']); ?>"
             data-subject="<?php echo htmlspecialchars($r['subject_name'] ?? ''); ?>"
             data-attendance="<?php echo htmlspecialchars($r['attendance']); ?>">

            <div class="sr-card-top">
                <div class="sr-tutor">
                    <div class="sr-avatar"><?php echo htmlspecialchars(initials($r['tutor_name'])); ?></div>
                    <div>
                        <div class="sr-tutor-name"><?php echo htmlspecialchars($r['tutor_name']); ?></div>
                        <div class="sr-tutor-meta"><?php echo htmlspecialchars($r['subject_name'] ?? 'General session'); ?></div>
                    </div>
                </div>
                <div class="sr-date"><?php echo date('M j, Y · g:ia', strtotime($r['created_at'])); ?></div>
            </div>

            <div class="sr-meta-row">
                <span class="sr-chip">
                    <span class="status-pill <?php
                        echo $r['attendance'] === 'present' ? 'sp-completed' : ($r['attendance'] === 'late' ? 'sp-pending' : 'sp-declined');
                    ?>"><?php echo ucfirst($r['attendance']); ?></span>
                </span>
                <span class="sr-chip">⏱ <strong><?php echo (int)$r['duration_minutes']; ?> min</strong></span>
                <?php if ($r['rating']): ?>
                    <span class="sr-chip">⭐ <strong><?php echo (int)$r['rating']; ?>/5</strong></span>
                <?php endif; ?>
                <?php if ($r['understanding_level']): ?>
                    <span class="sr-chip sr-understanding">
                        Understanding
                        <span class="sr-bar-track"><span class="sr-bar-fill" style="width:<?php echo $pct; ?>%"></span></span>
                        <strong><?php echo (int)$r['understanding_level']; ?>/5</strong>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!empty($r['topics'])): ?>
            <div class="sr-section">
                <div class="sr-section-label">Topics Covered</div>
                <div class="sr-section-text"><?php echo nl2br(htmlspecialchars($r['topics'])); ?></div>
            </div>
            <?php endif; ?>

            <?php if (!empty($r['homework'])): ?>
            <div class="sr-section">
                <div class="sr-section-label">Homework Assigned</div>
                <div class="sr-section-text"><?php echo nl2br(htmlspecialchars($r['homework'])); ?></div>
            </div>
            <?php endif; ?>

            <?php if (!empty($weakTopics)): ?>
            <div class="sr-section">
                <div class="sr-section-label">Flagged For Extra Attention</div>
                <div class="sr-weak-topics">
                    <?php foreach ($weakTopics as $wt): ?>
                        <span class="sr-weak-pill">⚠ <?php echo htmlspecialchars($wt); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($r['tutor_id'])): ?>
            <div class="sr-card-footer">
                <a href="/brilliance/reviews/submit_review.php?tutor_id=<?php echo (int)$r['tutor_id']; ?>&booking_id=<?php echo (int)$r['booking_id']; ?>" class="ds-btn ds-btn-outline ds-btn-sm">Leave Feedback</a>
            </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>

    <div class="sr-empty" id="noMatch" style="display:none">
        <div class="icon">🔍</div>
        <p>No reports match these filters.</p>
    </div>

    <?php endif; ?>
</div>

<script>
const tutorSel = document.getElementById('filterTutor');
const subjectSel = document.getElementById('filterSubject');
const attSel = document.getElementById('filterAttendance');
const cards = Array.from(document.querySelectorAll('.sr-card'));
const resultCount = document.getElementById('resultCount');
const noMatch = document.getElementById('noMatch');

function applyFilters() {
    const t = tutorSel ? tutorSel.value : '';
    const s = subjectSel ? subjectSel.value : '';
    const a = attSel ? attSel.value : '';
    let visible = 0;
    cards.forEach(c => {
        const match = (!t || c.dataset.tutor === t)
            && (!s || c.dataset.subject === s)
            && (!a || c.dataset.attendance === a);
        c.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    if (resultCount) resultCount.textContent = visible + (visible === 1 ? ' report' : ' reports');
    if (noMatch) noMatch.style.display = (visible === 0 && cards.length > 0) ? '' : 'none';
}

[tutorSel, subjectSel, attSel].forEach(el => { if (el) el.addEventListener('change', applyFilters); });
</script>

</body>
</html>
