# OSTSC Library - Free Hosting Deployment Guide

## Recommended Free Hosting Providers

| Provider | Storage | MySQL | PHP | Bandwidth | URL |
|---------|---------|-------|-----|-----------|-----|
| InfinityFree | 5 GB | ✅ | 8.1 | Unlimited | infinityfree.com |
| 000webhost | 1 GB | ✅ | 8.2 | 100 GB/mo | 000webhost.com |
| AwardSpace | 1 GB | ✅ | 8.0 | Unlimited | awardspace.com |

**Recommended: InfinityFree** (best features, PHP 8.1, no ads)

---

## Step 1: Export Your Database

On your local XAMPP server:

1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`)
2. Select `ostsc_library` database
3. Click **Export** tab
4. Click **Go** to download `ostsc_library.sql`

---

## Step 2: Create Free Hosting Account

### InfinityFree (Recommended)

1. Go to: **https://www.infinityfree.com**
2. Click **Sign Up**
3. Enter email and password
4. Verify email
4. Click **Create Account**
5. Choose subdomain: `ostsc` (your-subdomain.epizy.com)
6. Click **Create**

### 000webhost (Alternative)

1. Go to: **https://www.000webhost.com**
2. Sign up with email
3. Create new website
4. Choose subdomain

---

## Step 3: Create MySQL Database

### On InfinityFree

1. Log in to **Client Area**
2. Go to **Control Panel**
3. Click **MySQL Databases**
4. Create new database:
   - Database name: `sql_yourusername_ostsc`
   - Username: `sql_yourusername`
   - Password: (set a strong password)
5. **Note these credentials!**

### On 000webhost

1. Go to **Settings → Databases**
2. Click **Create Database**
3. Note the database name, username, password

---

## Step 4: Import Your Database

### Option A: Using phpMyAdmin (Free Hosting)

Most free hosts provide phpMyAdmin:

1. Log in to your hosting's control panel
2. Find **phpMyAdmin** in the menu
3. Select your database
4. Click **Import** tab
5. Upload your `ostsc_library.sql` file
6. Click **Go**

### Option B: Using Command Line

```bash
mysql -h sqlYYY.epizy.com -u sql_xxx -p sql_yyy_ostsc < ostsc_library.sql
```

---

## Step 5: Upload Files

### Using FileZilla (FTP)

1. Download **FileZilla Client**: https://filezilla-project.org
2. Get FTP credentials from your hosting:
   - Host: `ftpupload.net`
   - Username: (from hosting panel)
   - Password: (from hosting panel)
   - Port: 21

3. Connect and upload all OSTSC files to `/htdocs/` or `/public_html/`

### Using Hosting File Manager

1. Log in to hosting control panel
2. Find **Online File Manager** or **FileZilla Online**
3. Navigate to `htdocs` folder
4. Click **Upload** and select all OSTSC files
5. Wait for upload to complete (may take several minutes)

---

## Step 6: Configure Application

Edit `config/config.php` on the server:

```php
<?php
// Site Settings
define('SITE_URL', 'https://your-domain.epizy.com');
define('SITE_NAME', 'OSTSC Library');
define('SITE_EMAIL', 'noreply@your-domain.com');

// Database Settings (use your hosting credentials)
define('DB_HOST', 'sqlYYY.epizy.com');  // SQL host from hosting
define('DB_NAME', 'sql_yyy_ostsc');      // Database name
define('DB_USER', 'sql_yyy');            // Database username
define('DB_PASS', 'your-db-password');   // Database password

// Security
define('JWT_SECRET', 'any-random-secure-string-here');
define('SESSION_LIFETIME', 7200);
```

**Note:** Database credentials are different from hosting login!

---

## Step 7: Update Base URL in Database

After importing, run this SQL in phpMyAdmin to update URLs:

```sql
-- This is usually not needed as the system uses relative paths
-- Only if you hardcoded URLs somewhere
```

---

## Step 8: Test Your Deployment

1. Visit your site: `https://your-subdomain.epizy.com`
2. Test the homepage
3. Go to OPAC: `/opac.php`
4. Login to admin: `/admin/`
5. Test a book search
6. Verify database connection works

---

## Common Issues & Solutions

### Database Connection Error

**Problem:** "Connection refused" or "Unknown database"

**Solution:**
1. Double-check DB_HOST - should be the SQL server hostname
2. Verify DB_NAME matches exactly (including prefix)
3. Check DB_USER and DB_PASS are correct

### 500 Internal Server Error

**Solution:**
1. Check PHP version (need 7.4+)
2. Verify `.htaccess` is uploaded
3. Check file permissions (should be 644 for files, 755 for folders)

### Blank White Page

**Solution:**
1. Add to top of `config/config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### File Upload Failed

**Solution:**
1. Upload files in batches if too large
2. Use ZIP upload and extract on server
3. Check file size limits (usually 10-50MB per file)

---

## InfinityFree Specific Steps

### Getting MySQL Credentials

1. Login to **https://www.infinityfree.com/controlpanel**
2. Click **MySQL Databases** in left menu
3. Note:
   - Hostname: `sqlXXX.epizy.com` (shown in green)
   - Database: `sql_xxx_ostsc`
   - Username: `sql_xxx`
   - Password: (set by you)

### Getting FTP Credentials

1. In Control Panel, click **FTP Access**
2. Note:
   - Server: `ftpupload.net`
   - Username: (shown)
   - Password: (set by you)

### PHP Version

InfinityFree uses **PHP 8.1** by default - OSTSC is compatible!

---

## 000webhost Specific Steps

### Getting Credentials

1. Login to **https://www.000webhost.com**
2. Select your website
3. Go to **Settings → General → Database**
4. Note all database credentials

### Uploading Files

1. Go to **Settings → Files**
2. Click **Upload** or use the online file manager
3. Upload all files to `/public_html/`

---

## Alternative: Railway.app (Modern Free Tier)

### Deploy with Docker

1. Create **https://railway.app** account
2. Click **New Project → Deploy from GitHub**
3. Upload OSTSC to a GitHub repo
4. Add MySQL database (free tier)
5. Set environment variables:
   - `MYSQL_HOST`
   - `MYSQL_DATABASE`
   - `MYSQL_USER`
   - `MYSQL_PASSWORD`
6. Deploy!

### Railway CLI

```bash
npm install -g railway
railway login
railway init
railway add mysql
railway up
```

---

## Post-Deployment Checklist

- [ ] Site accessible at subdomain
- [ ] Database connected
- [ ] Admin login works (user: admin, password: admin123)
- [ ] OPAC search works
- [ ] Can view book details
- [ ] Registration works
- [ ] Email notifications configured (optional)

---

## Important Notes

### Free Hosting Limitations

| Limitation | InfinityFree | 000webhost |
|------------|--------------|-------------|
| PHP Cron Jobs | ❌ Not available | ❌ Not available |
| Send Mail | ❌ SMTP only | ✅ Limited |
| Bandwidth | Unlimited | 100GB/month |
| SSL | ✅ Free SSL | ✅ Free SSL |

### For Production Training

For extended employee training, consider:
- Upgrade to paid plan ($5-10/month) for full features
- Or use locally on company servers

---

## Support

If stuck:
1. Check hosting's knowledge base
2. Search error messages online
3. Contact hosting support

**For OSTSC system issues:** info@ostsc.org

---

*Document Version: 1.0 | March 2026*
