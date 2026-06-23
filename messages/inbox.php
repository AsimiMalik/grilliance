<?php
session_start();
require_once __DIR__ . '/../includes/csrf.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit(); }
require_once __DIR__ . '/../classes/Message.php';
$msg = new Message();
$conversations = $msg->getConversations((int)$_SESSION['user_id']);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Messages</title>
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/messages.css">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="page message-page">
    <div class="container" style="max-width:1000px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px">
            <div>
                <h2 style="margin:0">Messages</h2>
                <div style="color:var(--text);font-size:14px">Your conversations with tutors and parents</div>
            </div>
            <a class="btn-primary" href="compose.php">New Message</a>
        </div>

        <?php if(!empty($_SESSION['flash_success'])): ?>
            <div style="background:#e6ffed;padding:10px;border-radius:6px;color:#155724;margin-bottom:12px"><?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>
        <?php if(!empty($_SESSION['flash_error'])): ?>
            <div style="background:#fff8f9;border-left:4px solid #f5c6cb;padding:10px;border-radius:6px;color:#721c24;margin-bottom:12px"><?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>

        <?php if (empty($conversations)): ?>
            <p>No conversations yet. Start one with the "New Message" button above.</p>
        <?php else: ?>
            <div class="message-list">
                <?php foreach($conversations as $c): ?>
                    <a class="message-card message-row" style="text-decoration:none;color:inherit" href="chat.php?user=<?= (int)$c['other_id'] ?>">
                        <?php if (!empty($c['other_pic'])): ?>
                            <img src="/brilliance/uploads/<?= htmlspecialchars($c['other_pic']) ?>" alt="avatar" class="message-avatar">
                        <?php else: ?>
                            <img src="/brilliance/assets/images/logo.png" alt="avatar" class="message-avatar">
                        <?php endif; ?>

                        <div class="message-meta" style="flex:1">
                            <div style="display:flex;justify-content:space-between;align-items:start;gap:12px">
                                <div>
                                    <div class="message-subject"><?= htmlspecialchars($c['other_name'] ?: 'User') ?>
                                        <?php if (!empty($c['other_role'])): ?>
                                            <span style="color:#8891a6;font-weight:400;font-size:12px;text-transform:capitalize">· <?= htmlspecialchars($c['other_role']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="text-align:right;color:#8891a6;font-size:13px">
                                    <?= $c['last_at'] ? htmlspecialchars($c['last_at']) : '' ?>
                                    <?php if ((int)$c['unread_count'] > 0): ?>
                                        <div class="unread-badge" style="margin-top:6px;display:inline-block;"><?= (int)$c['unread_count'] ?> new</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="message-snippet" style="margin-top:8px">
                                <?php if ($c['last_body'] !== null): ?>
                                    <?= ((int)$c['last_sender_id'] === (int)$_SESSION['user_id'] ? '<strong>You:</strong> ' : '') . htmlspecialchars(mb_strimwidth(strip_tags($c['last_body']),0,160,'...')) ?>
                                <?php else: ?>
                                    <em style="color:#8891a6">No messages yet</em>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
