# 🏝️ Paraiso Resort — Room Booking System

A complete PHP + Supabase room booking system with a beautiful tropical design.

## Files

| File | Purpose |
|------|---------|
| `config.php` | Supabase credentials & API helper |
| `mainbookingpage.php` | Step 1 — Choose room type |
| `calendarpage.php` | Step 2 — Pick check-in date & number of nights |
| `inputinfopage.php` | Step 3 — Guest info form + writes to Supabase |
| `adminpage.php` | Admin dashboard — view & approve/reject bookings |
| `supabase_setup.sql` | Run once in Supabase SQL Editor to create the table |

## Setup Instructions

### 1. Create the Supabase table
- Go to your Supabase project → SQL Editor
- Paste and run the contents of `supabase_setup.sql`

### 2. Configure credentials
Open `config.php` and update:
```php
define('SUPABASE_URL', 'https://YOUR_PROJECT_ID.supabase.co');
define('SUPABASE_ANON_KEY', 'your-anon-key-here');
define('SUPABASE_SERVICE_KEY', 'your-service-role-key-here');
```

Find these in: Supabase Dashboard → Settings → API

### 3. Change admin password
Open `adminpage.php` and update:
```php
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'your-secure-password');
```

### 4. Deploy to a PHP host
Upload all `.php` files to your web host (e.g. cPanel, shared hosting, or a VPS running PHP 7.4+).

Make sure `curl` is enabled in PHP (it is by default on most hosts).

## Data Written to Supabase

Each booking saves:
| Column | Value |
|--------|-------|
| `name` | Guest's full name |
| `email` | Guest's email |
| `phone` | Guest's phone number |
| `category` | Always `"booking"` |
| `room_type` | Selected room |
| `check_in_date` | Selected date |
| `number_of_days` | Number of nights |
| `status` | Starts as `"pending"` |

## Admin Login
Navigate to `adminpage.php`. Default credentials:
- **Username:** `admin`
- **Password:** `paraiso2024`

> ⚠️ Change the password before going live!
