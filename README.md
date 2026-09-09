# 🚍 College Transport Management System (CTMS)

A web-based **College Transport Management System** designed to manage students, drivers, buses, routes, transport allocations, notifications, and GPS-based transport information.

## 📌 Project Overview

The College Transport Management System (CTMS) helps colleges efficiently manage their transportation operations through a centralized web application.

The system provides different interfaces for:

- 👨‍🎓 Students
- 🚌 Drivers
- 👨‍💼 Transport In-Charges
- 👨‍💻 Administrators

It uses **PHP, JavaScript, CSS, MongoDB, Composer, and Twilio SMS services**.

---

## ✨ Features

### 👨‍🎓 Student Management
- Student registration and login
- View assigned bus and route
- Update profile information
- Password management
- View transport notifications
- Receive SMS alerts

### 🚌 Driver Management
- Driver dashboard
- View assigned buses
- View route information
- Update driver status
- Access transport-related information

### 👨‍💼 In-Charge Management
- Manage drivers
- Manage buses
- Manage routes
- Manage allocations
- View transport statistics
- Manage notifications

### 👨‍💻 Admin Management
- User management
- Add, edit and delete users
- Manage drivers and transport information
- Change user passwords
- Monitor system information

### 📍 GPS & Transport Tracking
- GPS location data management
- Bus/location information
- Transport monitoring support

### 🔔 Notifications & Alerts
- Create notifications
- Update notification status
- Delete old notifications
- Send transport alerts
- SMS notification support using Twilio

### 🔐 Security
- Password hashing using PHP password hashing
- Session-based authentication
- Role-based access control
- Input sanitization
- Protected configuration and API credentials

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Backend development |
| JavaScript | Frontend functionality |
| HTML5 | Web interface |
| CSS3 | UI styling |
| MongoDB | Database |
| Composer | PHP dependency management |
| Twilio | SMS notifications |

---

## 📂 Project Structure

```text
college-transport-db/
│
├── admin_page.php
├── dashboard.php
├── driver_dashboard.php
├── driver_page.php
├── incharge_page.php
├── student_page.php
├── index.php
├── register_page.php
│
├── script.js
├── style.css
│
├── config.php
├── composer.json
├── composer.lock
│
├── php_api/
│   ├── manage_users.php
│   ├── send_alert.php
│   ├── send_message.php
│   ├── update_profile.php
│   └── ...
│
└── start_server.bat
