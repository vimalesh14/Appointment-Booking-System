# Online Doctor Appointment Booking System

A simple two-page PHP and MySQL application for booking doctor's appointments and submitting clinic enquiries.

## Features

- Home page with doctor details, consultation hours and booking form
- Contact page with a database-backed enquiry form
- Live appointment availability in 30-minute slots
- Unique appointment references
- Server-side validation, prepared SQL queries, CSRF protection and prevention of duplicate doctor/date/time bookings
- Responsive interface with local CSS and JavaScript; no build step or external dependencies

Willow Clinic, doctor names and qualifications are fictional demonstration data. Replace them before any real deployment. The app does not send emails, offer patient accounts or include an administration interface. All dates use India Standard Time, and the booking window is 60 days, Monday to Saturday.

## Requirements

- PHP 8.1 or newer with PDO and pdo_mysql enabled
- MySQL 8 or MariaDB
- Apache (provided by XAMPP), or a PHP-compatible web host

## Local setup using XAMPP on Windows

1. Extract or clone the project into `C:\xampp\htdocs\Appointment-Booking-System`.
2. Open the XAMPP Control Panel, then start Apache and MySQL.
3. Open `http://localhost/phpmyadmin`. Create a database named `doctor_appointment` using the utf8mb4_unicode_ci collation.
4. Select that database and import `database/schema.sql`.
5. Copy `includes/config.example.php` to `includes/config.local.php`. Set the host, port, database name, username and password for your MySQL instance. XAMPP's default root account often has an empty password; use that only in local development.
6. Open `http://localhost/Appointment-Booking-System/`. If Apache runs on another port, include it in the URL.

If MySQL is provided by a separately installed Windows service, use its actual host, port and credentials rather than starting a competing XAMPP database server.

## Deployment

Use a hosting service that runs PHP and provides a MySQL-compatible database. A static-only host cannot execute this application directly.

1. Create your hosted database and a dedicated, restricted database user; import `database/schema.sql` into the database.
2. Upload the project (including .htaccess files, but excluding .git/) to your site's document root or a subdirectory.
3. Set the `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` environment variables on the PHP host, or create the ignored `includes/config.local.php` with the hosting credentials.
4. Enable HTTPS and ensure Apache recognizes HTTPS for secure session cookies. Do not enable public error display.
5. If using Apache, allow the included .htaccess directives. If your host does not support them, configure equivalent web-server restrictions: block HTTP access to `includes/`, `database/`, hidden files and `README.md`, and disable directory listing. Verify these restrictions before going live.
6. Open the site, try booking a test appointment and sending a contact enquiry, and verify them in the hosted database.

Use a dedicated application database user limited to SELECT on doctors, SELECT and INSERT on appointments, and INSERT on contacts. Use a different privileged account for schema setup. Never commit database passwords.

Before collecting real patient information, add authenticated staff access, a privacy notice and appropriate retention/deletion procedures, rate limiting or spam prevention, and operational monitoring. This is an academic booking project, not a production clinical system.

## Verification

- Confirm a valid booking returns a reference and creates one row in appointments.
- Confirm the booked time disappears from availability.
- Attempt a second booking for the same doctor, date and time and verify no duplicate row is created.
- Try a Sunday, past date, invalid email and missing fields.
- Confirm a contact submission creates one row in contacts and shows a success message.
- Verify the layout at desktop and mobile widths.

Run PHP syntax checks from the project root on Windows PowerShell with PHP in your PATH:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

## Project structure

```text
index.php
contact.php
assets/
    style.css
    app.js
includes/
    bootstrap.php
    config.example.php
    header.php
    footer.php
database/
    schema.sql
.htaccess
.gitignore
README.md
```
