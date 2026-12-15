# Tumaini Girls Secondary School — Library Management System

Web-based Library Management System built with **PHP, MySQL (PDO), HTML5, CSS3, and JavaScript** for local deployment on **XAMPP**, aligned with the SIT 033 project specification.

## Features
- **Authentication & Security:** Librarian login with bcrypt password hashing, session hardening, CSRF tokens, and PDO prepared statements.
- **Book Management (`books.php`):** Register, view, update, delete, and search books by title, author, subject, ISBN, or book number.
- **Student Management (`students.php`):** Register, update, and search students by admission number, name, or class.
- **Borrowing & Returning (`borrowings.php`):** Transactional book issuing/returning with automatic copy availability updates, duplicate-loan checks, and overdue tracking.
- **Reports (`reports.php`):** Printable and CSV-exportable reports for Available, Borrowed, Returned, and Overdue books.
- **Database Backup (`backup.php`):** One-click `.sql` backup download directly from PHP.

## XAMPP Setup Instructions
1. Extract the `tumaini_lms` folder into your XAMPP web root (e.g. `C:\xampp\htdocs\tumaini_lms`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), go to **Import**, and upload `sql/schema.sql`.
4. Verify database credentials in `config/config.php` (defaults: host `127.0.0.1`, database `tumaini_lms`, user `root`, blank password).
5. Open `http://localhost/tumaini_lms/` in Google Chrome.
6. Sign in with the seeded librarian account:
   - **Username:** `librarian`
   - **Password:** `password`
