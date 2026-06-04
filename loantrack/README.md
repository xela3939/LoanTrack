# LoanTrack — Equipment Loan Management System
## NCG Digital Technologies

---

## 📁 Project Structure

```
loantrack/
├── index.php                  ← Entry point (redirects by role)
├── login.php                  ← Login page
├── logout.php                 ← Destroys session, redirects
├── test_cases.php             ← Interactive test case checklist
├── loantrack.sql              ← Full database schema + sample data
│
├── css/
│   └── main.css               ← All styles (dark theme)
│
├── js/
│   └── main.js                ← Booking calculator, search, modals
│
├── includes/
│   ├── db.php                 ← DB connection, helpers, config
│   ├── header.php             ← Navbar + HTML head
│   └── footer.php             ← Footer + script include
│
├── admin/
│   ├── dashboard.php          ← Admin overview + stats
│   ├── equipment.php          ← Add / Edit / Delete equipment
│   ├── approvals.php          ← Approve / Reject bookings
│   ├── returns.php            ← Return + disinfection workflow
│   └── reset_password.php     ← User management + password reset
│
└── staff/
    ├── dashboard.php          ← Staff overview + recent bookings
    ├── equipment.php          ← Browse + search equipment
    ├── book.php               ← Booking request form
    └── my_bookings.php        ← View personal booking history
```

---

## ⚙️ Setup Instructions (XAMPP)

### 1. Copy Files
Place the entire `loantrack/` folder inside:
```
C:\xampp\htdocs\loantrack\
```

### 2. Start XAMPP
- Open XAMPP Control Panel
- Start **Apache** and **MySQL**

### 3. Import the Database
- Open your browser and go to: `http://localhost/phpmyadmin`
- Click **New** (left sidebar) → name it `loantrack` → Create
- Click the `loantrack` database → go to **Import** tab
- Choose the file: `loantrack/loantrack.sql` → Click **Go**

### 4. Configure Database (if needed)
Edit `includes/db.php` if your MySQL has a different username/password:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // change if needed
define('DB_PASS', '');           // change if you have a password
define('DB_NAME', 'loantrack');
```

### 5. Open the App
Visit: `http://localhost/loantrack/`

---

## 🔐 Demo Credentials

| Role  | Email                | Password  |
|-------|----------------------|-----------|
| Admin | admin@ncg.ac.uk      | Admin123  |
| Staff | alice@ncg.ac.uk      | Staff123  |
| Staff | bob@ncg.ac.uk        | Staff123  |
| Staff | carol@ncg.ac.uk      | Staff123  |

---

## 🗂️ Database Tables

### `users`
| Column     | Type         | Notes                  |
|------------|--------------|------------------------|
| id         | INT PK AI    |                        |
| full_name  | VARCHAR(100) |                        |
| email      | VARCHAR(150) | UNIQUE                 |
| password   | VARCHAR(255) | bcrypt hashed          |
| role       | ENUM         | 'staff' or 'admin'     |
| created_at | TIMESTAMP    |                        |

### `equipment`
| Column              | Type         | Notes                              |
|---------------------|--------------|------------------------------------|
| id                  | INT PK AI    |                                    |
| equipment_name      | VARCHAR(150) |                                    |
| category            | ENUM         | PC/Laptop/Projector/Controller/... |
| description         | TEXT         |                                    |
| status              | ENUM         | Available/Pending/Booked/etc.      |
| next_available_date | DATE         | NULL if available now              |
| asset_code          | VARCHAR(50)  | UNIQUE, for future QR support      |
| created_at          | TIMESTAMP    |                                    |

### `bookings`
| Column             | Type      | Notes                        |
|--------------------|-----------|------------------------------|
| id                 | INT PK AI |                              |
| user_id            | INT FK    | → users.id                   |
| equipment_id       | INT FK    | → equipment.id               |
| start_date         | DATE      |                              |
| end_date           | DATE      |                              |
| duration_days      | INT       | 1–14                         |
| approval_status    | ENUM      | Pending/Approved/Rejected/... |
| request_date       | TIMESTAMP |                              |
| actual_return_date | DATE      | NULL until returned early    |
| admin_notes        | TEXT      | Optional admin comments      |

---

## 🔄 Status Workflows

### Equipment Status Flow
```
Available → (booking request) → Pending Approval
Pending Approval → (admin approves) → Booked
Booked → (item returned) → In Disinfection
In Disinfection → (cleaned) → Available

Available → (admin sets) → Unavailable
```

### Booking Approval Flow
```
Pending → Approved (equipment → Booked)
Pending → Rejected (equipment status unchanged)
Approved → Returned (equipment → In Disinfection)
```

### Early Return
- Admin records actual return date (earlier than end_date)
- `actual_return_date` saved to booking
- `next_available_date` = actual_return_date + 1 day (not original end_date)
- Equipment → In Disinfection immediately

---

## ✅ Test Cases
Visit: `http://localhost/loantrack/test_cases.php`

36 test cases across:
- Authentication & session protection
- Equipment search & filtering
- Booking validation (valid + edge cases)
- Admin approvals & rejections
- Returns & disinfection workflow
- Equipment CRUD management
- User management & password reset

---

## 🚀 Future Enhancements
- QR/barcode scanning using `asset_code` field (already in schema)
- Email notifications on approval/rejection
- Calendar view for equipment availability
- Bulk booking imports
- Export bookings to CSV/PDF

---

*LoanTrack v1.0 · Built for NCG Digital Technologies*
