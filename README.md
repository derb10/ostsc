# Oromia Science Cafe Library Management System

A comprehensive digital library management system for the Oromia Science and Technology Authority.

## Features

- **OPAC (Online Public Access Catalog)** - Search and browse 1,400+ books
- **Circulation Management** - Check-out, return, renew books
- **Fine Management** - Automatic overdue calculations
- **Digital Collections (DMS)** - Document management with versioning
- **Study Room Booking** - Reservation system with approval workflow
- **Events Management** - Library events with registration
- **E-Resources Portal** - JSTOR, Google Scholar, PubMed integration
- **Member Portal** - Personal account management
- **PWA Support** - Install as mobile app

## Requirements

- PHP 8.0+
- MySQL 5.7+
- Apache/Nginx
- Composer (optional)

## Quick Start

### 1. Clone/Copy Files
```
Copy the `ostsc/` folder to your web server root:
- XAMPP: C:\xampp\htdocs\ostsc\
- Linux: /var/www/html/ostsc/
```

### 2. Create Database
Open in browser:
```
http://localhost/ostsc/setup/database.php
```

### 3. Run Upgrades
```
http://localhost/ostsc/setup/upgrade-database.php
```

### 4. Access System
- **Website:** http://localhost/ostsc/
- **Admin Panel:** http://localhost/ostsc/admin/
- **OPAC:** http://localhost/ostsc/opac.php

## Default Credentials

| Account | Email | Password |
|---------|-------|----------|
| Admin | derefilansi@gmail.com | SDN@IoT2923 |
| Member | amsale.bekele@email.com | member123 |

## Configuration

Edit configuration files in `/config/`:

### Database (`config/database.php`)
```php
$host = 'localhost';
$db = 'ostsc_library';
$user = 'root';
$pass = '';  // Your MySQL password
```

### Application (`config/config.php`)
```php
define('SITE_URL', 'http://localhost/ostsc');
define('SITE_NAME', 'Oromia Science Cafe Library');
```

## Project Structure

```
ostsc/
├── index.php              # Homepage
├── opac.php              # Book catalog
├── admin/                # Admin panel
│   ├── dashboard.php
│   ├── books.php
│   ├── members.php
│   ├── loans.php
│   ├── fines.php
│   └── ...
├── config/               # Configuration
├── assets/               # CSS, JS, images
├── setup/                # Database scripts
└── uploads/              # User uploads
```

## Admin Panel Features

- **Dashboard** - Statistics and overview
- **Books** - Catalog management
- **Members** - User management
- **Loans** - Circulation operations
- **Fines** - Fine collection
- **Rooms** - Study room management
- **Events** - Event management
- **Digital Collections** - DMS administration
- **E-Resources** - External database links
- **Settings** - System configuration

## Member Features

- Search and browse catalog
- View loan history
- Renew books online
- Reserve study rooms
- Register for events
- Download digital documents
- View and pay fines

## Technology Stack

- **Backend:** PHP 8.0+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript
- **Icons:** Font Awesome 6.4.0
- **Fonts:** Google Fonts (Inter, Lora)

## Database Tables

The system uses 33+ tables including:
- `users` - User accounts
- `books` - Book catalog
- `items` - Physical copies
- `loans` - Circulation records
- `fines` - Fine management
- `rooms` - Study rooms
- `events` - Library events
- `digital_collections` - Digital library
- `document_folders` - DMS folders
- `document_versions` - Version control
- And more...

## Security Features

- Password hashing (bcrypt)
- Session timeout (30 min)
- Brute force protection
- SQL injection prevention
- XSS protection
- CSRF tokens
- Audit logging

## PWA Installation

1. Visit http://localhost/ostsc/ on mobile
2. Tap "Add to Home Screen"
3. App will work offline for cached pages

## Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify credentials in `config/database.php`

### White Screen
- Enable error reporting in `config/config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Login Not Working
- Clear browser cookies
- Check session permissions

## Documentation

- **User Manual:** `USER_MANUAL.html` - For library members
- **Technical Manual:** `TECHNICAL_MANUAL.html` - For developers
- **System Report:** `SYSTEM_REPORT_OSTSC_Library.html` - For stakeholders
- **SRS:** `SRS_OSTSC_Digital_Library_Management_System.md` - Requirements

## Support

- **Email:** admin@ostsc.org.et
- **Phone:** +251 22 123 4567
- **Location:** Adama, Oromia Region, Ethiopia

## License

This project was developed for the Oromia Science and Technology Authority's Technology Capacity Building Program.

---

**Project Lead:** Mr. Dereje Bidira  
**Technology Capacity Building:** Habtamu Birhanu  
**Organization:** Oromia Science and Technology Authority
