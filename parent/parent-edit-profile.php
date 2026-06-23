<?php
require_once __DIR__ . '/../processes/parent-edit-profile-processes.php';
require_once __DIR__ . '/../includes/csrf.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit Profile | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/style.css">
<link rel="stylesheet" href="/brilliance/assets/css/dashboard-shared.css">
<style>
.ep-wrap { max-width:760px; margin:0 auto; padding:32px 24px 60px; }
.ep-hero {
  background:linear-gradient(135deg,#0f172a,#1e3a8a);
  border-radius:20px; padding:28px 30px;
  display:flex; align-items:center; gap:24px;
  margin-bottom:26px; flex-wrap:wrap;
}
.ep-avatar-ring { position:relative; flex-shrink:0; cursor:pointer; }
.ep-avatar {
  width:96px; height:96px; border-radius:50%;
  object-fit:cover; border:3px solid rgba(255,255,255,.4); display:block;
}
.ep-avatar-placeholder {
  width:96px; height:96px; border-radius:50%;
  background:rgba(255,255,255,.15);
  display:flex; align-items:center; justify-content:center;
  font-size:36px; border:3px solid rgba(255,255,255,.3);
}
.ep-avatar-overlay {
  position:absolute; inset:0; border-radius:50%;
  background:rgba(0,0,0,.45);
  display:flex; align-items:center; justify-content:center;
  opacity:0; transition:.18s; font-size:20px; color:#fff;
}
.ep-avatar-ring:hover .ep-avatar-overlay { opacity:1; }
.ep-hero-info h2 { color:#fff; font-size:20px; font-weight:700; margin-bottom:4px; }
.ep-hero-info p  { color:rgba(255,255,255,.65); font-size:13px; }
.ep-section {
  background:#fff; border-radius:16px;
  border:1px solid var(--border);
  box-shadow:0 2px 10px rgba(0,0,0,.05);
  padding:24px 26px; margin-bottom:18px;
}
.ep-section-title {
  font-size:14px; font-weight:700; color:var(--dark);
  margin-bottom:18px; display:flex; align-items:center; gap:8px;
  padding-bottom:12px; border-bottom:1px solid var(--bg);
}
.ep-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.ep-full { grid-column:1/-1; }
.ep-field { display:flex; flex-direction:column; gap:6px; }
.ep-label {
  font-size:12px; font-weight:700; color:#64748b;
  text-transform:uppercase; letter-spacing:.5px;
}
.ep-input, .ep-textarea {
  padding:11px 14px; border:1.5px solid var(--border);
  border-radius:10px; font-size:14px; font-family:'Poppins',sans-serif;
  color:var(--dark); background:#fff; outline:none;
  transition:.15s; width:100%; box-sizing:border-box;
}
.ep-input:focus, .ep-textarea:focus {
  border-color:var(--primary);
  box-shadow:0 0 0 3px rgba(37,99,235,.08);
}
.ep-input:disabled { background:#f8fafc; color:#94a3b8; cursor:not-allowed; }
.ep-textarea { min-height:110px; resize:vertical; }
.ep-file-label {
  display:flex; align-items:center; gap:12px;
  padding:13px 16px; border:2px dashed var(--border);
  border-radius:10px; cursor:pointer; transition:.15s;
  font-size:13px; color:#64748b;
}
.ep-file-label:hover { border-color:var(--primary); color:var(--primary); background:#f0f6ff; }
.ep-file-input { display:none; }
.ep-save-bar {
  position:sticky; bottom:20px;
  display:flex; justify-content:flex-end; gap:12px;
  background:rgba(241,245,249,.92); backdrop-filter:blur(8px);
  padding:14px 20px; border-radius:14px;
  border:1px solid var(--border); margin-top:8px;
}
@media(max-width:600px){
  .ep-grid { grid-template-columns:1fr; }
  .ep-hero { flex-direction:column; text-align:center; }
}
</style>
</head>
<body>
<?php include '../includes/parent-navbar.php'; ?>

<div class="ep-wrap">

  <?php if (!empty($_SESSION['error'])): ?>
    <div class="ds-alert error" style="margin-bottom:16px">❌ <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['success'])): ?>
    <div class="ds-alert success" style="margin-bottom:16px">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
  <?php endif; ?>

  <form method="POST" action="../processes/parent-update-profile-processes.php" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($data['id'] ?? 0); ?>">

    <!-- HERO -->
    <div class="ep-hero">
      <label class="ep-avatar-ring" for="profile_pic_input" title="Click to change photo">
        <?php if (!empty($data['profile_pic'])): ?>
          <img src="../uploads/<?php echo htmlspecialchars($data['profile_pic']); ?>" class="ep-avatar" id="avatarPreview" alt="Avatar">
        <?php else: ?>
          <div class="ep-avatar-placeholder" id="avatarPreview">👤</div>
        <?php endif; ?>
        <div class="ep-avatar-overlay">📷</div>
        <input type="file" name="profile_pic" id="profile_pic_input" class="ep-file-input" accept="image/*">
      </label>
      <div class="ep-hero-info">
        <h2><?php echo htmlspecialchars($data['fullname'] ?? 'Parent'); ?></h2>
        <p><?php echo htmlspecialchars($data['email'] ?? ''); ?></p>
        <p style="margin-top:6px;font-size:12px;color:rgba(255,255,255,.5)">Click your photo to update it</p>
      </div>
    </div>

    <!-- ACCOUNT INFO -->
    <div class="ep-section">
      <div class="ep-section-title">👤 Account Information</div>
      <div class="ep-grid">
        <div class="ep-field">
          <label class="ep-label">Full Name</label>
          <input class="ep-input" type="text" value="<?php echo htmlspecialchars($data['fullname'] ?? ''); ?>" disabled>
        </div>
        <div class="ep-field">
          <label class="ep-label">Email Address</label>
          <input class="ep-input" type="text" value="<?php echo htmlspecialchars($data['email'] ?? ''); ?>" disabled>
        </div>
      </div>
    </div>

    <!-- PERSONAL INFO -->
    <div class="ep-section">
      <div class="ep-section-title">📋 Personal Details</div>
      <div class="ep-grid">
        <div class="ep-field ep-full">
          <label class="ep-label">Location / Address</label>
          <input class="ep-input" type="text" name="location" placeholder="e.g. Abuja, FCT" value="<?php echo htmlspecialchars($data['location'] ?? ''); ?>">
        </div>
        <div class="ep-field ep-full">
          <label class="ep-label">Bio <span style="font-weight:400;text-transform:none;letter-spacing:0;color:#94a3b8">(optional — helps tutors understand your needs)</span></label>
          <textarea class="ep-textarea" name="bio" placeholder="e.g. Looking for a patient maths tutor for my 12-year-old child in JSS2…"><?php echo htmlspecialchars($data['bio'] ?? ''); ?></textarea>
        </div>
      </div>
    </div>

    <!-- SAVE BAR -->
    <div class="ep-save-bar">
      <a href="parent-profile.php" class="ds-btn ds-btn-outline">Cancel</a>
      <button type="submit" name="update" class="ds-btn ds-btn-primary">💾 Save Changes</button>
    </div>

  </form>
</div>

<script>
document.getElementById('profile_pic_input').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = function(ev) {
    const wrap = document.getElementById('avatarPreview');
    if (wrap.tagName === 'IMG') {
      wrap.src = ev.target.result;
    } else {
      const img = document.createElement('img');
      img.className = 'ep-avatar';
      img.id = 'avatarPreview';
      img.src = ev.target.result;
      wrap.replaceWith(img);
    }
  };
  reader.readAsDataURL(file);
});
</script>
</body>
</html>
