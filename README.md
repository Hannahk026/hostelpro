# HostelPro — Hostel Management System

A full-stack web application for managing student hostel operations — room allocation, payments, complaints, and support — built as my final year project and rebuilt from scratch with improved architecture, security, and UX.

**Tech Stack:** PHP (PDO), MySQL, HTML, Tailwind CSS, JavaScript, Paystack API

---

## Features

### Student
- Registration & secure login
- Real-time room availability viewing
- Room change requests with admin approval workflow
- Hostel fee payments via Paystack (with server-side verification)
- Complaint submission and status tracking
- WhatsApp + in-app support center
- Dark/light mode

### Admin
- Room inventory management (CRUD)
- Student-to-room allocation with transaction-safe occupancy tracking
- Room change request approval (automated transactional swap)
- Student profile management
- Payment records & collection overview
- Complaint management with staff assignment
- Support ticket handling
- Live dashboard with system-wide stats

---

## Architecture Highlights

- **PDO with prepared statements** throughout — protects against SQL injection
- **Password hashing** via `password_hash()` / `password_verify()` — no plain-text credentials
- **Database transactions** for all multi-table operations (registration, allocation, room swaps) — ensures data consistency even if a step fails mid-way
- **Row-level locking (`SELECT ... FOR UPDATE`)** during allocation to prevent race conditions when two admins act on the same room simultaneously
- **Real payment verification** — the frontend Paystack popup is never trusted directly; every payment is verified server-side against Paystack's API using a secret key before being recorded
- **Role-based access control** — separate session-based guards for admin and student areas, preventing cross-role access via direct URL
- **Shared header/footer includes** — DRY principle applied across 13+ pages for consistent UI and maintainability

---

## Database Schema

7 core tables: `users`, `students`, `rooms`, `allocations`, `room_change_requests`, `payments`, `complaints`, `support_requests` — with foreign key relationships enforcing referential integrity (e.g. rooms with active allocations can't be deleted).

---

## Setup

1. Clone/download the project into your local server's root (e.g. `htdocs` for XAMPP)
2. Create a MySQL database and import the schema (see `/database/schema.sql`)
3. Copy `config/db.php.example` to `config/db.php` and add your database credentials
4. Copy `config/paystack-config.php.example` to `config/paystack-config.php` and add your Paystack test API keys
5. Visit `index.php` in your browser

---

## Screenshots

*(Add screenshots of the landing page, dashboards, and key features here)*

---

## What I'd Improve Next

- Automated email notifications for complaint/payment status changes
- Admin analytics (occupancy trends, revenue over time)
- Migrating raw PDO queries to a lightweight query builder for larger scale