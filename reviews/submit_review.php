<?php
session_start();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../classes/Database.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit(); }

$db = new Database(); $conn = $db->connect();
$reviewee_id = (int)($_GET['tutor_id'] ?? 0);
$booking_id  = (int)($_GET['booking_id'] ?? 0);

// Load tutor name
$tutor = null;
if ($reviewee_id) {
    $t = $conn->prepare("SELECT u.fullname, tp.profile_pic, tp.rating_avg, tp.total_reviews FROM users u LEFT JOIN tutor_profile tp ON u.id=tp.user_id WHERE u.id=? LIMIT 1");
    $t->execute([$reviewee_id]);
    $tutor = $t->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Leave a Review | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
<style>
.rev-wrap { max-width:620px; margin:0 auto; padding:32px 24px 60px; }

/* Tutor card */
.tutor-card-mini {
  display:flex; align-items:center; gap:16px;
  background:#fff; border:1px solid var(--border);
  border-radius:14px; padding:18px 20px; margin-bottom:22px;
  box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.tutor-mini-avatar {
  width:56px; height:56px; border-radius:50%;
  object-fit:cover; border:2px solid var(--border); flex-shrink:0;
}
.tutor-mini-placeholder {
  width:56px; height:56px; border-radius:50%;
  background:var(--bg); display:flex; align-items:center;
  justify-content:center; font-size:24px; flex-shrink:0;
}

/* Star rating */
.star-row { display:flex; flex-direction:row-reverse; justify-content:flex-end; gap:6px; margin:8px 0 4px; }
.star-row input { display:none; }
.star-row label {
  font-size:38px; color:#e2e8f0; cursor:pointer;
  transition:color .1s; line-height:1;
}
.star-row label:hover,
.star-row label:hover ~ label,
.star-row input:checked ~ label { color:#f59e0b; }

.star-hint { font-size:12px; color:#94a3b8; min-height:18px; margin-top:2px; }

/* Form fields */
.rv-field { margin-bottom:16px; }
.rv-label { font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.5px; display:block; margin-bottom:7px; }
.rv-input, .rv-textarea {
  width:100%; padding:11px 14px;
  border:1.5px solid var(--border); border-radius:10px;
  font-size:14px; font-family:'Poppins',sans-serif;
  color:var(--dark); background:#fff; outline:none;
  transition:.15s; box-sizing:border-box;
}
.rv-input:focus, .rv-textarea:focus {
  border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,.08);
}
.rv-textarea { min-height:130px; resize:vertical; }
</style>
</head><body>
<?php include '../includes/parent-navbar.php'; ?>

<div class="rev-wrap">
  <div class="ds-header">
    <h1>⭐ Leave a Review</h1>
    <p>Your honest feedback helps other parents choose the right tutor</p>
  </div>

  <?php if (!empty($_SESSION['error'])): ?><div class="ds-alert error" style="margin-bottom:16px">❌ <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

  <!-- Tutor being reviewed -->
  <?php if ($tutor): ?>
  <div class="tutor-card-mini">
    <?php if (!empty($tutor['profile_pic'])): ?>
      <img src="/brilliance/uploads/<?php echo htmlspecialchars($tutor['profile_pic']); ?>" class="tutor-mini-avatar" alt="">
    <?php else: ?>
      <div class="tutor-mini-placeholder">👤</div>
    <?php endif; ?>
    <div>
      <div style="font-size:16px;font-weight:700;color:var(--dark)"><?php echo htmlspecialchars($tutor['fullname']); ?></div>
      <div style="font-size:13px;color:#94a3b8;margin-top:2px">
        ⭐ <?php echo number_format((float)($tutor['rating_avg']??0),1); ?> avg ·
        <?php echo (int)($tutor['total_reviews']??0); ?> reviews
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="ds-card">
    <form method="POST" action="../processes/submit-review.php">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="reviewee_id" value="<?php echo $reviewee_id; ?>">
      <?php if ($booking_id): ?><input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>"><?php endif; ?>

      <!-- Star rating -->
      <div class="rv-field">
        <label class="rv-label">Your Rating *</label>
        <div class="star-row" role="radiogroup" aria-label="Rating">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" <?php echo $i===5?'checked':''; ?>>
            <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> star<?php echo $i>1?'s':''; ?>">★</label>
          <?php endfor; ?>
        </div>
        <div class="star-hint" id="starHint">5 stars — Excellent</div>
      </div>

      <!-- Title -->
      <div class="rv-field">
        <label class="rv-label" for="rev_title">Title <span style="font-weight:400;text-transform:none;color:#94a3b8">(optional)</span></label>
        <input class="rv-input" type="text" name="title" id="rev_title" placeholder="e.g. Amazing tutor, very patient!">
      </div>

      <!-- Body -->
      <div class="rv-field">
        <label class="rv-label" for="rev_body">Your Review *</label>
        <textarea class="rv-textarea" name="body" id="rev_body" required placeholder="Share your experience — how was the tutor's teaching, communication, punctuality?"></textarea>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:6px">
        <button type="submit" class="ds-btn ds-btn-primary">Submit Review</button>
        <a href="../parent/parent-bookings.php" class="ds-btn ds-btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
const hints = {5:'5 stars — Excellent',4:'4 stars — Good',3:'3 stars — Average',2:'2 stars — Below Average',1:'1 star — Poor'};
document.querySelectorAll('.star-row input').forEach(function(inp){
  inp.addEventListener('change', function(){
    document.getElementById('starHint').textContent = hints[parseInt(this.value)] || '';
  });
});
</script>
</body></html>
