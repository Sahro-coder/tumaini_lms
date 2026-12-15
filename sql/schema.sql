-- ============================================================================
-- Tumaini Girls Secondary School - Library Management System
-- MySQL Database Schema & Initial Seed Data
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `tumaini_lms`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tumaini_lms`;

-- 1. Authorized Library Staff / Users
CREATE TABLE IF NOT EXISTS `users` (
    `user_id`       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username`      VARCHAR(50) NOT NULL UNIQUE,
    `full_name`     VARCHAR(120) NOT NULL,
    `role`          ENUM('librarian', 'deputy_principal', 'admin') NOT NULL DEFAULT 'librarian',
    `password_hash` VARCHAR(255) NOT NULL,
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Books Catalogue
CREATE TABLE IF NOT EXISTS `books` (
    `book_id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `book_number`      VARCHAR(40) NOT NULL UNIQUE,
    `isbn`             VARCHAR(30) DEFAULT NULL,
    `title`            VARCHAR(200) NOT NULL,
    `author`           VARCHAR(150) NOT NULL,
    `subject`          VARCHAR(100) NOT NULL,
    `publisher`        VARCHAR(150) DEFAULT NULL,
    `publication_year` SMALLINT UNSIGNED DEFAULT NULL,
    `total_copies`     INT UNSIGNED NOT NULL DEFAULT 1,
    `available_copies` INT UNSIGNED NOT NULL DEFAULT 1,
    `shelf_location`   VARCHAR(50) DEFAULT NULL,
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_books_title` (`title`),
    INDEX `idx_books_author` (`author`),
    INDEX `idx_books_subject` (`subject`)
) ENGINE=InnoDB;

-- 3. Registered Students
CREATE TABLE IF NOT EXISTS `students` (
    `student_id`       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `admission_number` VARCHAR(40) NOT NULL UNIQUE,
    `full_name`        VARCHAR(150) NOT NULL,
    `form_class`       VARCHAR(30) NOT NULL,
    `stream`           VARCHAR(30) DEFAULT NULL,
    `status`           ENUM('active', 'graduated', 'transferred') NOT NULL DEFAULT 'active',
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_students_name` (`full_name`),
    INDEX `idx_students_class` (`form_class`)
) ENGINE=InnoDB;

-- 4. Borrowing & Return Transactions
CREATE TABLE IF NOT EXISTS `borrowings` (
    `borrowing_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `book_id`      INT UNSIGNED NOT NULL,
    `student_id`   INT UNSIGNED NOT NULL,
    `issued_by`    INT UNSIGNED NOT NULL,
    `borrow_date`  DATE NOT NULL,
    `due_date`     DATE NOT NULL,
    `return_date`  DATE DEFAULT NULL,
    `status`       ENUM('borrowed', 'returned') NOT NULL DEFAULT 'borrowed',
    `remarks`      VARCHAR(255) DEFAULT NULL,
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_borrowings_book`    FOREIGN KEY (`book_id`)    REFERENCES `books` (`book_id`)       ON DELETE RESTRICT,
    CONSTRAINT `fk_borrowings_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_borrowings_user`    FOREIGN KEY (`issued_by`)  REFERENCES `users` (`user_id`)       ON DELETE RESTRICT,
    INDEX `idx_borrowings_status_due` (`status`, `due_date`)
) ENGINE=InnoDB;

-- Default Librarian Account (Username: librarian | Password: password)
-- IMPORTANT: Change this password after first login.
INSERT INTO `users` (`username`, `full_name`, `role`, `password_hash`)
VALUES ('librarian', 'School Librarian', 'librarian', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE `username` = `username`;

-- Sample Books (optional starter data)
INSERT INTO `books` (`book_number`, `isbn`, `title`, `author`, `subject`, `publisher`, `publication_year`, `total_copies`, `available_copies`, `shelf_location`)
VALUES
    ('TGSS-BK-001', '978-9966-22-101-1', 'KLB Secondary Mathematics Form 1', 'Kenya Literature Bureau', 'Mathematics', 'KLB', 2020, 10, 10, 'Shelf A-1'),
    ('TGSS-BK-002', '978-9966-22-204-9', 'KLB Secondary Biology Form 2', 'Kenya Literature Bureau', 'Biology', 'KLB', 2021, 8, 8, 'Shelf B-2'),
    ('TGSS-BK-003', '978-9966-46-555-3', 'The River and the Source', 'Margaret A. Ogola', 'Literature', 'Focus Publishers', 2018, 6, 6, 'Shelf C-1')
ON DUPLICATE KEY UPDATE `book_number` = `book_number`;
