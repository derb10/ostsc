# OSTSC Library Management System - Deployment Guide

## Pre-Deployment Checklist

### 1. Server Requirements
- [x] PHP 8.0+ with extensions: mysqli, pdo, pdo_mysql, gd, curl, mbstring, xml, zip
- [x] MySQL 5.7+ or MariaDB 10.3+
- [x] Apache with mod_rewrite enabled
- [x] 500MB+ disk space
- [x] HTTPS enabled (recommended)

### 2. Database Setup
- [x] Create database `ostsc_library`
- [x] Import `database.sql` schema
- [x] Run `migrations/run_migration.php` for Tier 1 enhancements
- [x] Run `migrations/run_jwt_migration.php` for JWT tables
- [x] Verify all 54 tables exist

### 3. Configuration
Edit `config/config.php`:
```php
define('SITE_URL', 'https://your-domain.com/ostsc');
define('SITE_NAME', 'OSTSC Library');
define('SITE_EMAIL', 'noreply@ostsc.org');

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'ostsc_library');
define('DB_USER', 'ostsc_user');
define('DB_PASS', 'your_secure_password');

// Security
define('JWT_SECRET', 'your-super-secure-jwt-secret-key');
```

### 4. Permissions
```bash
chmod 755 includes/
chmod 755 assets/
chmod 755 uploads/
chmod 755 temp/
chmod 644 config/*.php
```

### 5. Email Configuration
For production, configure SMTP in `includes/email-notifications.php` or use a service like:
- SendGrid
- Mailgun
- Amazon SES
- Gmail SMTP

### 6. Cron Jobs (Optional)
```bash
# Run every minute for due date reminders
* * * * * /usr/bin/php /var/www/html/ostsc/cron.php >/dev/null 2>&1
```

## Docker Deployment

### Quick Start
```bash
cd /path/to/ostsc
cp .env.example .env
# Edit .env with your settings
docker-compose up -d
```

Access at `http://localhost:8080`

### Environment Variables (.env)
```env
MYSQL_ROOT_PASSWORD=root_secure_pass_2024
DB_PASSWORD=ostsc_secure_pass_2024
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
JWT_SECRET=your-super-secret-jwt-key
```

## Cloud Deployment Options

### 1. DigitalOcean App Platform
1. Fork this repository
2. Create new App from GitHub
3. Set build command: `docker-compose build`
4. Set run command: `docker-compose up -d`

### 2. Railway.app
1. Connect GitHub repository
2. Add MySQL database
3. Deploy with Dockerfile

### 3. AWS Elastic Beanstalk
1. Upload code to S3
2. Create EB application
3. Configure environment variables

## Post-Deployment Verification

### Test All Features
- [x] OPAC search with "Did You Mean" suggestions
- [x] Book detail pages with reviews
- [x] Virtual librarian chatbot
- [x] My Reading (badges & challenges)
- [x] A-Z Browse
- [x] Admin: Import books (CSV)
- [x] Admin: Export catalog (CSV/JSON/MARC)
- [x] Admin: QR code labels
- [x] REST API endpoints
- [x] Reading history tracking
- [x] Email verification

### Test APIs
```bash
# Stats
curl https://your-domain.com/api/v2.php/stats

# Books
curl https://your-domain.com/api/v2.php/books?limit=5

# Chatbot
curl -X POST https://your-domain.com/api/chatbot.php \
  -H "Content-Type: application/json" \
  -d '{"message":"hello"}'
```

## Security Checklist

- [ ] Change default admin password
- [ ] Enable HTTPS
- [ ] Set secure JWT_SECRET
- [ ] Configure firewall (allow only ports 80/443)
- [ ] Enable database backups
- [ ] Set up log monitoring
- [ ] Configure CSP headers in Apache/Nginx

## Backup Strategy

### Database Backup
```bash
mysqldump -u root -p ostsc_library > backup_$(date +%Y%m%d).sql
```

### Files Backup
```bash
tar -czf ostsc_backup_$(date +%Y%m%d).tar.gz \
  --exclude='ostsc/uploads' \
  --exclude='ostsc/temp' \
  /var/www/html/ostsc
```

## Performance Optimization

1. Enable PHP OPcache
2. Enable MySQL query cache
3. Use CDN for static assets
4. Enable GZIP compression
5. Set up Redis for session/cache (optional)

## Support

For issues, contact: info@ostsc.org
