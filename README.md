# Event Management System

A web-based Event Management System developed using PHP and MySQL. This application allows users to explore events, register for events, manage bookings, and access their tickets. Administrators can manage events, users, bookings, and other system activities through a dedicated admin dashboard.

## Features

### User Features
- User Registration and Login
- User Dashboard
- Browse and View Events
- Event Booking
- Ticket Management
- Payment Records
- User Profile Management
- Forgot Password and Change Password

### Admin Features
- Secure Admin Login
- Admin Dashboard
- Manage Events
- Manage Bookings
- Manage Users
- Manage Tickets
- Manage Payments
- Reports
- Website Settings

## Technologies Used

- **Frontend:** HTML, CSS, JavaScript, Bootstrap
- **Backend:** PHP
- **Database:** MySQL
- **Development Environment:** XAMPP
- **Code Editor:** Visual Studio Code

## Installation Guide

1. Download or clone this repository.
2. Copy the project folder into the XAMPP `htdocs` directory.
3. Start Apache and MySQL using XAMPP.
4. Open phpMyAdmin.
5. Create a database named `eventre_db`.
6. Import the SQL file from the `database` folder.
7. Configure the database connection in `config/db.php`.
8. Follow the project's database seed setup instructions to initialize the required data.
9. Open your browser and visit:

   `http://localhost/eventre-master/`

## Project Structure

- `admin-dashboard.php` – Admin Dashboard
- `admin-events.php` – Event Management
- `admin-bookings.php` – Booking Management
- `admin-users.php` – User Management
- `admin-tickets.php` – Ticket Management
- `admin-payments.php` – Payment Management
- `database/` – Database files
- `config/` – Configuration files

## Security

- Password hashing
- Role-based access control
- Protected admin pages
- Form validation
- Environment-based demo account credentials

## Project Purpose

This project was developed to demonstrate practical skills in full-stack web development, database management, authentication, and CRUD operations.

## Author

**Sajanuga Sivakaran**

GitHub: [ssajanuga-afk](https://github.com/ssajanuga-afk)

---

*Developed as a Web Development Project.*
