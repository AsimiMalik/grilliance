<?php
session_start();
require_once __DIR__ . '/../includes/csrf.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit(); }

// support both ?receiver_id= and the older ?to= param used by a couple of older links
$prefill_receiver = 0;
if (isset($_GET['receiver_id'])) $prefill_receiver = (int)$_GET['receiver_id'];
elseif (isset($_GET['to'])) $prefill_receiver = (int)$_GET['to'];
$prefill_booking = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

// optional receiver name lookup
$receiver_name = '';
if ($prefill_receiver) {
    require_once __DIR__ . '/../classes/Database.php';
    $db = new Database(); $conn = $db->connect();
    $stmt = $conn->prepare('SELECT fullname FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$prefill_receiver]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    $receiver_name = $r['fullname'] ?? '';
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>New Message</title>
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/messages.css">
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="page message-page">
    <div class="container" style="max-width:900px">
        <h2>New Message</h2>
        <?php if(!empty($_SESSION['flash_error'])): ?><div class="message-form" style="background:#fff8f9;border-left:4px solid #f5c6cb;margin-bottom:12px;color:#721c24"><?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div><?php endif; ?>

        <div class="form-card" style="margin-top:12px">
            <form method="post" action="../processes/send-message.php" class="message-form-inner">
                <?php echo csrf_field(); ?>
                <?php if ($prefill_receiver): ?>
                    <label for="receiver_display">To</label>
                    <input id="receiver_display" type="text" value="<?= htmlspecialchars($receiver_name ?: ('User #'.$prefill_receiver)) ?>" readonly>
                    <input type="hidden" name="receiver_id" value="<?= $prefill_receiver ?>">
                <?php else: ?>
                    <?php
                    $users = [];
                    try {
                        require_once __DIR__ . '/../classes/Database.php';
                        $db = new Database(); $conn = $db->connect();
                        $stmt = $conn->prepare('SELECT id, fullname, role FROM users WHERE id != ? ORDER BY fullname LIMIT 500');
                        $stmt->execute([(int)$_SESSION['user_id']]);
                        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    } catch (Exception $e) { $users = []; }
                    ?>

                    <?php if (!empty($users)): ?>
                        <label for="receiver_id">To</label>
                        <select id="receiver_id" name="receiver_id" required>
                            <option value="">Select recipient</option>
                            <?php foreach($users as $u): ?>
                                <option value="<?= (int)$u['id'] ?>"><?= htmlspecialchars(($u['fullname'] ?: 'User #'.$u['id']) . (isset($u['role']) ? ' (' . $u['role'] . ')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <label for="receiver_id">To (user id)</label>
                        <input id="receiver_id" type="number" name="receiver_id" value="" placeholder="Enter recipient user ID" required>
                    <?php endif; ?>
                <?php endif; ?>

                <label for="body">Message</label>
                <textarea id="body" name="body" required></textarea>

                <input type="hidden" name="booking_id" value="<?= $prefill_booking ?>">

                <div class="message-actions" style="margin-top:12px">
                    <button class="btn-primary" type="submit">Send Message</button>
                    <a href="inbox.php" class="btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
