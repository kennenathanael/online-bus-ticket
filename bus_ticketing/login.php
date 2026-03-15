<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — BusGo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="logo">🚌 BusGo</div>
    <h2>Welcome back</h2>
    <p class="sub">Login to access your tickets</p>

    <div id="flash-area"></div>

    <form id="login-form" onsubmit="event.preventDefault(); handleLogin(this)">
      <input type="hidden" name="csrf_token" id="csrf-token" value="">

      <div class="form-group" style="margin-bottom:16px">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required autofocus>
      </div>

      <div class="form-group" style="margin-bottom:8px">
        <label>Password</label>
        <div style="position:relative">
          <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
          <button type="button" onclick="togglePw()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-500);font-size:18px">👁</button>
        </div>
      </div>

      <div style="text-align:right;margin-bottom:20px">
        <a href="forgot-password.php" style="font-size:13px">Forgot password?</a>
      </div>

      <button type="submit" id="login-btn" class="btn btn-primary btn-lg btn-block">Login</button>
    </form>

    <div class="divider-text">or</div>

    <div style="text-align:center;font-size:14px">
      Don't have an account? <a href="register.php"><strong>Register free</strong></a>
    </div>

    <div style="margin-top:24px;padding:14px;background:#fef9c3;border-radius:var(--radius-md);font-size:13px;color:#854d0e">
      <strong>Demo credentials:</strong><br>
      Admin: admin@busticket.com / password<br>
      User:  john@example.com / password
    </div>
  </div>
</div>

<script src="js/app.js"></script>
<script>
  let csrfReady = false;

  // Load CSRF token first
  fetch('php/auth/session.php')
    .then(r => r.json())
    .then(d => {
      document.getElementById('csrf-token').value = d.csrf_token || '';
      csrfReady = true;
      if (d.logged_in) window.location = 'index.php';
    })
    .catch(() => { csrfReady = true; }); // allow login even if fetch fails

  function togglePw() {
    const pw = document.getElementById('password');
    pw.type = pw.type === 'password' ? 'text' : 'password';
  }

  async function handleLogin(form) {
    const flash = document.getElementById('flash-area');

    // If CSRF not loaded yet, try fetching again
    if (!document.getElementById('csrf-token').value) {
      try {
        const d = await fetch('php/auth/session.php').then(r => r.json());
        document.getElementById('csrf-token').value = d.csrf_token || '';
      } catch(e) {}
    }

    const btn = document.getElementById('login-btn');
    btn.innerHTML = '<span class="spinner"></span> Logging in...';
    btn.disabled = true;

    const formData = new FormData(form);
    const res = await App.api('php/auth/auth.php?action=login', { method:'POST', body:formData });

    btn.innerHTML = 'Login';
    btn.disabled = false;

    if (res.success) {
      flash.innerHTML = `<div class="flash flash-success"><span class="flash-icon">✓</span>${res.message}</div>`;
      setTimeout(() => window.location = res.redirect || 'index.php', 800);
    } else {
      flash.innerHTML = `<div class="flash flash-error"><span class="flash-icon">✕</span>${res.message}</div>`;
    }
  }
</script>
</body>
</html>
