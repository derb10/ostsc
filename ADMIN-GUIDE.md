# OSTSC Library - System Administrator Guide
## Technical Documentation for System Administrators

---

## 1. System Architecture

### Technology Stack
```
┌─────────────────────────────────────────┐
│           Frontend                        │
│  HTML5, CSS3, JavaScript, PWA           │
├─────────────────────────────────────────┤
│           Backend                         │
│  PHP 8.0+, Apache/Nginx                 │
├─────────────────────────────────────────┤
│           Database                        │
│  MySQL 5.7+ / MariaDB 10.3+            │
├─────────────────────────────────────────┤
│           Cache                          │
│  Database-backed API cache               │
└─────────────────────────────────────────┘
```

### Directory Structure
```
ostsc/
├── admin/              # Staff admin panel
├── api/                # REST API endpoints
├── assets/             # CSS, JS, images
├── includes/           # PHP class libraries
├── migrations/         # Database migrations
├── temp/              # Temporary files
├── uploads/           # User uploads
├── config/            # Configuration files
├── opac.php           # Public catalog
├── index.php          # Homepage
├── login.php          # Authentication
└── *.php              # Public pages
```

---

## 2. Database Schema

### Core Tables
| Table | Purpose |
|-------|---------|
| `books` | Book metadata |
| `items` | Physical copies |
| `users` | Members & staff |
| `loans` | Borrowing records |
| `categories` | Book categories |

### New Tables (Tier 1)
| Table | Purpose |
|-------|---------|
| `book_reviews` | User reviews |
| `reading_history` | Member reading activity |
| `reading_badges` | Earned badges |
| `badge_definitions` | Badge criteria |
| `reading_challenges` | Active challenges |
| `api_cache` | API response cache |
| `api_tokens` | JWT authentication |
| `search_suggestions` | "Did You Mean" data |

### Key Relationships
```
users (1) ─── (M) loans (M) ─── (1) items (M) ─── (1) books (1) ─── (M) categories
                  │
                  └── (M) book_reviews
                  │
                  └── (M) reading_history
```

---

## 3. Configuration

### config/config.php
```php
// Site Settings
define('SITE_URL', 'http://localhost/ostsc');
define('SITE_NAME', 'OSTSC Library');
define('SITE_EMAIL', 'noreply@ostsc.org');

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'ostsc_library');
define('DB_USER', 'root');
define('DB_PASS', '');

// Security
define('JWT_SECRET', 'your-secure-secret-key');
define('SESSION_LIFETIME', 7200);

// External APIs
define('GOOGLE_BOOKS_API', ''); // Optional
```

### config/database.php
Uses singleton pattern for database connection:
```php
class Database {
    private static $instance = null;
    private $pdo;
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}
```

---

## 4. API Documentation

### Authentication
```http
POST /api/v2.php/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

Response:
```json
{
  "success": true,
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIs...",
    "user": {
      "id": 1,
      "name": "John Doe",
      "role": "member"
    }
  }
}
```

### API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v2.php/books` | List books |
| GET | `/api/v2.php/books/{id}` | Single book |
| GET | `/api/v2.php/search?q=` | Search |
| GET | `/api/v2.php/categories` | Categories |
| GET | `/api/v2.php/stats` | Statistics |
| GET | `/api/v2.php/recommended` | AI recommendations |
| POST | `/api/chatbot.php` | Virtual librarian |
| GET | `/api/analytics.php?type=` | Analytics |
| POST | `/api/reviews.php` | Reviews CRUD |

### Rate Limiting
- Public endpoints: 100 requests/minute
- Authenticated: 500 requests/minute

---

## 5. Class Libraries

### Core Classes

| Class | Location | Purpose |
|-------|----------|---------|
| `LibraryEnhancer` | includes/ | ISBN lookup, covers |
| `ReadingTracker` | includes/ | Reading history, badges |
| `RecommendationEngine` | includes/ | AI recommendations |
| `VirtualLibrarian` | includes/ | Chatbot |
| `JWTAuth` | includes/ | Token authentication |
| `AnalyticsEngine` | includes/ | Reports & forecasting |
| `MarcExporter` | includes/ | MARC export |
| `QRCodeGenerator` | includes/ | QR codes |
| `EmailVerification` | includes/ | Email verification |

### Example Usage
```php
// Library Enhancer
require_once 'includes/LibraryEnhancer.php';
$enhancer = new LibraryEnhancer();
$bookData = $enhancer->autofillByISBN('9780132350884');

// Reading Tracker
require_once 'includes/ReadingTracker.php';
$tracker = new ReadingTracker();
$badges = $tracker->getUserBadges($userId);

// Recommendation Engine
require_once 'includes/RecommendationEngine.php';
$recs = (new RecommendationEngine())->getRecommendationsForUser($userId);
```

---

## 6. Cron Jobs

### Recommended Cron Schedule
```bash
# Every minute - due date reminders
* * * * * /usr/bin/php /var/www/html/ostsc/cron.php >/dev/null 2>&1

# Daily at midnight - cleanup
0 0 * * * /usr/bin/php /var/www/html/ostsc/cron.php cleanup >/dev/null 2>&1

# Weekly - cache cleanup
0 2 * * 0 /usr/bin/php /var/www/html/ostsc/cron.php cache:clean >/dev/null 2>&1
```

### cron.php Tasks
- Due date reminders (daily)
- Overdue processing (daily)
- Reservation notifications
- Cache cleanup (weekly)
- API cache expiry

---

## 7. Security

### Password Security
- Passwords hashed with `password_hash()` (bcrypt)
- Minimum 8 characters
- JWT tokens expire in 24 hours

### Input Validation
- All inputs sanitized with `htmlspecialchars()`
- SQL queries use prepared statements
- CSRF tokens on all forms

### Recommended Security Headers
```apache
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Strict-Transport-Security "max-age=31536000"
```

### Backup Security
- Database backups should be encrypted
- Store off-site
- Regular test restores

---

## 8. Performance Optimization

### PHP OPcache
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
```

### MySQL Optimization
```sql
-- Add indexes
CREATE INDEX idx_books_title ON books(title(100));
CREATE INDEX idx_loans_user ON loans(user_id);
CREATE INDEX idx_loans_status ON loans(status);

-- Enable query cache
SET GLOBAL query_cache_size = 268435456;
```

### Caching Strategy
- API responses cached in `api_cache` table
- Cover images from OpenLibrary cached 14 days
- Search suggestions cached permanently

---

## 9. Deployment

### Docker Deployment
```bash
# Build and run
docker-compose up -d

# View logs
docker-compose logs -f app

# Stop
docker-compose down
```

### Manual Deployment
1. Clone repository
2. Import database: `mysql -u root -p ostsc_library < database.sql`
3. Run migrations
4. Configure web server (Apache/Nginx)
5. Set up cron jobs

### Apache Configuration
```apache
<VirtualHost *:80>
    ServerName library.yoursite.com
    DocumentRoot /var/www/html/ostsc
    
    <Directory /var/www/html/ostsc>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Nginx Configuration
```nginx
server {
    listen 80;
    server_name library.yoursite.com;
    root /var/www/html/ostsc;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## 10. Monitoring

### Health Check
```bash
curl http://localhost/ostsc/admin/system-test.php
```

### Log Locations
- PHP errors: `/var/log/apache2/error.log`
- Access logs: `/var/log/apache2/access.log`
- Application logs: Check database `audit_log` table

### Key Metrics to Monitor
- Response time (< 2 seconds)
- Error rate (< 1%)
- Database connections
- Disk usage
- API cache hit rate

---

## 11. Troubleshooting

### Common Issues

| Issue | Solution |
|-------|----------|
| White screen | Enable error display, check logs |
| Database error | Verify credentials, check connection |
| Slow queries | Add indexes, optimize queries |
| API timeout | Check external services, increase timeout |
| Session expired | Check cookie settings, session path |

### Debug Mode
Enable in `config/config.php`:
```php
define('DEBUG_MODE', true);
define('DISPLAY_ERRORS', true);
```

### Log Query
```php
$db = Database::getInstance();
$db->query("SET GLOBAL general_log = 'ON'");
```

---

## 12. Backup & Recovery

### Database Backup
```bash
mysqldump -u root -p ostsc_library > backup_$(date +%Y%m%d).sql
```

### File Backup
```bash
tar -czf ostsc_files_$(date +%Y%m%d).tar.gz \
  --exclude='ostsc/uploads' \
  --exclude='ostsc/temp' \
  /var/www/html/ostsc
```

### Recovery
```bash
mysql -u root -p ostsc_library < backup_20260325.sql
```

---

## 13. Support & Updates

### Getting Help
- **Documentation:** `/ostsc/docs/`
- **Admin Panel:** `/ostsc/admin/system-test.php`
- **Email:** info@ostsc.org

### Checking Version
```php
// In config/config.php or admin footer
define('VERSION', '1.0.0');
define('BUILD_DATE', '2026-03-25');
```

### Update Process
1. Backup database and files
2. Download new version
3. Replace files (keep config)
4. Run new migrations
5. Clear cache
6. Test functionality

---

**Document Version:** 1.0  
**Last Updated:** March 2026  
**For:** System Administrators

---

*This is confidential technical documentation. Do not distribute.*
