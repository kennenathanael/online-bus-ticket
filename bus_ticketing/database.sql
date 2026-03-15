-- ============================================================
-- Bus Ticketing System - Full Database Schema
-- Import this file in phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS bus_ticketing;
USE bus_ticketing;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') DEFAULT 'user',
    profile_photo VARCHAR(255) DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(255) DEFAULT NULL,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- BUSES TABLE
-- ============================================================
CREATE TABLE buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_number VARCHAR(20) NOT NULL UNIQUE,
    bus_name VARCHAR(100) NOT NULL,
    type ENUM('standard','luxury','express','VIP') DEFAULT 'standard',
    total_seats INT NOT NULL DEFAULT 45,
    amenities TEXT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- ROUTES TABLE
-- ============================================================
CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origin VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    distance_km DECIMAL(8,2) DEFAULT NULL,
    duration_hours DECIMAL(5,2) DEFAULT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- SCHEDULES TABLE (bus + route + date)
-- ============================================================
CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    route_id INT NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    available_seats INT NOT NULL,
    status ENUM('scheduled','departed','completed','cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

-- ============================================================
-- SEATS TABLE
-- ============================================================
CREATE TABLE seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    status ENUM('available','booked','locked','reserved') DEFAULT 'available',
    locked_until DATETIME DEFAULT NULL,
    locked_by INT DEFAULT NULL,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
);

-- ============================================================
-- BOOKINGS TABLE
-- ============================================================
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_email VARCHAR(150) NOT NULL,
    passenger_phone VARCHAR(20) NOT NULL,
    passenger_age INT DEFAULT NULL,
    passenger_gender ENUM('male','female','other') DEFAULT NULL,
    id_type VARCHAR(50) DEFAULT NULL,
    id_number VARCHAR(50) DEFAULT NULL,
    num_seats INT NOT NULL DEFAULT 1,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (schedule_id) REFERENCES schedules(id)
);

-- ============================================================
-- BOOKING SEATS (which seat belongs to which booking)
-- ============================================================
CREATE TABLE booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE
);

-- ============================================================
-- PAYMENTS TABLE
-- ============================================================
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    payment_ref VARCHAR(50) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('card','mobile_money','bank_transfer','cash') DEFAULT 'card',
    status ENUM('pending','success','failed','refunded') DEFAULT 'pending',
    transaction_id VARCHAR(100) DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);

-- ============================================================
-- TICKETS TABLE
-- ============================================================
CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    ticket_number VARCHAR(30) NOT NULL UNIQUE,
    qr_code TEXT DEFAULT NULL,
    pdf_path VARCHAR(255) DEFAULT NULL,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);

-- ============================================================
-- CANCELLATIONS TABLE
-- ============================================================
CREATE TABLE cancellations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    cancelled_by INT NOT NULL,
    reason TEXT DEFAULT NULL,
    refund_amount DECIMAL(10,2) DEFAULT 0.00,
    refund_status ENUM('pending','processed','none') DEFAULT 'none',
    cancelled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (cancelled_by) REFERENCES users(id)
);

-- ============================================================
-- CONTACT MESSAGES
-- ============================================================
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message TEXT NOT NULL,
    status ENUM('unread','read','replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Admin user (password: Admin@123)
INSERT INTO users (full_name, email, phone, password, role, is_verified) VALUES
('System Admin', 'admin@busticket.com', '+237600000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('John Doe', 'john@example.com', '+237677123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1);

-- Buses
INSERT INTO buses (bus_number, bus_name, type, total_seats, amenities) VALUES
('CM-AB-001', 'Royal Express', 'luxury', 45, 'AC, WiFi, USB Charging, Reclining Seats'),
('CM-AB-002', 'City Shuttle', 'standard', 50, 'AC, Music System'),
('CM-AB-003', 'VIP Coaster', 'VIP', 30, 'AC, WiFi, Individual Screens, Meals'),
('CM-AB-004', 'Fast Track', 'express', 45, 'AC, USB Charging');

-- Routes
INSERT INTO routes (origin, destination, distance_km, duration_hours, base_price) VALUES
('Yaoundé', 'Douala', 250, 3.5, 3500),
('Yaoundé', 'Bafoussam', 300, 4.0, 4000),
('Douala', 'Limbe', 70, 1.5, 1500),
('Yaoundé', 'Ngaoundéré', 600, 8.0, 7500),
('Bafoussam', 'Bamenda', 90, 2.0, 2000),
('Douala', 'Buea', 80, 1.5, 1800),
('Yaoundé', 'Bertoua', 350, 5.0, 5000),
('Douala', 'Kribi', 150, 3.0, 3000);

-- Schedules (tomorrow and day after)
INSERT INTO schedules (bus_id, route_id, departure_time, arrival_time, price, available_seats) VALUES
(1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 6 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 9.5 HOUR, 4500, 45),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 8 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 11.5 HOUR, 3500, 50),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 7 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 11 HOUR, 6000, 30),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 9 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10.5 HOUR, 2000, 45),
(1, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 6 HOUR, DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 14 HOUR, 9000, 45),
(2, 5, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 10 HOUR, DATE_ADD(CURDATE(), INTERVAL 1 DAY) + INTERVAL 12 HOUR, 2500, 50);
