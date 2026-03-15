<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password — BusGo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="logo">🚌 BusGo</div>
    <h2>Reset your password</h2>
    <p class="sub">Enter your email and we'll send a reset link</p>
    <div id="flash-area"></div>
    <form onsubmit="event.preventDefault(); sendReset(this)">
      <input type="hidden" name="csrf_token" id="csrf-token" value="">
      <div class="form-group" style="margin-bottom:20px">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" required autofocus placeholder="you@example.com">
      </div>
      <button type="submit" id="reset-btn" class="btn btn-primary btn-lg btn-block">Send Reset Link</button>
    </form>
    <div style="text-align:center;margin-top:20px;font-size:14px">
      <a href="login.php">← Back to login</a>
    </div>
  </div>
</div>
<script src="js/app.js"></script>
<script>
  fetch('php/auth/session.php').then(r=>r.json()).then(d => {
    document.getElementById('csrf-token').value = d.csrf_token || '';
  });

  async function sendReset(form) {
    const btn = document.getElementById('reset-btn');
    btn.innerHTML = '<span class="spinner"></span> Sending...';
    btn.disabled = true;
    const fd = new FormData(form);
    const res = await App.api('php/auth/auth.php?action=forgot', { method:'POST', body:fd });
    btn.innerHTML = 'Send Reset Link';
    btn.disabled = false;
    document.getElementById('flash-area').innerHTML =
      `<div class="flash flash-${res.success?'success':'error'}"><span class="flash-icon">${res.success?'✓':'✕'}</span>${res.message}</div>`;
  }
</script>
</body>
</html>
