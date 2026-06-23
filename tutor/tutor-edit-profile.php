<?php
require_once "../processes/tutor-edit-profile-processes.php";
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
/* ── Edit-profile specific ── */
.ep-wrap { max-width:860px; margin:0 auto; padding:32px 24px 60px; }

.ep-hero {
  background: linear-gradient(135deg,#0f172a,#1e3a8a);
  border-radius:20px; padding:28px 30px;
  display:flex; align-items:center; gap:24px;
  margin-bottom:26px; flex-wrap:wrap;
}
.ep-avatar-ring {
  position:relative; flex-shrink:0; cursor:pointer;
}
.ep-avatar {
  width:96px; height:96px; border-radius:50%;
  object-fit:cover; border:3px solid rgba(255,255,255,.4);
  display:block;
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
  opacity:0; transition:.18s;
  font-size:20px; color:#fff;
}
.ep-avatar-ring:hover .ep-avatar-overlay { opacity:1; }
.ep-hero-info h2 { color:#fff; font-size:20px; font-weight:700; margin-bottom:4px; }
.ep-hero-info p  { color:rgba(255,255,255,.65); font-size:13px; }

/* ── Two-column form grid ── */
.ep-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.ep-full  { grid-column:1/-1; }

/* ── Section card ── */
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

/* ── Field groups ── */
.ep-field { display:flex; flex-direction:column; gap:6px; }
.ep-label {
  font-size:12px; font-weight:700; color:#64748b;
  text-transform:uppercase; letter-spacing:.5px;
}
.ep-input, .ep-textarea, .ep-select {
  padding:11px 14px;
  border:1.5px solid var(--border);
  border-radius:10px;
  font-size:14px; font-family:'Poppins',sans-serif;
  color:var(--dark); background:#fff;
  outline:none; transition:.15s;
  width:100%; box-sizing:border-box;
}
.ep-input:focus, .ep-textarea:focus, .ep-select:focus {
  border-color:var(--primary);
  box-shadow:0 0 0 3px rgba(37,99,235,.08);
}
.ep-input:disabled, .ep-textarea:disabled {
  background:#f8fafc; color:#94a3b8; cursor:not-allowed;
}
.ep-textarea { min-height:100px; resize:vertical; }

/* Rate input with prefix */
.ep-rate-wrap { position:relative; }
.ep-rate-prefix {
  position:absolute; left:14px; top:50%; transform:translateY(-50%);
  font-size:14px; font-weight:700; color:#94a3b8; pointer-events:none;
}
.ep-rate-wrap .ep-input { padding-left:30px; }

/* ── File upload ── */
.ep-file-label {
  display:flex; align-items:center; gap:12px;
  padding:13px 16px; border:2px dashed var(--border);
  border-radius:10px; cursor:pointer; transition:.15s;
  font-size:13px; color:#64748b;
}
.ep-file-label:hover { border-color:var(--primary); color:var(--primary); background:#f0f6ff; }
.ep-file-label svg { flex-shrink:0; }
.ep-file-input { display:none; }
.ep-file-name { font-size:12px; color:var(--primary); margin-top:4px; }

/* ── Subjects grid ── */
.subjects-grid { display:flex; flex-wrap:wrap; gap:8px; }
.subject-check { display:none; }
.subject-chip {
  display:inline-flex; align-items:center; gap:5px;
  padding:7px 14px; border-radius:20px;
  border:1.5px solid var(--border);
  background:#fff; font-size:13px; font-weight:600;
  color:#64748b; cursor:pointer; transition:.15s; user-select:none;
}
.subject-check:checked + .subject-chip {
  background:#dbeafe; border-color:#2563eb; color:#1d4ed8;
}
.subject-chip:hover { border-color:#93c5fd; color:var(--primary); }

/* ── Save button ── */
.ep-save-bar {
  position:sticky; bottom:20px;
  display:flex; justify-content:flex-end; gap:12px;
  background:rgba(241,245,249,.92); backdrop-filter:blur(8px);
  padding:14px 20px; border-radius:14px;
  border:1px solid var(--border); margin-top:8px;
}

@media(max-width:680px){
  .ep-grid { grid-template-columns:1fr; }
  .ep-hero { flex-direction:column; text-align:center; }
}
</style>
</head>
<body>
<?php include '../includes/tutor-navbar.php'; ?>

<div class="ep-wrap">

  <?php if (!empty($_SESSION['error'])): ?>
    <div class="ds-alert error" style="margin-bottom:16px">❌ <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['success'])): ?>
    <div class="ds-alert success" style="margin-bottom:16px">✅ <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
  <?php endif; ?>

  <form method="POST" action="../processes/tutor-update-profile-processes.php" enctype="multipart/form-data" id="editForm">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($data['id'] ?? 0); ?>">

    <!-- HERO AVATAR SECTION -->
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
        <h2><?php echo htmlspecialchars($data['fullname'] ?? 'Tutor'); ?></h2>
        <p><?php echo htmlspecialchars($data['email'] ?? ''); ?></p>
        <p style="margin-top:6px;font-size:12px;color:rgba(255,255,255,.5)">Click your photo to update it</p>
      </div>
    </div>

    <!-- ACCOUNT INFO (read-only) -->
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

    <!-- PROFESSIONAL INFO -->
    <div class="ep-section">
      <div class="ep-section-title">🎓 Professional Details</div>
      <div class="ep-grid">
        <div class="ep-field">
          <label class="ep-label">Location</label>
          <input class="ep-input" type="text" name="location" placeholder="City, State" value="<?php echo htmlspecialchars($data['location'] ?? ''); ?>">
        </div>
        <div class="ep-field">
          <label class="ep-label">Hourly Rate (₦)</label>
          <div class="ep-rate-wrap">
            <span class="ep-rate-prefix">₦</span>
            <input class="ep-input" type="number" name="hourly_rate" min="0" placeholder="e.g. 5000" value="<?php echo htmlspecialchars($data['hourly_rate'] ?? ''); ?>">
          </div>
        </div>
        <div class="ep-field ep-full">
          <label class="ep-label">Bio</label>
          <textarea class="ep-textarea" name="bio" placeholder="Tell parents about yourself — your teaching style, personality, achievements…"><?php echo htmlspecialchars($data['bio'] ?? ''); ?></textarea>
        </div>
        <div class="ep-field ep-full">
          <label class="ep-label">Qualifications</label>
          <textarea class="ep-textarea" name="qualification" placeholder="List your degrees, certifications, institutions, years…"><?php echo htmlspecialchars($data['qualification'] ?? ''); ?></textarea>
        </div>
        <div class="ep-field ep-full">
          <label class="ep-label">Teaching Experience</label>
          <textarea class="ep-textarea" name="experience" placeholder="How many years? What age groups? Any specialities?"><?php echo htmlspecialchars($data['experience'] ?? ''); ?></textarea>
        </div>
      </div>
    </div>

    <!-- SUBJECTS -->
    <div class="ep-section">
      <div class="ep-section-title">📚 Subjects You Teach</div>
      <?php if (!empty($subjects)): ?>
      <div class="subjects-grid">
        <?php foreach ($subjects as $s): $checked = in_array((int)$s['id'], $assigned_subjects ?? []); ?>
          <div>
            <input type="checkbox" class="subject-check" name="subjects[]"
                   id="sub_<?php echo $s['id']; ?>"
                   value="<?php echo $s['id']; ?>"
                   <?php echo $checked ? 'checked' : ''; ?>>
            <label class="subject-chip" for="sub_<?php echo $s['id']; ?>">
              <?php echo $checked ? '✓ ' : ''; ?><?php echo htmlspecialchars($s['name']); ?>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
        <p style="color:#94a3b8;font-size:13px">No subjects available yet. Contact admin.</p>
      <?php endif; ?>
    </div>

    <!-- QUALIFICATION DOCUMENT -->
    <div class="ep-section">
      <div class="ep-section-title">📄 Qualification Document</div>
      <p style="font-size:13px;color:#64748b;margin-bottom:14px">
        Upload a PDF, DOC, JPG or PNG of your degree, diploma, or certification. Required for verification.
      </p>
      <label class="ep-file-label" for="qual_file_input">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <span id="qualFileName">
          <?php if (!empty($data['qualification_file'])): ?>
            Current: <?php echo htmlspecialchars($data['qualification_file']); ?> — click to replace
          <?php else: ?>
            Click to upload qualification document
          <?php endif; ?>
        </span>
      </label>
      <input type="file" name="qualification_file" id="qual_file_input" class="ep-file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
      <?php if (!empty($data['qualification_file'])): ?>
        <div style="margin-top:10px">
          <a href="/brilliance/uploads/qualifications/<?php echo htmlspecialchars($data['qualification_file']); ?>" target="_blank" class="ds-btn ds-btn-outline ds-btn-sm">👁 View Current Document</a>
        </div>
      <?php endif; ?>
    </div>

    <!-- SAVE BAR -->
    <div class="ep-save-bar">
      <a href="tutor-profile.php" class="ds-btn ds-btn-outline">Cancel</a>
      <button type="submit" name="update" class="ds-btn ds-btn-primary">💾 Save Changes</button>
    </div>

  </form>
</div>

<script>
// Live avatar preview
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

// Qual file name display
document.getElementById('qual_file_input').addEventListener('change', function(e) {
  const f = e.target.files[0];
  if (f) document.getElementById('qualFileName').textContent = '📎 ' + f.name;
});

// Subject chip checkmark toggle
document.querySelectorAll('.subject-check').forEach(function(chk) {
  chk.addEventListener('change', function() {
    const chip = this.nextElementSibling;
    if (this.checked) {
      chip.innerHTML = '✓ ' + chip.innerHTML.replace(/^✓\s*/, '');
    } else {
      chip.innerHTML = chip.innerHTML.replace(/^✓\s*/, '');
    }
  });
});
</script>
</body>
</html>
