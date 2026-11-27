# ReClaim — Campus Lost & Found Management System

**ReClaim** is a full-stack web application built with **HTML5, CSS3, Vanilla JavaScript, PHP, and MySQL (XAMPP)**. It enables college students to report lost or found belongings, search verified campus listings, and submit ownership claims while administrators moderate reports and review claims.

---

## Features

### Student Features
- **Account Registration & Login** with secure `password_hash()` / `password_verify()` authentication and PHP sessions.
- **Student Dashboard** showing total reported items, lost count, found count, pending claims count, reported items table, and claim statuses (`Pending`, `Approved`, `Rejected`).
- **Report an Item** (Lost or Found) with category selection, campus location, date, description, and optional image upload (validated by MIME type and 2 MB limit).
- **Browse & Search** all administrator-approved listings by keyword, Lost/Found type, category, and date order.
- **Item Details & Ownership Claims** with automatic prevention of duplicate claims or claiming one's own reported item.

### Administrator Features
- **Admin Control Panel** (`admin.php`) restricted strictly to `admin` role sessions.
- **Live Overview Metrics**: Registered users, total reports, pending reports, approved reports, and pending claims.
- **Moderate Item Reports**: Approve, reject, or delete student item submissions.
- **Verify Claims**: Review student ownership proof messages and approve or reject claims.
- **User Directory**: View all registered students and administrators along with activity counts.

---

## Tech Stack

- **Frontend:** HTML5, CSS3 (Responsive Flexbox/Grid), Vanilla JavaScript, Font Awesome 6
- **Backend:** PHP 8+ (PDO with prepared statements, sessions, CSRF tokens)
- **Database:** MySQL / MariaDB (`reclaim_db`)
- **Local Server:** XAMPP (Apache + MySQL + phpMyAdmin)

---

## Folder Structure

```text
ReClaim/
├── index.php              # Landing page (hero, search, categories, recent items)
├── register.php           # Student registration
├── login.php              # Student & Admin login
├── logout.php             # Session logout
├── dashboard.php          # Student dashboard
├── report.php             # Submit lost/found item report + photo upload
├── browse.php             # Search & filter approved items
├── item.php               # Item details & claim form
├── claim.php              # Claim submission handler & My Claims view
├── admin.php              # Administrator dashboard
├── config/
│   └── db.php             # PDO MySQL connection & initial auto-seeding call
├── includes/
│   ├── auth.php           # Session & role authorization guards
│   ├── functions.php      # XSS escaping, badges, flash messages, CSRF helpers
│   ├── header.php         # Shared navbar & flash message banner
│   ├── footer.php         # Shared footer
│   ├── item_card.php      # Reusable item card template
│   └── seed.php           # Seeds default accounts & sample listings on empty DB
├── css/
│   └── style.css          # Modern SaaS responsive stylesheet
├── js/
│   └── script.js          # Mobile nav, upload preview, admin tabs, validation
├── images/
│   ├── logo.svg
│   ├── hero-illustration.svg
│   └── placeholder-item.svg
├── uploads/               # Uploaded item photos (.htaccess blocks script execution)
├── database.sql           # Complete MySQL schema (users, items, claims)
└── README.md
```

---

## Local Setup & Installation (XAMPP)

1. **Install XAMPP** (if not already installed) from [apachefriends.org](https://www.apachefriends.org/).
2. **Copy the Project Folder** into your XAMPP web root:
   - Place the `ReClaim` folder inside `C:\xampp\htdocs\ReClaim`.
3. **Start Apache and MySQL**:
   - Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
4. **Import the Database**:
   - Open your browser and go to `http://localhost/phpmyadmin`.
   - Click the **Import** tab in the top menu.
   - Choose `C:\xampp\htdocs\ReClaim\database.sql` and click **Import** (or **Go**).
   - This creates the `reclaim_db` database and the `users`, `items`, and `claims` tables with foreign key constraints.
5. **Verify Database Credentials** (optional):
   - Default XAMPP settings (`localhost`, user `root`, empty password `""`) are already configured in `config/db.php`. Update `config/db.php` only if your MySQL server uses a password.
6. **Launch the Application**:
   - Visit `http://localhost/ReClaim/` in your browser.
   - On the first page load, `includes/seed.php` automatically inserts demo accounts and sample campus listings into MySQL (using real PHP `password_hash()` hashes) so you can test every feature immediately.

---

## Demo Accounts (Seeded on First Launch)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@campus.edu` | `Admin@123` |
| **Student 1** | `aarav@campus.edu` | `Student@123` |
| **Student 2** | `priya@campus.edu` | `Student@123` |

> You can also register brand-new student accounts anytime on `register.php`.

---

## Security Practices Implemented

- **SQL Injection Prevention:** All database queries use PDO prepared statements (`prepare()` + `execute()`).
- **Password Security:** Passwords are hashed with `password_hash(..., PASSWORD_DEFAULT)` and verified with `password_verify()`.
- **XSS Protection:** All dynamic output is escaped via `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` using the `e()` helper.
- **CSRF Protection:** Every `POST` form validates a cryptographically random per-session CSRF token.
- **Session & Role Guards:** `requireLogin()` and `requireAdmin()` protect private and administrative endpoints, with `session_regenerate_id(true)` on login.
- **Secure File Uploads:** Images are restricted to 2 MB, verified by server-side MIME inspection (`finfo_file` / `getimagesize`), renamed with random hex filenames, and placed in `uploads/` with an `.htaccess` rule disabling script execution.
