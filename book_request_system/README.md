# 📚 BookVault — Book Request Management System

A multi-role Book Request Management System built with PHP & MySQL, integrating the Google Books API.

---

## 🚀 Setup Instructions (XAMPP / WAMP)

### 1. Prerequisites
- XAMPP or WAMP installed with PHP 7.4+ and MySQL 5.7+
- Apache with `mod_rewrite` enabled (optional but recommended)

### 2. Place the project
Copy the project folder into your web root:
- **XAMPP**: `C:/xampp/htdocs/book-request-system/`
- **WAMP**: `C:/wamp64/www/book-request-system/`

### 3. Import the database
1. Open **phpMyAdmin** at `http://localhost/phpmyadmin`
2. Click **New** → create a database named `book_request_system`
3. Select the database → click **Import**
4. Choose `database.sql` from the project root → click **Go**

### 4. Configure the database connection
Open `config/db.php` and update if needed:
```php
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password
```

### 5. Run the project
Visit: `http://localhost/book-request-system/`

---

## 🔑 Default Credentials

| Role        | Username     | Password       |
|-------------|--------------|----------------|
| Super Admin | `superadmin` | `superadmin123`|

> ⚠️ **Change the super admin password immediately** after first login!

To create an Admin: Log in as Super Admin → Manage Admins → Add New Admin

---

## 📁 Project Structure

```
book-request-system/
├── config/
│   └── db.php                  ← PDO database connection
├── includes/
│   ├── header.php              ← Shared HTML head + CSS
│   ├── footer.php              ← Shared footer
│   └── auth.php                ← Session/role check helpers
├── user/
│   ├── register.php            ← User registration
│   ├── login.php               ← User login
│   ├── dashboard.php           ← User dashboard (own requests)
│   ├── request_book.php        ← Browse books & submit request
│   └── cancel_request.php      ← Cancel pending request handler
├── admin/
│   ├── login.php               ← Admin login
│   └── dashboard.php           ← Admin stats overview
├── superadmin/
│   ├── login.php               ← Super admin login
│   ├── dashboard.php           ← System overview
│   ├── manage_requests.php     ← Edit/delete all requests
│   ├── manage_users.php        ← Reset passwords / delete users
│   └── manage_admins.php       ← Add/delete admins
├── api/
│   └── fetch_books.php         ← Google Books API handler (POST, returns JSON)
├── index.php                   ← Redirect to user login
├── logout.php                  ← Destroy session & redirect
└── database.sql                ← Full DB schema + default super admin
```

---

## ✨ Features

- **User**: Register, login, browse books by category (API), submit requests, view status notifications, cancel pending requests
- **Admin**: Login, view dashboard stats (users, requests, in-progress, completed)
- **Super Admin**: Full CRUD on requests, users, and admins
- **Security**: PDO prepared statements, `password_hash`/`password_verify`, session role checks, `htmlspecialchars` on all output
- **Rate Limiting**: Max 5 Google Books API calls per user per 24 hours
- **API Caching**: Books fetched once per category are stored in DB to avoid redundant API calls

---

## 🛠️ Tech Stack

- PHP 7.4+ (PDO, Sessions, password_hash)
- MySQL 5.7+
- Vanilla JavaScript (Fetch API, FormData)
- Google Books API (no API key required for basic usage)

---

## 🔒 Security Notes

- Never expose `display_errors` in production
- Use HTTPS in production
- Change default credentials immediately
- Consider adding CSRF tokens for all forms in production
