<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us — BusGo</title>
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
        <a href="contact.php" class="nav-link active">Contact</a>
      </nav>
      <div class="navbar-actions" id="nav-auth"></div>
    </div>
  </div>
</nav>

<main>
  <div class="container-sm">
    <div style="text-align:center;margin-bottom:40px">
      <h1>Contact Us</h1>
      <p style="color:var(--text-500)">We're here to help. Send us a message and we'll respond shortly.</p>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:32px;align-items:start">
      <!-- Contact info -->
      <div>
        <div class="card" style="margin-bottom:16px">
          <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:20px">
              <div style="display:flex;gap:14px;align-items:flex-start">
                <div style="width:44px;height:44px;background:var(--primary-light);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0">📞</div>
                <div>
                  <div style="font-weight:700;margin-bottom:2px">Phone</div>
                  <div style="color:var(--text-500);font-size:14px">+237 600 000 000</div>
                  <div style="color:var(--text-500);font-size:14px">Mon–Sat, 6am–10pm</div>
                </div>
              </div>
              <div style="display:flex;gap:14px;align-items:flex-start">
                <div style="width:44px;height:44px;background:#f0fdf4;border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0">📧</div>
                <div>
                  <div style="font-weight:700;margin-bottom:2px">Email</div>
                  <div style="color:var(--text-500);font-size:14px">support@busgo.cm</div>
                  <div style="color:var(--text-500);font-size:14px">Replies within 24h</div>
                </div>
              </div>
              <div style="display:flex;gap:14px;align-items:flex-start">
                <div style="width:44px;height:44px;background:#fef9c3;border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0">📍</div>
                <div>
                  <div style="font-weight:700;margin-bottom:2px">Office</div>
                  <div style="color:var(--text-500);font-size:14px">Carrefour Nlongkak</div>
                  <div style="color:var(--text-500);font-size:14px">Yaoundé, Cameroon</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-body">
            <h4 style="margin-bottom:12px">FAQ</h4>
            <div style="display:flex;flex-direction:column;gap:12px">
              <details style="cursor:pointer">
                <summary style="font-size:14px;font-weight:600;color:var(--text-900)">How do I cancel my booking?</summary>
                <p style="font-size:13px;color:var(--text-500);margin-top:6px">Go to My Bookings and click Cancel. 80% refund if done 24h before departure.</p>
              </details>
              <details>
                <summary style="font-size:14px;font-weight:600;color:var(--text-900)">Can I change my seat after booking?</summary>
                <p style="font-size:13px;color:var(--text-500);margin-top:6px">Cancel your current booking and rebook with your preferred seat.</p>
              </details>
              <details>
                <summary style="font-size:14px;font-weight:600;color:var(--text-900)">How do I get my ticket?</summary>
                <p style="font-size:13px;color:var(--text-500);margin-top:6px">After payment, your ticket is instantly available in My Bookings. You can download or print it.</p>
              </details>
              <details>
                <summary style="font-size:14px;font-weight:600;color:var(--text-900)">What ID do I need to board?</summary>
                <p style="font-size:13px;color:var(--text-500);margin-top:6px">Your national ID card or passport. Bring the ticket too (digital or printed).</p>
              </details>
            </div>
          </div>
        </div>
      </div>

      <!-- Contact form -->
      <div class="card">
        <div class="card-header"><div class="card-title">Send a Message</div></div>
        <div class="card-body">
          <div id="contact-flash"></div>
          <form id="contact-form" onsubmit="event.preventDefault(); sendMessage(this)">
            <div class="form-row" style="margin-bottom:16px">
              <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" class="form-control" required placeholder="John Doe">
              </div>
              <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" class="form-control" required placeholder="you@example.com">
              </div>
            </div>
            <div class="form-group" style="margin-bottom:16px">
              <label>Subject</label>
              <select name="subject" class="form-control">
                <option>Booking issue</option>
                <option>Payment problem</option>
                <option>Ticket not received</option>
                <option>Refund request</option>
                <option>General enquiry</option>
              </select>
            </div>
            <div class="form-group" style="margin-bottom:20px">
              <label>Message *</label>
              <textarea name="message" class="form-control" rows="5" required placeholder="Describe your issue or question..."></textarea>
            </div>
            <button type="submit" id="send-btn" class="btn btn-primary btn-lg btn-block">Send Message</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<footer style="background:#0f172a;color:#94a3b8;padding:28px 0;margin-top:60px">
  <div class="container" style="text-align:center;font-size:13px">
    © 2025 BusGo Tickets · <a href="index.php" style="color:#94a3b8">Home</a> · <a href="contact.php" style="color:#94a3b8">Contact</a>
  </div>
</footer>

<script src="js/app.js"></script>
<script>
  // Nav auth
  fetch('php/auth/session.php').then(r=>r.json()).then(d => {
    const el = document.getElementById('nav-auth');
    el.innerHTML = d.logged_in
      ? `<a href="php/auth/auth.php?action=logout" class="btn btn-secondary btn-sm">Logout</a>`
      : `<a href="login.php" class="btn btn-secondary btn-sm">Login</a><a href="register.php" class="btn btn-primary btn-sm">Register</a>`;
  });

  async function sendMessage(form) {
    const btn = document.getElementById('send-btn');
    btn.innerHTML = '<span class="spinner"></span> Sending...';
    btn.disabled = true;

    // Simulate sending (in production, POST to a handler)
    await new Promise(r => setTimeout(r, 1200));

    btn.innerHTML = 'Send Message';
    btn.disabled = false;

    document.getElementById('contact-flash').innerHTML =
      '<div class="flash flash-success"><span class="flash-icon">✓</span>Message sent! We\'ll reply within 24 hours.</div>';
    form.reset();
  }
</script>
</body>
</html>
