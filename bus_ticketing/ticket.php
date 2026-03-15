<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Ticket — BusGo</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="page-wrap">

<nav class="navbar">
  <div class="container">
    <div class="navbar-inner">
      <a href="index.php" class="navbar-brand">🚌 Bus<span>Go</span></a>
      <div class="navbar-actions">
        <a href="bookings.php" class="btn btn-secondary btn-sm">My Bookings</a>
        <a href="php/auth/auth.php?action=logout" class="btn btn-ghost btn-sm">Logout</a>
      </div>
    </div>
  </div>
</nav>

<main style="padding:40px 0">
  <div class="container-sm">
    <div id="ticket-container">
      <div class="empty-state">
        <div class="spinner spinner-dark" style="width:40px;height:40px;border-width:4px;margin:0 auto"></div>
        <p>Loading your ticket...</p>
      </div>
    </div>
  </div>
</main>

<script src="js/app.js"></script>
<script>
  const ticketId = new URLSearchParams(window.location.search).get('id');

  async function loadTicket() {
    const container = document.getElementById('ticket-container');
    if (!ticketId) {
      container.innerHTML = '<div class="empty-state"><div class="empty-icon">😕</div><h3>Ticket not found</h3><a href="bookings.php" class="btn btn-primary">My Bookings</a></div>';
      return;
    }

    const res = await App.api(`php/ticket/ticket.php?action=view&id=${ticketId}`);
    if (!res.success || !res.ticket) {
      container.innerHTML = `<div class="empty-state"><div class="empty-icon">❌</div><h3>Ticket not found</h3><p>${res.message}</p><a href="bookings.php" class="btn btn-primary">My Bookings</a></div>`;
      return;
    }

    const t = res.ticket;
    const dep = new Date(t.departure_time);
    const arr = new Date(t.arrival_time);
    const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(t.ticket_number+'|'+t.booking_ref)}`;

    container.innerHTML = `
    <div style="text-align:center;margin-bottom:24px">
      <div class="badge badge-success" style="font-size:14px;padding:8px 20px">✓ Ticket Confirmed</div>
      <h2 style="margin-top:12px">Your ticket is ready!</h2>
      <p style="color:var(--text-500)">Present this ticket at boarding (print or show on phone)</p>
    </div>

    <div class="ticket-view">
      <div class="ticket-top">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px">
          <div>
            <div style="font-size:1.6rem;font-weight:800">BusGo e-Ticket</div>
            <div style="opacity:.8;font-size:14px;margin-top:2px">${t.bus_name} · ${t.bus_number}</div>
          </div>
          <div style="text-align:right">
            <div style="font-size:11px;opacity:.7;text-transform:uppercase;letter-spacing:.8px">Ticket No.</div>
            <div style="font-family:monospace;font-size:18px;font-weight:700">${t.ticket_number}</div>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:16px">
          <div>
            <div style="font-size:2rem;font-weight:800">${t.origin}</div>
            <div style="opacity:.8">${dep.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div>
          </div>
          <div style="flex:1;text-align:center">
            <div style="border-top:2px dashed rgba(255,255,255,.4);position:relative;margin:10px 0">
              <span style="position:absolute;top:-12px;left:50%;transform:translateX(-50%);font-size:20px">🚌</span>
            </div>
            <div style="font-size:13px;opacity:.7">${t.duration_hours}h journey</div>
          </div>
          <div style="text-align:right">
            <div style="font-size:2rem;font-weight:800">${t.destination}</div>
            <div style="opacity:.8">${arr.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}</div>
          </div>
        </div>
      </div>

      <div class="ticket-hole">
        <div class="hole-circle"></div>
        <div class="hole-line"></div>
        <div class="hole-circle"></div>
      </div>

      <div class="ticket-details">
        <div style="display:grid;grid-template-columns:1fr auto;gap:24px;align-items:start">
          <div>
            <div class="detail-row">
              <div class="detail-item">
                <div class="label">Passenger</div>
                <div class="value">${t.passenger_name}</div>
              </div>
              <div class="detail-item">
                <div class="label">Phone</div>
                <div class="value">${t.passenger_phone}</div>
              </div>
              <div class="detail-item">
                <div class="label">Seat(s)</div>
                <div class="value" style="color:var(--primary);font-size:18px">${t.seats}</div>
              </div>
              <div class="detail-item">
                <div class="label">Date</div>
                <div class="value">${dep.toLocaleDateString([],{weekday:'short',month:'short',day:'numeric',year:'numeric'})}</div>
              </div>
              <div class="detail-item">
                <div class="label">Booking Ref</div>
                <div class="value" style="font-family:monospace">${t.booking_ref}</div>
              </div>
              <div class="detail-item">
                <div class="label">Class</div>
                <div class="value">${t.bus_type}</div>
              </div>
            </div>
            ${t.amenities ? `<div style="margin-top:12px"><div style="font-size:11px;color:var(--text-500);text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px">Amenities</div>
            <div class="amenity-list">${t.amenities.split(',').map(a=>`<span class="amenity">${a.trim()}</span>`).join('')}</div></div>` : ''}
          </div>
          <div style="text-align:center">
            <img src="${qrUrl}" alt="QR Code" style="width:120px;height:120px;border-radius:8px;border:2px solid var(--border)">
            <div style="font-size:11px;color:var(--text-500);margin-top:6px">Scan at boarding</div>
          </div>
        </div>

        <div style="background:#fef9c3;border-radius:var(--radius-md);padding:12px 16px;margin-top:20px;font-size:13px;color:#854d0e">
          ⚠️ Arrive 30 minutes before departure · Bring this ticket + valid ID · Non-transferable
        </div>
      </div>

      <div style="padding:16px 32px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;background:var(--bg)">
        <div style="font-size:13px;color:var(--text-500)">Total paid</div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--primary)">${parseInt(t.total_amount).toLocaleString()} FCFA</div>
      </div>
    </div>

    <div class="ticket-actions" style="margin-top:20px;justify-content:center">
      <a href="php/ticket/ticket.php?action=download&id=${ticketId}" target="_blank" class="btn btn-primary btn-lg">
        ⬇ Download / Print Ticket
      </a>
      <a href="bookings.php" class="btn btn-secondary btn-lg">📋 All Bookings</a>
      <a href="index.php" class="btn btn-ghost">🔍 Book Another</a>
    </div>`;
  }

  loadTicket();
</script>
</body>
</html>
