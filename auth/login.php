<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login | Brilliance</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/brilliance/assets/css/auth.css">
<style>
/* ── Modern password field ── */
.pw-field {
  position: relative;
  display: flex;
  align-items: center;
}
.pw-field input {
  width: 100%;
  padding: 12px 44px 12px 12px; /* right space for button */
  border: 1px solid var(--border);
  border-radius: 10px;
  outline: none;
  font-family: 'Poppins', sans-serif;
  font-size: 14px;
  color: var(--dark);
  background: #fff;
  transition: border-color .15s;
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
.pw-toggle:hover {
  color: var(--primary);
  background: #f0f6ff;
}
.pw-toggle svg {
  width: 18px;
  height: 18px;
  stroke: currentColor;
  fill: none;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
  pointer-events: none;
}
</style>
</head>
<body>
<section class="auth-section">
<div class="auth-container" style="max-width:480px">

<a href="../index.php" class="back-home">← Back Home</a>

<div class="auth-header">
  <h1 class="auth-title">Welcome Back</h1>
  <p class="auth-subtitle">Login to your account</p>
</div>

<?php if (!empty($_SESSION['success'])): ?>
  <div class="success-msg"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
<?php endif; ?>
<?php if (!empty($_SESSION['error'])): ?>
  <div class="error-msg"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
<?php endif; ?>

<div class="auth-card">
<form method="POST" action="../processes/login-processes.php">

  <div class="input-group">
    <label for="login_email">Email</label>
    <input type="email" id="login_email" name="email" required autocomplete="email" placeholder="you@example.com">
  </div>

  <div class="input-group" style="margin-top:14px">
    <label for="login_pw">Password</label>
    <div class="pw-field">
      <input type="password" id="login_pw" name="password" required autocomplete="current-password" placeholder="Enter your password">
      <button type="button" class="pw-toggle" onclick="togglePw('login_pw', this)" aria-label="Show password">
        <!-- Eye open -->
        <svg id="login_pw_eye_open" viewBox="0 0 24 24"><path d="M1 12S5 4 12 4s11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
        <!-- Eye closed (hidden by default) -->
        <svg id="login_pw_eye_closed" viewBox="0 0 24 24" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
      </button>
    </div>
  </div>

  <button class="submit-btn" name="login" style="margin-top:22px">Login</button>

</form>

<div class="auth-footer">
  Don't have an account? <a href="register.php">Create one here</a>
</div>
</div>

</div>
</section>

<script>
function togglePw(inputId, btn) {
  const input = document.getElementById(inputId);
  const eyeOpen   = document.getElementById(inputId + '_eye_open');
  const eyeClosed = document.getElementById(inputId + '_eye_closed');
  const isHidden  = input.type === 'password';
  input.type      = isHidden ? 'text' : 'password';
  eyeOpen.style.display   = isHidden ? 'none'  : '';
  eyeClosed.style.display = isHidden ? ''      : 'none';
  btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
}
</script>
</body>
</html>
