CREATE DATABASE IF NOT EXISTS tourist_booking;
USE tourist_booking;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(120) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer',
    regdate DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_date DATE NOT NULL,
    destination VARCHAR(50) NOT NULL,
    ticket_category VARCHAR(255) NOT NULL,
    quantity INT NOT NULL,
    price_per_ticket DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'confirmed', 'cancelled') DEFAULT 'pending',
    payment_receipt_path VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_bookings_users FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS payment_receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    upload_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    verified_by_admin INT NULL,
    verified_at DATETIME NULL,
    CONSTRAINT fk_payment_receipts_bookings FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_receipts_admin FOREIGN KEY (verified_by_admin) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert admin user (password: admin123)
INSERT INTO users (fullname, username, password, phone, role, regdate, created_at) 
VALUES ('Administrator', 'admin', '$2y$10$zFCNvdP8j5BHMZ3LLsOKP.sH8f86h2CMM7UIrsSod.o9NomiR2sVO', '+60000000000', 'admin', CURDATE(), NOW())
ON DUPLICATE KEY UPDATE
    fullname = VALUES(fullname),
    password = VALUES(password),
    phone = VALUES(phone),
    role = VALUES(role),
    regdate = CURDATE();
