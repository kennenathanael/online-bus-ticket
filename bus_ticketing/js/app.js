/* ============================================================
   BusGo Ticketing System — Main JavaScript
   ============================================================ */

const App = {
  baseUrl: (function() {
    // Automatically detect base URL from current script location
    const scripts = document.querySelectorAll('script[src]');
    for (const s of scripts) {
      if (s.src.includes('/js/app.js')) {
        return s.src.replace('/js/app.js', '');
      }
    }
    // Fallback: use current page path up to the project folder
    const path = window.location.pathname;
    const parts = path.split('/');
    parts.pop(); // remove filename
    return window.location.origin + parts.join('/');
  })(),
  selectedSchedule: null,
  selectedSeats: [],
  currentBookingId: null,
  lockTimer: null,

  // ---- INIT ----
  init() {
    this.initNavbar();
    this.initForms();
    this.initTabs();
    this.initModals();
  },

  // ---- API helper ----
  async api(url, options = {}) {
    try {
      const resp = await fetch(url, { headers: { 'Accept': 'application/json' }, ...options });
      const data = await resp.json();
      return data;
    } catch (e) {
      return { success: false, message: 'Network error. Please try again.' };
    }
  },

  // ---- Toast notifications ----
  toast(message, type = 'info', duration = 4000) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }
    const icons = { success: '✓', error: '✕', info: 'ℹ', warning: '⚠' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span>${icons[type] || icons.info}</span> ${message}`;
    container.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(100px)'; setTimeout(() => toast.remove(), 300); }, duration);
  },

  // ---- Loading overlay ----
  loading(show) {
    let overlay = document.getElementById('loading-overlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'loading-overlay';
      overlay.className = 'loading-overlay';
      overlay.innerHTML = '<div class="spinner spinner-dark" style="width:40px;height:40px;border-width:4px"></div><div style="color:var(--text-700);font-weight:600">Please wait...</div>';
      document.body.appendChild(overlay);
    }
    overlay.classList.toggle('show', show);
  },

  // ---- Navbar toggle ----
  initNavbar() {
    const hamburger = document.querySelector('.hamburger');
    const navMenu   = document.querySelector('.navbar-nav');
    if (hamburger && navMenu) {
      hamburger.addEventListener('click', () => navMenu.classList.toggle('open'));
    }
    // Mark active link
    const path = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
      if (link.getAttribute('href') && path.endsWith(link.getAttribute('href').split('/').pop())) {
        link.classList.add('active');
      }
    });
  },

  // ---- Tabs ----
  initTabs() {
    document.querySelectorAll('.tabs').forEach(tabGroup => {
      tabGroup.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          const target = btn.dataset.tab;
          tabGroup.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          const paneContainer = tabGroup.nextElementSibling;
          if (paneContainer) {
            paneContainer.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            const pane = paneContainer.querySelector(`#tab-${target}`);
            if (pane) pane.classList.add('active');
          }
        });
      });
    });
  },

  // ---- Modals ----
  initModals() {
    document.querySelectorAll('[data-modal]').forEach(trigger => {
      trigger.addEventListener('click', () => this.openModal(trigger.dataset.modal));
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', e => { if (e.target === overlay) this.closeModal(overlay.id); });
      const closeBtn = overlay.querySelector('.modal-close');
      if (closeBtn) closeBtn.addEventListener('click', () => this.closeModal(overlay.id));
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => this.closeModal(m.id)); });
  },

  openModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('open');
  },

  closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('open');
  },

  // ---- Form handling ----
  initForms() {
    document.querySelectorAll('form[data-ajax]').forEach(form => {
      form.addEventListener('submit', async e => {
        e.preventDefault();
        await this.submitForm(form);
      });
    });
  },

  async submitForm(form) {
    const btn = form.querySelector('[type=submit]');
    const originalText = btn?.innerHTML;
    if (btn) { btn.innerHTML = '<span class="spinner"></span> Please wait...'; btn.disabled = true; }

    const formData = new FormData(form);
    const action = form.action || form.dataset.action;

    const res = await this.api(action, { method: 'POST', body: formData });

    if (btn) { btn.innerHTML = originalText; btn.disabled = false; }

    if (res.success) {
      this.toast(res.message, 'success');
      if (res.redirect) setTimeout(() => window.location = res.redirect, 800);
      if (form.dataset.closeModal) this.closeModal(form.dataset.closeModal);
      if (form.dataset.reload) setTimeout(() => window.location.reload(), 800);
    } else {
      this.toast(res.message || 'An error occurred', 'error');
    }
    return res;
  },

  // ============================================================
  // SEARCH & BOOKING FLOW
  // ============================================================

  // ---- Search buses ----
  async searchBuses(form) {
    const data = new FormData(form);
    const params = new URLSearchParams(data);
    const container = document.getElementById('search-results');

    container.innerHTML = '<div class="empty-state"><div class="spinner spinner-dark" style="width:40px;height:40px;border-width:4px;margin:0 auto"></div><p>Searching available buses...</p></div>';

    const res = await this.api(`${this.baseUrl}/php/booking/booking.php?action=search&${params}`);
    if (!res.success) {
      container.innerHTML = `<div class="empty-state"><div class="empty-icon">🔍</div><h3>No buses found</h3><p>${res.message}</p></div>`;
      return;
    }

    if (res.count === 0) {
      container.innerHTML = `<div class="empty-state"><div class="empty-icon">😕</div><h3>No buses available</h3><p>Try a different date or route.</p></div>`;
      return;
    }

    container.innerHTML = res.schedules.map(s => this.renderResultCard(s)).join('');
    document.getElementById('results-section')?.classList.remove('hidden');
    document.getElementById('results-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  },

  renderResultCard(s) {
    const depTime = new Date(s.departure_time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const arrTime = new Date(s.arrival_time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const depDate = new Date(s.departure_time).toLocaleDateString([], { weekday: 'short', month: 'short', day: 'numeric' });
    const amenities = (s.amenities || '').split(',').filter(Boolean).map(a => `<span class="amenity">${a.trim()}</span>`).join('');

    return `<div class="result-card" onclick="App.selectSchedule(this, ${JSON.stringify(s).replace(/"/g, '&quot;')})">
      <div class="result-header">
        <div>
          <div style="font-weight:800;font-size:1.05rem">${s.bus_name} <span style="color:var(--text-500);font-weight:400;font-size:13px">#${s.bus_number}</span></div>
          <div class="bus-type-badge" style="margin-top:4px;display:inline-block">${s.bus_type}</div>
        </div>
        <div style="text-align:right">
          <div class="result-price">${parseInt(s.price).toLocaleString()} FCFA</div>
          <div style="font-size:12px;color:var(--text-500)">${s.available_seats} seats left</div>
        </div>
      </div>
      <div class="result-route">
        <div class="result-city">${s.origin} <div class="result-time">${depTime}</div></div>
        <div class="result-arrow"></div>
        <div style="font-size:13px;color:var(--text-500)">${s.duration_hours}h · ${s.distance_km}km</div>
        <div class="result-arrow" style="transform:scaleX(-1)"></div>
        <div class="result-city" style="text-align:right">${s.destination} <div class="result-time">${arrTime}</div></div>
      </div>
      <div class="result-meta">
        <span>📅 ${depDate}</span>
        <span>💺 ${s.available_seats} available</span>
      </div>
      <div class="amenity-list">${amenities}</div>
    </div>`;
  },

  selectSchedule(el, schedule) {
    document.querySelectorAll('.result-card').forEach(c => c.classList.remove('selected'));
    el.classList.add('selected');
    this.selectedSchedule = schedule;
    this.loadSeatMap(schedule.id, parseInt(document.getElementById('passengers')?.value || 1));
    document.getElementById('seat-section')?.classList.remove('hidden');
    document.getElementById('seat-section')?.scrollIntoView({ behavior: 'smooth' });
  },

  // ---- Seat map ----
  async loadSeatMap(scheduleId, maxSeats) {
    const container = document.getElementById('seat-grid');
    if (!container) return;
    container.innerHTML = '<div class="spinner spinner-dark" style="margin:20px auto;display:block;width:30px;height:30px;border-width:3px"></div>';

    const res = await this.api(`${this.baseUrl}/php/booking/booking.php?action=seats&schedule_id=${scheduleId}`);
    if (!res.success) { this.toast(res.message, 'error'); return; }

    this.selectedSeats = [];
    this.updateSelectedSeatsDisplay();

    const seats = res.seats;
    let html = '<div class="bus-front">🚌 FRONT OF BUS</div><div class="seat-grid">';

    seats.forEach((seat, i) => {
      if (i > 0 && i % 5 === 0) html += ''; // row break handled by grid
      const isAisle = (i % 5 === 2);
      if (isAisle) {
        html += `<div class="seat aisle"></div>`;
      }
      const cls = seat.status === 'available' ? 'available' : seat.status === 'booked' ? 'booked' : 'locked';
      const click = cls === 'available' ? `onclick="App.toggleSeat(this, ${seat.id}, '${seat.seat_number}', ${maxSeats})"` : '';
      html += `<div class="seat ${cls}" data-seat-id="${seat.id}" data-seat-num="${seat.seat_number}" ${click}>${seat.seat_number}</div>`;
    });

    html += '</div>';
    container.innerHTML = html;
  },

  toggleSeat(el, seatId, seatNum, maxSeats) {
    if (el.classList.contains('selected')) {
      el.classList.remove('selected');
      el.classList.add('available');
      this.selectedSeats = this.selectedSeats.filter(s => s.id !== seatId);
    } else {
      if (this.selectedSeats.length >= maxSeats) {
        this.toast(`You can only select ${maxSeats} seat(s)`, 'warning');
        return;
      }
      el.classList.add('selected');
      el.classList.remove('available');
      this.selectedSeats.push({ id: seatId, num: seatNum });
    }
    this.updateSelectedSeatsDisplay();
  },

  updateSelectedSeatsDisplay() {
    const display = document.getElementById('selected-seats-display');
    const proceedBtn = document.getElementById('btn-proceed-booking');
    if (display) {
      display.textContent = this.selectedSeats.length > 0
        ? 'Selected: ' + this.selectedSeats.map(s => s.num).join(', ')
        : 'No seats selected';
    }
    if (proceedBtn) proceedBtn.disabled = this.selectedSeats.length === 0;
  },

  async proceedToBooking() {
    if (this.selectedSeats.length === 0) { this.toast('Please select a seat', 'warning'); return; }
    if (!this.selectedSchedule) { this.toast('Please select a bus', 'warning'); return; }

    this.loading(true);
    const res = await this.api(`${this.baseUrl}/php/booking/booking.php?action=lock`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ seat_ids: this.selectedSeats.map(s => s.id), schedule_id: this.selectedSchedule.id })
    });
    this.loading(false);

    if (!res.success) { this.toast(res.message, 'error'); return; }

    // Start 10-min countdown
    this.startLockTimer(600);

    // Fill booking form
    document.getElementById('booking-schedule-id').value  = this.selectedSchedule.id;
    document.getElementById('booking-seat-ids').value     = JSON.stringify(this.selectedSeats.map(s => s.id));
    document.getElementById('booking-seats-label').textContent = this.selectedSeats.map(s => s.num).join(', ');
    document.getElementById('booking-route-label').textContent = `${this.selectedSchedule.origin} → ${this.selectedSchedule.destination}`;
    document.getElementById('booking-price-label').textContent = (parseInt(this.selectedSchedule.price) * this.selectedSeats.length).toLocaleString() + ' FCFA';
    const totalEl = document.getElementById('booking-total');
    if (totalEl) totalEl.textContent = (parseInt(this.selectedSchedule.price) * this.selectedSeats.length).toLocaleString() + ' FCFA';

    this.showStep(3);
  },

  startLockTimer(seconds) {
    const display = document.getElementById('lock-timer');
    if (!display) return;
    clearInterval(this.lockTimer);
    let remaining = seconds;
    this.lockTimer = setInterval(() => {
      remaining--;
      const m = String(Math.floor(remaining / 60)).padStart(2, '0');
      const s = String(remaining % 60).padStart(2, '0');
      display.textContent = `${m}:${s}`;
      if (remaining <= 60) display.style.color = 'var(--danger)';
      if (remaining <= 0) {
        clearInterval(this.lockTimer);
        this.toast('Seat hold expired. Please select seats again.', 'error');
        this.showStep(2);
      }
    }, 1000);
  },

  // ---- Create booking ----
  async createBooking(form) {
    const btn = form.querySelector('[type=submit]');
    const origText = btn?.innerHTML;
    if (btn) { btn.innerHTML = '<span class="spinner"></span> Processing...'; btn.disabled = true; }

    const formData = new FormData(form);
    const res = await this.api(`${this.baseUrl}/php/booking/booking.php?action=create`, { method: 'POST', body: formData });

    if (btn) { btn.innerHTML = origText; btn.disabled = false; }

    if (!res.success) { this.toast(res.message, 'error'); return; }

    this.currentBookingId = res.booking_id;
    document.getElementById('payment-booking-id').value = res.booking_id;
    document.getElementById('payment-amount-label').textContent = parseInt(res.total).toLocaleString() + ' FCFA';
    document.getElementById('payment-ref-label').textContent = res.booking_ref;
    this.showStep(4);
  },

  // ---- Process payment ----
  async processPayment(form) {
    const btn = form.querySelector('[type=submit]');
    const origText = btn?.innerHTML;
    if (btn) { btn.innerHTML = '<span class="spinner"></span> Processing payment...'; btn.disabled = true; }

    const formData = new FormData(form);
    const res = await this.api(`${this.baseUrl}/php/booking/payment.php?action=process`, { method: 'POST', body: formData });

    if (btn) { btn.innerHTML = origText; btn.disabled = false; }

    if (!res.success) { this.toast(res.message, 'error'); return; }

    clearInterval(this.lockTimer);
    this.toast('Payment successful! Redirecting to your ticket...', 'success');
    setTimeout(() => window.location = `${this.baseUrl}/ticket.php?id=${res.ticket_id}`, 1500);
  },

  // ---- Step navigation ----
  showStep(n) {
    document.querySelectorAll('.booking-step').forEach((el, i) => {
      el.classList.toggle('active', i + 1 === n);
    });
    document.querySelectorAll('.step').forEach((s, i) => {
      s.classList.remove('active', 'done', 'pending');
      if (i + 1 < n) s.classList.add('done');
      else if (i + 1 === n) s.classList.add('active');
      else s.classList.add('pending');
    });
    document.querySelectorAll('.step-line').forEach((l, i) => {
      l.classList.toggle('done', i + 1 < n);
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  },

  // ============================================================
  // MY BOOKINGS PAGE
  // ============================================================
  async loadMyBookings() {
    const container = document.getElementById('my-bookings-list');
    if (!container) return;

    const res = await this.api(`${this.baseUrl}/php/booking/booking.php?action=my_bookings`);
    if (!res.success) { container.innerHTML = '<div class="empty-state"><p>' + res.message + '</p></div>'; return; }

    if (res.bookings.length === 0) {
      container.innerHTML = `<div class="empty-state"><div class="empty-icon">🎫</div><h3>No bookings yet</h3><p>Search for a bus and book your first ticket!</p><a href="${this.baseUrl}/index.php" class="btn btn-primary">Search Buses</a></div>`;
      return;
    }

    container.innerHTML = res.bookings.map(b => this.renderBookingCard(b)).join('');
  },

  renderBookingCard(b) {
    const statusColors = { confirmed:'badge-success', pending:'badge-warning', cancelled:'badge-danger', completed:'badge-info' };
    const dep = new Date(b.departure_time);
    const canCancel = b.status === 'confirmed' && dep > new Date();
    return `<div class="card" style="margin-bottom:16px">
      <div class="card-header">
        <div>
          <span style="font-family:monospace;font-weight:700;font-size:16px">${b.booking_ref}</span>
          <span class="badge ${statusColors[b.status] || 'badge-gray'}" style="margin-left:10px">${b.status}</span>
        </div>
        <div style="font-size:13px;color:var(--text-500)">${new Date(b.created_at).toLocaleDateString()}</div>
      </div>
      <div class="card-body">
        <div style="font-size:1.2rem;font-weight:700;margin-bottom:8px">${b.origin} → ${b.destination}</div>
        <div style="display:flex;gap:24px;flex-wrap:wrap;font-size:14px;color:var(--text-500);margin-bottom:12px">
          <span>🚌 ${b.bus_name} (${b.bus_number})</span>
          <span>📅 ${dep.toLocaleString()}</span>
          <span>💺 Seats: ${b.seats || 'N/A'}</span>
          <span>💰 ${parseInt(b.total_amount).toLocaleString()} FCFA</span>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          ${b.ticket_number ? `<a href="${this.baseUrl}/ticket.php?id=${b.id}" class="btn btn-primary btn-sm">🎫 View Ticket</a>
          <a href="${this.baseUrl}/php/ticket/ticket.php?action=download&id=${b.id}" target="_blank" class="btn btn-secondary btn-sm">⬇ Download</a>` : ''}
          ${canCancel ? `<button class="btn btn-danger btn-sm" onclick="App.showCancelModal(${b.id})">✕ Cancel</button>` : ''}
        </div>
      </div>
    </div>`;
  },

  showCancelModal(bookingId) {
    document.getElementById('cancel-booking-id').value = bookingId;
    this.openModal('modal-cancel');
  },

  async cancelBooking(form) {
    const res = await this.submitForm(form);
    if (res?.success) { this.closeModal('modal-cancel'); await this.loadMyBookings(); }
  },

  // ============================================================
  // ADMIN HELPERS
  // ============================================================
  async loadAdminStats() {
    const res = await this.api(`${this.baseUrl}/php/admin/admin.php?action=stats`);
    if (!res.success) return;
    const s = res.stats;
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('stat-total-bookings', s.total_bookings);
    set('stat-confirmed', s.confirmed);
    set('stat-revenue', parseInt(s.total_revenue).toLocaleString() + ' FCFA');
    set('stat-users', s.total_users);
    set('stat-today-bookings', s.today_bookings);
    set('stat-today-revenue', parseInt(s.today_revenue).toLocaleString() + ' FCFA');
    set('stat-routes', s.total_routes);
    set('stat-buses', s.total_buses);
  },

  async loadAdminTable(action, renderFn, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:30px"><div class="spinner spinner-dark" style="margin:0 auto;width:30px;height:30px;border-width:3px"></div></td></tr>';
    const res = await this.api(`${this.baseUrl}/php/admin/admin.php?action=${action}`);
    if (!res.success) { container.innerHTML = '<tr><td colspan="10" style="text-align:center;color:var(--danger)">' + res.message + '</td></tr>'; return; }
    container.innerHTML = renderFn(res);
  },

  renderBusRows(res) {
    if (!res.buses?.length) return '<tr><td colspan="7" style="text-align:center;padding:30px">No buses found</td></tr>';
    return res.buses.map(b => `<tr>
      <td><strong>${b.bus_number}</strong></td>
      <td>${b.bus_name}</td>
      <td><span class="badge badge-info">${b.type}</span></td>
      <td>${b.total_seats}</td>
      <td style="font-size:12px;max-width:200px">${b.amenities || '—'}</td>
      <td><span class="badge ${b.is_active ? 'badge-success' : 'badge-danger'}">${b.is_active ? 'Active' : 'Inactive'}</span></td>
      <td><button class="btn btn-sm btn-secondary" onclick="App.editBus(${JSON.stringify(b).replace(/"/g,'&quot;')})">Edit</button>
          <button class="btn btn-sm btn-danger" onclick="App.deleteBus(${b.id})" style="margin-left:4px">Delete</button></td>
    </tr>`).join('');
  },

  renderRouteRows(res) {
    if (!res.routes?.length) return '<tr><td colspan="7" style="text-align:center;padding:30px">No routes found</td></tr>';
    return res.routes.map(r => `<tr>
      <td><strong>${r.origin}</strong></td><td><strong>${r.destination}</strong></td>
      <td>${r.distance_km} km</td><td>${r.duration_hours} hrs</td>
      <td style="font-weight:700;color:var(--primary)">${parseInt(r.base_price).toLocaleString()} FCFA</td>
      <td><span class="badge ${r.is_active ? 'badge-success' : 'badge-danger'}">${r.is_active ? 'Active' : 'Inactive'}</span></td>
      <td><button class="btn btn-sm btn-secondary" onclick="App.editRoute(${JSON.stringify(r).replace(/"/g,'&quot;')})">Edit</button></td>
    </tr>`).join('');
  },

  async deleteBus(id) {
    if (!confirm('Delete this bus?')) return;
    const fd = new FormData();
    fd.append('id', id);
    const res = await this.api(`${this.baseUrl}/php/admin/admin.php?action=delete_bus`, { method: 'POST', body: fd });
    this.toast(res.message, res.success ? 'success' : 'error');
    if (res.success) this.loadAdminTable('buses', r => this.renderBusRows(r), 'buses-tbody');
  },
};

// ---- Global convenience ----
window.App = App;
document.addEventListener('DOMContentLoaded', () => App.init());
