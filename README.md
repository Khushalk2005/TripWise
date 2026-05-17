# TripWise - Full-Stack Trip Expense & Planning App

A complete full-stack web application for managing trips, tracking expenses, calculating balances (who owes whom), and planning itineraries. Built with **PHP**, **MySQL**, **HTML/CSS**, and **JavaScript**.

---

## Features

- User Registration & Login (secure password hashing)
- Create trips with destination, days, and dynamic member management
- Add expenses and automatically split costs among all members
- **Balance calculation** - instantly see who owes money and who is owed
- **Budget tracking dashboard** with stats cards and visual progress
- **Itinerary planner** with day-by-day activity scheduling
- Location display with Google Maps integration
- Responsive design that works on mobile, tablet, and desktop
- Modern SaaS-style UI with sidebar navigation, glassmorphism cards, and smooth animations

---

## Screenshots

| Page | Description |
|------|-------------|
| **Login** | Modern centered card with gradient background |
| **Dashboard** | Sidebar layout, stat cards, trip table, recent activity |
| **Create Trip** | Clean form with dynamic member adding |
| **Trip Details** | Expense tracking, balance cards, location map |
| **Itinerary** | Day cards with planning progress bar |

---

## Tech Stack

- **Backend:** PHP 7.4+ with PDO
- **Database:** MySQL 5.7+
- **Frontend:** Vanilla HTML/CSS/JS (no frameworks needed)
- **Icons:** Font Awesome 6
- **Fonts:** Google Fonts (Inter)

---

## Step-by-Step Setup & Run

### 1. Install Requirements
- Install **XAMPP** (includes Apache + MySQL): https://www.apachefriends.org
- Or use any PHP server with MySQL

### 2. Setup Database
1. Open **phpMyAdmin** (http://localhost/phpmyadmin) or MySQL CLI
2. Create database and tables by importing `database.sql`:
   ```sql
   -- In phpMyAdmin: Import tab → Choose File → database.sql → Go
   -- Or CLI:
   mysql -u root -p
   CREATE DATABASE tripwise;
   USE tripwise;
   source database.sql;
   ```

### 3. Configure Database
Edit `config.php` with your MySQL credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Your MySQL username
define('DB_PASS', '');          // Your MySQL password
define('DB_NAME', 'tripwise');
```

### 4. (Optional) Add Google Maps API Key
Get a free key at https://developers.google.com/maps and add to `config.php`:
```php
define('GOOGLE_MAPS_API_KEY', 'YOUR_API_KEY_HERE');
```
Without a key, the map will show a placeholder — everything else works fine.

### 5. Run the Project

**Option A: Using XAMPP (Recommended)**
1. Copy the entire `Project_college` folder to `C:/xampp/htdocs/tripwise/`
2. Start Apache and MySQL in XAMPP Control Panel
3. Open: http://localhost/tripwise/login.php

**Option B: Using PHP Built-in Server**
```bash
cd "c:/Users/khush/Project_college"
php -S localhost:8000
```
Then open: http://localhost:8000/login.php

### 6. First Use
1. Register a new account at `/register.php`
2. Log in at `/login.php`
3. Create your first trip from the Dashboard
4. Add expenses, view balances, and plan your itinerary!

---

## File Structure

```
Project_college/
├── config.php              # Database config & constants
├── database.sql            # MySQL schema (users, trips, members, expenses, itineraries)
│
├── login.php               # Login page (modern auth card)
├── register.php            # Registration page
├── logout.php              # Logout handler
├── index.php               # Dashboard (sidebar + stats + trips table)
├── create_trip.php         # Create new trip form
├── trip.php                # Trip details (expenses + balances + map)
├── itinerary.php           # Day-by-day itinerary planner
├── add_expense.php         # AJAX endpoint for adding expenses
├── get_balances.php        # AJAX endpoint for balance updates
│
├── css/
│   └── style.css           # Complete modern design system
├── js/
│   └── app.js              # Map, AJAX, utilities
├── includes/
│   ├── header.php          # Sidebar navigation + top header
│   ├── footer.php          # Layout close + mobile toggle
│   └── auth.php            # Authentication functions
│
└── README.md               # This file
```

---

## Database Schema

| Table | Purpose |
|-------|---------|
| `users` | Registered users (id, username, email, password hash) |
| `trips` | Trip info (id, user_id, destination, days, people_count) |
| `trip_members` | People on each trip (id, trip_id, member_name) |
| `expenses` | Individual expenses (id, trip_id, description, amount, paid_by) |
| `itineraries` | Day plans (id, trip_id, day_num, activities) |

---

## UI Highlights

- **Dark sidebar** navigation with Font Awesome icons
- **Glassmorphism stat cards** with gradient icons
- **Responsive data tables** with hover effects
- **Color-coded badges** for categories and status
- **Balance cards** showing who owes/owed with green/red colors
- **Progress bars** for itinerary completion
- **Smooth animations** (fade-in, hover transforms)
- **Mobile-friendly** with hamburger menu toggle

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| "Database Connection Failed" | Check DB_USER and DB_PASS in config.php, ensure MySQL is running |
| CSS not loading | Ensure files are in correct path; check browser dev tools Network tab |
| Map not showing | Normal without API key; add your Google Maps key to config.php |
| 404 errors | Ensure all files are in the same directory as config.php |

---

## License

Open source - free to use and modify for educational purposes.

