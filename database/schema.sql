-- HostelPro database schema
-- Rebuilt from the queries used in the PHP code.
-- InnoDB is required: transactions and SELECT ... FOR UPDATE only work with it.

SET NAMES utf8mb4;

-- 1. Login accounts (students and admins)
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role        ENUM('student','admin') NOT NULL DEFAULT 'student',
    email       VARCHAR(255) NOT NULL,
    password    VARCHAR(255) NOT NULL,          -- password_hash() output, never plain text
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Rooms
CREATE TABLE IF NOT EXISTS rooms (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    room_number     VARCHAR(20) NOT NULL,
    block           VARCHAR(50) NOT NULL,
    capacity        INT UNSIGNED NOT NULL,
    occupied_count  INT UNSIGNED NOT NULL DEFAULT 0,
    price           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status          ENUM('available','full') NOT NULL DEFAULT 'available',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Student profiles (one per student account)
CREATE TABLE IF NOT EXISTS students (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           INT UNSIGNED NOT NULL,
    full_name         VARCHAR(150) NOT NULL,
    phone             VARCHAR(30) DEFAULT NULL,
    matric_number     VARCHAR(50) DEFAULT NULL,
    department        VARCHAR(100) DEFAULT NULL,
    level             VARCHAR(20) DEFAULT NULL,
    current_room_id   INT UNSIGNED DEFAULT NULL,
    status            ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_user (user_id),
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_students_room FOREIGN KEY (current_room_id) REFERENCES rooms (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Who is, or was, in which room
CREATE TABLE IF NOT EXISTS allocations (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id      INT UNSIGNED NOT NULL,
    room_id         INT UNSIGNED NOT NULL,
    allocated_date  DATE NOT NULL,
    vacated_date    DATE DEFAULT NULL,
    status          ENUM('active','vacated') NOT NULL DEFAULT 'active',
    PRIMARY KEY (id),
    CONSTRAINT fk_alloc_student FOREIGN KEY (student_id) REFERENCES students (id),
    CONSTRAINT fk_alloc_room    FOREIGN KEY (room_id)    REFERENCES rooms (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Room change requests (student asks, admin approves or rejects)
CREATE TABLE IF NOT EXISTS room_change_requests (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id         INT UNSIGNED NOT NULL,
    current_room_id    INT UNSIGNED DEFAULT NULL,
    requested_room_id  INT UNSIGNED NOT NULL,
    reason             TEXT,
    status             ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at        DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_rcr_student   FOREIGN KEY (student_id)        REFERENCES students (id),
    CONSTRAINT fk_rcr_current   FOREIGN KEY (current_room_id)   REFERENCES rooms (id) ON DELETE SET NULL,
    CONSTRAINT fk_rcr_requested FOREIGN KEY (requested_room_id) REFERENCES rooms (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Payments (transaction_ref is unique so one Paystack payment cannot be recorded twice)
CREATE TABLE IF NOT EXISTS payments (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id       INT UNSIGNED NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    purpose          VARCHAR(100) NOT NULL DEFAULT 'Hostel Fee',
    transaction_ref  VARCHAR(100) NOT NULL,
    status           ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
    payment_date     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_ref (transaction_ref),
    CONSTRAINT fk_pay_student FOREIGN KEY (student_id) REFERENCES students (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Complaints
CREATE TABLE IF NOT EXISTS complaints (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id   INT UNSIGNED NOT NULL,
    room_id      INT UNSIGNED DEFAULT NULL,
    category     VARCHAR(50) NOT NULL,
    description  TEXT NOT NULL,
    status       ENUM('pending','in_progress','resolved') NOT NULL DEFAULT 'pending',
    assigned_to  VARCHAR(150) DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at  DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_comp_student FOREIGN KEY (student_id) REFERENCES students (id),
    CONSTRAINT fk_comp_room    FOREIGN KEY (room_id)    REFERENCES rooms (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Support requests
CREATE TABLE IF NOT EXISTS support_requests (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id  INT UNSIGNED NOT NULL,
    message     TEXT NOT NULL,
    channel     ENUM('in_app','whatsapp') NOT NULL DEFAULT 'in_app',
    status      ENUM('open','closed') NOT NULL DEFAULT 'open',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_sup_student FOREIGN KEY (student_id) REFERENCES students (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
