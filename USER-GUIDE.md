# OSTSC Library - User Guide
## Complete Reference for All Users

---

## Table of Contents
1. [Quick Start](#1-quick-start)
2. [Member Features](#2-member-features)
3. [Staff Features](#3-staff-features)
4. [System Overview](#4-system-overview)

---

## 1. Quick Start

### New Member Registration
```
┌─────────────┐
│ 1. Go to    │
│    Website  │
└──────┬──────┘
       │
       ▼
┌─────────────────────┐
│ 2. Click Register   │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────┐
│ 3. Fill Form        │
│    - Name           │
│    - Email          │
│    - Phone          │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────┐
│ 4. Submit & Wait    │
│    (Approval: 24hr) │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────┐
│ 5. Login when       │
│    approved         │
└─────────────────────┘
```

### Finding a Book
```
┌─────────────┐
│ Search      │
│ Catalog     │
└──────┬──────┘
       │
       ▼
┌─────────────────┐
│ Use Filters?    │
├─────────────────┤
│ • Category      │
│ • Language      │
│ • Year          │
└───────┬─────────┘
        │
        ▼
┌─────────────────┐
│ View Book       │
│ Details         │
└───────┬─────────┘
        │
        ▼
┌─────────────────┐
│ Check Out at    │
│ Library Desk    │
└─────────────────┘
```

---

## 2. Member Features

### Borrowing Flow
```
┌────────────────────────────────────────────────────────┐
│                    BORROWING FLOW                        │
├────────────────────────────────────────────────────────┤
│                                                        │
│  ┌──────────┐    ┌──────────┐    ┌──────────┐       │
│  │ Find Book│───▶│ Check    │───▶│ Visit    │       │
│  │ in OPAC  │    │ Available│    │ Library  │       │
│  └──────────┘    └──────────┘    └────┬─────┘       │
│        │                               │              │
│        │ No                    ┌───────▼───────┐       │
│        │                      │ Request Book  │       │
│        ▼                      └───────┬───────┘       │
│  ┌────────────┐                       │              │
│  │ Reserve    │                       ▼              │
│  │ Book       │               ┌────────────┐        │
│  └────────────┘               │ Staff       │        │
│                             │ Checks Out  │        │
│                             └──────┬──────┘        │
│                                    │                │
│                                    ▼                │
│                             ┌────────────┐         │
│                             │ Receive    │         │
│                             │ Book & Due │         │
│                             └────────────┘         │
│                                                        │
└────────────────────────────────────────────────────────┘
```

### Reservation Flow
```
┌────────────────────────────────────────────────────────┐
│                   RESERVATION FLOW                     │
├────────────────────────────────────────────────────────┤
│                                                        │
│  ┌──────────┐    ┌──────────┐    ┌──────────┐       │
│  │ Find     │───▶│ Book Not │───▶│ Click     │       │
│  │ Book     │    │ Available│    │ Reserve   │       │
│  └──────────┘    └──────────┘    └────┬─────┘       │
│                                       │              │
│                                       ▼              │
│                              ┌─────────────────┐     │
│                              │ Choose Pickup   │     │
│                              │ Preference      │     │
│                              └────────┬────────┘     │
│                                       │              │
│                                       ▼              │
│                              ┌─────────────────┐     │
│                              │ Receive         │     │
│                              │ Notification    │     │
│                              └────────┬────────┘     │
│                                       │              │
│                                       ▼              │
│                              ┌─────────────────┐     │
│                              │ Pickup Within   │     │
│                              │ 48 Hours        │     │
│                              └─────────────────┘     │
│                                                        │
└────────────────────────────────────────────────────────┘
```

### Reading Challenge Flow
```
┌────────────────────────────────────────────────────────┐
│               READING CHALLENGE FLOW                    │
├────────────────────────────────────────────────────────┤
│                                                        │
│  ┌──────────────────┐                                 │
│  │ Go to My Reading │                                 │
│  └────────┬─────────┘                                 │
│           │                                            │
│           ▼                                            │
│  ┌──────────────────┐                                 │
│  │ Browse Challenges│                                 │
│  └────────┬─────────┘                                 │
│           │                                            │
│           ▼                                            │
│  ┌──────────────────┐                                 │
│  │ Join Challenge  │──────────────┐                  │
│  │ Set Goal        │              │                  │
│  └────────┬─────────┘              │                  │
│           │                        │                  │
│           ▼                        ▼                  │
│  ┌──────────────────┐   ┌──────────────────┐         │
│  │ Borrow Books     │──▶│ Track Progress   │         │
│  │ Return Books    │   │ (Auto-updated)   │         │
│  └────────┬─────────┘   └────────┬─────────┘         │
│           │                        │                  │
│           └────────────┬───────────┘                  │
│                        ▼                               │
│               ┌──────────────────┐                     │
│               │ Complete Goal   │                     │
│               │ Earn Badge!     │                     │
│               └──────────────────┘                     │
│                                                        │
└────────────────────────────────────────────────────────┘
```

---

## 3. Staff Features

### Check Out Process
```
┌────────────────────────────────────────────────────────┐
│                  CHECK OUT PROCESS                     │
├────────────────────────────────────────────────────────┤
│                                                        │
│  1. Identify Member                                    │
│     ┌─────────────────┐                                │
│     │ Search by:      │                                │
│     │ • Name          │                                │
│     │ • Member ID     │                                │
│     │ • Card Number   │                                │
│     └─────────────────┘                                │
│               │                                        │
│               ▼                                        │
│  2. Verify Account                                     │
│     ┌─────────────────┐                                │
│     │ • Status Active │                                │
│     │ • No Overdue    │                                │
│     │ • Under Limit   │                                │
│     └─────────────────┘                                │
│               │                                        │
│               ▼                                        │
│  3. Scan/Enter Item                                   │
│     ┌─────────────────┐                                │
│     │ Barcode: 12345 │                                │
│     └─────────────────┘                                │
│               │                                        │
│               ▼                                        │
│  4. Confirm Checkout                                   │
│     ┌─────────────────┐                                │
│     │ Due: Mar 25    │                                │
│     │ Click Check Out │                                │
│     └─────────────────┘                                │
│                                                        │
└────────────────────────────────────────────────────────┘
```

### Adding New Book
```
┌────────────────────────────────────────────────────────┐
│                ADD NEW BOOK FLOW                       │
├────────────────────────────────────────────────────────┤
│                                                        │
│  OPTION A: ISBN Auto-Fill (Recommended)               │
│  ┌─────────────┐                                      │
│  │ Enter ISBN  │                                      │
│  └──────┬──────┘                                      │
│         ▼                                             │
│  ┌─────────────┐                                      │
│  │ Click Lookup│                                      │
│  └──────┬──────┘                                      │
│         │ (Fetches from Google Books)                 │
│         ▼                                             │
│  ┌─────────────┐                                      │
│  │ Review/Edit │                                      │
│  │ Details     │                                      │
│  └─────────────┘                                      │
│                                                        │
│  OPTION B: Manual Entry                               │
│  ┌─────────────┐                                      │
│  │ Fill All    │                                      │
│  │ Fields      │                                      │
│  └─────────────┘                                      │
│                                                        │
│  ┌─────────────┐                                      │
│  │ Save Book   │                                      │
│  └─────────────┘                                      │
│                                                        │
│  ┌─────────────┐                                      │
│  │ Add Items   │ (Create copy/copies)               │
│  └─────────────┘                                      │
│                                                        │
└────────────────────────────────────────────────────────┘
```

### Batch Import Process
```
┌────────────────────────────────────────────────────────┐
│               BATCH IMPORT FLOW                        │
├────────────────────────────────────────────────────────┤
│                                                        │
│  ┌─────────────────┐                                  │
│  │ Prepare CSV     │                                  │
│  │ Format          │                                  │
│  │ title,author,   │                                  │
│  │ isbn,publisher  │                                  │
│  │ year,category   │                                  │
│  └────────┬────────┘                                  │
│           │                                            │
│           ▼                                            │
│  ┌─────────────────┐                                  │
│  │ Go to Import    │                                  │
│  │ Books Page      │                                  │
│  └────────┬────────┘                                  │
│           │                                            │
│           ▼                                            │
│  ┌─────────────────┐                                  │
│  │ Upload CSV      │                                  │
│  │ File            │                                  │
│  └────────┬────────┘                                  │
│           │                                            │
│           ▼                                            │
│  ┌─────────────────┐                                  │
│  │ Preview Import  │                                  │
│  │ (Verify Data)   │                                  │
│  └────────┬────────┘                                  │
│           │                                            │
│     ┌─────┴─────┐                                    │
│     ▼           ▼                                    │
│  ┌──────┐   ┌────────┐                              │
│  │ Edit │   │ Confirm│                              │
│  │ Data │   │ Import │                              │
│  └──────┘   └───┬────┘                              │
│                 │                                     │
│                 ▼                                     │
│           ┌────────────┐                             │
│           │ Import     │                             │
│           │ Complete!  │                             │
│           └────────────┘                             │
│                                                        │
└────────────────────────────────────────────────────────┘
```

---

## 4. System Overview

### Main Menu Structure
```
┌─────────────────────────────────────────────────────────┐
│                      PUBLIC MENU                         │
├─────────────────────────────────────────────────────────┤
│ 🏠 Home        │ Main landing page                      │
│ 📚 Catalog     │ Search books (OPAC)                   │
│ 📖 My Account  │ Member portal (login required)         │
│ 📅 Events      │ Library events calendar               │
│ 🏠 Rooms       │ Study room booking                    │
│ 💻 Digital     │ E-books & documents                   │
│ 📖 New Arrivals│ Recently added books                   │
│ ❓ Help        │ FAQs & contact                        │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                    MEMBER MENU                           │
├─────────────────────────────────────────────────────────┤
│ My Account ──────────┬────────────────────────────────┐
│ ├─ My Loans          │ Books you've borrowed          │
│ ├─ My Reservations   │ Reserved books                 │
│ ├─ My Reading        │ History, challenges, badges   │
│ ├─ Wishlist          │ Saved books                    │
│ ├─ Room Bookings     │ Study room reservations        │
│ ├─ Edit Profile      │ Update your information        │
│ └─ Change Password   │ Security settings              │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                    ADMIN MENU                           │
├─────────────────────────────────────────────────────────┤
│ Dashboard │ Overview & quick stats                     │
│                                                          │
│ Cataloging ─┬──────────────────────────────────────────┐
│ ├─ Books    │ Add, edit, view books                   │
│ ├─ Import   │ Batch CSV import                        │
│ ├─ Export   │ CSV/JSON/MARC export                    │
│ ├─ QR Labels│ Print QR code labels                   │
│ └─ Categories│ Manage book categories                 │
│                                                          │
│ Circulation ─┬────────────────────────────────────────┐
│ ├─ Loans    │ Check in/out, renewals                 │
│ ├─ Overdue  │ Manage overdue items                    │
│ └─ Fines    │ Fine management                        │
│                                                          │
│ Members ────┬────────────────────────────────────────┐
│ ├─ All Members│ View all members                     │
│ ├─ Pending   │ Approve registrations                 │
│ └─ Reports   │ Member activity reports                │
│                                                          │
│ Reports ─────┬────────────────────────────────────────┐
│ ├─ Circulation│ Loan statistics                       │
│ ├─ Collection │ Inventory reports                     │
│ ├─ Analytics  │ Usage analytics                      │
│ └─ Export     │ Generate reports                     │
│                                                          │
│ Admin ───────┬────────────────────────────────────────┐
│ ├─ Settings  │ System configuration                 │
│ ├─ Staff     │ Manage staff accounts                 │
│ ├─ Backup    │ Database backup                       │
│ ├─ System Test│ Health check                         │
│ └─ Audit Log │ Activity history                      │
└─────────────────────────────────────────────────────────┘
```

### API Architecture
```
┌─────────────────────────────────────────────────────────┐
│                    API ENDPOINTS                         │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  PUBLIC APIs (No Auth Required)                         │
│  ─────────────────────────────                          │
│  GET /api/v2.php/books          - List all books       │
│  GET /api/v2.php/books/{id}     - Single book          │
│  GET /api/v2.php/search?q=       - Search              │
│  GET /api/v2.php/categories      - Categories           │
│  GET /api/v2.php/stats           - Statistics           │
│  GET /api/v2.php/popular         - Popular books        │
│  GET /api/v2.php/browse          - A-Z browse          │
│  GET /api/v2.php/new-arrivals    - New arrivals         │
│  GET /api/cover?isbn=            - Cover images        │
│  GET /api/isbn-lookup?isbn=      - ISBN lookup        │
│  POST /api/chatbot.php           - Chatbot              │
│                                                          │
│  AUTHENTICATED APIs (JWT Required)                       │
│  ─────────────────────────────────                     │
│  POST /api/v2.php/auth/login    - Login                │
│  POST /api/v2.php/auth/refresh  - Refresh token        │
│  POST /api/v2.php/auth/logout   - Logout               │
│  GET  /api/v2.php/auth/me       - Current user         │
│  GET /api/v2.php/recommended    - AI recommendations   │
│  GET /api/v2.php/recommended-for-book/{id} - Similar   │
│  POST /api/reviews.php           - CRUD reviews         │
│  GET /api/analytics.php?type=    - Analytics data      │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

### Data Flow
```
┌─────────────────────────────────────────────────────────┐
│                    SYSTEM DATA FLOW                      │
├─────────────────────────────────────────────────────────┤
│                                                          │
│   ┌──────────┐                                         │
│   │  Member  │                                         │
│   │ Browser  │                                         │
│   └────┬─────┘                                         │
│        │                                                │
│        ▼                                                │
│   ┌──────────────────────────────────┐                │
│   │         Apache Web Server          │                │
│   │            (PHP 8.0+)             │                │
│   └────┬───────────────────────────┬─┘                │
│        │                           │                   │
│        ▼                           ▼                   │
│   ┌──────────┐              ┌──────────────┐         │
│   │   API    │              │   Database   │         │
│   │ Endpoints│              │   (MySQL)    │         │
│   └────┬─────┘              └──────────────┘         │
│        │                                               │
│        ▼                                               │
│   ┌──────────────────────────────────┐                │
│   │         PHP Classes                │                │
│   │  ├─ LibraryEnhancer               │                │
│   │  ├─ ReadingTracker                │                │
│   │  ├─ RecommendationEngine         │                │
│   │  ├─ VirtualLibrarian              │                │
│   │  └─ AnalyticsEngine               │                │
│   └──────────────────────────────────┘                │
│        │                                               │
│        ▼                                               │
│   ┌──────────────────────────────────┐                │
│   │        External APIs              │                │
│   │  ├─ OpenLibrary (covers)         │                │
│   │  └─ Google Books (metadata)       │                │
│   └──────────────────────────────────┘                │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 5. Feature Matrix

### By User Role

| Feature | Member | Staff | Admin |
|---------|:------:|:-----:|:-----:|
| Search Catalog | ✅ | ✅ | ✅ |
| View Book Details | ✅ | ✅ | ✅ |
| Borrow Books | ✅ | ✅ | ✅ |
| Renew Books | ✅ | ✅ | ✅ |
| Make Reservations | ✅ | ✅ | ✅ |
| Write Reviews | ✅ | ✅ | ✅ |
| View Reading History | ✅ | ✅ | ✅ |
| Join Challenges | ✅ | ✅ | ✅ |
| Book Study Rooms | ✅ | ✅ | ✅ |
| Check Out Books | ❌ | ✅ | ✅ |
| Check In Books | ❌ | ✅ | ✅ |
| Add Books | ❌ | ✅ | ✅ |
| Batch Import | ❌ | ✅ | ✅ |
| Manage Members | ❌ | ✅ | ✅ |
| Generate Reports | ❌ | ✅ | ✅ |
| System Settings | ❌ | ❌ | ✅ |
| Manage Staff | ❌ | ❌ | ✅ |
| Database Backup | ❌ | ❌ | ✅ |

---

## 6. Screenshots Guide

### Key Screens to Know

1. **Homepage** (`/`)
   - Quick search
   - Featured books
   - New arrivals
   - Events

2. **OPAC Search** (`/opac.php`)
   - Search bar
   - Filters sidebar
   - Results grid
   - Pagination

3. **Book Detail** (`/opac-detail.php`)
   - Cover image
   - Metadata
   - Availability
   - Reviews
   - Related books

4. **My Account** (`/my-account.php`)
   - Dashboard
   - Quick links
   - Account info

5. **My Reading** (`/my-reading.php`)
   - History tab
   - Challenges tab
   - Badges tab

6. **Admin Dashboard** (`/admin/`)
   - Stats cards
   - Quick actions
   - Recent activity

7. **Circulation** (`/admin/loans.php`)
   - Member search
   - Barcode scanner
   - Active loans list

8. **Cataloging** (`/admin/books.php`)
   - Book list
   - Add/Edit form
   - ISBN lookup

---

**Document Version:** 1.0  
**Last Updated:** March 2026  

*Keep this guide at your workstation for quick reference*
