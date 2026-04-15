Tourist Management System (PHP + MySQL)

Overview
This project is a multi-page tourist ticket booking system with customer and admin roles.

Customer features:

- Register and login
- Create booking
- Confirm booking details
- View booking history
- Edit booking
- Delete booking
- Print ticket
- Upload payment receipt (jpg/png/pdf)

Admin features:

- Admin login and session-protected dashboard
- Manage users (view + delete)
- Manage bookings from all users
- Update booking status (pending -> paid -> confirmed)
- View uploaded receipts
- Sales reports (daily, monthly, category analysis)
- Search and filter bookings
- AJAX live search and AJAX pagination (load more)

Setup Steps

1. Start Apache and MySQL in XAMPP.
2. Import `database.sql` into phpMyAdmin (this is required, it includes new columns such as `status`).
3. Open the app:
   http://localhost/Wafky/tourist%20Management%20system/
4. Register a customer account and test booking flow.
5. Open admin login:
   http://localhost/Wafky/tourist%20Management%20system/admin/login.php

Default Admin Account

- Username: admin
- Password: admin123

Important Database Note
If you see error like `Unknown column 'status'`, your database is still using the old schema.

Fix options:

1. Re-import `database.sql`.
2. Or run this SQL migration manually:

```sql
ALTER TABLE bookings ADD COLUMN status ENUM('pending', 'paid', 'confirmed', 'cancelled') DEFAULT 'pending';
ALTER TABLE bookings ADD COLUMN payment_receipt_path VARCHAR(255) NULL;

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
```

Main Modules

1. Registration Module (`register.php`)
2. Login Module (`login.php`)
3. Booking Module (`booking.php`)
4. Confirm Booking Module (`confirm_booking.php`)
5. Booking History Module (`booking_history.php`)
6. Edit Booking Module (`edit_booking.php`)
7. Delete Booking Module (`delete_booking.php`)
8. Print Ticket Module (`print_ticket.php`)
9. Receipt Upload Module (`upload_receipt.php`)
10. Admin Login (`admin/login.php`)
11. Admin Dashboard (`admin/dashboard.php`)
12. Admin User Management (`admin/users.php`)
13. Admin Booking Management (`admin/bookings.php`)
14. Admin Sales Report (`admin/sales_report.php`)
15. AJAX APIs (`admin/api/search_bookings.php`, `admin/api/load_bookings_page.php`)

Security Practices

- Prepared statements (PDO)
- Input sanitization and output escaping (`htmlspecialchars`)
- Password hashing (`password_hash`) and verification (`password_verify`)
- CSRF token validation for sensitive forms
- Session validation and role-based access control
- File upload validation (MIME, extension, size)
- Restricted admin pages

Tech Stack

- PHP 8+
- MySQL / MariaDB
- PDO
- Bootstrap 5
- Vanilla JavaScript (AJAX)
