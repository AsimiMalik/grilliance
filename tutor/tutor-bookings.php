<?php
session_start();
require_once __DIR__ . '/../includes/csrf.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tutor') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/SessionReport.php';
$db = new Database(); $conn = $db->connect();
$tutor_id = $_SESSION['user_id'];

$filter = trim($_GET['status'] ?? '');
$where  = $filter ? "AND b.status = ?" : "";
$params = $filter ? [$tutor_id, $filter] : [$tutor_id];

$stmt = $conn->prepare("SELECT b.*, s.name AS subject_name, u.fullname AS parent_name, u.email AS parent_email FROM bookings b JOIN subjects s ON b.subject_id=s.id JOIN users u ON b.parent_id=u.id WHERE b.tutor_id=? $where ORDER BY b.session_date DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Counts per status
$cntStmt = $conn->prepare("SELECT status, COUNT(*) as c FROM bookings WHERE tutor_id=? GROUP BY status");
$cntStmt->execute([$tutor_id]);
$counts = $cntStmt->fetchAll(PDO::FETCH_KEY_PAIR);

function statusPill($s) {
    $map = ['pending'=>'sp-pending','accepted'=>'sp-accepted','completed'=>'sp-completed','cancelled'=>'sp-cancelled','declined'=>'sp-declined'];
    return '<span class="status-pill '.($map[$s]??'sp-pending').'">'.ucfirst($s).'</span>';
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Bookings | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
</head>
<body>
<?php include '../includes/tutor-navbar.php'; ?>

<div class="ds-page">

  <!-- Header -->
  <div class="ds-header-row ds-header">
    <div>
      <h1>📅 Bookings & Requests</h1>
      <p>Accept, decline and manage your session requests</p>
    </div>
    <a href="tutor-session-report.php" class="ds-btn ds-btn-primary">+ Session Report</a>
  </div>

  <!-- Alerts -->
  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="ds-alert success">✅ <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="ds-alert error">❌ <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
  <?php endif; ?>

  <!-- Status filter tabs -->
  <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
    <?php
    $tabs = [''=> 'All', 'pending'=>'Pending', 'accepted'=>'Accepted', 'completed'=>'Completed', 'declined'=>'Declined', 'cancelled'=>'Cancelled'];
    foreach ($tabs as $val => $label):
      $active = $filter === $val;
      $cnt = $val === '' ? array_sum($counts) : ($counts[$val] ?? 0);
    ?>
    <a href="?status=<?php echo urlencode($val); ?>"
       style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:20px;font-size:13px;font-weight:600;text-decoration:none;transition:all .15s;
              background:<?php echo $active?'var(--primary)':'#fff'; ?>;
              color:<?php echo $active?'#fff':'#475569'; ?>;
              border:1.5px solid <?php echo $active?'var(--primary)':'var(--border)'; ?>">
      <?php echo $label; ?>
      <?php if ($cnt > 0): ?><span style="background:<?php echo $active?'rgba(255,255,255,.25)':'var(--bg)'; ?>;padding:1px 7px;border-radius:20px;font-size:11px"><?php echo $cnt; ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>

  <div class="ds-card" style="padding:0;overflow:hidden">

    <!-- Desktop table -->
    <table class="ds-table">
      <thead>
        <tr>
          <th style="padding-left:20px">Parent</th>
          <th>Subject</th>
          <th>Session Date</th>
          <th>Status</th>
          <th>Attendance</th>
          <th style="padding-right:20px">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($bookings)): ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8">No bookings found.</td></tr>
      <?php else: foreach ($bookings as $b):
        $rawStatus = strtolower(trim($b['status'] ?? 'pending'));
        // get attendance
        $srObj = new SessionReport($conn);
        $existing = $srObj->getByBooking($b['id']);
        $currentAtt = $existing['attendance'] ?? '';
      ?>
        <tr>
          <td style="padding-left:20px">
            <div style="font-weight:600;color:var(--dark)"><?php echo htmlspecialchars($b['parent_name']); ?></div>
            <div style="font-size:12px;color:#94a3b8"><?php echo htmlspecialchars($b['parent_email']); ?></div>
          </td>
          <td><?php echo htmlspecialchars($b['subject_name']); ?></td>
          <td style="font-size:13px;color:var(--text)"><?php echo date('M j, Y · H:i', strtotime($b['session_date'])); ?></td>
          <td><?php echo statusPill($rawStatus); ?></td>
          <td>
            <?php if (in_array($rawStatus, ['accepted','completed'])): ?>
            <form method="POST" action="../processes/mark-attendance.php" style="display:flex;gap:6px;align-items:center">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
              <select name="attendance" class="att-select">
                <option value="" <?php echo !$currentAtt?'selected':''; ?>>Mark…</option>
                <option value="present" <?php echo $currentAtt==='present'?'selected':''; ?>>Present</option>
                <option value="late"    <?php echo $currentAtt==='late'?'selected':''; ?>>Late</option>
                <option value="absent"  <?php echo $currentAtt==='absent'?'selected':''; ?>>Absent</option>
              </select>
              <button type="submit" class="ds-btn ds-btn-outline ds-btn-sm">Save</button>
            </form>
            <?php elseif ($currentAtt): ?>
              <span class="status-pill <?php echo $currentAtt==='present'?'sp-completed':($currentAtt==='late'?'sp-pending':'sp-declined'); ?>"><?php echo ucfirst($currentAtt); ?></span>
            <?php else: echo '<span style="color:#94a3b8">—</span>'; endif; ?>
          </td>
          <td style="padding-right:20px">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
            <?php if ($rawStatus === 'pending'): ?>
              <form method="POST" action="../processes/update-booking-status.php">
                <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="accept">
                <button class="ds-btn ds-btn-success ds-btn-sm">✓ Accept</button>
              </form>
              <form method="POST" action="../processes/update-booking-status.php">
                <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="decline">
                <button class="ds-btn ds-btn-danger ds-btn-sm">✗ Decline</button>
              </form>
            <?php elseif ($rawStatus === 'accepted'): ?>
              <form method="POST" action="../processes/update-booking-status.php">
                <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="complete">
                <button class="ds-btn ds-btn-primary ds-btn-sm">✓ Complete</button>
              </form>
              <form method="POST" action="../processes/update-booking-status.php">
                <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="cancel">
                <button class="ds-btn ds-btn-outline ds-btn-sm">Cancel</button>
              </form>
            <?php else: ?>
              <span style="font-size:12px;color:#94a3b8">No actions</span>
            <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>

    <!-- Mobile cards -->
    <?php foreach ($bookings as $b):
      $rawStatus = strtolower(trim($b['status'] ?? 'pending'));
    ?>
    <div class="bk-card" style="display:block">
      <div class="bk-card-top">
        <div>
          <div class="bk-card-name"><?php echo htmlspecialchars($b['parent_name']); ?></div>
          <div class="bk-card-email"><?php echo htmlspecialchars($b['parent_email']); ?></div>
        </div>
        <?php echo statusPill($rawStatus); ?>
      </div>
      <div class="bk-card-meta">
        <div class="bk-meta-item">📚 <strong><?php echo htmlspecialchars($b['subject_name']); ?></strong></div>
        <div class="bk-meta-item">🗓 <?php echo date('M j, Y H:i', strtotime($b['session_date'])); ?></div>
      </div>
      <div class="bk-card-actions">
        <?php if ($rawStatus === 'pending'): ?>
          <form method="POST" action="../processes/update-booking-status.php">
            <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="accept">
            <button class="ds-btn ds-btn-success ds-btn-sm">✓ Accept</button>
          </form>
          <form method="POST" action="../processes/update-booking-status.php">
            <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="decline">
            <button class="ds-btn ds-btn-danger ds-btn-sm">✗ Decline</button>
          </form>
        <?php elseif ($rawStatus === 'accepted'): ?>
          <form method="POST" action="../processes/update-booking-status.php">
            <?php echo csrf_field(); ?><input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>"><input type="hidden" name="action" value="complete">
            <button class="ds-btn ds-btn-primary ds-btn-sm">Mark Complete</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($bookings)): ?>
      <div style="display:none" class="bk-card"><p style="color:#94a3b8">No bookings yet.</p></div>
    <?php endif; ?>

  </div><!-- /ds-card -->

  <div style="color:#64748b;font-size:13px">Showing <?php echo count($bookings); ?> booking(s)</div>
</div>
</body></html>
