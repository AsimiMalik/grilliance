<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/auth.css">
<style>
/* ── Role selector cards ── */
.role-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:22px; }
.role-card {
  background:#fff; border:2px solid var(--border); border-radius:16px;
  padding:24px 20px; text-align:center; cursor:pointer;
  box-shadow:0 6px 20px rgba(0,0,0,.05); transition:border-color .18s, transform .18s;
}
.role-card:hover { transform:translateY(-3px); }
.role-card.active { border-color:var(--secondary); background:#fffbf0; }
.role-card .role-icon { font-size:36px; display:block; margin-bottom:8px; }
.role-card h3 { font-size:17px; margin-bottom:4px; }
.role-card p { font-size:12px; color:var(--text); line-height:1.5; }

/* ── Info panels ── */
.role-info { display:none; border-radius:14px; padding:20px 22px; margin-bottom:20px; animation:fadeIn .25s; }
.role-info.show { display:block; }
@keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
.info-tutor { background:linear-gradient(135deg,#eff6ff,#dbeafe); border-left:4px solid #2563eb; }
.info-parent { background:linear-gradient(135deg,#fffbeb,#fef3c7); border-left:4px solid #f59e0b; }
.role-info h4 { font-size:15px; margin-bottom:10px; }
.role-info ul { margin:0 0 0 18px; padding:0; }
.role-info ul li { font-size:13px; color:#374151; line-height:1.8; }
.role-info .info-note { margin-top:12px; font-size:12px; color:#64748b; background:rgba(255,255,255,.6); border-radius:8px; padding:8px 12px; }

/* ── Agreement checkbox ── */
.agreement-box {
  background:#fff; border:1px solid var(--border); border-radius:10px;
  padding:14px 16px; margin-bottom:16px; display:flex; gap:12px; align-items:flex-start;
}
.agreement-box input[type=checkbox] { margin-top:3px; width:16px; height:16px; accent-color:var(--primary); flex-shrink:0; }
.agreement-box label { font-size:13px; color:#374151; line-height:1.6; cursor:pointer; }
.agreement-box label strong { color:var(--primary); }

/* ── Modern password field ── */
.pw-field {
  position: relative;
  display: flex;
  align-items: center;
}
.pw-field input {
  width: 100%;
  padding: 12px 44px 12px 12px;
  border: 1px solid var(--border);
  border-radius: 10px;
  outline: none;
  font-family: 'Poppins', sans-serif;
  font-size: 14px;
  color: var(--dark);
  background: #fff;
  transition: border-color .15s, box-shadow .15s;
}
.pw-field input:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(37,99,235,.08);
}
.pw-toggle {
  position: absolute;
  right: 1px;
  top: 1px;
  bottom: 1px;
  width: 42px;
  background: none;
  border: none;
  border-radius: 0 9px 9px 0;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  transition: color .15s, background .15s;
}
.pw-toggle:hover { color: var(--primary); background: #f0f6ff; }
.pw-toggle svg {
  width: 18px; height: 18px;
  stroke: currentColor; fill: none;
  stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
  pointer-events: none;
}
</style>
</head>
<body>
<section class="auth-section">
<div class="auth-container">

<a href="../index.php" class="back-home">← Back Home</a>

<div class="auth-header">
  <h1 class="auth-title">Create Account</h1>
  <p class="auth-subtitle">Join Brilliance — choose your role to get started</p>
</div>

<?php if (!empty($_SESSION['success'])): ?>
  <div class="success-msg"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
<?php endif; ?>
<?php if (!empty($_SESSION['error'])): ?>
  <div class="error-msg"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
<?php endif; ?>

<!-- Role selector -->
<div class="role-grid">
  <div class="role-card active" id="card-tutor" onclick="showRole('tutor')">
    <span class="role-icon">🎓</span>
    <h3>I'm a Tutor</h3>
    <p>Teach students and grow your career</p>
  </div>
  <div class="role-card" id="card-parent" onclick="showRole('parent')">
    <span class="role-icon">👨‍👩‍👧</span>
    <h3>I'm a Parent</h3>
    <p>Find the right tutor for your child</p>
  </div>
</div>

<!-- Tutor info panel -->
<div class="role-info info-tutor show" id="info-tutor">
  <h4>📋 Before you register as a Tutor — please read:</h4>
  <ul>
    <li>✅ You must have a <strong>recognised qualification</strong> (degree, HND, diploma, certification, etc.)</li>
    <li>✅ You will be required to <strong>upload your qualification document</strong> after registration</li>
    <li>✅ Your profile will be <strong>reviewed and verified</strong> by our admin team before parents can book you</li>
    <li>✅ You must be able to <strong>respond to parent messages within 48 hours</strong> — response rate is tracked</li>
    <li>✅ After every session you must <strong>submit a session report</strong> with attendance and understanding level</li>
    <li>✅ Tutors who consistently <strong>decline bookings or miss sessions</strong> may be suspended</li>
  </ul>
  <div class="info-note">
    ⚠️ <strong>Submitting false qualification documents is grounds for immediate removal.</strong>
    By registering you agree to Brilliance's tutor code of conduct and accountability standards.
  </div>
</div>

<!-- Parent info panel -->
<div class="role-info info-parent" id="info-parent">
  <h4>👋 Welcome, Parent! Here's what you get:</h4>
  <ul>
    <li>🔍 Browse and <strong>search verified tutors</strong> by subject, location, and rating</li>
    <li>📅 <strong>Book sessions</strong> directly with tutors and manage your schedule</li>
    <li>📊 Track your child's <strong>progress, attendance, and understanding level</strong> after every session</li>
    <li>🎯 See <strong>learning goals and weakness reports</strong> your tutor sets for your child</li>
    <li>💬 <strong>Message tutors directly</strong> through the platform</li>
    <li>⭐ <strong>Leave reviews</strong> to help other parents make the right choice</li>
  </ul>
  <div class="info-note">
    Your account is free and ready to use immediately after registration. No qualification upload required.
  </div>
</div>

<!-- ── TUTOR FORM ── -->
<form id="tutorForm" class="auth-card" method="POST" action="../processes/register-processes.php">
  <input type="hidden" name="role" value="tutor">
  <div class="form-grid">
    <div class="input-group">
      <label>Full Name</label>
      <input type="text" name="fullname" required placeholder="Your full name">
    </div>
    <div class="input-group">
      <label>Email</label>
      <input type="email" name="email" required placeholder="you@example.com">
    </div>

    <!-- Password -->
    <div class="input-group">
      <label>Password</label>
      <div class="pw-field">
        <input type="password" id="tpw1" name="password" required placeholder="Min. 8 characters">
        <button type="button" class="pw-toggle" onclick="togglePw('tpw1',this)" aria-label="Show password">
          <svg class="eye-open"   viewBox="0 0 24 24"><path d="M1 12S5 4 12 4s11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg class="eye-closed" viewBox="0 0 24 24" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>

    <!-- Confirm Password -->
    <div class="input-group">
      <label>Confirm Password</label>
      <div class="pw-field">
        <input type="password" id="tpw2" name="confirm_password" required placeholder="Repeat password">
        <button type="button" class="pw-toggle" onclick="togglePw('tpw2',this)" aria-label="Show password">
          <svg class="eye-open"   viewBox="0 0 24 24"><path d="M1 12S5 4 12 4s11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg class="eye-closed" viewBox="0 0 24 24" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>
  </div>

  <div class="agreement-box" style="margin-top:16px">
    <input type="checkbox" id="tutor-agree" name="tutor_agree" value="1" required>
    <label for="tutor-agree">
      I confirm that I hold a <strong>valid qualification</strong>, I will upload it after registration,
      and I agree to Brilliance's <strong>tutor accountability standards</strong> including session reports,
      response time expectations, and verification requirements.
    </label>
  </div>

  <button class="submit-btn" name="register">Create Tutor Account →</button>
</form>

<!-- ── PARENT FORM ── -->
<form id="parentForm" class="auth-card hidden" method="POST" action="../processes/register-processes.php">
  <input type="hidden" name="role" value="parent">
  <div class="form-grid">
    <div class="input-group">
      <label>Full Name</label>
      <input type="text" name="fullname" required placeholder="Your full name">
    </div>
    <div class="input-group">
      <label>Email</label>
      <input type="email" name="email" required placeholder="you@example.com">
    </div>

    <!-- Password -->
    <div class="input-group">
      <label>Password</label>
      <div class="pw-field">
        <input type="password" id="ppw1" name="password" required placeholder="Min. 8 characters">
        <button type="button" class="pw-toggle" onclick="togglePw('ppw1',this)" aria-label="Show password">
          <svg class="eye-open"   viewBox="0 0 24 24"><path d="M1 12S5 4 12 4s11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg class="eye-closed" viewBox="0 0 24 24" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>

    <!-- Confirm Password -->
    <div class="input-group">
      <label>Confirm Password</label>
      <div class="pw-field">
        <input type="password" id="ppw2" name="confirm_password" required placeholder="Repeat password">
        <button type="button" class="pw-toggle" onclick="togglePw('ppw2',this)" aria-label="Show password">
          <svg class="eye-open"   viewBox="0 0 24 24"><path d="M1 12S5 4 12 4s11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg class="eye-closed" viewBox="0 0 24 24" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        </button>
      </div>
    </div>
  </div>

  <button class="submit-btn" name="register" style="background:#f59e0b;border-color:#f59e0b">
    Create Parent Account →
  </button>
</form>

<div class="auth-footer">
  Already have an account? <a href="login.php">Login here</a>
</div>

</div>
</section>

<script>
function showRole(role) {
  document.getElementById('card-tutor').classList.toggle('active', role === 'tutor');
  document.getElementById('card-parent').classList.toggle('active', role === 'parent');
  document.getElementById('info-tutor').classList.toggle('show', role === 'tutor');
  document.getElementById('info-parent').classList.toggle('show', role === 'parent');
  document.getElementById('tutorForm').classList.toggle('hidden', role !== 'tutor');
  document.getElementById('parentForm').classList.toggle('hidden', role !== 'parent');
}

function togglePw(inputId, btn) {
  const input     = document.getElementById(inputId);
  const eyeOpen   = btn.querySelector('.eye-open');
  const eyeClosed = btn.querySelector('.eye-closed');
  const isHidden  = input.type === 'password';
  input.type             = isHidden ? 'text'     : 'password';
  eyeOpen.style.display  = isHidden ? 'none'     : '';
  eyeClosed.style.display= isHidden ? ''         : 'none';
  btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
}
</script>
</body>
</html>
