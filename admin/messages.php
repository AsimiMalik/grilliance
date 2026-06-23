<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/csrf.php';
$db = new Database(); $conn = $db->connect();

$admin_id = $_SESSION['user_id'];
$success = $error = '';

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!verify_csrf($_POST['_csrf'] ?? '')) { $error = 'Invalid CSRF'; }
    else {
        $subject    = trim($_POST['subject'] ?? '');
        $body       = trim($_POST['body'] ?? '');
        $recipient  = (int)($_POST['recipient_user_id'] ?? 0);
        $rec_role   = trim($_POST['recipient_role'] ?? '');

        if (!$body) { $error = 'Message body is required.'; }
        else {
            // Broadcast to role OR specific user
            if ($rec_role && !$recipient) {
                // send to all users with that role
                $users = $conn->prepare("SELECT id FROM users WHERE role=? AND is_active=1");
                $users->execute([$rec_role]);
                $targets = $users->fetchAll(PDO::FETCH_COLUMN);
                foreach ($targets as $tid) {
                    $conn->prepare("INSERT INTO admin_messages (admin_user_id,recipient_user_id,recipient_role,subject,body) VALUES (?,?,?,?,?)")->execute([$admin_id,$tid,$rec_role,$subject,$body]);
                    // create notification
                    try { $conn->prepare("INSERT INTO notifications (user_id,type,title,message) VALUES (?,'admin_message',?,?)")->execute([$tid,$subject?:"New Admin Message",$body]); } catch(Exception $e) {}
                }
                $success = 'Message sent to all ' . ucfirst($rec_role) . 's.';
            } elseif ($recipient) {
                $conn->prepare("INSERT INTO admin_messages (admin_user_id,recipient_user_id,recipient_role,subject,body) VALUES (?,?,?,?,?)")->execute([$admin_id,$recipient,$rec_role?:null,$subject,$body]);
                try { $conn->prepare("INSERT INTO notifications (user_id,type,title,message) VALUES (?,'admin_message',?,?)")->execute([$recipient,$subject?:"New Admin Message",$body]); } catch(Exception $e) {}
                // Audit
                try { $conn->prepare("INSERT INTO admin_audit (admin_user_id,action,target_user_id,details) VALUES (?,?,?,?)")->execute([$admin_id,'send_admin_message',$recipient,json_encode(['role'=>$rec_role,'subject'=>$subject,'message_id'=>null])]); } catch(Exception $e) {}
                $success = 'Message sent.';
            } else {
                $error = 'Select a recipient user or role.';
            }
        }
    }
}

// Load sent messages
$sent = $conn->prepare("SELECT am.*, u.fullname AS admin_name, ru.fullname AS recipient_name FROM admin_messages am JOIN users u ON am.admin_user_id=u.id LEFT JOIN users ru ON am.recipient_user_id=ru.id ORDER BY am.created_at DESC LIMIT 50");
$sent->execute();
$messages = $sent->fetchAll(PDO::FETCH_ASSOC);

// All users for recipient dropdown
$allUsers = $conn->query("SELECT id,fullname,role FROM users ORDER BY fullname")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages | Admin — Brilliance</title>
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
.grid2{display:grid;grid-template-columns:380px 1fr;gap:20px;align-items:start}
.panel{background:#fff;border-radius:14px;padding:22px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #e2e8f0}
.form-group{margin-bottom:14px}
.form-group label{display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;font-family:Poppins,sans-serif;color:#0f172a}
.form-group textarea{height:120px;resize:vertical}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:10px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;border-bottom:2px solid #f1f5f9}
td{padding:11px 10px;border-bottom:1px solid #f8fafc;color:#374151;vertical-align:top}
.alert-success{background:#d1fae5;color:#065f46;padding:12px 18px;border-radius:8px;margin-bottom:16px}
.alert-error{background:#fee2e2;color:#991b1b;padding:12px 18px;border-radius:8px;margin-bottom:16px}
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
    <a href="leaderboard.php">🏆 Leaderboard</a>
    <a href="bookings.php">📅 Bookings</a>
    <a href="reviews.php">⭐ Reviews</a>
    <a href="messages.php" class="active">✉️ Messages</a>
    <div class="section-label">Logs</div>
    <a href="audit.php">🔍 Audit Logs</a>
  </nav>
  <div class="sidebar-footer"><a href="/brilliance/auth/logout.php">🚪 Logout</a></div>
</div>
<div class="main-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
    <h1 style="font-size:22px;font-weight:700;color:#0f172a">✉️ Admin Messages</h1>
    <a href="dashboard.php" class="btn-outline" style="font-size:13px">← Dashboard</a>
  </div>

  <?php if ($success): ?><div class="alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <div class="grid2">
    <!-- COMPOSE -->
    <div class="panel">
      <h3 style="margin-bottom:18px;font-size:15px;font-weight:700">📝 Compose Message</h3>
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="form-group">
          <label>Send To (Specific User)</label>
          <select name="recipient_user_id">
            <option value="">— Select user (optional) —</option>
            <?php foreach($allUsers as $u): ?>
            <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['fullname']); ?> (<?php echo $u['role']; ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>OR Broadcast to Role</label>
          <select name="recipient_role">
            <option value="">— Select role (optional) —</option>
            <option value="tutor">All Tutors</option>
            <option value="parent">All Parents</option>
          </select>
        </div>
        <div class="form-group">
          <label>Subject</label>
          <input type="text" name="subject" placeholder="Message subject…">
        </div>
        <div class="form-group">
          <label>Body *</label>
          <textarea name="body" placeholder="Write your message…" required></textarea>
        </div>
        <button class="btn-primary" name="send_message" value="1" style="width:100%;border:none;padding:12px">Send Message</button>
      </form>
    </div>

    <!-- SENT LOG -->
    <div class="panel">
      <h3 style="margin-bottom:16px;font-size:15px;font-weight:700">📬 Sent Messages</h3>
      <?php if (empty($messages)): ?>
        <p style="color:#94a3b8;text-align:center;padding:20px">No messages sent yet.</p>
      <?php else: ?>
      <table>
        <thead><tr><th>To</th><th>Subject</th><th>Preview</th><th>Sent</th></tr></thead>
        <tbody>
        <?php foreach($messages as $m): ?>
        <tr>
          <td><?php echo htmlspecialchars($m['recipient_name'] ?? ('All '.ucfirst($m['recipient_role']??'').'s')); ?></td>
          <td><?php echo htmlspecialchars($m['subject']?:'(no subject)'); ?></td>
          <td style="color:#64748b"><?php echo htmlspecialchars(substr($m['body'],0,80)).(strlen($m['body'])>80?'…':''); ?></td>
          <td style="font-size:12px;color:#94a3b8"><?php echo date('M j H:i', strtotime($m['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
</body></html>
