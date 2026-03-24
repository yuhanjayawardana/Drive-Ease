# 🚗 DriveEase — Vehicle Rental Management System
**CSE 5015 Computing Project | Group 05**

---

## ⚡ Quick Setup (XAMPP)

### Step 1 — Place files
Copy the `driverease` folder into:
```
C:\xampp\htdocs\driverease
```

### Step 2 — Start XAMPP
Start both **Apache** and **MySQL** in the XAMPP Control Panel.

### Step 3 — Import Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** on the left sidebar
3. Create a database called: `driverease`
4. Click on the `driverease` database → **Import** tab
5. Choose file: `driverease/driverease.sql`
6. Click **Go**

### Step 4 — Open the Site
Visit: **http://localhost/driverease**

---

## 🔑 Demo Login Accounts

| Role | Email | Password |
|------|-------|----------|
| **Admin** | admin@driverease.com | password |
| **Owner** | kamal@driverease.com | password |
| **Owner** | sunith@driverease.com | password |
| **Customer** | nimal@driverease.com | password |

---

## 📁 Project Structure

```
driverease/
├── index.php               ← Homepage with search
├── login.php               ← Login page
├── register.php            ← Registration
├── logout.php              ← Logout
├── vehicles.php            ← Browse/filter vehicles
├── vehicle-detail.php      ← Vehicle detail + booking
├── driverease.sql          ← Database setup script
│
├── includes/
│   ├── config.php          ← DB config + helper functions
│   ├── header.php          ← Navigation header
│   └── footer.php          ← Footer
│
├── admin/
│   ├── dashboard.php       ← Admin overview
│   ├── users.php           ← Manage users (suspend/delete)
│   ├── vehicles.php        ← View/manage all vehicles
│   ├── bookings.php        ← View all bookings
│   ├── reports.php         ← Analytics & financial reports
│   └── sidebar.php         ← Admin sidebar nav
│
├── owner/
│   ├── dashboard.php       ← Owner overview + alerts
│   ├── vehicles.php        ← Fleet management
│   ├── add-vehicle.php     ← Add new vehicle
│   ├── edit-vehicle.php    ← Edit vehicle details
│   ├── bookings.php        ← Approve/decline/manage bookings
│   ├── alerts.php          ← Idle vehicle alerts
│   ├── revenue.php         ← Revenue reports
│   └── sidebar.php         ← Owner sidebar nav
│
├── customer/
│   ├── dashboard.php       ← Customer overview
│   ├── bookings.php        ← View my bookings + cancel
│   ├── review.php          ← Leave review after rental
│   ├── profile.php         ← Edit profile + password
│   └── sidebar.php         ← Customer sidebar nav
│
├── css/
│   └── style.css           ← Custom styles
├── js/
│   └── main.js             ← Booking calculator + UI logic
└── uploads/
    └── vehicles/           ← Uploaded vehicle photos
```

---

## ✅ Features Implemented

### 👤 Authentication
- Secure registration & login with bcrypt password hashing
- Role-based access control (Admin / Owner / Customer)
- Session management

### 🚗 Vehicle Management (Owner)
- Add, edit, delete vehicles (CRUD)
- Upload vehicle photos
- Set daily rates and security deposits
- Change vehicle status (available/maintenance/inactive)
- **Flash Sale activation** — set % discount for 3 days
- View booking counts per vehicle

### 📅 Booking System
- Real-time date selection with Flatpickr calendar
- Automatic total cost calculation (days × rate + deposit)
- Overlap check to **prevent double bookings**
- Booking lifecycle: pending → approved → active → completed
- Owner can approve/decline/mark picked up/mark returned
- Customer can cancel pending/approved bookings

### 🔔 Smart Alerts (Predictive Flash Sale)
- Automatic idle vehicle detection (14+ days without booking)
- Alert generated for owner in dashboard & alerts page
- One-click Flash Sale activation from alert

### ⭐ Reviews
- Customer can leave star rating + comment after completed rental
- Owner average rating auto-calculated
- Reviews displayed on vehicle detail page

### 👨‍💼 Admin Panel
- User governance (view/suspend/activate/delete)
- All bookings management with override capability
- All vehicles overview
- Financial analytics & revenue reports

---

## 🛠 Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, Bootstrap 5.3, FontAwesome 6, Flatpickr |
| Backend | PHP 8 (PDO, bcrypt, Sessions) |
| Database | MySQL 8 (ACID-compliant, normalized 3NF) |
| Server | XAMPP (Apache + MySQL) |

---

*DriveEase © 2025 — Group 05*
