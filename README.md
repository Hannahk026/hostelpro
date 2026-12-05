# HostelPro: Hostel Management System

A full-stack web application for managing student hostel operations: room allocation, payments, complaints and support. It began as my final year project and I rebuilt it from scratch with a stronger architecture, better security and a cleaner interface.

**Tech stack:** PHP (PDO), MySQL, HTML, Tailwind CSS, JavaScript, Paystack API

---

## Screenshots

| Student login | Student dashboard |
|---|---|
| ![Student login](Screenshots/student-login.png) | ![Student dashboard](Screenshots/student-dashboard.png) |

| Admin dashboard | Room management |
|---|---|
| ![Admin dashboard](Screenshots/admin-dashboard.png) | ![Admin rooms](Screenshots/admin-rooms.png) |

![Room allocations](Screenshots/admin-allocations.png)

---

## Features

### Student
- Registration and secure login
- Live view of room availability
- Room change requests with an admin approval workflow
- Hostel fee payments through Paystack, verified on the server
- Complaint submission and status tracking
- WhatsApp and in-app support centre
- Dark and light mode

### Admin
- Room inventory management (create, read, update, delete)
- Student-to-room allocation with transaction-safe occupancy tracking
- Room change approval, done as an automated transactional swap
- Student profile management
- Payment records and a collections overview
- Complaint management with staff assignment
- Support ticket handling
- Dashboard with live system-wide stats

---

## Architecture Highlights

- **PDO with prepared statements** throughout, which protects against SQL injection
- **Password hashing** with `password_hash()` and `password_verify()`, so no plain-text passwords are stored
- **Database transactions** for multi-table operations (registration, allocation, room swaps), so data stays consistent even if a step fails halfway
- **Row-level locking** with `SELECT ... FOR UPDATE` during allocation, which prevents two admins from filling the same last bed at the same moment
- **Server-side payment verification**: the Paystack popup in the browser is never trusted. Every payment is checked against Paystack's API with the secret key before it is recorded
- **Unique payment references**, so the database itself refuses to record the same payment twice
- **Role-based access control** with separate session guards for the admin and student areas, which blocks cross-role access by typing a URL
- **Shared header and footer includes**, so the layout is consistent and easy to maintain across the pages

---

## Database

8 tables: `users`, `students`, `rooms`, `allocations`, `room_change_requests`, `payments`, `complaints`, `support_requests`. Foreign keys enforce referential integrity (for example, a room with active allocations cannot be deleted). The full schema is in `database/schema.sql`.

---

## Setup (local, using XAMPP)

1. Install [XAMPP](https://www.apachefriends.org) and start **Apache** and **MySQL** in the control panel.
2. Put the project folder inside `C:\xampp\htdocs\` so the path is `C:\xampp\htdocs\hostelpro`.
3. Open `http://localhost/phpmyadmin`, create a database called `hostelpro`, then use the **Import** tab to import `database/schema.sql`.
4. Copy `config/db.php.example` to `config/db.php`. For a default XAMPP install, set the database to `hostelpro`, the user to `root` and the password to empty.
5. Copy `config/paystack-config.php.example` to `config/paystack-config.php` and add your Paystack **test** keys. Never commit this file.
6. Enable PHP's curl extension, which the payment verification needs. In XAMPP, click **Config** next to Apache, open `php.ini`, change `;extension=curl` to `extension=curl`, save, and restart Apache. If the payment page still says `curl_init()` is undefined, check `C:\xampp\apache\logs\error.log` for "Unable to load dynamic library 'curl'". That means Windows cannot find the helper files that live in `C:\xampp\php`. Fix it by adding `C:\xampp\php` to your system **Path** environment variable, then restart your computer.
7. Create an admin account. There is no admin sign-up page on purpose, so nobody can make themselves an admin from the website. First generate a password hash:

   ```
   C:\xampp\php\php.exe -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
   ```

   Then run this in the phpMyAdmin **SQL** tab, using your own email and the hash:

   ```sql
   INSERT INTO users (role, email, password)
   VALUES ('admin', 'you@example.com', 'PASTE_THE_HASH_HERE');
   ```

8. Open `http://localhost/hostelpro/auth/login.php?role=admin` to log in as admin. Students register at `http://localhost/hostelpro/auth/register.php`.

---

## What I'd Improve Next

- Regenerate the session ID after login (`session_regenerate_id()`) to prevent session fixation
- Add CSRF tokens to all forms, so another website cannot trigger actions for a logged-in user
- Email notifications for complaint and payment status changes
- Admin analytics, such as occupancy trends and revenue over time
- Move from raw PDO queries to a lightweight query builder for larger scale
