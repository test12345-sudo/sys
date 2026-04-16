# Systeme de Pointage - Employee Attendance System

A modern web application for managing employee attendance. Built with PHP, Supabase, and Vanilla JavaScript.

## Features

- **Public Landing Page** - Beautiful one-page site with hero, about, and contact sections
- **Employee Dashboard** - Clock in/out, see status, live clock display
- **Employee History** - View attendance records filtered by week/month/all
- **Admin Dashboard** - Real-time overview of present/absent employees
- **Employee Management** - Add, edit, activate/deactivate employee accounts
- **Global History** - Admin view of all records with filters by employee and date range

## Tech Stack

| Layer     | Technology       |
|-----------|-----------------|
| Backend   | PHP (procedural) |
| Database  | Supabase (PostgreSQL) |
| Auth      | Supabase Auth (JWT) |
| Frontend  | HTML5 + CSS3 + Vanilla JS |

## Project Structure

```
project/
├── index.php                  # Public landing page
├── login.php                  # Login page
├── logout.php                 # Logout handler
├── database.sql               # SQL schema for Supabase
├── README.md                  # This file
│
├── employe/
│   ├── dashboard.php          # Employee dashboard (clock in/out)
│   └── historique.php         # Employee attendance history
│
├── admin/
│   ├── dashboard.php          # Admin overview dashboard
│   ├── employes.php           # Employee management (CRUD)
│   └── historique.php         # Global attendance history
│
├── includes/
│   ├── supabase.php           # Supabase API connection helper
│   ├── auth.php               # Authentication & session management
│   └── functions.php          # Utility & helper functions
│
└── assets/
    ├── css/style.css          # All styles (responsive)
    └── js/app.js              # JavaScript (smooth scroll, clock, etc.)
```

## Setup Instructions

### Step 1: Create a Supabase Project

1. Go to [https://supabase.com](https://supabase.com) and create a free account
2. Click **"New Project"** and give it a name
3. Set a strong database password and choose a region
4. Wait for the project to be created

### Step 2: Run the Database Schema

1. In your Supabase dashboard, go to **SQL Editor** (left sidebar)
2. Click **"New Query"**
3. Open the file `database.sql` from this project
4. Copy all the SQL code and paste it into the editor
5. Click **"Run"** to create the tables

### Step 3: Get Your API Keys

1. In Supabase dashboard, go to **Settings > API**
2. You need three values:
   - **Project URL** - looks like `https://abc123.supabase.co`
   - **anon (public) key** - the shorter key
   - **service_role key** - the longer key (keep this secret!)

### Step 4: Configure the PHP Application

1. Open `includes/supabase.php`
2. Replace the placeholder values with your actual keys:

```php
define('SUPABASE_URL', 'https://YOUR_PROJECT_ID.supabase.co');
define('SUPABASE_KEY', 'YOUR_SERVICE_ROLE_KEY');
define('SUPABASE_ANON_KEY', 'YOUR_ANON_KEY');
```

### Step 5: Create Your First Admin User

Since there's no registration page (by design), create the admin manually:

1. In Supabase dashboard, go to **Authentication > Users**
2. Click **"Add User"** > **"Create New User"**
3. Enter an email and password, check "Auto Confirm User"
4. Click "Create User" and note the **User UID** shown

5. Then go to **SQL Editor** and run:

```sql
INSERT INTO employes (user_id, nom, prenom, poste, role, actif)
VALUES (
    'PASTE-THE-USER-UID-HERE',
    'Admin',
    'Super',
    'Administrator',
    'admin',
    true
);
```

### Step 6: Run the Application

#### Option A: Local PHP Server (Recommended for development)

Make sure PHP is installed (version 7.4+), then:

```bash
cd project
php -S localhost:8000
```

Open `http://localhost:8000` in your browser.

#### Option B: XAMPP / MAMP / WAMP

1. Copy the `project` folder to your web server's root directory:
   - XAMPP: `C:/xampp/htdocs/`
   - MAMP: `/Applications/MAMP/htdocs/`
2. Start Apache
3. Open `http://localhost/project/` in your browser

#### Option C: Deploy to a PHP Hosting

Upload all files to your PHP hosting provider (e.g., Render, Railway, etc.)

### Step 7: Create Employee Accounts

1. Log in as admin at `/login.php`
2. Go to **"Gestion Employes"**
3. Click **"+ Ajouter un Employe"**
4. Fill in the employee details (email + password)
5. The employee can now log in with those credentials

## How It Works

### Authentication Flow

1. User enters email/password on `login.php`
2. PHP sends credentials to Supabase Auth API
3. Supabase validates and returns a JWT token
4. PHP stores user info + token in `$_SESSION`
5. Protected pages check the session before rendering
6. Role-based routing: admins go to `/admin/`, employees to `/employe/`

### Attendance Flow

1. Employee logs in and sees the dashboard
2. Click **"Pointer Entree"** to clock in (records current time)
3. Click **"Pointer Sortie"** to clock out (records time + calculates duration)
4. Rules enforced:
   - Only one entry per day per employee
   - Cannot clock out without clocking in first
   - Cannot clock in twice in the same day

### Data Flow

```
Browser (HTML/JS) --> PHP Page --> Supabase REST API --> PostgreSQL Database
```

## Security Features

- All user inputs are sanitized (XSS prevention)
- Role-based access control on every page
- Inactive accounts are blocked from login
- Passwords handled by Supabase Auth (bcrypt)
- Service role key is server-side only
- UNIQUE constraint prevents duplicate daily entries

## Requirements

- PHP 7.4 or higher
- PHP cURL extension enabled
- A Supabase project (free tier works)
- Modern web browser

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "Connection error" on login | Check your Supabase URL and keys in `supabase.php` |
| "Profil employe non trouve" | The auth user exists but has no row in the `employes` table |
| "Compte desactive" | Ask admin to reactivate the account |
| Blank page / 500 error | Enable PHP error display: `ini_set('display_errors', 1);` |
| cURL not working | Install/enable the PHP cURL extension |
