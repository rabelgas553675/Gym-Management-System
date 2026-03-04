# 🏋️ IronFit Gym Management System
### PHP CRUD Web Application — Final Project

---

## 📋 Project Overview

A complete Gym Membership Management System built with PHP, MySQL (PDO), and Bootstrap 5. Implements full CRUD, user authentication, sessions, cookies, prepared statements, search, pagination, and role-based access.

---

## 🚀 Setup Instructions (XAMPP)

### Step 1 — Copy Project Files
```
Copy the `gym_system/` folder into:
C:\xampp\htdocs\gym_system\
```

### Step 2 — Import the Database
1. Open your browser → go to `http://localhost/phpmyadmin`
2. Click **"New"** on the left panel
3. Create database named: `gym_db`
4. Click **Import** tab → choose `gym_db.sql` → click **Go**

### Step 3 — Configure DB Connection (if needed)
Open `includes/db.php` and confirm:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gym_db');
define('DB_USER', 'root');
define('DB_PASS', '');   // Default XAMPP password is empty
```

### Step 4 — Run the App
Open browser → go to: `http://localhost/gym_system/`

---

## 🔑 Default Login Credentials

| Role  | Email              | Password   |
|-------|--------------------|------------|
| Admin | admin@gym.com      | Admin@123  |
| Staff | staff@gym.com      | Admin@123  |

---

## 📁 File Structure

```
gym_system/
├── index.php              → Entry redirect
├── login.php              → Login page (POST, Remember Me cookie)
├── register.php           → Registration page (POST)
├── logout.php             → Logout + session destroy
├── dashboard.php          → Main dashboard (protected)
├── members.php            → Member list: READ + Search + Pagination
├── member_add.php         → Add member: CREATE
├── member_edit.php        → Edit member: UPDATE
├── member_delete.php      → Delete member: DELETE
├── member_view.php        → View member details + payment history
├── payments.php           → Payments: CREATE + READ + DELETE
├── users.php              → Admin: User management + roles
├── gym_db.sql             → Database export
└── includes/
    ├── db.php             → PDO connection
    ├── auth.php           → Session, auth helpers, sanitize
    ├── header.php         → Sidebar + topbar layout
    └── footer.php         → Bootstrap JS + scripts
```

---

## ✅ Features Checklist

### Required
- [x] **Registration** — POST, password_hash(), validation
- [x] **Login** — POST, password_verify(), sessions
- [x] **Sessions** — All CRUD pages protected via requireLogin()
- [x] **Cookies** — Remember Me (7-day cookie) + Last Login display
- [x] **CREATE** — Add Member, Record Payment
- [x] **READ** — Members table, Payments list
- [x] **UPDATE** — Edit Member
- [x] **DELETE** — Delete Member (with confirmation), Delete Payment
- [x] **PDO + Prepared Statements** — All queries use `prepare()` + `execute()`
- [x] **Input Validation** — No empty fields, positive numbers enforced

### Bonus (+10)
- [x] **Search** — Live search on members by name/email/phone
- [x] **Pagination** — 10 records per page
- [x] **Role-based Access** — Admin vs Staff (admin-only pages)
- [x] **Bootstrap 5 UI** — Full responsive design with sidebar

---

## 🗄️ Database Structure

### `users` table
| Column     | Type         | Notes              |
|------------|--------------|--------------------|
| id         | INT PK AI    |                    |
| name       | VARCHAR(100) | Required           |
| email      | VARCHAR(150) | UNIQUE             |
| password   | VARCHAR(255) | bcrypt hashed      |
| role       | ENUM         | admin / staff      |
| last_login | DATETIME     | Updated on login   |
| created_at | TIMESTAMP    |                    |

### `members` table
| Column          | Type         | Notes                    |
|-----------------|--------------|--------------------------|
| id              | INT PK AI    |                          |
| first_name      | VARCHAR(100) | Required                 |
| last_name       | VARCHAR(100) | Required                 |
| email           | VARCHAR(150) | UNIQUE                   |
| phone           | VARCHAR(20)  | Required                 |
| address         | TEXT         | Required                 |
| gender          | ENUM         | Male/Female/Other        |
| birthdate       | DATE         | Required                 |
| membership_type | ENUM         | Monthly/Quarterly/etc.   |
| start_date      | DATE         | Required                 |
| end_date        | DATE         | Auto-computed            |
| fee             | DECIMAL      | Required, > 0            |
| status          | ENUM         | Active/Expired/Suspended |
| added_by        | INT FK       | → users.id               |

### `payments` table
| Column       | Type         | Notes            |
|--------------|--------------|------------------|
| id           | INT PK AI    |                  |
| member_id    | INT FK       | → members.id     |
| amount       | DECIMAL      | Required, > 0    |
| payment_date | DATE         | Required         |
| method       | ENUM         | Cash/GCash/etc.  |
| notes        | TEXT         | Optional         |
| recorded_by  | INT FK       | → users.id       |

---

## 👨‍💻 Developer Notes

- All SQL queries use **PDO Prepared Statements** — no raw user input in SQL
- Passwords hashed with `password_hash()` / verified with `password_verify()`
- XSS protection via `htmlspecialchars()` wrapped in `sanitize()` helper
- Session started at every protected page via `requireLogin()`
- Admin-only pages use `requireAdmin()` which also checks session
