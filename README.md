# 🏪 Uduvi Shop Management System

A PHP shop management platform designed for independent shop owners and administrators.

---

## 🎯 Product Vision

Uduvi Shop is built to support **multiple shop owners managing their own businesses** within a shared application.

- Each shop owner can run their own shop with separate sales, purchases, weekly settlements, and reports.
- Administrators manage all users and shops from a central dashboard.
- The system is designed for future AI-driven analysis and business advice.

---

## 🌟 Key Capabilities

- **Multi-shop support** — each owner can operate their shop independently.
- **Owner dashboard** — weekly sales, purchases, remains, and monthly revenue tracking.
- **Admin dashboard** — central user and shop management across the platform.
- **Sales, purchases, and settlement workflow** — standard business operations by week.
- **Reporting** — print and review weekly/monthly performance.
- **Secure authentication** — encrypted passwords, session-based access, and lockout protection.

---

## 🧑‍💼 Admin Features

The system is built with centralized management in mind.

- Admins can manage all user accounts.
- Admins can monitor shop activity from a single view.
- Admins can reset accounts and manage system access.
- This helps support multiple shop owners under one platform.

---

## 🤖 Future AI-powered Expansion

This project is ready to evolve with AI capabilities, including:

- Business performance analysis and trend forecasting
- Personalized advice to improve sales and reduce costs
- Inventory optimization recommendations
- Alerts for weak sales, overspending, or stock issues
- Intelligent suggestions for shop growth and profitability

---

## ⚙️ Requirements

- PHP 7.4 or higher (PHP 8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` enabled (or Nginx)
- Web server: XAMPP, WAMP, LAMP, or live hosting

---

## 🚀 Installation

### 1. Copy files
Place the entire `Ushop/` folder inside your server root:

- XAMPP: `C:/xampp/htdocs/Ushop/`
- WAMP: `C:/wamp64/www/Ushop/`
- Linux/LAMP: `/var/www/html/Ushop/`

### 2. Configure database
Open `config/database.php` and update your credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'uduvi_shop');
```

### 3. Create the database

**Option A (Automatic):** Visit the app in your browser and the system creates the database and tables automatically.

**Option B (Manual):** Import `database_setup.sql` using phpMyAdmin.

### 4. Open in browser

```
http://localhost/Ushop/
```

---

## 🔐 Default Login

| Field    | Value     |
|----------|-----------|
| Username | `admin`   |
| Password | `admin123` |

> Change the password immediately after first login.

---

## ➕ Add a new shop owner

New shop owners can be added from the login page using the registration section.

- Enter a unique username and a secure password.
- Confirm the password before submitting.
- Registered users can log in immediately and manage their own shop data.
- Admin users can reset accounts through the admin management area if needed.

> If you do not see registration, check that `login.php` includes the registration form and that the system is configured to allow new users.

---

## 🗂️ File structure

```
Ushop/
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── weeks.php
├── sales.php
├── purchases.php
├── remains.php
├── monthly.php
├── reports.php
├── settings.php
├── config/
│   ├── database.php
│   ├── auth.php
│   └── routes.php
├── includes/
│   ├── header.php
│   └── footer.php
├── database_setup.sql
└── .htaccess
```

---

## 🧭 User workflow

1. Login as shop owner or admin.
2. Create weekly periods in `weeks.php`.
3. Record purchases in `purchases.php`.
4. Record sales in `sales.php`.
5. Complete weekend settlement in `remains.php`.
6. Review monthly revenue in `monthly.php`.
7. Print reports in `reports.php`.

---

## 💡 Notes for shop owners

- Each owner can run their shop independently in the same platform.
- Admins can manage all users and shop setups from one central area.
- This structure supports future AI advisory features.

---

## 🚀 Future roadmap

- Multi-user / multi-shop admin dashboard
- AI business advisor for shop performance
- Inventory and pricing recommendations
- Custom alerts for low sales or overspending
- Personalized growth insights for each shop

---

## 🛡️ Security

- Passwords stored with `password_hash()`
- Session-based authentication
- Login attempt limiting and lockout
- `.htaccess` protects `config/` and `includes/`
- Prepared statements for database queries

---

*Uduvi Shop — built to support independent shop owners and future AI-driven business growth.*
