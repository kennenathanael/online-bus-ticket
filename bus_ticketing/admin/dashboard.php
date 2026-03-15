<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — BusGo</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="admin-layout">

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-brand">🚌 BusGo Admin</div>
  <nav class="sidebar-nav">
    <div class="sidebar-section">Main</div>
    <a href="dashboard.php" class="sidebar-link active">📊 Dashboard</a>
    <a href="dashboard.php?page=bookings" class="sidebar-link">🎫 Bookings</a>
    <a href="dashboard.php?page=users" class="sidebar-link">👥 Users</a>

    <div class="sidebar-section">Fleet</div>
    <a href="dashboard.php?page=buses" class="sidebar-link">🚌 Buses</a>
    <a href="dashboard.php?page=routes" class="sidebar-link">🗺 Routes</a>
    <a href="dashboard.php?page=schedules" class="sidebar-link">📅 Schedules</a>

    <div class="sidebar-section">Finance</div>
    <a href="dashboard.php?page=payments" class="sidebar-link">💳 Payments</a>
    <a href="dashboard.php?page=reports" class="sidebar-link">📈 Reports</a>
  </nav>
  <div style="padding:16px;border-top:1px solid rgba(255,255,255,.08)">
    <a href="../php/auth/auth.php?action=logout" class="btn btn-ghost" style="color:#94a3b8;width:100%;font-size:14px">← Logout</a>
  </div>
</aside>

<!-- MAIN -->
<div class="admin-main">
  <header class="admin-header">
    <h3 id="page-title">Dashboard</h3>
    <div style="display:flex;align-items:center;gap:12px">
      <span style="font-size:13px;color:var(--text-500)" id="admin-greeting">Loading...</span>
    </div>
  </header>

  <div class="admin-content" id="admin-content">
    <!-- Dashboard page loaded by default -->
  </div>
</div>
</div>

<!-- ADD BUS MODAL -->
<div class="modal-overlay" id="modal-add-bus">
  <div class="modal">
    <div class="modal-header"><h3>Add New Bus</h3><button class="modal-close" onclick="App.closeModal('modal-add-bus')">✕</button></div>
    <div class="modal-body">
      <form id="add-bus-form" onsubmit="event.preventDefault(); adminPost('add_bus', this, 'modal-add-bus', 'buses-tbody', r=>App.renderBusRows(r), 'buses')">
        <div class="form-row">
          <div class="form-group"><label>Bus Number *</label><input type="text" name="bus_number" class="form-control" required placeholder="CM-AB-001"></div>
          <div class="form-group"><label>Bus Name *</label><input type="text" name="bus_name" class="form-control" required placeholder="Royal Express"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Type *</label>
            <select name="type" class="form-control"><option>standard</option><option>luxury</option><option>express</option><option>VIP</option></select></div>
          <div class="form-group"><label>Total Seats *</label><input type="number" name="total_seats" class="form-control" value="45" min="10" max="70" required></div>
        </div>
        <div class="form-group"><label>Amenities</label><input type="text" name="amenities" class="form-control" placeholder="AC, WiFi, USB Charging"></div>
        <div class="modal-footer"><button type="submit" class="btn btn-primary btn-block">Add Bus</button></div>
      </form>
    </div>
  </div>
</div>

<!-- ADD ROUTE MODAL -->
<div class="modal-overlay" id="modal-add-route">
  <div class="modal">
    <div class="modal-header"><h3>Add New Route</h3><button class="modal-close" onclick="App.closeModal('modal-add-route')">✕</button></div>
    <div class="modal-body">
      <form id="add-route-form" onsubmit="event.preventDefault(); adminPost('add_route', this, 'modal-add-route', 'routes-tbody', r=>App.renderRouteRows(r), 'routes')">
        <div class="form-row">
          <div class="form-group"><label>Origin *</label><input type="text" name="origin" class="form-control" required list="cities-list"></div>
          <div class="form-group"><label>Destination *</label><input type="text" name="destination" class="form-control" required list="cities-list"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Distance (km)</label><input type="number" name="distance_km" class="form-control" step="0.1"></div>
          <div class="form-group"><label>Duration (hours)</label><input type="number" name="duration_hours" class="form-control" step="0.5"></div>
        </div>
        <div class="form-group"><label>Base Price (FCFA) *</label><input type="number" name="base_price" class="form-control" required></div>
        <div class="modal-footer"><button type="submit" class="btn btn-primary btn-block">Add Route</button></div>
      </form>
    </div>
  </div>
</div>

<!-- ADD SCHEDULE MODAL -->
<div class="modal-overlay" id="modal-add-schedule">
  <div class="modal">
    <div class="modal-header"><h3>Add Schedule</h3><button class="modal-close" onclick="App.closeModal('modal-add-schedule')">✕</button></div>
    <div class="modal-body">
      <form id="add-schedule-form" onsubmit="event.preventDefault(); adminPost('add_schedule', this, 'modal-add-schedule', 'schedules-tbody', r=>renderScheduleRows(r), 'schedules')">
        <div class="form-row">
          <div class="form-group"><label>Bus *</label><select name="bus_id" class="form-control" id="bus-select"><option>Loading...</option></select></div>
          <div class="form-group"><label>Route *</label><select name="route_id" class="form-control" id="route-select"><option>Loading...</option></select></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Departure *</label><input type="datetime-local" name="departure_time" class="form-control" required></div>
          <div class="form-group"><label>Arrival *</label><input type="datetime-local" name="arrival_time" class="form-control" required></div>
        </div>
        <div class="form-group"><label>Price (FCFA) *</label><input type="number" name="price" class="form-control" required></div>
        <div class="modal-footer"><button type="submit" class="btn btn-primary btn-block">Add Schedule</button></div>
      </form>
    </div>
  </div>
</div>

<datalist id="cities-list">
  <option value="Yaoundé"><option value="Douala"><option value="Bafoussam">
  <option value="Bamenda"><option value="Ngaoundéré"><option value="Limbe"><option value="Buea">
</datalist>

<script src="../js/app.js"></script>
<script>
const BASE = '../php/admin/admin.php';
const page = new URLSearchParams(window.location.search).get('page') || 'dashboard';

// Check admin
fetch('../php/auth/session.php').then(r=>r.json()).then(d => {
  if (!d.logged_in || d.role !== 'admin') window.location = '../login.php';
  document.getElementById('admin-greeting').textContent = 'Welcome, ' + d.name;
});

// Update sidebar active link
document.querySelectorAll('.sidebar-link').forEach(link => {
  const linkPage = new URLSearchParams(link.href.split('?')[1]).get('page') || 'dashboard';
  link.classList.toggle('active', linkPage === page);
});

// Router
const pages = { dashboard, bookings, users, buses, routes, schedules, reports };
if (pages[page]) pages[page]();

// ---- DASHBOARD ----
async function dashboard() {
  document.getElementById('page-title').textContent = 'Dashboard';
  const content = document.getElementById('admin-content');
  content.innerHTML = `
    <div class="stats-grid" style="margin-bottom:28px">
      <div class="stat-card"><div class="stat-icon stat-blue">🎫</div><div class="stat-body"><div class="stat-value" id="stat-total-bookings">—</div><div class="stat-label">Total Bookings</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-green">✓</div><div class="stat-body"><div class="stat-value" id="stat-confirmed">—</div><div class="stat-label">Confirmed</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-purple">💰</div><div class="stat-body"><div class="stat-value" id="stat-revenue" style="font-size:1.4rem">—</div><div class="stat-label">Total Revenue</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-orange">👥</div><div class="stat-body"><div class="stat-value" id="stat-users">—</div><div class="stat-label">Registered Users</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-blue">📅</div><div class="stat-body"><div class="stat-value" id="stat-today-bookings">—</div><div class="stat-label">Today's Bookings</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-green">💵</div><div class="stat-body"><div class="stat-value" id="stat-today-revenue" style="font-size:1.2rem">—</div><div class="stat-label">Today's Revenue</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-orange">🗺</div><div class="stat-body"><div class="stat-value" id="stat-routes">—</div><div class="stat-label">Active Routes</div></div></div>
      <div class="stat-card"><div class="stat-icon stat-purple">🚌</div><div class="stat-body"><div class="stat-value" id="stat-buses">—</div><div class="stat-label">Active Buses</div></div></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
      <div class="card"><div class="card-header"><div class="card-title">Quick actions</div></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:8px">
          <button class="btn btn-primary" onclick="App.openModal('modal-add-bus')">+ Add Bus</button>
          <button class="btn btn-secondary" onclick="App.openModal('modal-add-route')">+ Add Route</button>
          <button class="btn btn-secondary" onclick="window.location='dashboard.php?page=schedules';App.openModal('modal-add-schedule')">+ Add Schedule</button>
        </div>
      </div>
      <div class="card"><div class="card-header"><div class="card-title">System info</div></div>
        <div class="card-body" style="font-size:14px;display:flex;flex-direction:column;gap:8px;color:var(--text-700)">
          <div>🟢 Database: Connected</div>
          <div>🟢 XAMPP: Running</div>
          <div>📧 Email: Configured (SMTP)</div>
          <div>🔐 SSL: Enabled (localhost)</div>
        </div>
      </div>
    </div>`;
  App.loadAdminStats();
}

// ---- BUSES ----
async function buses() {
  document.getElementById('page-title').textContent = 'Manage Buses';
  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <h2>Buses</h2>
      <button class="btn btn-primary" onclick="App.openModal('modal-add-bus')">+ Add Bus</button>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Number</th><th>Name</th><th>Type</th><th>Seats</th><th>Amenities</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="buses-tbody"><tr><td colspan="7" style="text-align:center;padding:30px">Loading...</td></tr></tbody>
    </table></div>`;
  App.loadAdminTable('buses', r => App.renderBusRows(r), 'buses-tbody');
}

// ---- ROUTES ----
async function routes() {
  document.getElementById('page-title').textContent = 'Manage Routes';
  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <h2>Routes</h2>
      <button class="btn btn-primary" onclick="App.openModal('modal-add-route')">+ Add Route</button>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Origin</th><th>Destination</th><th>Distance</th><th>Duration</th><th>Base Price</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="routes-tbody"><tr><td colspan="7" style="text-align:center;padding:30px">Loading...</td></tr></tbody>
    </table></div>`;
  App.loadAdminTable('routes', r => App.renderRouteRows(r), 'routes-tbody');
}

// ---- SCHEDULES ----
async function schedules() {
  document.getElementById('page-title').textContent = 'Manage Schedules';
  // Load buses and routes for dropdowns
  const [busRes, routeRes] = await Promise.all([
    App.api(BASE + '?action=buses'),
    App.api(BASE + '?action=routes')
  ]);
  if (busRes.buses) document.getElementById('bus-select').innerHTML = busRes.buses.map(b=>`<option value="${b.id}">${b.bus_name} (${b.bus_number})</option>`).join('');
  if (routeRes.routes) document.getElementById('route-select').innerHTML = routeRes.routes.map(r=>`<option value="${r.id}">${r.origin} → ${r.destination}</option>`).join('');

  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <h2>Schedules</h2>
      <button class="btn btn-primary" onclick="App.openModal('modal-add-schedule')">+ Add Schedule</button>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Route</th><th>Bus</th><th>Departure</th><th>Arrival</th><th>Price</th><th>Seats Left</th><th>Status</th></tr></thead>
      <tbody id="schedules-tbody"></tbody>
    </table></div>`;

  App.loadAdminTable('schedules', r => renderScheduleRows(r), 'schedules-tbody');
}

function renderScheduleRows(res) {
  if (!res.schedules?.length) return '<tr><td colspan="7" style="text-align:center;padding:30px">No schedules</td></tr>';
  return res.schedules.map(s => `<tr>
    <td><strong>${s.origin}</strong> → <strong>${s.destination}</strong></td>
    <td>${s.bus_name} <small style="color:var(--text-500)">(${s.bus_number})</small></td>
    <td>${new Date(s.departure_time).toLocaleString()}</td>
    <td>${new Date(s.arrival_time).toLocaleString()}</td>
    <td style="font-weight:700;color:var(--primary)">${parseInt(s.price).toLocaleString()} FCFA</td>
    <td>${s.available_seats}</td>
    <td><span class="badge badge-${s.status==='scheduled'?'success':s.status==='completed'?'info':s.status==='cancelled'?'danger':'warning'}">${s.status}</span></td>
  </tr>`).join('');
}

// ---- BOOKINGS ----
async function bookings() {
  document.getElementById('page-title').textContent = 'All Bookings';
  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap">
      <input type="text" id="booking-search" class="form-control" placeholder="Search by ref, name, email..." style="max-width:300px" oninput="loadBookings()">
      <select class="form-control" id="booking-status" style="width:auto" onchange="loadBookings()">
        <option value="">All statuses</option><option>confirmed</option><option>pending</option><option>cancelled</option>
      </select>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Ref</th><th>Passenger</th><th>Route</th><th>Departure</th><th>Seats</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody id="bookings-tbody"></tbody>
    </table></div>
    <div id="booking-pagination" style="margin-top:16px;text-align:center"></div>`;
  loadBookings();
}

async function loadBookings(page=1) {
  const search = document.getElementById('booking-search')?.value || '';
  const status = document.getElementById('booking-status')?.value || '';
  const res = await App.api(`${BASE}?action=bookings&page=${page}&search=${encodeURIComponent(search)}&status=${status}`);
  const tbody = document.getElementById('bookings-tbody');
  if (!tbody) return;
  if (!res.bookings?.length) { tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:30px">No bookings found</td></tr>'; return; }
  tbody.innerHTML = res.bookings.map(b=>`<tr>
    <td style="font-family:monospace;font-weight:700">${b.booking_ref}</td>
    <td>${b.passenger_name}<br><small style="color:var(--text-500)">${b.user_name}</small></td>
    <td>${b.origin} → ${b.destination}</td>
    <td style="white-space:nowrap">${new Date(b.departure_time).toLocaleString()}</td>
    <td>${b.seats || '—'}</td>
    <td style="font-weight:700">${parseInt(b.total_amount).toLocaleString()} FCFA</td>
    <td><span class="badge badge-${b.status==='confirmed'?'success':b.status==='pending'?'warning':'danger'}">${b.status}</span></td>
    <td style="white-space:nowrap">${new Date(b.created_at).toLocaleDateString()}</td>
  </tr>`).join('');
}

// ---- USERS ----
async function users() {
  document.getElementById('page-title').textContent = 'Registered Users';
  document.getElementById('admin-content').innerHTML = `
    <div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Bookings</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody id="users-tbody"></tbody>
    </table></div>`;
  const res = await App.api(BASE + '?action=users');
  const tbody = document.getElementById('users-tbody');
  if (!res.users?.length) { tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px">No users</td></tr>'; return; }
  tbody.innerHTML = res.users.map(u=>`<tr>
    <td><strong>${u.full_name}</strong></td>
    <td>${u.email}</td><td>${u.phone}</td>
    <td><span class="badge badge-${u.role==='admin'?'danger':'info'}">${u.role}</span></td>
    <td style="font-weight:700">${u.booking_count}</td>
    <td>${new Date(u.created_at).toLocaleDateString()}</td>
    <td>${u.id > 1 ? `<button class="btn btn-sm btn-secondary" onclick="toggleUserRole(${u.id}, this)">${u.role==='admin'?'Make User':'Make Admin'}</button>` : '<span style="color:var(--text-300)">—</span>'}</td>
  </tr>`).join('');
}

async function toggleUserRole(id, btn) {
  const fd = new FormData(); fd.append('id', id);
  const res = await App.api(BASE + '?action=toggle_user', { method:'POST', body:fd });
  App.toast(res.message, res.success ? 'success' : 'error');
  if (res.success) users();
}

// ---- REPORTS ----
async function reports() {
  document.getElementById('page-title').textContent = 'Revenue Reports';
  document.getElementById('admin-content').innerHTML = `
    <div style="display:flex;gap:12px;margin-bottom:20px;align-items:flex-end;flex-wrap:wrap">
      <div class="form-group"><label>From</label><input type="date" id="report-from" class="form-control" value="${new Date(Date.now()-30*86400000).toISOString().split('T')[0]}"></div>
      <div class="form-group"><label>To</label><input type="date" id="report-to" class="form-control" value="${new Date().toISOString().split('T')[0]}"></div>
      <button class="btn btn-primary" onclick="loadReport()">Generate</button>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Transactions</th><th>Revenue</th><th>Method</th></tr></thead>
      <tbody id="report-tbody"><tr><td colspan="4" style="text-align:center;padding:30px">Select date range and click Generate</td></tr></tbody>
    </table></div>`;
}

async function loadReport() {
  const from = document.getElementById('report-from').value;
  const to   = document.getElementById('report-to').value;
  const res  = await App.api(`${BASE}?action=revenue_report&from=${from}&to=${to}`);
  const tbody = document.getElementById('report-tbody');
  if (!res.report?.length) { tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:20px">No data for this period</td></tr>'; return; }
  tbody.innerHTML = res.report.map(r=>`<tr><td>${r.date}</td><td>${r.transactions}</td><td style="font-weight:700;color:var(--primary)">${parseInt(r.revenue).toLocaleString()} FCFA</td><td>${r.method}</td></tr>`).join('');
}

// Shared admin POST helper
async function adminPost(action, form, modalId, tbodyId, renderFn, reloadAction) {
  const btn = form.querySelector('[type=submit]');
  btn.innerHTML = '<span class="spinner"></span>';
  btn.disabled = true;
  const fd = new FormData(form);
  const res = await App.api(`${BASE}?action=${action}`, { method:'POST', body:fd });
  btn.innerHTML = btn.textContent || 'Save';
  btn.disabled = false;
  App.toast(res.message, res.success ? 'success' : 'error');
  if (res.success) {
    App.closeModal(modalId);
    form.reset();
    App.loadAdminTable(reloadAction, renderFn, tbodyId);
  }
}
</script>
</body>
</html>
