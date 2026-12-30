# Aapatma Saath
### Emergency Reporting and Response Management System

Aapatma Saath is a web-based emergency reporting and response management system designed to help users report emergencies and allow administrators to manage and monitor submitted reports.

## Main Features

### User Module
- User registration and login
- User profile management
- Emergency report submission
- GPS-based location reporting
- Emergency photo uploads
- Report status tracking
- Report status history
- User notifications
- Email confirmation for submitted reports
- Nearby emergency services finder
- Emergency contact information

### Admin Module
- Secure administrator login
- Admin dashboard
- Emergency report management
- Report status updates
- Registered user management
- Login history monitoring
- Activity logs
- Notification management
- Emergency map
- Emergency analytics
- Email notifications for status updates

### Security Features
- Password hashing
- Prepared SQL statements
- CSRF protection
- Session authentication
- Login history
- Activity logging
- File upload restrictions
- Terms and Privacy Policy

## Technologies Used

- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL
- Local Server: XAMPP
- Database Management: phpMyAdmin
- Maps: Leaflet and OpenStreetMap
- Email: PHPMailer and Gmail SMTP
- Charts: Chart.js

## Installation and Setup

1. Install XAMPP.
2. Copy the project folder into `C:\xampp\htdocs\`.
3. Start Apache and MySQL from XAMPP Control Panel.
4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Create a MySQL database named `aapatma_saath`.
6. Import the project's database SQL file if provided.
7. Copy `config/database.example.php` to `config/database.php`.
8. Configure your MySQL connection details.
9. Copy `config/email_config.example.php` to `config/email_config.php`.
10. Enter your own Gmail SMTP credentials and App Password.
11. Open `http://localhost/aapatma_saath_php/` in your browser.

## Important Notes

- Never upload real database credentials or Gmail App Passwords to GitHub.
- The actual configuration files are excluded through `.gitignore`.
- This project is currently intended for local demonstration and academic purposes.
- Emergency reports are managed through the platform; automatic dispatch of emergency services is not provided.

## Project Purpose

Developed as an academic project for the Bachelor of Information Management (BIM) program.

## Database Setup

The file database_structure.sql contains the MySQL database table structure without existing user records or emergency reports. Import this file into phpMyAdmin to create the database tables.
