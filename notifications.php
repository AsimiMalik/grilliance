<?php
session_start();
require_once __DIR__ . '/classes/Database.php';
if (!isset($_SESSION['user_id'])) { header('Location: auth/login.php'); exit(); }
$db = new Database(); $conn = $db->connect();
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'parent';

if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $conn->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?')->execute([(int)$_GET['mark_read'], $uid]);
    header('Location: notifications.php'); exit();
}
if (isset($_GET['mark_all'])) {
    $conn->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);
    header('Location: notifications.php'); exit();
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $conn->prepare('DELETE FROM notifications WHERE id=? AND user_id=?')->execute([(int)$_GET['delete'], $uid]);
    header('Location: notifications.php'); exit();
}

$stmt = $conn->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC');
$stmt->execute([$uid]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$unread = count(array_filter($notes, fn($n) => !$n['is_read']));

// Notification type icons
$typeIcons = [
    'session_report'   => '📋',
    'booking'          => '📅',
    'admin_message'    => '📣',
    'stagnation_alert' => '⚠️',
    'learning_goal'    => '🎯',
    'review'           => '⭐',
    'system'           => '🔔',
];

$navInclude = $role === 'tutor' ? 'includes/tutor-navbar.php' : ($role === 'admin' ? 'includes/navbar.php' : 'includes/parent-navbar.php');
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notifications | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
<style>
.notif-wrap  { max-width:760px; margin:0 auto; padding:32px 24px 60px; }
.notif-top   { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.notif-top h1 { font-size:22px; font-weight:700; color:var(--dark); display:flex; align-items:center; gap:10px; }
.unread-badge {
  background:var(--primary); color:#fff;
  font-size:12px; font-weight:700;
  padding:3px 10px; border-radius:20px;
}
.notif-item {
  display:flex; gap:14px; align-items:flex-start;
  padding:16px 18px;
  border-radius:14px;
  border:1.5px solid var(--border);
  background:#fff;
  margin-bottom:10px;
  box-shadow:0 2px 8px rgba(0,0,0,.04);
  transition:border-color .15s, box-shadow .15s;
}
.notif-item.unread {
  border-color:#bfdbfe;
  background:#eff6ff;
}
.notif-item:hover { box-shadow:0 4px 16px rgba(0,0,0,.08); }
.notif-icon {
  width:42px; height:42px; border-radius:50%;
  background:var(--bg); display:flex; align-items:center; justify-content:center;
  font-size:20px; flex-shrink:0;
}
.notif-item.unread .notif-icon { background:#dbeafe; }
.notif-body  { flex:1; }
.notif-title { font-size:14px; font-weight:700; color:var(--dark); margin-bottom:3px; }
.notif-msg   { font-size:13px; color:var(--text); line-height:1.6; }
.notif-meta  { font-size:11px; color:#94a3b8; margin-top:5px; display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.notif-actions { display:flex; gap:8px; flex-shrink:0; }
.notif-btn {
  padding:5px 12px; border-radius:7px; font-size:12px;
  font-weight:600; font-family:'Poppins',sans-serif;
  border:none; cursor:pointer; text-decoration:none; display:inline-block;
  transition:all .15s;
}
.notif-btn.read-btn  { background:#dbeafe; color:#1d4ed8; }
.notif-btn.read-btn:hover  { background:#bfdbfe; }
.notif-btn.del-btn   { background:#fee2e2; color:#991b1b; }
.notif-btn.del-btn:hover   { background:#fca5a5; }
.empty-state {
  text-align:center; padding:60px 20px; color:#94a3b8;
}
.empty-state .icon { font-size:52px; margin-bottom:14px; }
.empty-state p { font-size:15px; }
</style>
</head><body>
<?php include $navInclude; ?>

<div class="notif-wrap">
  <div class="notif-top">
    <h1>
      🔔 Notifications
      <?php if ($unread > 0): ?><span class="unread-badge"><?php echo $unread; ?> new</span><?php endif; ?>
    </h1>
    <div style="display:flex;gap:10px">
      <?php if ($unread > 0): ?>
        <a href="notifications.php?mark_all=1" class="ds-btn ds-btn-outline ds-btn-sm">✓ Mark all read</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($notes)): ?>
    <div class="empty-state">
      <div class="icon">🔕</div>
      <p>No notifications yet. You're all caught up!</p>
    </div>
  <?php else: foreach ($notes as $n):
    $icon = $typeIcons[$n['type'] ?? 'system'] ?? '🔔';
    $isUnread = !(bool)$n['is_read'];
  ?>
    <div class="notif-item <?php echo $isUnread ? 'unread' : ''; ?>">
      <div class="notif-icon"><?php echo $icon; ?></div>
      <div class="notif-body">
        <?php if (!empty($n['title'])): ?>
          <div class="notif-title"><?php echo htmlspecialchars($n['title']); ?></div>
        <?php endif; ?>
        <div class="notif-msg"><?php echo htmlspecialchars($n['message'] ?? ''); ?></div>
        <div class="notif-meta">
          <span><?php echo date('M j, Y · H:i', strtotime($n['created_at'])); ?></span>
          <?php if ($isUnread): ?><span style="color:#2563eb;font-weight:700">● Unread</span><?php endif; ?>
        </div>
      </div>
      <div class="notif-actions">
        <?php if ($isUnread): ?>
          <a href="notifications.php?mark_read=<?php echo (int)$n['id']; ?>" class="notif-btn read-btn">Read</a>
        <?php endif; ?>
        <a href="notifications.php?delete=<?php echo (int)$n['id']; ?>" class="notif-btn del-btn" onclick="return confirm('Delete this notification?')">✕</a>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>
</body></html>
