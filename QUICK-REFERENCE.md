# OSTSC Library System - Quick Reference Card
## For Library Staff

---

## 🔐 Login
**URL:** `/ostsc/login.php`  
**Admin:** `/ostsc/admin/`

---

## 📚 Catalog Operations

### Search Catalog
```
Public: /ostsc/opac.php
Admin: /ostsc/admin/cataloging.php
```

### Add New Book
1. Go to **Cataloging → Books**
2. Click **Add New Book**
3. Enter ISBN → Click **Lookup** (auto-fills details)
4. Complete remaining fields
5. Click **Save**

### Batch Import
1. Prepare CSV: `title,author,isbn,publisher,year,category`
2. Go to **Cataloging → Import Books**
3. Upload CSV file
4. Preview & Confirm

### Export Catalog
1. Go to **Cataloging → Export**
2. Choose format: CSV | JSON | MARC21
3. Click **Export**

---

## 🔄 Circulation

### Check Out
1. **Circulation → Loans**
2. Search member (name/ID)
3. Scan barcode
4. Click **Check Out**

### Check In
1. **Circulation → Loans**
2. Scan barcode
3. Click **Check In**

### Renew
1. Find loan record
2. Click **Renew**
3. Confirm new due date

### Handle Overdue
1. Go to **Circulation → Overdue**
2. Select items
3. Send reminder / Apply fine

---

## 👥 Members

### Approve Registration
1. **Members → Pending Approvals**
2. Review application
3. **Approve** or **Reject**

### Manage Account
1. **Members → All Members**
2. Search by name/email
3. Edit details / Reset password

---

## 📊 Reports

| Report | Location |
|--------|----------|
| Circulation | Reports → Circulation |
| Collection | Reports → Collection |
| Members | Reports → Members |
| Fines | Reports → Fines |

---

## ⚙️ Settings

### Circulation Rules
**Settings → Circulation**
- Max books per member: 5
- Loan duration: 14 days
- Max renewals: 2
- Fine rate: 5 ETB/day

### General
**Settings → General**
- Library name
- Address & contact
- Opening hours

---

## 🔧 Tools

### QR Labels
**Cataloging → QR Labels**
1. Select books
2. Generate QR codes
3. Print labels

### System Test
**Admin → System Test**
- Database status
- Email status
- API status

### Backup
**Admin → Backup**
1. Click **Create Backup**
2. Download file
3. Store securely

---

## 📱 APIs

```
GET  /api/v2.php/books           # List books
GET  /api/v2.php/books/{id}      # Single book
GET  /api/v2.php/stats          # Statistics
GET  /api/v2.php/search?q=...   # Search
POST /api/chatbot.php            # Chatbot
GET  /api/analytics.php?type=... # Analytics
```

---

## 🆘 Common Issues

| Issue | Solution |
|-------|----------|
| Can't login | Reset password |
| Book unavailable | Check reservations |
| Can't renew | Check if reserved/overdue |
| API error | Check System Test page |

---

## 📞 Support
**Email:** info@ostsc.org  
**Admin Panel:** `/ostsc/admin/`

---

*Print this card and keep at your workstation*
