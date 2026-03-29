# Deployment Guide

## Quick Deploy Options

### Option 1: InfinityFree (Recommended - Free PHP + MySQL)

1. **Sign Up:** https://www.infinityfree.com/
2. **Create Account** with a valid email
3. **Create New Account** → Choose free subdomain (e.g., `yourname.epizy.com`)
4. **Create MySQL Database** - Note the hostname, database name, username, password

5. **Upload Files:**
   - Download FileZilla (FTP client): https://filezilla-project.org/
   - OR use InfinityFree's Online File Manager
   - Upload ALL files from `ostsc/` folder EXCEPT:
     - `database.sql` (upload separately)
     - `xampp/` folder
     - Windows-specific files

6. **Import Database:**
   - Go to phpMyAdmin in InfinityFree control panel
   - Create database (or use existing)
   - Click "Import" → Upload `database.sql`

7. **Configure Connection:**
   - Edit `config/database.php`:
   ```php
   $host = 'sqlXXX.epizy.com';  // Your MySQL hostname
   $db = 'epiz_XXX_ostsc';       // Your database name
   $user = 'epiz_XXX';           // Your username
   $pass = 'YOUR_PASSWORD';      // Your password
   ```

8. **Update Site URL:**
   - Edit `config/config.php`:
   ```php
   define('SITE_URL', 'https://yourname.epizy.com/ostsc');
   ```

---

### Option 2: 000WebHost (by Hostinger)

1. **Sign Up:** https://www.000webhost.com/
2. **Create New Site** → Upload Site
3. **Upload Files** via drag & drop

4. **Create Database:**
   - Go to Manage → Databases
   - Create new MySQL database
   - Note credentials

5. **Import SQL:**
   - Go to phpMyAdmin
   - Import `database.sql`

6. **Update Config:**
   - Edit `config/database.php` with your credentials

---

### Option 3: Render.com (Modern)

1. **Sign Up:** https://render.com/
2. **Create Web Service:**
   - Connect GitHub repository OR upload ZIP
   - Choose PHP starter

3. **Environment Variables:**
   - `DATABASE_URL` = MySQL connection string

4. **Note:** Requires paid MySQL (has free PostgreSQL)

---

## File Preparation

### Files to Upload
All files in `ostsc/` except:
- `database.sql` (import via phpMyAdmin)
- Any `.md` files (README, SRS)
- `.html` report files
- `xampp/` directory
- Windows-specific files

### Recommended: Create Deployment ZIP
```
ostsc_deploy.zip
├── index.php
├── opac.php
├── admin/
├── assets/
├── config/
├── setup/
├── uploads/
├── manifest.json
├── sw.js
└── .htaccess (if exists)
```

---

## Post-Deployment Checklist

- [ ] Update `config/database.php` with live credentials
- [ ] Update `config/config.php` with live URL
- [ ] Test login at admin panel
- [ ] Verify book catalog loads
- [ ] Test member registration
- [ ] Check study room booking
- [ ] Verify digital collections

---

## Troubleshooting

### "Database connection failed"
- Verify MySQL credentials in `config/database.php`
- Check MySQL hostname (often different from web hostname)

### "500 Internal Server Error"
- Check `.htaccess` syntax
- Enable error display temporarily:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### "404 Not Found"
- Verify `.htaccess` is uploaded
- Check file names are correct (case-sensitive on Linux)

### "Permission Denied"
- Set folder permissions (if using Linux hosting):
```bash
chmod 755 assets/
chmod 755 uploads/
chmod 755 config/
```

---

## Free Hosting Comparison

| Provider | PHP | MySQL | Space | Bandwidth | Domain |
|----------|-----|-------|-------|-----------|--------|
| InfinityFree | ✅ | ✅ | 5GB | Unlimited | Subdomain |
| 000WebHost | ✅ | ✅ | 300MB | Limited | Subdomain |
| Render | ✅ | ❌* | - | - | Custom* |
| Heroku | ✅ | ✅ | 5MB** | - | Custom |

*Render: Paid MySQL required (~$7/month)
**Heroku: Ephemeral filesystem (data lost on restart)

---

## Recommended: InfinityFree Setup

1. Go to https://www.infinityfree.com/
2. Register account
3. Create hosting account with subdomain
4. Note these from control panel:
   - FTP Hostname
   - FTP Username
   - FTP Password
   - MySQL Hostname
   - MySQL Database Name
   - MySQL Username
   - MySQL Password

5. Use FileZilla to upload files
6. Import database via phpMyAdmin
7. Update config files
8. Access your site!

---

## Support

For deployment issues, check:
- InfinityFree Knowledgebase: https://www.infinityfree.com/support/
- 000WebHost Forum: https://www.000webhost.com/forum/
