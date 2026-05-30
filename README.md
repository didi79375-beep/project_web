# InsureEase Platform — Setup & Installation Guide

## Prerequisites
- XAMPP (Apache + PHP 7.4+ + MySQL 5.7+) installed
- Browser (Chrome, Firefox, Edge)

---

## Step 1 — Copy Project Files

Copy the entire `insurance-platform/` folder to:

```
C:\xampp\htdocs\insurance-platform\
```

Your structure should be:
```
C:\xampp\htdocs\insurance-platform\
├── index.html
├── login.html
├── register.html
├── quote.html
├── css\
├── backend\
├── config\
├── admin\
├── client\
├── uploads\        ← create if missing
└── database\
    └── schema.sql
```

---

## Step 2 — Create Uploads Folder (Writable)

Ensure the `uploads/` folder exists and is writable:

```
C:\xampp\htdocs\insurance-platform\uploads\
```

---

## Step 3 — Import Database

1. Start XAMPP — start **Apache** and **MySQL**
2. Open browser → `http://localhost/phpmyadmin`
3. Click **"Import"** tab
4. Choose file: `database/schema.sql`
5. Click **"Go"**

This creates the `insurance_platform` database with all tables and seed data.

---

## Step 4 — Configure Database Connection

Open `config/database.php` and verify:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'insurance_platform');
define('DB_USER', 'root');
define('DB_PASS', '');   // Your XAMPP MySQL password (default: empty)
```

---

## Step 5 — Open the App

Open your browser and visit:

```
http://localhost/insurance-platform/
```

---

## Demo Accounts

| Role   | Email                    | Password      |
|--------|--------------------------|---------------|
| Admin  | admin@insurance.com      | Admin@1234    |
| Client | client@insurance.com     | Client@1234   |

> **Note:** These accounts are seeded via `schema.sql`. The password hashes are pre-generated with bcrypt cost 12.

---

## Testing the Full Flow

1. **Register** a new client → `http://localhost/insurance-platform/register.html`
2. **Login** as client → redirected to `client/dashboard.html`
3. Click **"New Quote"** → fill the 4-step form → submit
4. In Dashboard → **"My Quotes"** → click **"Subscribe"**
5. In **"Documents"** tab → upload a PDF file
6. In **"Pay Now"** tab → complete payment simulation
7. **Logout** → login as Admin → validate documents, view stats

---

## PHP Requirements

| Extension | Required For          |
|-----------|-----------------------|
| `pdo_mysql` | Database connection  |
| `fileinfo`  | MIME type validation |
| `openssl`   | `random_bytes()`     |
| `mbstring`  | String handling      |

All are enabled by default in XAMPP.

---

## 📧 How to Test Email Notifications on Localhost (XAMPP)

By default, the PHP `mail()` function doesn't work on localhost without an active SMTP server. To test the new email features (Registration, Quote requests, Payment receipts), you need to configure XAMPP to use your Gmail account.

**Step 1: Get a Gmail App Password**
1. Go to your Google Account -> **Security**.
2. Enable **2-Step Verification**.
3. Search for **App passwords** and create a new one (Name it "XAMPP").
4. Copy the 16-character password generated.

**Step 2: Configure `php.ini`**
1. Open XAMPP Control Panel -> Click **Config** next to Apache -> `php.ini`
2. Search for `[mail function]` and change the settings to:
```ini
SMTP=smtp.gmail.com
smtp_port=587
sendmail_from = your-email@gmail.com
sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"
```

**Step 3: Configure `sendmail.ini`**
1. Go to `C:\xampp\sendmail\` folder and open `sendmail.ini`
2. Change the settings to:
```ini
[sendmail]
smtp_server=smtp.gmail.com
smtp_port=587
error_logfile=error.log
debug_logfile=debug.log
auth_username=your-email@gmail.com
auth_password=YOUR_16_CHAR_APP_PASSWORD
force_sender=your-email@gmail.com
```

**Step 4: Restart Apache**
Restart Apache in XAMPP, and the system will now send real HTML emails to the registered users!
