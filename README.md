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
- Quick registration (name, email, matric number, password) and secure login
- Profile page to add phone number, department and level after signing up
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

## Architecture and Security Highlights

**Data integrity**
- **PDO with prepared statements** throughout, which protects against SQL injection
- **Database transactions** for multi-table operations (registration, allocation, room swaps), so data stays consistent even if a step fails halfway
- **Row-level locking** with `SELECT ... FOR UPDATE` during allocation, which prevents two admins from filling the same last bed at the same moment, and refuses to allocate a student who already has a room
- **Foreign keys** enforce referential integrity (for example, a room with active allocations cannot be deleted)

**Authentication and sessions**
- **Password hashing** with `password_hash()` and `password_verify()`, so no plain-text passwords are stored, plus a minimum password length enforced on the server
- **Session ID regenerated after login** (`session_regenerate_id(true)`), which prevents session fixation
- **Complete logout**: session data, the server-side session and the browser cookie are all cleared
- **Role-based access control** with separate session guards for the admin and student areas, which blocks cross-role access by typing a URL. A login page also refuses an account of the wrong role

**Request protection**
- **CSRF tokens** on every form that changes data. Tokens come from `random_bytes()` and are compared with `hash_equals()`, and a request with a missing or wrong token is rejected with a 403 before any work happens
- **State-changing actions are POST-only.** Delete, approve, reject, vacate and close actions are small token-protected forms, never links, so a page on another site cannot trigger them with an image tag
- **Server-side allowlists** for dropdown values such as complaint status and category, because a dropdown only limits what a browser sends, not what an attacker can send
- **Ownership comes from the session, never from the form**, so a student can only ever edit their own profile (this prevents IDOR, insecure direct object reference)

**Payments**
- **Server-side payment verification**: the Paystack popup in the browser is never trusted. Every payment is checked against Paystack's API with the secret key before it is recorded
- **Payment ownership check**: the email Paystack reports for a payment must match the logged-in student, so one student cannot claim another's payment
- **Unique payment references**, so the database itself refuses to record the same payment twice

**Output and secrets**
- **Output escaping** with `htmlspecialchars()` in HTML, and `json_encode()` for values placed inside JavaScript, to prevent XSS (cross-site scripting)
- **Secrets stay out of Git**: database, Paystack and support configs are gitignored, and `.example` files show what each one needs
- **Shared header and footer includes**, so the layout is consistent and easy to maintain across the pages

---

## Database

8 tables: `users`, `students`, `rooms`, `allocations`, `room_change_requests`, `payments`, `complaints`, `support_requests`. The full schema is in `database/schema.sql`.

---

## Setup (local, using XAMPP)

1. Install [XAMPP](https://www.apachefriends.org) and start **Apache** and **MySQL** in the control panel.
2. Put the project folder inside `C:\xampp\htdocs\` so the path is `C:\xampp\htdocs\hostelpro`.
3. Open `http://localhost/phpmyadmin`, create a database called `hostelpro`, then use the **Import** tab to import `database/schema.sql`.
4. Copy `config/db.php.example` to `config/db.php`. For a default XAMPP install, set the database to `hostelpro`, the user to `root` and the password to empty.
5. Copy `config/paystack-config.php.example` to `config/paystack-config.php` and add your Paystack **test** keys. Never commit this file.
6. Copy `config/support-config.php.example` to `config/support-config.php` and set your support WhatsApp number in international format, for example `2348012345678`. This file is gitignored.
7. Enable PHP's curl extension, which the payment verification needs. In XAMPP, click **Config** next to Apache, open `php.ini`, change `;extension=curl` to `extension=curl`, save, and restart Apache. If the payment page still says `curl_init()` is undefined, check `C:\xampp\apache\logs\error.log` for "Unable to load dynamic library 'curl'". That means Windows cannot find the helper files that live in `C:\xampp\php`. Fix it by adding `C:\xampp\php` to your system **Path** environment variable, then restart your computer.
8. Create an admin account. There is no admin sign-up page on purpose, so nobody can make themselves an admin from the website. First generate a password hash:

   ```
   C:\xampp\php\php.exe -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
   ```

   Then run this in the phpMyAdmin **SQL** tab, using your own email and the hash:

   ```sql
   INSERT INTO users (role, email, password)
   VALUES ('admin', 'you@example.com', 'PASTE_THE_HASH_HERE');
   ```

9. Open `http://localhost/hostelpro/auth/login.php?role=admin` to log in as admin. Students register at `http://localhost/hostelpro/auth/register.php`.

---

## What I'd Improve Next

- Harden the session cookie with the `HttpOnly` and `SameSite` flags, and `Secure` once the site runs on HTTPS
- Rate-limit failed logins to slow down password guessing
- Reject known breached passwords on registration (for example with the Have I Been Pwned range API)
- Email notifications for complaint and payment status changes
- Admin analytics, such as occupancy trends and revenue over time
- Move from raw PDO queries to a lightweight query builder for larger scale