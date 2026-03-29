# OSTSC Library Management System
# Training Guide for Staff and Members

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Getting Started](#2-getting-started)
3. [For Library Members](#3-for-library-members)
4. [For Library Staff](#4-for-library-staff)
5. [For Administrators](#5-for-administrators)
6. [Troubleshooting](#6-troubleshooting)
7. [Quick Reference](#7-quick-reference)

---

# 1. System Overview

## 1.1 What is OSTSC Library System?

OSTSC (Oromia Science Cafe Library) is a comprehensive digital library management system that provides:

- **Online Catalog (OPAC)** - Search and browse books 24/7
- **Member Portal** - Manage your loans, reservations, and reading history
- **Digital Collections** - Access e-books and documents online
- **Study Room Booking** - Reserve rooms for group study
- **Reading Challenges** - Track your reading goals and earn badges
- **Virtual Librarian** - Get help anytime via chatbot

## 1.2 System Requirements

| Requirement | Minimum | Recommended |
|------------|---------|-------------|
| Browser | Chrome 80+, Firefox 75+, Safari 13+ | Chrome latest |
| Internet | 1 Mbps | 5 Mbps |
| Screen | 1024x768 | 1920x1080 |

## 1.3 Supported Languages

- English
- Amharic (አማርኛ)
- Oromiffa (Afaan Oromoo)

---

# 2. Getting Started

## 2.1 Accessing the System

**URL:** `http://localhost/ostsc/` (or your library's web address)

### Navigation Menu
```
┌─────────────────────────────────────────────────────────┐
│ 🏠 Home  📚 Catalog  📖 My Account  📅 Events  ❓ Help │
└─────────────────────────────────────────────────────────┘
```

## 2.2 Creating an Account

1. Click **Register** in the top menu
2. Fill in the registration form:
   - Full Name (required)
   - Email Address (required)
   - Phone Number (required)
   - Department/Institution (optional)
   - Membership Category (Student/Faculty/General)
3. Click **Register**
4. Your account will be reviewed by library staff (usually within 24 hours)
5. You'll receive an email when approved

## 2.3 Logging In

1. Click **Login** in the top menu
2. Enter your email and password
3. Click **Sign In**
4. You'll be redirected to your account dashboard

---

# 3. For Library Members

## 3.1 Searching the Catalog (OPAC)

### Basic Search
1. Go to the search bar on the homepage
2. Type your search term (title, author, or keyword)
3. Press **Enter** or click **Search**
4. Browse results or use filters

### Advanced Search
Click **Advanced Search** for:
- Search by: Title, Author, ISBN, Subject
- Filter by: Category, Language, Year
- Sort by: Relevance, Title A-Z, Newest, Rating

### "Did You Mean" Feature
If your search has no results, the system will suggest alternative spellings:
```
Did you mean: "programming" instead of "programing"?
```
Click the suggestion to see results.

### Viewing Book Details
Click on any book to see:
- Full description
- Availability status
- Location (shelf number)
- Related books
- User reviews and ratings

## 3.2 Borrowing Books

### How to Borrow
1. Find the book in the catalog
2. Check availability (green = available)
3. Visit the library and request the book
4. Staff will check it out to your account

### Checking Your Loans
Go to **My Account → My Loans** to see:
- Books currently borrowed
- Due dates
- Renewal options

### Renewing Books
1. Go to **My Account → My Loans**
2. Find the book you want to renew
3. Click **Renew** button
4. Confirm renewal

**Rules:**
- Maximum 5 books at a time
- Loan period: 14 days
- Maximum 2 renewals per book
- Cannot renew if reserved by another member

## 3.3 Reservations

### Making a Reservation
1. Find the book in the catalog
2. Click **Reserve This Book**
3. Choose pickup date preference
4. Click **Confirm Reservation**

### Managing Reservations
Go to **My Account → My Reservations** to:
- View active reservations
- Cancel reservations
- See when books are available

### Notifications
You'll receive notifications when:
- Reserved book becomes available
- Book is due soon
- Book is overdue

## 3.4 Book Reviews and Ratings

### Writing a Review
1. Go to any book detail page
2. Scroll to **Reviews** section
3. Click **Write a Review**
4. Rate the book (1-5 stars)
5. Write your review
6. Click **Submit**

### Helpful Votes
- Click 👍 if a review was helpful
- This helps other members find good reviews

## 3.5 Reading History

### Viewing Your History
Go to **My Account → My Reading** to see:
- All books you've borrowed
- Date borrowed and returned
- Books currently reading

### Managing Reading History
- Toggle reading history on/off
- Export your reading history
- View reading statistics

## 3.6 Reading Challenges

### Joining a Challenge
1. Go to **My Reading → Challenges**
2. Browse available challenges
3. Click **Join Challenge**
4. Set your reading goal

### Active Challenges
Track your progress:
- Books read vs. goal
- Days remaining
- Your rank among participants

### Badges Earned
Earn badges for achievements:
- 📖 First Book - Borrow your first book
- 📚 Bookworm - Read 10 books
- ⭐ Critic - Write 5 reviews
- 🏆 Reading Champion - Complete 3 challenges

## 3.7 Wishlists

### Adding to Wishlist
1. Find a book
2. Click the heart ❤️ icon
3. Book added to your wishlist

### Managing Wishlist
Go to **My Account → Wishlist** to:
- View all saved books
- Remove books
- Check availability

## 3.8 Study Room Booking

### Booking a Room
1. Go to **Rooms** from the menu
2. Select a room type
3. Choose date and time slot
4. Enter purpose of booking
5. Click **Book Room**

### Room Rules
- Maximum 2 hours per booking
- Maximum 1 active booking per member
- Cancel at least 1 hour before

### Viewing Bookings
Go to **My Account → My Room Bookings** to:
- View upcoming bookings
- Cancel bookings
- See booking history

---

# 4. For Library Staff

## 4.1 Accessing Staff Panel

1. Log in with your staff account
2. Click **Admin Panel** in the menu
3. You'll see the staff dashboard

## 4.2 Dashboard Overview

```
┌────────────────────────────────────────────────────────┐
│  Dashboard                                               │
│  ───────────────────────────────────────────────────── │
│  📚 Total Books: 1,401    👥 Members: 7               │
│  📋 Active Loans: 5        ⚠️  Overdue: 2             │
│  📦 Reservations: 3        📊 This Month: 45 loans    │
└────────────────────────────────────────────────────────┘
```

## 4.3 Circulation Management

### Checking Out Books
1. Go to **Circulation → Loans**
2. Search for member by name or ID
3. Enter book barcode
4. Click **Check Out**
5. Confirm checkout

### Checking In Books
1. Go to **Circulation → Loans**
2. Enter book barcode
3. Click **Check In**
4. Book status updated automatically

### Renewing Books
1. Go to **Circulation → Loans**
2. Find the loan record
3. Click **Renew**
4. Extend due date

### Overdue Management
1. Go to **Circulation → Overdue**
2. View all overdue items
3. Send reminders
4. Apply fines if needed

## 4.4 Catalog Management

### Adding New Books
1. Go to **Cataloging → Books**
2. Click **Add New Book**
3. Fill in book details

#### Quick ISBN Lookup
1. Enter ISBN in the ISBN Lookup box
2. Click **Lookup**
3. Book details auto-fill from Google Books
4. Review and edit
5. Click **Save**

### Batch Import
For adding multiple books:
1. Go to **Cataloging → Import Books**
2. Prepare CSV file with columns:
   - title, author, isbn, publisher, year, category
3. Upload CSV file
4. Review import preview
5. Click **Confirm Import**

### Editing Books
1. Search for the book
2. Click **Edit**
3. Modify details
4. Click **Save Changes**

### Withdrawing Books
1. Find the book
2. Click **Edit**
3. Check "Withdrawn" box
4. Add withdrawal note
5. Save

## 4.5 Member Management

### Adding New Members
1. Go to **Members → Add Member**
2. Fill in registration form
3. Click **Register**

### Approving Registrations
1. Go to **Members → Pending Approvals**
2. Review application
3. Click **Approve** or **Reject**
4. Add notes if rejecting

### Managing Member Accounts
1. Search for member
2. View account details
3. Edit information
4. Reset password if needed
5. Suspend/reactivate accounts

## 4.6 Reports

### Available Reports
- **Circulation Report** - Loans, returns, overdue
- **Collection Report** - Books by category, age
- **Member Report** - Active members, borrowing patterns
- **Fine Report** - Outstanding fines, payments

### Generating Reports
1. Go to **Reports**
2. Select report type
3. Set date range
4. Click **Generate**
5. Export as PDF or Excel

## 4.7 Notifications

### Sending Notifications
1. Go to **Notifications**
2. Select recipients (all, overdue, etc.)
3. Choose notification type
4. Write message
5. Click **Send**

### Notification Types
- Email
- SMS (if configured)
- In-app notifications

---

# 5. For Administrators

## 5.1 System Settings

### General Settings
Go to **Settings → General** to configure:
- Library name and address
- Opening hours
- Contact information

### Circulation Rules
Go to **Settings → Circulation** to set:
- Maximum books per member
- Loan duration
- Maximum renewals
- Overdue fine rate

### Categories
Go to **Cataloging → Categories** to:
- Add new categories
- Edit category names
- Set parent categories
- View books per category

## 5.2 User Management

### Staff Accounts
Go to **Admin → Staff** to:
- Add new staff
- Assign roles (Librarian, Admin)
- Reset passwords
- View activity logs

### Role Permissions
| Role | Catalog | Circulation | Members | Reports | Settings |
|------|:-------:|:-----------:|:-------:|:-------:|:--------:|
| Librarian | ✏️ | ✏️ | ✏️ | ✅ | ❌ |
| Admin | ✏️ | ✏️ | ✏️ | ✅ | ✅ |

## 5.3 Backup and Security

### Database Backup
1. Go to **Admin → Backup**
2. Click **Create Backup**
3. Download backup file
4. Store securely

### Audit Log
View all system activity:
- User logins
- Book transactions
- Changes to records
- Settings modifications

## 5.4 System Health

### Checking System Status
Go to **Admin → System Test** to verify:
- Database connection
- Email configuration
- SMS configuration
- PHP extensions

### API Status
Check external services:
- Google Books API
- OpenLibrary API
- Cover image service

## 5.5 Advanced Features

### Export Catalog
Go to **Cataloging → Export** for:
- **CSV Export** - For Excel/spreadsheets
- **JSON Export** - For API integration
- **MARC Export** - For other library systems

### QR Code Labels
Go to **Cataloging → QR Labels** to:
1. Select books
2. Generate QR codes
3. Print labels
4. Apply to books

### Analytics Dashboard
View system analytics:
- Borrowing trends
- Popular categories
- Member engagement
- Collection gaps

## 5.6 Virtual Librarian

The Virtual Librarian chatbot provides 24/7 assistance:
- Answer questions about library services
- Help find books
- Provide library hours
- Explain borrowing rules

Access at: **Public → Virtual Librarian**

---

# 6. Troubleshooting

## 6.1 Common Issues

### Cannot Log In
```
Problem: "Invalid username or password"
Solution:
1. Check Caps Lock is off
2. Reset password via "Forgot Password"
3. Contact library staff
```

### Book Not Available
```
Problem: "This book is currently unavailable"
Solution:
1. Place a reservation
2. Check other copies
3. Ask staff about returns
```

### Cannot Renew Book
```
Problem: "Unable to renew this book"
Possible reasons:
- Book is reserved by another member
- Maximum renewals reached
- Book is overdue
- Your membership is suspended
```

### Reservation Not Available
```
Problem: "Could not place reservation"
Possible reasons:
- Already have 3 active reservations
- Maximum borrowing limit reached
- Book is not reservable
```

### Email Not Received
```
Problem: "Didn't receive verification email"
Solution:
1. Check spam folder
2. Verify email address
3. Contact library to resend
```

## 6.2 Error Messages

| Error Code | Meaning | Action |
|------------|---------|--------|
| E001 | Database connection failed | Contact IT |
| E002 | Session expired | Log in again |
| E003 | Invalid ISBN | Check ISBN format |
| E004 | Duplicate entry | Record already exists |
| E005 | Permission denied | Contact administrator |

## 6.3 Contact Support

For additional help:
- **Email:** info@ostsc.org
- **Phone:** [Library Phone Number]
- **In Person:** Visit the reference desk

---

# 7. Quick Reference

## 7.1 Keyboard Shortcuts

| Shortcut | Action |
|----------|--------|
| `/` | Focus search |
| `Esc` | Clear search |
| `Enter` | Submit form |
| `Ctrl + F` | Find on page |

## 7.2 Common Tasks

### Finding a Book
1. Go to **Catalog**
2. Type title/author/ISBN
3. Filter if needed
4. Click book title

### Checking Out
1. Go to **Circulation**
2. Enter member ID
3. Scan/book entry barcode
4. Click **Check Out**

### Adding a Book
1. Go to **Cataloging → Books**
2. Click **Add New**
3. Enter ISBN for auto-fill
4. Complete details
5. Click **Save**

### Generating Reports
1. Go to **Reports**
2. Select type
3. Set date range
4. Click **Generate**
5. Export or Print

## 7.3 Important URLs

| Page | URL |
|------|-----|
| Home | /ostsc/ |
| Catalog | /ostsc/opac.php |
| My Account | /ostsc/my-account.php |
| Admin Panel | /ostsc/admin/ |
| API Docs | /ostsc/api/v2.php |

## 7.4 Training Checklist

### Day 1: Basic Operations
- [ ] Log in and navigate system
- [ ] Search catalog
- [ ] View book details
- [ ] Place reservation

### Day 2: Circulation
- [ ] Check out book
- [ ] Check in book
- [ ] Process renewal
- [ ] Handle overdue

### Day 3: Cataloging
- [ ] Add new book
- [ ] Edit book record
- [ ] Batch import
- [ ] Generate labels

### Day 4: Member Services
- [ ] Approve registration
- [ ] Manage member account
- [ ] Handle complaints
- [ ] Send notifications

### Day 5: Administration
- [ ] Configure settings
- [ ] Generate reports
- [ ] Create backup
- [ ] Review audit log

---

# Appendix A: Glossary

| Term | Definition |
|------|----------|
| **OPAC** | Online Public Access Catalog - the searchable library catalog |
| **ISBN** | International Standard Book Number - unique book identifier |
| **MARC** | MAchine-Readable Cataloging - standard format for library data |
| **Circulation** | The process of lending and returning books |
| **Overdue** | Books not returned by due date |
| **Renewal** | Extending the loan period |
| **Reservation** | Requesting a book for pickup when available |
| **OPDS** | Open Publication Distribution System - for e-books |

# Appendix B: Data Fields

## Book Record Fields
- Title
- Author
- ISBN
- Publisher
- Publication Year
- Edition
- Pages
- Language
- Classification (Dewey)
- Category
- Shelf Number
- Item Type
- Description
- Cover Image

## Member Record Fields
- Name
- Email
- Phone
- Department
- Member ID
- Membership Type
- Status
- Registration Date
- Expiry Date

---

**Document Version:** 1.0  
**Last Updated:** March 2026  
**For:** OSTSC Library Staff and Members

---

*This training guide is the property of OSTSC Library. Please do not distribute without permission.*
