<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile — BusGo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="page-wrap">

<nav class="navbar">
  <div class="container">
    <div class="navbar-inner">
      <a href="index.php" class="navbar-brand">🚌 Bus<span>Go</span></a>
      <nav class="navbar-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="bookings.php" class="nav-link">My Bookings</a>
      </nav>
      <div class="navbar-actions">
        <a href="php/auth/auth.php?action=logout" class="btn btn-secondary btn-sm">Logout</a>
      </div>
    </div>
  </div>
</nav>

<main>
  <div class="container-sm">
    <h1 style="margin-bottom:28px">My Profile</h1>
    <div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;align-items:start">

      <!-- Avatar card -->
      <div class="card" style="text-align:center">
        <div class="card-body">
          <div style="width:80px;height:80px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:700;margin:0 auto 14px" id="avatar-initials">?</div>
          <div style="font-size:1.1rem;font-weight:700" id="profile-name">Loading...</div>
          <div style="font-size:13px;color:var(--text-500);margin-top:4px" id="profile-email">—</div>
          <div style="margin-top:12px"><span class="badge badge-success" id="profile-role">user</span></div>
        </div>
      </div>

      <!-- Edit form -->
      <div class="card">
        <div class="card-header"><div class="card-title">Edit Profile</div></div>
        <div class="card-body">
          <div id="profile-flash"></div>
          <form id="profile-form" onsubmit="event.preventDefault(); updateProfile(this)">
            <input type="hidden" name="csrf_token" id="csrf-token" value="">
            <div class="form-row" style="margin-bottom:16px">
              <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" id="input-name" class="form-control" required>
              </div>
              <div class="form-group">
                <label>Phone</label>
                <input type="tel" name="phone" id="input-phone" class="form-control" required>
              </div>
            </div>
            <div class="form-group" style="margin-bottom:20px">
              <label>Email</label>
              <input type="email" id="input-email" class="form-control" disabled style="background:var(--bg)">
              <div class="form-text">Email cannot be changed</div>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </form>

          <hr style="margin:24px 0;border:none;border-top:1px solid var(--border)">

          <h4 style="margin-bottom:16px">Change Password</h4>
          <form onsubmit="event.preventDefault(); changePassword(this)">
            <input type="hidden" name="csrf_token" id="csrf-token-pw" value="">
            <div class="form-group" style="margin-bottom:14px">
              <label>Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-row" style="margin-bottom:16px">
              <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" required minlength="8">
              </div>
              <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
              </div>
            </div>
            <button type="submit" class="btn btn-secondary">Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="js/app.js"></script>
<script>
  fetch('php/auth/session.php').then(r=>r.json()).then(async d => {
    if (!d.logged_in) { window.location = 'login.php'; return; }
    document.getElementById('csrf-token').value    = d.csrf_token;
    document.getElementById('csrf-token-pw').value = d.csrf_token;

    // Load user data
    const res = await App.api('php/auth/profile.php?action=get');
    if (res.user) {
      const u = res.user;
      document.getElementById('profile-name').textContent  = u.full_name;
      document.getElementById('profile-email').textContent = u.email;
      document.getElementById('profile-role').textContent  = u.role;
      document.getElementById('avatar-initials').textContent = u.full_name.split(' ').map(n=>n[0]).join('').toUpperCase().slice(0,2);
      document.getElementById('input-name').value  = u.full_name;
      document.getElementById('input-phone').value = u.phone;
      document.getElementById('input-email').value = u.email;
    }
  });

  async function updateProfile(form) {
    const btn = form.querySelector('[type=submit]');
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled = true;
    const res = await App.api('php/auth/profile.php?action=update', { method:'POST', body: new FormData(form) });
    btn.innerHTML = 'Save Changes';
    btn.disabled = false;
    document.getElementById('profile-flash').innerHTML =
      `<div class="flash flash-${res.success?'success':'error'}"><span class="flash-icon">${res.success?'✓':'✕'}</span>${res.message}</div>`;
    if (res.success) document.getElementById('profile-name').textContent = form.querySelector('[name=full_name]').value;
  }

  async function changePassword(form) {
    const btn = form.querySelector('[type=submit]');
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled = true;
    const res = await App.api('php/auth/profile.php?action=change_password', { method:'POST', body: new FormData(form) });
    btn.innerHTML = 'Update Password';
    btn.disabled = false;
    App.toast(res.message, res.success ? 'success' : 'error');
    if (res.success) form.reset();
  }
</script>
</body>
</html>
