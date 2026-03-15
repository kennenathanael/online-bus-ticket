# 🚌 BusGo — Bus Ticketing System

A full-stack online bus ticketing system built with HTML, CSS, JavaScript (frontend) and PHP + MySQL via XAMPP (backend).

---

## 📁 Project Structure

```
bus_ticketing/
├── index.php               ← Homepage + search + booking flow
├── login.php               ← User login
├── register.php            ← User registration
├── bookings.php            ← My bookings + cancellations
├── ticket.php              ← View + download ticket
├── contact.php             ← Contact form + FAQ
├── forgot-password.php     ← Password reset
├── profile.php             ← User profile management
│
├── css/
│   └── style.css           ← Full design system
│
├── js/
│   └── app.js              ← All frontend logic (search, booking, seat map, etc.)
│
├── php/
│   ├── config/
│   │   ├── db.php          ← Database connection + constants
│   │   └── helpers.php     ← Auth, flash, CSRF, formatters, utilities
│   ├── auth/
│   │   ├── auth.php        ← Login, register, logout, forgot/reset password
│   │   ├── session.php     ← Returns session state as JSON
│   │   └── profile.php     ← Update profile + change password
│   ├── booking/
│   │   ├── booking.php     ← Search, seat map, lock seats, create/cancel booking
│   │   └── payment.php     ← Process payment + generate ticket
│   ├── ticket/
│   │   └── ticket.php      ← View + download printable HTML ticket with QR code
│   └── admin/
│       └── admin.php       ← Full admin CRUD (buses, routes, schedules, bookings, users, reports)
│
├── admin/
│   └── dashboard.php       ← Admin dashboard UI (SPA-style)
│
├── uploads/
│   └── tickets/            ← Saved ticket files (auto-created)
│
└── database.sql            ← Full database schema + sample data
```

---

## ⚙️ Setup Instructions

### 1. Install XAMPP
Download from [https://www.apachefriends.org](https://www.apachefriends.org) and install.

### 2. Start Services
Open XAMPP Control Panel and **Start** both:
- ✅ Apache
- ✅ MySQL

### 3. Copy project
Copy the entire `bus_ticketing/` folder into:
```
C:\xampp\htdocs\bus_ticketing\     (Windows)
/opt/lampp/htdocs/bus_ticketing/   (Linux)
/Applications/XAMPP/htdocs/...     (macOS)
```

### 4. Create the database
1. Open your browser → [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Click **New** → create database named `bus_ticketing`
3. Click the database → **Import** tab
4. Choose `database.sql` from the project root → **Go**

### 5. Configure database (if needed)
Edit `php/config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // your MySQL username
define('DB_PASS', '');        // your MySQL password (blank by default)
define('DB_NAME', 'bus_ticketing');
define('SITE_URL', 'http://localhost/bus_ticketing');
```

### 6. Open the app
→ [http://localhost/bus_ticketing/](http://localhost/bus_ticketing/)

---

## 🔐 Demo Login Credentials

| Role  | Email                  | Password |
|-------|------------------------|----------|
| Admin | admin@busticket.com    | password |
| User  | john@example.com       | password |

> **Note:** The password hash in the SQL uses Laravel's default bcrypt. To use `password`, update the hash in `database.sql`:
```sql
UPDATE users SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE email IN ('admin@busticket.com','john@example.com');
```
(This hash corresponds to the string `password`)

---

## ✨ Features

### 👤 Users
- ✅ Register / Login / Logout
- ✅ Password reset (forgot password)
- ✅ Profile management + change password
- ✅ Search buses by origin, destination, date, passengers
- ✅ Interactive seat map (available / booked / locked / selected)
- ✅ 10-minute seat hold timer during booking
- ✅ Passenger details form (name, phone, email, ID)
- ✅ Payment simulation (card or mobile money)
- ✅ Instant ticket generation with QR code
- ✅ Download / print ticket as HTML (print-to-PDF)
- ✅ View all bookings with status filters
- ✅ Cancel booking (80% refund if > 24h before departure)

### 🛠 Admin
- ✅ Dashboard with live stats (bookings, revenue, users, etc.)
- ✅ Manage buses (add, edit, delete, toggle active)
- ✅ Manage routes (add, edit, toggle active)
- ✅ Manage schedules (link bus + route + time + price)
- ✅ View all bookings (search + filter by status)
- ✅ Manage users (view, promote/demote admin role)
- ✅ Revenue reports by date range

---

## 🛡 Security Features
- PDO prepared statements (SQL injection protection)
- `password_hash` / `password_verify` (bcrypt)
- CSRF tokens on all forms
- Session-based authentication
- Role-based access control (user vs admin)
- Input sanitization with `htmlspecialchars` + `strip_tags`

---

## 📧 Email Setup (Optional)
To enable email confirmations, install PHPMailer via Composer:
```bash
composer require phpmailer/phpmailer
```
Then update `SMTP_*` constants in `php/config/db.php` with your Gmail / SMTP credentials.

---

## 🔄 Extending the Project
- Add real payment gateway (Stripe, PayDunya, etc.)
- Add SMS notifications (Twilio / Africa's Talking)
- Add QR code scanner for bus conductors
- Add PDF generation (TCPDF or FPDF library)
- Add email confirmations via PHPMailer
- Add multi-language support (French/English)
