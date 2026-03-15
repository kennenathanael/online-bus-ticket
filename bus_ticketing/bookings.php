<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Bookings — BusGo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="page-wrap">

<nav class="navbar">
  <div class="container">
    <div class="navbar-inner">
      <a href="index.php" class="navbar-brand">🚌 Bus<span>Go</span></a>
      <nav class="navbar-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="bookings.php" class="nav-link active">My Bookings</a>
      </nav>
      <div class="navbar-actions">
        <a href="php/auth/auth.php?action=logout" class="btn btn-secondary btn-sm">Logout</a>
      </div>
    </div>
  </div>
</nav>

<main>
  <div class="container-sm">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px">
      <div>
        <h1>My Bookings</h1>
        <p style="color:var(--text-500)">Manage all your bus tickets</p>
      </div>
      <a href="index.php" class="btn btn-primary">+ New Booking</a>
    </div>

    <!-- Filter tabs -->
    <div class="tabs">
      <button class="tab-btn active" data-filter="all">All</button>
      <button class="tab-btn" data-filter="confirmed">Confirmed</button>
      <button class="tab-btn" data-filter="pending">Pending</button>
      <button class="tab-btn" data-filter="cancelled">Cancelled</button>
    </div>

    <div id="my-bookings-list">
      <div class="empty-state">
        <div class="spinner spinner-dark" style="width:36px;height:36px;border-width:3px;margin:0 auto"></div>
        <p>Loading bookings...</p>
      </div>
    </div>
  </div>
</main>

<!-- Cancel Modal -->
<div class="modal-overlay" id="modal-cancel">
  <div class="modal">
    <div class="modal-header">
      <h3>Cancel Booking</h3>
      <button class="modal-close" onclick="App.closeModal('modal-cancel')">✕</button>
    </div>
    <div class="modal-body">
      <div style="background:#fef2f2;border-radius:var(--radius-md);padding:16px;margin-bottom:20px;font-size:14px;color:#991b1b">
        ⚠️ Cancellations made more than 24 hours before departure receive an 80% refund.
        Within 24 hours: no refund.
      </div>
      <form id="cancel-form" onsubmit="event.preventDefault(); handleCancel(this)">
        <input type="hidden" name="csrf_token" id="cancel-csrf" value="">
        <input type="hidden" name="booking_id" id="cancel-booking-id">
        <div class="form-group">
          <label>Reason for cancellation (optional)</label>
          <textarea name="reason" class="form-control" rows="3" placeholder="Tell us why you're cancelling..."></textarea>
        </div>
        <div style="display:flex;gap:12px;margin-top:16px">
          <button type="button" class="btn btn-secondary btn-block" onclick="App.closeModal('modal-cancel')">Keep Booking</button>
          <button type="submit" class="btn btn-danger btn-block">Confirm Cancellation</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="js/app.js"></script>
<script>
  let allBookings = [];

  fetch('php/auth/session.php').then(r=>r.json()).then(d => {
    if (!d.logged_in) window.location = 'login.php';
    document.getElementById('cancel-csrf').value = d.csrf_token || '';
    App.loadMyBookings().then(() => {
      // Store bookings for filtering
      const items = document.querySelectorAll('#my-bookings-list .card');
      // Filter tabs
      document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          filterBookings(btn.dataset.filter);
        });
      });
    });
  });

  function filterBookings(status) {
    document.querySelectorAll('#my-bookings-list .card').forEach(card => {
      if (status === 'all') {
        card.style.display = '';
      } else {
        const badge = card.querySelector('.badge');
        const match = badge && badge.textContent.trim().toLowerCase() === status;
        card.style.display = match ? '' : 'none';
      }
    });
  }

  async function handleCancel(form) {
    const btn = form.querySelector('[type=submit]');
    btn.innerHTML = '<span class="spinner"></span> Cancelling...';
    btn.disabled = true;

    const fd = new FormData(form);
    const res = await App.api('php/booking/booking.php?action=cancel', { method:'POST', body:fd });

    btn.innerHTML = 'Confirm Cancellation';
    btn.disabled = false;

    App.toast(res.message, res.success ? 'success' : 'error');
    if (res.success) {
      App.closeModal('modal-cancel');
      await App.loadMyBookings();
    }
  }

  App.showCancelModal = (id) => {
    document.getElementById('cancel-booking-id').value = id;
    App.openModal('modal-cancel');
  };
</script>
</body>
</html>
