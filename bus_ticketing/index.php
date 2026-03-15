<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BusGo — Book Bus Tickets Online</title>
<link rel="stylesheet" href="css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚌</text></svg>">
</head>
<body class="page-wrap">

<!-- NAVBAR -->
<nav class="navbar">
  <div class="container">
    <div class="navbar-inner">
      <a href="index.php" class="navbar-brand">🚌 Bus<span>Go</span></a>
      <nav class="navbar-nav" id="main-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="bookings.php" class="nav-link">My Bookings</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>
      <div class="navbar-actions" id="nav-auth">
        <!-- Filled by JS -->
      </div>
      <button class="hamburger" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="container">
    <div class="hero-content">
      <h1>Book Your Bus Ticket Online</h1>
      <p>Fast, secure, and easy. Choose your route and travel in comfort.</p>

      <!-- SEARCH CARD -->
      <div class="search-card">
        <form id="search-form" onsubmit="event.preventDefault(); App.searchBuses(this)">
          <div class="search-grid">
            <div class="form-group">
              <label for="origin">From</label>
              <input type="text" id="origin" name="origin" class="form-control" placeholder="e.g. Yaoundé" required list="cities-list">
            </div>
            <div class="form-group">
              <label for="destination">To</label>
              <input type="text" id="destination" name="destination" class="form-control" placeholder="e.g. Douala" required list="cities-list">
            </div>
            <div class="form-group">
              <label for="date">Date</label>
              <input type="date" id="date" name="date" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="passengers">Passengers</label>
              <select id="passengers" name="passengers" class="form-control">
                <option>1</option><option>2</option><option>3</option>
                <option>4</option><option>5</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="padding:11px 28px">
              🔍 Search
            </button>
          </div>
        </form>

        <datalist id="cities-list">
          <option value="Yaoundé"><option value="Douala"><option value="Bafoussam">
          <option value="Bamenda"><option value="Ngaoundéré"><option value="Limbe">
          <option value="Buea"><option value="Bertoua"><option value="Kribi">
          <option value="Garoua"><option value="Maroua">
        </datalist>
      </div>
    </div>
  </div>
</section>

<!-- SEARCH RESULTS -->
<section id="results-section" class="hidden" style="padding:40px 0">
  <div class="container-sm">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
      <h2 id="results-heading">Available Buses</h2>
      <button class="btn btn-ghost btn-sm" onclick="document.getElementById('results-section').classList.add('hidden')">✕ Clear</button>
    </div>
    <div id="search-results"></div>
  </div>
</section>

<!-- SEAT SELECTION -->
<section id="seat-section" class="hidden" style="padding:0 0 40px">
  <div class="container-sm">
    <div class="card">
      <div class="card-header">
        <div class="card-title">💺 Select Your Seat(s)</div>
        <div style="font-size:13px;color:var(--text-500)" id="selected-seats-display">No seats selected</div>
      </div>
      <div class="card-body">
        <div class="seat-legend">
          <div class="legend-item"><div class="legend-dot" style="background:#e0fdf4;border:2px solid #6ee7b7"></div> Available</div>
          <div class="legend-item"><div class="legend-dot" style="background:var(--primary)"></div> Selected</div>
          <div class="legend-item"><div class="legend-dot" style="background:#fee2e2;border:2px solid #fca5a5"></div> Booked</div>
          <div class="legend-item"><div class="legend-dot" style="background:#fef3c7;border:2px solid #fcd34d"></div> Locked</div>
        </div>
        <div id="seat-grid" class="seat-map"></div>
        <div style="margin-top:20px;text-align:right">
          <button id="btn-proceed-booking" class="btn btn-primary btn-lg" disabled onclick="App.proceedToBooking()">
            Continue to Booking →
          </button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- BOOKING FORM (Step 3) -->
<section id="booking-form-section" class="hidden" style="padding:0 0 40px">
  <div class="container-sm">
    <div class="card">
      <div class="card-header">
        <div class="card-title">📋 Passenger Details</div>
        <div style="font-size:13px;color:var(--danger);font-weight:600" id="lock-timer-wrap">
          ⏱ Seats held for: <span id="lock-timer">10:00</span>
        </div>
      </div>
      <div class="card-body">
        <!-- Booking summary -->
        <div style="background:var(--primary-light);border-radius:var(--radius-md);padding:16px;margin-bottom:24px;display:flex;gap:24px;flex-wrap:wrap">
          <div><div style="font-size:12px;color:var(--text-500)">Route</div><div style="font-weight:700" id="booking-route-label">—</div></div>
          <div><div style="font-size:12px;color:var(--text-500)">Seat(s)</div><div style="font-weight:700" id="booking-seats-label">—</div></div>
          <div><div style="font-size:12px;color:var(--text-500)">Total</div><div style="font-weight:700;color:var(--primary)" id="booking-price-label">—</div></div>
        </div>

        <form id="booking-form" onsubmit="event.preventDefault(); App.createBooking(this)">
          <input type="hidden" name="csrf_token" id="booking-csrf">
          <input type="hidden" name="schedule_id" id="booking-schedule-id">
          <input type="hidden" name="seat_ids" id="booking-seat-ids">

          <div class="form-section">
            <h4>Personal Information</h4>
            <div class="form-row">
              <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="passenger_name" class="form-control" placeholder="As on ID card" required>
              </div>
              <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="passenger_email" class="form-control" required>
              </div>
              <div class="form-group">
                <label>Phone Number *</label>
                <input type="tel" name="passenger_phone" class="form-control" placeholder="+237..." required>
              </div>
              <div class="form-group">
                <label>Age</label>
                <input type="number" name="passenger_age" class="form-control" min="1" max="120">
              </div>
              <div class="form-group">
                <label>Gender</label>
                <select name="passenger_gender" class="form-control">
                  <option value="">Select...</option>
                  <option>male</option><option>female</option><option>other</option>
                </select>
              </div>
            </div>
          </div>

          <div class="form-section">
            <h4>ID Information (Optional)</h4>
            <div class="form-row">
              <div class="form-group">
                <label>ID Type</label>
                <select name="id_type" class="form-control">
                  <option value="">Select...</option>
                  <option>National ID</option><option>Passport</option><option>Driver's License</option>
                </select>
              </div>
              <div class="form-group">
                <label>ID Number</label>
                <input type="text" name="id_number" class="form-control" placeholder="Optional">
              </div>
            </div>
          </div>

          <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:8px">
            <button type="button" class="btn btn-secondary" onclick="App.showStep(2)">← Back</button>
            <button type="submit" class="btn btn-primary btn-lg">Continue to Payment →</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- PAYMENT (Step 4) -->
<section id="payment-section" class="hidden" style="padding:0 0 60px">
  <div class="container-sm">
    <div class="card">
      <div class="card-header">
        <div class="card-title">💳 Payment</div>
      </div>
      <div class="card-body">
        <div style="background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:var(--radius-md);padding:16px;margin-bottom:24px">
          <div style="font-size:13px;color:var(--text-500)">Booking Reference</div>
          <div style="font-family:monospace;font-size:18px;font-weight:700" id="payment-ref-label">—</div>
          <div style="font-size:22px;font-weight:800;color:var(--primary);margin-top:6px" id="payment-amount-label">—</div>
        </div>

        <form id="payment-form" onsubmit="event.preventDefault(); App.processPayment(this)">
          <input type="hidden" name="csrf_token" id="payment-csrf">
          <input type="hidden" name="booking_id" id="payment-booking-id">

          <div class="form-section">
            <h4>Payment Method</h4>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
              <label style="border:2px solid var(--border);border-radius:var(--radius-md);padding:16px;cursor:pointer;transition:all .2s" id="pm-card">
                <input type="radio" name="method" value="card" style="display:none" checked onchange="App.selectPayMethod('card')">
                <div style="font-size:24px;margin-bottom:6px">💳</div>
                <div style="font-weight:700">Debit/Credit Card</div>
                <div style="font-size:12px;color:var(--text-500)">Visa, Mastercard</div>
              </label>
              <label style="border:2px solid var(--border);border-radius:var(--radius-md);padding:16px;cursor:pointer;transition:all .2s" id="pm-mobile">
                <input type="radio" name="method" value="mobile_money" style="display:none" onchange="App.selectPayMethod('mobile_money')">
                <div style="font-size:24px;margin-bottom:6px">📱</div>
                <div style="font-weight:700">Mobile Money</div>
                <div style="font-size:12px;color:var(--text-500)">MTN, Orange Money</div>
              </label>
            </div>
          </div>

          <div id="card-fields" class="form-section">
            <h4>Card Details</h4>
            <div class="form-group" style="margin-bottom:14px">
              <label>Card Number</label>
              <input type="text" class="form-control" placeholder="1234 5678 9012 3456" maxlength="19" oninput="App.formatCard(this)">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Expiry (MM/YY)</label>
                <input type="text" class="form-control" placeholder="MM/YY" maxlength="5">
              </div>
              <div class="form-group">
                <label>CVV</label>
                <input type="text" class="form-control" placeholder="123" maxlength="3">
              </div>
            </div>
            <div class="form-group">
              <label>Card Holder Name</label>
              <input type="text" class="form-control" placeholder="Name on card">
            </div>
          </div>

          <div id="mobile-fields" class="form-section" style="display:none">
            <h4>Mobile Money Details</h4>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="tel" class="form-control" placeholder="+237 6XX XXX XXX">
            </div>
            <div class="form-text">You will receive a payment prompt on your phone.</div>
          </div>

          <div style="background:#fef3c7;border-radius:var(--radius-md);padding:14px;margin:16px 0;font-size:13px;color:#92400e">
            ⚠️ <strong>Demo mode:</strong> This is a simulated payment. No real charge will be made.
          </div>

          <div style="display:flex;gap:12px;justify-content:flex-end">
            <button type="button" class="btn btn-secondary" onclick="App.showStep(3)">← Back</button>
            <button type="submit" class="btn btn-success btn-lg">🔐 Pay & Get Ticket</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- WHY US section -->
<section style="padding:60px 0;background:var(--surface)">
  <div class="container">
    <h2 style="text-align:center;margin-bottom:40px">Why Choose BusGo?</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:28px">
      <div style="text-align:center;padding:28px">
        <div style="font-size:3rem;margin-bottom:12px">⚡</div>
        <h3>Instant Booking</h3>
        <p style="color:var(--text-500);font-size:14px">Book in minutes with real-time seat availability</p>
      </div>
      <div style="text-align:center;padding:28px">
        <div style="font-size:3rem;margin-bottom:12px">🔒</div>
        <h3>Secure Payment</h3>
        <p style="color:var(--text-500);font-size:14px">Multiple payment methods with encrypted transactions</p>
      </div>
      <div style="text-align:center;padding:28px">
        <div style="font-size:3rem;margin-bottom:12px">📱</div>
        <h3>Digital Tickets</h3>
        <p style="color:var(--text-500);font-size:14px">Download or print your ticket with QR code</p>
      </div>
      <div style="text-align:center;padding:28px">
        <div style="font-size:3rem;margin-bottom:12px">🔄</div>
        <h3>Easy Cancellation</h3>
        <p style="color:var(--text-500);font-size:14px">Cancel up to 24h before with 80% refund</p>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer style="background:#0f172a;color:#94a3b8;padding:40px 0;margin-top:auto">
  <div class="container">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:32px;margin-bottom:32px">
      <div>
        <div style="font-size:1.4rem;font-weight:800;color:#fff;margin-bottom:8px">🚌 BusGo</div>
        <p style="font-size:14px">The fastest way to book intercity bus tickets in Cameroon.</p>
      </div>
      <div>
        <div style="font-weight:700;color:#e2e8f0;margin-bottom:12px">Quick Links</div>
        <div style="display:flex;flex-direction:column;gap:6px;font-size:14px">
          <a href="index.php" style="color:#94a3b8">Search Buses</a>
          <a href="bookings.php" style="color:#94a3b8">My Bookings</a>
          <a href="contact.php" style="color:#94a3b8">Contact Us</a>
        </div>
      </div>
      <div>
        <div style="font-weight:700;color:#e2e8f0;margin-bottom:12px">Popular Routes</div>
        <div style="font-size:14px;display:flex;flex-direction:column;gap:6px">
          <span>Yaoundé → Douala</span>
          <span>Douala → Limbe</span>
          <span>Yaoundé → Bafoussam</span>
        </div>
      </div>
      <div>
        <div style="font-weight:700;color:#e2e8f0;margin-bottom:12px">Contact</div>
        <div style="font-size:14px;display:flex;flex-direction:column;gap:6px">
          <span>📧 support@busgo.cm</span>
          <span>📞 +237 600 000 000</span>
          <span>🕐 Mon–Sat 6am–10pm</span>
        </div>
      </div>
    </div>
    <div style="border-top:1px solid #1e293b;padding-top:24px;text-align:center;font-size:13px">
      © 2025 BusGo Tickets. All rights reserved.
    </div>
  </div>
</footer>

<script src="js/app.js"></script>
<script>
  // Set today's date as minimum
  document.getElementById('date').min = new Date().toISOString().split('T')[0];
  document.getElementById('date').value = new Date(Date.now() + 86400000).toISOString().split('T')[0];

  // Load session: populate CSRF tokens AND nav auth state
  let sessionData = {};
  fetch('php/auth/session.php')
    .then(r => r.json())
    .then(d => {
      sessionData = d;
      // Populate ALL csrf token fields on the page
      const token = d.csrf_token || '';
      document.querySelectorAll('input[name="csrf_token"]').forEach(el => el.value = token);

      // Nav
      const navAuth = document.getElementById('nav-auth');
      if (d.logged_in) {
        navAuth.innerHTML = `<span style="font-size:14px;color:var(--text-500);margin-right:4px">Hi, ${d.name}</span>
          <a href="php/auth/auth.php?action=logout" class="btn btn-secondary btn-sm">Logout</a>`;
      } else {
        navAuth.innerHTML = `<a href="login.php" class="btn btn-secondary btn-sm">Login</a>
          <a href="register.php" class="btn btn-primary btn-sm">Register</a>`;
      }
    })
    .catch(() => {
      document.getElementById('nav-auth').innerHTML =
        `<a href="login.php" class="btn btn-secondary btn-sm">Login</a>
         <a href="register.php" class="btn btn-primary btn-sm">Register</a>`;
    });

  // Refresh CSRF token before each form submission in case it expired
  async function refreshCsrf() {
    try {
      const d = await fetch('php/auth/session.php').then(r => r.json());
      const token = d.csrf_token || '';
      document.querySelectorAll('input[name="csrf_token"]').forEach(el => el.value = token);
      return token;
    } catch(e) { return ''; }
  }

  // Override App.createBooking to refresh CSRF first
  const _origCreate = App.createBooking.bind(App);
  App.createBooking = async function(form) {
    await refreshCsrf();
    return _origCreate(form);
  };

  // Override App.processPayment to refresh CSRF first
  const _origPayment = App.processPayment.bind(App);
  App.processPayment = async function(form) {
    await refreshCsrf();
    return _origPayment(form);
  };

  App.selectPayMethod = (method) => {
    document.getElementById('card-fields').style.display   = method === 'card' ? 'block' : 'none';
    document.getElementById('mobile-fields').style.display = method === 'mobile_money' ? 'block' : 'none';
    document.getElementById('pm-card').style.borderColor   = method === 'card' ? 'var(--primary)' : 'var(--border)';
    document.getElementById('pm-mobile').style.borderColor = method === 'mobile_money' ? 'var(--primary)' : 'var(--border)';
  };
  App.selectPayMethod('card');

  App.formatCard = (input) => {
    let v = input.value.replace(/\D/g,'').substring(0,16);
    input.value = v.replace(/(.{4})/g,'$1 ').trim();
  };

  // Multi-step section visibility
  App.showStep = (n) => {
    document.getElementById('results-section')?.classList.toggle('hidden', n > 1);
    document.getElementById('seat-section')?.classList.toggle('hidden', n !== 2);
    document.getElementById('booking-form-section')?.classList.toggle('hidden', n !== 3);
    document.getElementById('payment-section')?.classList.toggle('hidden', n !== 4);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };
</script>
</body>
</html>
