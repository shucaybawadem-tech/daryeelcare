# DaryeelCare — Clinic Appointment & Patient Records System

A PHP and MySQL clinic management system built for local XAMPP.

## Features

- **Authentication & Roles:** Secure login/registration with role-based access (`admin`, `doctor`, `patient`), password hashing, and CSRF protection.
- **Admin:** Manage departments, doctors, doctor working schedules (days, hours, slot length), and view today's clinic statistics (appointments, visits, no-shows).
- **Patient:** Book appointments based on live doctor schedules and available time slots, view/cancel upcoming appointments, and review medical history with lab results.
- **Doctor:** View today's appointments, record visits (diagnosis, prescription, notes) inside a database transaction, mark no-shows, view patient history, and upload lab results (PDF/JPG/PNG, max 5 MB).

## Tech Stack

- PHP (PDO)
- MySQL / phpMyAdmin
- HTML, CSS, JavaScript
- XAMPP

## Local Setup (XAMPP)

1. Copy the `daryeelcare` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `daryeelcare_db`, and import the SQL file(s) from the `database/` folder.
4. Check `includes/config.php` if your MySQL username, password, or base URL differs from the XAMPP defaults.
5. Open `http://localhost/daryeelcare` in your browser.
