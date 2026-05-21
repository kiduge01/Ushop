# 🏪 Uduvi Shop Management System

A complete PHP shop management system for tracking weekly sales, purchases, remains, and monthly revenue.

---

## 📋 Features

- **Secure Login** — BCrypt-encrypted passwords, 5-attempt lockout, session-based auth
- **Weekly Management** — Create and manage weekly periods for sales & purchase tracking
- **Sales Tracking** — Record all sales with item name, quantity, unit price, date
- **Purchases / Stock** — Record all stock purchases with costs per week
- **Weekend Settlement (Remains)** — Calculate weekly remains, split into:
  - Amount to restock (auto-carries as next week's opening stock)
  - Amount to manager (cash, mobile, or both)
  - Savings / reserve
- **Monthly Revenue** — Full monthly breakdown with charts, year totals
- **Reports** — Printable weekly and monthly reports
- **Settings** — Profile update, password change, system info, data clear

---

## ⚙️ Requirements

- PHP 7.4 or higher (PHP 8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` enabled (or Nginx)
- A web server: XAMPP, WAMP, LAMP, or live hosting

---

## 🚀 Installation

### Step 1 — Copy files
Place the entire `uduvi_shop/` folder inside your web server's root:
- XAMPP: `C:/xampp/htdocs/uduvi_shop/`
- WAMP: `C:/wamp64/www/uduvi_shop/`
- Linux/LAMP: `/var/www/html/uduvi_shop/`

### Step 2 — Configure database
Open `config/database.php` and update your credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'uduvi_shop');  // database name (auto-created)
```

### Step 3 — Create database (two options)

**Option A (Auto):** Just visit the site — the system creates the database and tables automatically.

**Option B (Manual):** Import `database_setup.sql` in phpMyAdmin:
1. Open phpMyAdmin → Import tab
2. Choose `database_setup.sql`
3. Click Go

### Step 4 — Open in browser

```
http://localhost/uduvi_shop/
```

---

## 🔐 Default Login

| Field    | Value     |
|----------|-----------|
| Username | `admin`   |
| Password | `admin123`|

**⚠️ Change your password immediately after first login via Settings!**

---

## 📂 File Structure

```
uduvi_shop/
├── index.php              ← Entry point (redirects to login/dashboard)
├── login.php              ← Secure login page
├── logout.php             ← Session logout
├── dashboard.php          ← Overview with charts & quick stats
├── weeks.php              ← Create & manage weekly periods
├── sales.php              ← Record and view weekly sales
├── purchases.php          ← Record and view weekly purchases
├── remains.php            ← Weekend settlement & allocation
├── monthly.php            ← Monthly revenue with charts
├── reports.php            ← Printable reports (weekly/monthly)
├── settings.php           ← Profile, password, system settings
├── config/
│   ├── database.php       ← DB connection & auto-init
│   └── auth.php           ← Session auth helpers
├── includes/
│   ├── header.php         ← Shared sidebar + topbar
│   └── footer.php         ← Closing tags + JS
├── database_setup.sql     ← Manual DB setup script
└── .htaccess              ← Security rules
```

---

## 🔄 Weekly Workflow

```
1. Create a new Week (weeks.php)
         ↓
2. Enter Purchases / Stock bought (purchases.php)
         ↓
3. Record Sales daily throughout the week (sales.php)
         ↓
4. End of weekend → Settlement (remains.php)
   - System calculates: Sales - Purchases = Gross Remains
   - You allocate: Restock Amount | Manager Amount | Savings
   - Choose payment: Cash | Mobile | Both
   - Restock amount auto-carries to next week's opening stock
         ↓
5. View Monthly Revenue (monthly.php)
         ↓
6. Print Reports (reports.php)
```

---

## 💡 Tips

- The **opening stock** of a new week is automatically set when you settle the previous week's remains
- The **unallocated amount** shown during settlement must reach zero (or surplus) before saving
- Use the **Reports** page to print professional weekly/monthly summaries
- All amounts are in **TZS (Tanzanian Shilling)**

---

## 🛡️ Security Features

- BCrypt password hashing
- Login attempt limiting (5 attempts → 5-minute lockout)
- PHP session-based authentication on every page
- `.htaccess` blocks direct access to `config/` and `includes/`
- XSS protection via `htmlspecialchars()` throughout
- Prepared statements (PDO/MySQLi) to prevent SQL injection

---

*Developed for Uduvi Shop — v1.0.0*
