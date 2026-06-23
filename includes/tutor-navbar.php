<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$loggedIn = !empty($_SESSION['user_id']);
$unread = 0; $notif_unread = 0;
if ($loggedIn) {
    try {
        require_once __DIR__ . '/../classes/Database.php';
        $db = new Database(); $conn = $db->connect();
        $stmt = $conn->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON m.conversation_id=c.id WHERE (c.participant_1_id=? OR c.participant_2_id=?) AND m.sender_id!=? AND m.is_read=0');
        $stmt->execute([$_SESSION['user_id'],$_SESSION['user_id'],$_SESSION['user_id']]);
        $unread = (int)$stmt->fetchColumn();
        $n = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
        $n->execute([$_SESSION['user_id']]);
        $notif_unread = (int)$n->fetchColumn();
    } catch (Exception $e) { $unread = 0; }
}
$cur = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar" style="padding-top:0!important">
<div class="container nav-container">
    <a href="/brilliance/tutor/tutor-dashboard.php" class="logo">
        <img src="/brilliance/assets/images/logo.png" alt="Brilliance">
        <span>Brilliance</span>
    </a>
    <ul class="nav-links">
        <li><a href="/brilliance/tutor/tutor-dashboard.php" <?php echo $cur==='tutor-dashboard.php'?'style="color:var(--primary)"':''; ?>>Dashboard</a></li>
        <li><a href="/brilliance/tutor/tutor-bookings.php" <?php echo $cur==='tutor-bookings.php'?'style="color:var(--primary)"':''; ?>>Bookings</a></li>
        <li><a href="/brilliance/tutor/tutor-performance.php" <?php echo $cur==='tutor-performance.php'?'style="color:var(--primary)"':''; ?>>Performance</a></li>
        <li><a href="/brilliance/tutor/tutor-goals.php" <?php echo $cur==='tutor-goals.php'?'style="color:var(--primary)"':''; ?>>Goals</a></li>
        <li><a href="/brilliance/messages/inbox.php">Messages<?php if ($unread>0) echo ' <span class="badge">'.htmlspecialchars($unread).'</span>'; ?></a></li>
        <li><a href="/brilliance/notifications.php">Notifications<?php if ($notif_unread>0) echo ' <span class="badge">'.htmlspecialchars($notif_unread).'</span>'; ?></a></li>
    </ul>
    <div class="nav-buttons">
        <a href="/brilliance/tutor/tutor-profile.php" class="btn-outline">Profile</a>
        <a href="/brilliance/auth/logout.php" class="btn-primary">Logout</a>
    </div>
    <button class="nav-toggle" aria-label="Toggle menu">
        <svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
</div>
</nav>
<script>
document.addEventListener('DOMContentLoaded',function(){
    const t=document.querySelector('.nav-toggle'),l=document.querySelector('.nav-links');
    if(!t||!l)return;
    t.addEventListener('click',function(){l.style.display=(l.style.display==='flex'?'none':'flex');});
    document.addEventListener('click',function(e){if(!l.contains(e.target)&&!t.contains(e.target)&&window.innerWidth<=1000)l.style.display='none';});
});
</script>
