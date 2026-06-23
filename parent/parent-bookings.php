<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') { header('Location: ../auth/login.php'); exit(); }
require_once '../classes/Database.php';
require_once '../includes/csrf.php';
$db = new Database(); $conn = $db->connect();
$parent_id = $_SESSION['user_id'];

$filter = trim($_GET['status'] ?? '');
$where  = $filter ? "AND b.status=?" : "";
$params = $filter ? [$parent_id, $filter] : [$parent_id];

$stmt = $conn->prepare("SELECT b.*, u.fullname AS tutor_name, u.email AS tutor_email, s.name AS subject_name FROM bookings b JOIN users u ON b.tutor_id=u.id JOIN subjects s ON b.subject_id=s.id WHERE b.parent_id=? $where ORDER BY b.session_date DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cntStmt = $conn->prepare("SELECT status, COUNT(*) FROM bookings WHERE parent_id=? GROUP BY status");
$cntStmt->execute([$parent_id]);
$counts = $cntStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Check if parent already reviewed a booking
function hasReview($conn, $parent_id, $booking_id) {
    $s = $conn->prepare("SELECT id FROM reviews WHERE reviewer_id=? AND booking_id=? LIMIT 1");
    $s->execute([$parent_id, $booking_id]);
    return (bool)$s->fetchColumn();
}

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
<?php include '../includes/parent-navbar.php'; ?>

<div class="ds-page">

  <div class="ds-header-row ds-header">
    <div>
      <h1>📅 My Bookings</h1>
      <p>Track and manage your tutoring sessions</p>
    </div>
    <a href="/brilliance/view-tutors.php" class="ds-btn ds-btn-primary">+ Book a Tutor</a>
  </div>

  <?php if (!empty($_SESSION['success'])): ?>
    <div class="ds-alert success">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['error'])): ?>
    <div class="ds-alert error">❌ <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <!-- Status tabs -->
  <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
    <?php
    $tabs = [''=> 'All', 'pending'=>'Pending', 'accepted'=>'Accepted', 'completed'=>'Completed', 'cancelled'=>'Cancelled'];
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
          <th style="padding-left:20px">Tutor</th>
          <th>Subject</th>
          <th>Session Date</th>
          <th>Booked</th>
          <th>Status</th>
          <th style="padding-right:20px">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($bookings)): ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8">No bookings yet. <a href="/brilliance/view-tutors.php" style="color:var(--primary)">Find a tutor →</a></td></tr>
      <?php else: foreach ($bookings as $b):
        $rawStatus = strtolower(trim($b['status'] ?? 'pending'));
        $reviewed = $rawStatus === 'completed' ? hasReview($conn, $parent_id, $b['id']) : false;
      ?>
        <tr>
          <td style="padding-left:20px">
            <div style="font-weight:600;color:var(--dark)"><?php echo htmlspecialchars($b['tutor_name']); ?></div>
            <div style="font-size:12px;color:#94a3b8"><?php echo htmlspecialchars($b['tutor_email']); ?></div>
          </td>
          <td><?php echo htmlspecialchars($b['subject_name']); ?></td>
          <td style="font-size:13px;color:var(--text)"><?php echo date('M j, Y · H:i', strtotime($b['session_date'])); ?></td>
          <td style="font-size:12px;color:#94a3b8"><?php echo date('M j, Y', strtotime($b['created_at'])); ?></td>
          <td><?php echo statusPill($rawStatus); ?></td>
          <td style="padding-right:20px">
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
              <?php if ($rawStatus === 'pending'): ?>
                <form method="POST" action="../processes/process-booking.php" onsubmit="return confirm('Cancel this booking?')">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                  <input type="hidden" name="action" value="cancel">
                  <button class="ds-btn ds-btn-outline ds-btn-sm">Cancel</button>
                </form>
              <?php elseif ($rawStatus === 'completed' && !$reviewed): ?>
                <a href="/brilliance/reviews/submit_review.php?booking_id=<?php echo $b['id']; ?>&tutor_id=<?php echo $b['tutor_id']; ?>" class="ds-btn ds-btn-amber ds-btn-sm">⭐ Review</a>
              <?php elseif ($rawStatus === 'completed' && $reviewed): ?>
                <span style="font-size:12px;color:#10b981;font-weight:600">✓ Reviewed</span>
              <?php else: ?>
                <span style="font-size:12px;color:#94a3b8">—</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>

    <!-- Mobile cards -->
    <?php if (empty($bookings)): ?>
      <div class="bk-card" style="display:block"><p style="color:#94a3b8;text-align:center">No bookings yet. <a href="/brilliance/view-tutors.php" style="color:var(--primary)">Find a tutor →</a></p></div>
    <?php else: foreach ($bookings as $b):
      $rawStatus = strtolower(trim($b['status'] ?? 'pending'));
      $reviewed  = $rawStatus === 'completed' ? hasReview($conn, $parent_id, $b['id']) : false;
    ?>
    <div class="bk-card" style="display:block">
      <div class="bk-card-top">
        <div>
          <div class="bk-card-name"><?php echo htmlspecialchars($b['tutor_name']); ?></div>
          <div class="bk-card-email"><?php echo htmlspecialchars($b['tutor_email']); ?></div>
        </div>
        <?php echo statusPill($rawStatus); ?>
      </div>
      <div class="bk-card-meta">
        <div class="bk-meta-item">📚 <strong><?php echo htmlspecialchars($b['subject_name']); ?></strong></div>
        <div class="bk-meta-item">🗓 <?php echo date('M j, Y · H:i', strtotime($b['session_date'])); ?></div>
      </div>
      <div class="bk-card-actions">
        <?php if ($rawStatus === 'pending'): ?>
          <form method="POST" action="../processes/process-booking.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
            <input type="hidden" name="action" value="cancel">
            <button class="ds-btn ds-btn-outline ds-btn-sm">Cancel</button>
          </form>
        <?php elseif ($rawStatus === 'completed' && !$reviewed): ?>
          <a href="/brilliance/reviews/submit_review.php?booking_id=<?php echo $b['id']; ?>&tutor_id=<?php echo $b['tutor_id']; ?>" class="ds-btn ds-btn-amber ds-btn-sm">⭐ Leave Review</a>
        <?php elseif ($rawStatus === 'completed'): ?>
          <span style="font-size:12px;color:#10b981;font-weight:600">✓ Reviewed</span>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; endif; ?>

  </div>

  <div style="color:#64748b;font-size:13px">Showing <?php echo count($bookings); ?> booking(s)</div>
</div>
</body></html>
