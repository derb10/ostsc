# 🚀 OSTSC Library - 5-Minute Deployment Guide
## For Complete Beginners

---

## What You Need

1. ✅ Computer with internet
2. ✅ Free hosting account (I'll help you create this)
3. ✅ 30 minutes

---

## STEP 1: Download the Package (Already Done!)

Your deployment package is ready at:
```
C:\xampp\htdocs\ostsc\ostsc-complete-package.zip
```

Also available at: **http://localhost/ostsc/ostsc-complete-package.zip**

---

## STEP 2: Create Free Hosting Account

### Option A: InfinityFree (Recommended)

1. Open your browser and go to: **https://www.infinityfree.com**

2. Click **"Sign Up"** button (top right)

3. Fill in:
   - Email address
   - Password (make one)
   - Confirm password

4. Click **Create Account**

5. Check your email and click the verification link

6. Log in to the control panel

---

### Option B: 000webhost (Alternative)

1. Go to: **https://www.000webhost.com**

2. Click **"Sign Up"**

3. Use your email to register

4. Verify your email

---

## STEP 3: Create Your Website

### On InfinityFree:

1. After logging in, click **"Create Website"**

2. Choose a subdomain:
   - Type: `ostsc` (or any name you want)
   - Domain: Select any available one
   - Example: `ostsc.epizy.com`

3. Click **Create**

4. Wait for creation (1-2 minutes)

5. You'll see your **Control Panel** link - click it

---

## STEP 4: Create MySQL Database

### On InfinityFree Control Panel:

1. Find and click **"MySQL Databases"** in the menu

2. Click **"Create Database"**

3. IMPORTANT: Write down these values:
   ```
   Database Name: sql_xxx_ostsc    (copy this!)
   Username: sql_xxx               (copy this!)
   Password: xxxxxxxxxx            (copy this!)
   Host: sqlXXX.epizy.com         (copy this!)
   ```

4. Keep this window open! You'll need these values.

---

## STEP 5: Upload Files

### Using the File Manager:

1. In your control panel, find **"Online File Manager"** and click it

2. Navigate to `htdocs` folder

3. Click **Upload** button

4. Select the file: `ostsc-complete-package.zip` (from your downloads folder)

5. Wait for upload (may take 2-3 minutes)

6. After upload, right-click on `ostsc-complete-package.zip`

7. Click **Extract**

8. Click **Extract All Files**

9. Now you should see all the files in `htdocs`

---

## STEP 6: Import Database

1. In your control panel, go to **"phpMyAdmin"**

2. Click on your database name on the left

3. Click **"Import"** tab at the top

4. Click **"Choose File"**

5. Find and select `database.sql` from the extracted files

6. Scroll down and click **"Go"** or **"Import"**

7. Wait for success message

---

## STEP 7: Configure the System

1. Go back to **File Manager**

2. Navigate to `htdocs/config/`

3. Click on `config.php`

4. Click **Edit** button

5. Replace the entire content with this (copy everything):

```php
<?php
// Site Settings
define('SITE_URL', 'https://YOUR_SUBDOMAIN.epizy.com');
define('SITE_NAME', 'OSTSC Library');
define('SITE_EMAIL', 'noreply@ostsc.org');

// Database Settings (Use the values you wrote down!)
define('DB_HOST', 'sqlXXX.epizy.com');
define('DB_NAME', 'sql_xxx_ostsc');
define('DB_USER', 'sql_xxx');
define('DB_PASS', 'your-password');

// Security
define('JWT_SECRET', 'ostsc-secure-' . bin2hex(random_bytes(16)));
define('SESSION_LIFETIME', 7200);
define('ENCRYPTION_KEY', bin2hex(random_bytes(16)));

// Display Settings
define('DEBUG_MODE', false);
define('DISPLAY_ERRORS', false);

// Pagination
define('ITEMS_PER_PAGE', 20);
define('MAX_SEARCH_RESULTS', 100);

// File Uploads
define('UPLOAD_MAX_SIZE', 5242880);
define('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,pdf,doc,docx');
```

6. IMPORTANT: Replace these values:
   - `YOUR_SUBDOMAIN.epizy.com` → Your actual subdomain
   - `sqlXXX.epizy.com` → Your actual MySQL host
   - `sql_xxx_ostsc` → Your actual database name
   - `sql_xxx` → Your actual username
   - `your-password` → Your actual password

7. Click **Save**

---

## STEP 8: Test Your Site

1. Open a new browser tab

2. Type your site URL (e.g., `https://ostsc.epizy.com`)

3. You should see the OSTSC Library homepage!

4. Click **Admin** or go to `/admin/`

5. Login with:
   - Username: **admin**
   - Password: **admin123**

---

## 🎉 YOU'RE DONE!

---

## Troubleshooting

### "Database Connection Error"

**Fix:** Check your config.php settings
- Make sure DB_HOST, DB_NAME, DB_USER, DB_PASS are correct
- Copy exactly as shown in MySQL Databases page

### "Page Not Found" or 500 Error

**Fix:** 
1. Go to File Manager
2. Check that files are in `htdocs` folder (not in a subfolder)
3. Make sure `index.php` is directly in `htdocs`

### Blank White Page

**Fix:** 
1. Edit config.php
2. Change `define('DEBUG_MODE', false);` to `true`
3. Refresh page to see errors

### Can't Login

**Fix:**
- Default login is: admin / admin123
- If that doesn't work, database may not have imported correctly

---

## Need Help?

Send me a screenshot of:
1. The error message
2. Your config.php file (remove password first)

I'll help you fix it!

---

## Admin Login Details

**URL:** `https://your-site.epizy.com/admin/`

**Username:** admin  
**Password:** admin123

⚠️ **IMPORTANT:** Change the password after first login!

---

*This guide created for complete beginners. Take your time!*
