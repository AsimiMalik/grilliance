<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'tutor') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
$tutor_id = $_SESSION['user_id'];

// Load completed bookings for this tutor (to pick from)
$bkStmt = $conn->prepare("SELECT b.id, b.session_date, u.fullname AS parent_name, s.name AS subject_name FROM bookings b JOIN users u ON b.parent_id=u.id LEFT JOIN subjects s ON b.subject_id=s.id WHERE b.tutor_id=? AND b.status='completed' ORDER BY b.session_date DESC");
$bkStmt->execute([$tutor_id]);
$completedBookings = $bkStmt->fetchAll(PDO::FETCH_ASSOC);

// Recent reports submitted by this tutor
$repStmt = $conn->prepare("SELECT sr.*, u.fullname AS parent_name FROM session_reports sr JOIN users u ON sr.parent_id=u.id WHERE sr.tutor_id=? ORDER BY sr.created_at DESC LIMIT 10");
$repStmt->execute([$tutor_id]);
$recentReports = $repStmt->fetchAll(PDO::FETCH_ASSOC);

// Stagnation detection: students whose last 3 understanding_level scores never improved
$stagnant = [];
$studStmt = $conn->prepare("SELECT DISTINCT sr.parent_id, u.fullname FROM session_reports sr JOIN users u ON sr.parent_id=u.id WHERE sr.tutor_id=?");
$studStmt->execute([$tutor_id]);
foreach ($studStmt->fetchAll(PDO::FETCH_ASSOC) as $stu) {
    $lvlStmt = $conn->prepare("SELECT understanding_level FROM session_reports WHERE tutor_id=? AND parent_id=? AND understanding_level IS NOT NULL ORDER BY created_at DESC LIMIT 3");
    $lvlStmt->execute([$tutor_id, $stu['parent_id']]);
    $levels = array_map('intval', $lvlStmt->fetchAll(PDO::FETCH_COLUMN));
    if (count($levels) === 3 && max($levels) <= min($levels)) {
        // last 3 are flat or never improving (newest-first, so no increase as sessions went on)
        $stagnant[] = $stu['fullname'];
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Session Reports | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
.page-wrap{max-width:900px;margin:0 auto;padding:140px 20px 40px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-bottom:20px}
.form-group{margin-bottom:14px}
.form-group label{display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;font-family:Poppins,sans-serif;color:#0f172a}
.form-group textarea{height:100px;resize:vertical}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:10px 8px;border-bottom:1px solid #f8fafc;color:#374151}
.att-pill{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700}
.present{background:#d1fae5;color:#065f46}
.late{background:#fef3c7;color:#92400e}
.absent{background:#fee2e2;color:#991b1b}
</style>
</head><body>
<?php include '../includes/tutor-navbar.php'; ?>
<div class="page-wrap">
  <h2 style="font-size:22px;font-weight:700;color:#0f172a;margin-bottom:22px">📋 Session Reports</h2>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:16px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?><div style="background:#fee2e2;color:#991b1b;padding:12px 18px;border-radius:8px;margin-bottom:16px"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>
  <?php if (!empty($stagnant)): ?>
    <div style="background:#fff7ed;border-left:4px solid #f59e0b;color:#92400e;padding:12px 18px;border-radius:8px;margin-bottom:16px">
      ⚠️ <strong>Stagnation Alert:</strong> <?php echo htmlspecialchars(implode(', ', $stagnant)); ?> — understanding level hasn't improved over the last 3 sessions. Consider adjusting your teaching approach or flagging a weakness.
    </div>
  <?php endif; ?>

  <div class="grid2">
    <!-- SUBMIT FORM -->
    <div class="panel">
      <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">📝 Submit New Report</h3>
      <form action="/brilliance/processes/submit-session-report.php" method="post">
        <?php echo csrf_field(); ?>
        <div class="form-group">
          <label>Select Completed Booking *</label>
          <select name="booking_id" required>
            <option value="">— Choose a session —</option>
            <?php foreach($completedBookings as $bk): ?>
            <option value="<?php echo $bk['id']; ?>">
              <?php echo htmlspecialchars($bk['parent_name'].' — '.$bk['subject_name'].' — '.date('M j, Y', strtotime($bk['session_date']))); ?>
            </option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($completedBookings)): ?><small style="color:#f59e0b">No completed bookings yet.</small><?php endif; ?>
        </div>
        <div class="form-group">
          <label>Topics Covered</label>
          <textarea name="topics" placeholder="What was taught in this session?"></textarea>
        </div>
        <div class="form-group">
          <label>Duration (minutes)</label>
          <input type="number" name="duration_minutes" value="60" min="1" max="480">
        </div>
        <div class="form-group">
          <label>Attendance</label>
          <select name="attendance">
            <option value="present">Present</option>
            <option value="late">Late</option>
            <option value="absent">Absent</option>
          </select>
        </div>
        <div class="form-group">
          <label>Homework Assigned</label>
          <textarea name="homework" placeholder="Any homework or follow-up tasks?"></textarea>
        </div>
        <div class="form-group">
          <label>Session Rating (1–5)</label>
          <select name="rating">
            <option value="">— Optional —</option>
            <option value="5">5 ⭐ Excellent</option>
            <option value="4">4 ⭐ Good</option>
            <option value="3">3 ⭐ Average</option>
            <option value="2">2 ⭐ Below Average</option>
            <option value="1">1 ⭐ Poor</option>
          </select>
        </div>
        <div class="form-group">
          <label>Understanding Level (1–5) *</label>
          <select name="understanding_level" required>
            <option value="">— How well did the student grasp this session? —</option>
            <option value="5">5 — Fully understood</option>
            <option value="4">4 — Mostly understood</option>
            <option value="3">3 — Partially understood</option>
            <option value="2">2 — Struggled</option>
            <option value="1">1 — Did not understand</option>
          </select>
        </div>
        <div class="form-group">
          <label>Topics Student Struggled With <span style="text-transform:none;font-weight:400">(optional, comma-separated)</span></label>
          <input type="text" name="weak_topics" placeholder="e.g. fractions, long division">
          <small style="color:#94a3b8">Each topic is logged so you and the parent can track it over time.</small>
        </div>
        <button class="btn-primary" style="width:100%;border:none;padding:12px">Submit Report</button>
      </form>
    </div>

    <!-- RECENT REPORTS -->
    <div class="panel">
      <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">📂 Recent Reports</h3>
      <?php if (empty($recentReports)): ?>
        <p style="color:#94a3b8">No reports submitted yet.</p>
      <?php else: ?>
      <table>
        <thead><tr><th>Parent</th><th>Attendance</th><th>Understanding</th><th>Duration</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach($recentReports as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['parent_name']); ?></td>
          <td><span class="att-pill <?php echo $r['attendance']; ?>"><?php echo ucfirst($r['attendance']); ?></span></td>
          <td><?php echo $r['understanding_level'] ? (int)$r['understanding_level'] . '/5' : '—'; ?></td>
          <td><?php echo $r['duration_minutes']; ?> min</td>
          <td style="font-size:12px;color:#94a3b8"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
</body></html>
