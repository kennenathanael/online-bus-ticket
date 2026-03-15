<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — BusGo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:520px">
    <div class="logo">🚌 BusGo</div>
    <h2>Create your account</h2>
    <p class="sub">Join thousands of travellers booking online</p>

    <div id="flash-area"></div>

    <form id="register-form" onsubmit="event.preventDefault(); handleRegister(this)">
      <input type="hidden" name="csrf_token" id="csrf-token" value="">

      <div class="form-row" style="margin-bottom:16px">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="full_name" class="form-control" placeholder="John Doe" required>
        </div>
        <div class="form-group">
          <label>Phone Number *</label>
          <input type="tel" name="phone" class="form-control" placeholder="+237 6XX XXX XXX" required>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:16px">
        <label>Email Address *</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
      </div>

      <div class="form-row" style="margin-bottom:20px">
        <div class="form-group">
          <label>Password *</label>
          <input type="password" name="password" id="password" class="form-control" placeholder="Min 8 characters" required>
          <div class="form-text">At least 8 characters</div>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <input type="password" name="confirm_password" id="confirm-password" class="form-control" placeholder="Repeat password" required>
        </div>
      </div>

      <div style="margin-bottom:20px">
        <label class="form-check">
          <input type="checkbox" required>
          I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
        </label>
      </div>

      <button type="submit" id="register-btn" class="btn btn-primary btn-lg btn-block">Create Account</button>
    </form>

    <div class="divider-text">or</div>

    <div style="text-align:center;font-size:14px">
      Already have an account? <a href="login.php"><strong>Login</strong></a>
    </div>
  </div>
</div>

<script src="js/app.js"></script>
<script>
  fetch('php/auth/session.php').then(r=>r.json()).then(d=>{
    document.getElementById('csrf-token').value = d.csrf_token || '';
    if (d.logged_in) window.location = 'index.php';
  });

  async function handleRegister(form) {
    const pw1 = document.getElementById('password').value;
    const pw2 = document.getElementById('confirm-password').value;
    const flash = document.getElementById('flash-area');

    if (pw1 !== pw2) {
      flash.innerHTML = `<div class="flash flash-error"><span class="flash-icon">✕</span>Passwords do not match</div>`;
      return;
    }

    const btn = document.getElementById('register-btn');
    btn.innerHTML = '<span class="spinner"></span> Creating account...';
    btn.disabled = true;

    const formData = new FormData(form);
    const res = await App.api('php/auth/auth.php?action=register', { method:'POST', body:formData });

    btn.innerHTML = 'Create Account';
    btn.disabled = false;

    if (res.success) {
      flash.innerHTML = `<div class="flash flash-success"><span class="flash-icon">✓</span>${res.message}</div>`;
      setTimeout(() => window.location = res.redirect || 'index.php', 1000);
    } else {
      flash.innerHTML = `<div class="flash flash-error"><span class="flash-icon">✕</span>${res.message}</div>`;
    }
  }
</script>
</body>
</html>
