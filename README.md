# ✅ TaskFlow: PHP & MySQL Task Manager

A clean, secure task manager built with **plain PHP 8 and MySQL**, with no framework. Users register, log in, and manage their own tasks with priorities, due dates, search and filters.

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

## ✨ Features

- **User accounts**: register, log in and log out with hashed passwords (`password_hash` / bcrypt)
- **Task CRUD**: create, edit, complete and delete tasks
- **Priorities & due dates**: tasks are sorted by status, priority and due date, and overdue tasks are highlighted
- **Search & filters**: search by keyword and filter by status or priority
- **Dashboard stats**: total, open, completed and overdue counts
- **Responsive UI**: works on desktop and mobile

## 🔒 Security

| Threat | Protection |
|---|---|
| SQL injection | All queries use PDO **prepared statements** (emulation disabled) |
| XSS | All output escaped with `htmlspecialchars` |
| CSRF | Every form has a per-session **CSRF token** checked with `hash_equals` |
| Session fixation | `session_regenerate_id()` on login and registration |
| Broken access control | Every task query is scoped by `user_id`, so users can only see or change their own tasks |
| Leaked credentials | DB config lives in a git-ignored `config.php` |

## 🗂️ Project Structure

```
├── assets/style.css        # UI styles
├── database/schema.sql     # Database & tables
├── includes/
│   ├── bootstrap.php       # DB connection, session, helpers (CSRF, flash, validation)
│   ├── header.php
│   └── footer.php
├── config.sample.php       # Copy to config.php
├── index.php               # Dashboard: list, add, toggle, delete, search, filter
├── edit.php                # Edit a task
├── login.php / register.php / logout.php
```

## 🚀 Getting Started

**Requirements:** PHP 8.1+ with `pdo_mysql`, MySQL 5.7+ / MariaDB 10.3+

```bash
# 1. Clone
git clone https://github.com/riyankpatel01/php-task-manager.git
cd php-task-manager

# 2. Create the database
mysql -u root -p < database/schema.sql

# 3. Configure
cp config.sample.php config.php   # then edit your DB credentials

# 4. Run
php -S localhost:8000
```

Open **http://localhost:8000/register.php**, create an account, and start adding tasks.

> Using XAMPP/WAMP? Put the folder in `htdocs`, import `database/schema.sql` in phpMyAdmin, and open `http://localhost/php-task-manager`.

## 🛣️ Roadmap

- [ ] Task categories / tags
- [ ] Pagination for large task lists
- [ ] Email reminders for upcoming due dates
- [ ] REST API endpoints

## 📄 License

MIT. Feel free to use and learn from it.

---
Built by [Riyank Patel](https://github.com/riyankpatel01) · [Portfolio](https://riyankpatel01.github.io)
