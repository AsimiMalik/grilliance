<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'tutor') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
$tutor_id = $_SESSION['user_id'];

// Students this tutor has worked with (for the "add weakness" picker)
$stuStmt = $conn->prepare("SELECT DISTINCT u.id, u.fullname FROM bookings b JOIN users u ON b.parent_id = u.id WHERE b.tutor_id = ? ORDER BY u.fullname");
$stuStmt->execute([$tutor_id]);
$students = $stuStmt->fetchAll(PDO::FETCH_ASSOC);

// Subjects this tutor teaches
$subStmt = $conn->prepare("SELECT s.id, s.name FROM tutor_subjects ts JOIN subjects s ON ts.subject_id = s.id WHERE ts.tutor_id = ? ORDER BY s.name");
$subStmt->execute([$tutor_id]);
$subjects = $subStmt->fetchAll(PDO::FETCH_ASSOC);

// All weaknesses flagged by this tutor
$wkStmt = $conn->prepare("
    SELECT w.*, u.fullname AS student_name, s.name AS subject_name
    FROM weaknesses w
    JOIN users u ON w.student_id = u.id
    LEFT JOIN subjects s ON w.subject_id = s.id
    WHERE w.tutor_id = ?
    ORDER BY (w.status='active') DESC, w.created_at DESC
");
$wkStmt->execute([$tutor_id]);
$weaknesses = $wkStmt->fetchAll(PDO::FETCH_ASSOC);

$activeCount = count(array_filter($weaknesses, fn($w) => $w['status'] === 'active'));
$improvingCount = count(array_filter($weaknesses, fn($w) => $w['status'] === 'improving'));
$resolvedCount = count(array_filter($weaknesses, fn($w) => $w['status'] === 'resolved'));
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Weaknesses Tracker | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<style>
.page-wrap{max-width:1000px;margin:0 auto;padding:140px 20px 40px}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-bottom:20px}
.form-group{margin-bottom:14px}
.form-group label{display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;font-family:Poppins,sans-serif;color:#0f172a}
.stats-row{display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap}
.mini-stat{flex:1;min-width:140px;background:#fff;border-radius:12px;padding:16px;border:1px solid #e2e8f0;text-align:center}
.mini-stat .num{font-size:24px;font-weight:700}
.mini-stat .lbl{font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.5px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:10px 8px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:middle}
.status-pill{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;text-transform:capitalize}
.status-pill.active{background:#fee2e2;color:#991b1b}
.status-pill.improving{background:#fef3c7;color:#92400e}
.status-pill.resolved{background:#d1fae5;color:#065f46}
.status-form select{padding:5px 8px;border:1px solid #e2e8f0;border-radius:6px;font-size:12px}
</style>
</head><body>
<?php include '../includes/tutor-navbar.php'; ?>
<div class="page-wrap">
  <h2 style="font-size:22px;font-weight:700;color:#0f172a;margin-bottom:22px">🧩 Weaknesses Tracker</h2>

  <?php if (!empty($_SESSION['success'])): ?><div style="background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:16px"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?><div style="background:#fee2e2;color:#991b1b;padding:12px 18px;border-radius:8px;margin-bottom:16px"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

  <div class="stats-row">
    <div class="mini-stat"><div class="num" style="color:#ef4444"><?php echo $activeCount; ?></div><div class="lbl">Active</div></div>
    <div class="mini-stat"><div class="num" style="color:#f59e0b"><?php echo $improvingCount; ?></div><div class="lbl">Improving</div></div>
    <div class="mini-stat"><div class="num" style="color:#10b981"><?php echo $resolvedCount; ?></div><div class="lbl">Resolved</div></div>
  </div>

  <div class="panel">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">➕ Flag a New Weakness</h3>
    <form action="/brilliance/processes/weakness-actions.php" method="post">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="do" value="create">
      <div class="form-group">
        <label>Student *</label>
        <select name="student_id" required>
          <option value="">— Select student —</option>
          <?php foreach($students as $s): ?>
            <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['fullname']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Subject</label>
        <select name="subject_id">
          <option value="">— None —</option>
          <?php foreach($subjects as $s): ?>
            <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Topic *</label>
        <input type="text" name="topic" placeholder="e.g. fractions, essay structure" required>
      </div>
      <div class="form-group">
        <label>Notes</label>
        <textarea name="notes" rows="2" placeholder="Optional detail"></textarea>
      </div>
      <button class="btn-primary" style="border:none;padding:10px 20px">Flag Weakness</button>
    </form>
  </div>

  <div class="panel">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">📋 All Flagged Weaknesses</h3>
    <?php if (empty($weaknesses)): ?>
      <p style="color:#94a3b8">No weaknesses flagged yet — they'll also appear automatically when you note them on a session report.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>Student</th><th>Subject</th><th>Topic</th><th>Status</th><th>Flagged</th><th>Update</th></tr></thead>
      <tbody>
      <?php foreach($weaknesses as $w): ?>
        <tr>
          <td><?php echo htmlspecialchars($w['student_name']); ?></td>
          <td><?php echo htmlspecialchars($w['subject_name'] ?: '—'); ?></td>
          <td><?php echo htmlspecialchars($w['topic']); ?><?php if ($w['notes']): ?><div style="font-size:12px;color:#94a3b8"><?php echo htmlspecialchars($w['notes']); ?></div><?php endif; ?></td>
          <td><span class="status-pill <?php echo $w['status']; ?>"><?php echo $w['status']; ?></span></td>
          <td style="font-size:12px;color:#94a3b8"><?php echo date('M j, Y', strtotime($w['created_at'])); ?></td>
          <td>
            <form class="status-form" action="/brilliance/processes/weakness-actions.php" method="post" style="display:flex;gap:6px">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="do" value="update_status">
              <input type="hidden" name="id" value="<?php echo (int)$w['id']; ?>">
              <select name="status" onchange="this.form.submit()">
                <option value="active" <?php echo $w['status']==='active'?'selected':''; ?>>Active</option>
                <option value="improving" <?php echo $w['status']==='improving'?'selected':''; ?>>Improving</option>
                <option value="resolved" <?php echo $w['status']==='resolved'?'selected':''; ?>>Resolved</option>
              </select>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
</body></html>
