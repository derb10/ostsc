# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)
## OSTSC Digital Library Management System (DLMS)

---

**Document Version:** 1.0  
**Date:** March 19, 2026  
**Prepared For:** OSTSC Library System Bid  
**Document Classification:** Technical Specification  

---

## TABLE OF CONTENTS

1. [Introduction](#1-introduction)
   - 1.1 Purpose
   - 1.2 Scope
   - 1.3 Definitions, Acronyms, and Abbreviations
   - 1.4 References
   - 1.5 Overview

2. [Overall Description](#2-overall-description)
   - 2.1 Product Perspective
   - 2.2 Product Functions
   - 2.3 User Classes and Characteristics
   - 2.4 Operating Environment
   - 2.5 Design and Implementation Constraints
   - 2.6 User Documentation
   - 2.7 Assumptions and Dependencies

3. [Specific Requirements](#3-specific-requirements)
   - 3.1 External Interface Requirements
   - 3.2 Functional Requirements
   - 3.3 Performance Requirements
   - 3.4 Security Requirements
   - 3.5 Software Quality Attributes
   - 3.6 Database Requirements
   - 3.7 API Requirements

4. [Appendices](#4-appendices)
   - 4.1 Database Schema
   - 4.2 Module Specifications
   - 4.3 Glossary

---

## 1. INTRODUCTION

### 1.1 Purpose

This Software Requirements Specification (SRS) document provides a comprehensive description of the **OSTSC Digital Library Management System (DLMS)**. The document is intended for:

- **Project Stakeholders**: To understand the complete functional and non-functional requirements
- **Software Developers**: To serve as the primary reference for system design and implementation
- **Quality Assurance Teams**: To develop verification criteria and test plans
- **Procurement Teams**: To evaluate bids and compare proposed solutions against requirements

This SRS defines all functional requirements, user interfaces, system architecture, database design, security requirements, and performance criteria necessary for the successful implementation of a modern, web-based library management system.

### 1.2 Scope

The OSTSC Digital Library Management System is a comprehensive, web-based solution designed to automate and streamline all library operations including:

- **Catalog Management**: Full bibliographic record management with MARC21-compatible structure
- **Circulation Management**: Complete loan lifecycle (checkout, return, renewal, reserves)
- **Member Management**: Member registration, authentication, and account administration
- **Digital Collections**: E-resources, digital archives, and electronic materials
- **OPAC (Online Public Access Catalog)**: Public-facing search and discovery interface
- **Room Reservation**: Study room booking and management
- **Event Management**: Library event creation, promotion, and registration
- **Communication**: Email/SMS notifications, announcements, and feedback systems
- **Reporting & Analytics**: Circulation statistics, usage reports, and data export
- **Administration**: System configuration, backup, audit logging, and user management

The system shall operate as a fully functional web application accessible via standard browsers (Chrome, Firefox, Safari, Edge) on desktop, tablet, and mobile devices.

### 1.3 Definitions, Acronyms, and Abbreviations

| Term | Definition |
|------|------------|
| **API** | Application Programming Interface |
| **ASCII** | American Standard Code for Information Interchange |
| **CIP** | Cataloging in Publication |
| **CRUD** | Create, Read, Update, Delete operations |
| **CSS** | Cascading Style Sheets |
| **DLMS** | Digital Library Management System |
| **DDC** | Dewey Decimal Classification |
| **GUI** | Graphical User Interface |
| **HTML** | HyperText Markup Language |
| **HTTP** | HyperText Transfer Protocol |
| **HTTPS** | HyperText Transfer Protocol Secure |
| **ISBN** | International Standard Book Number |
| **ISSN** | International Standard Serial Number |
| **JSON** | JavaScript Object Notation |
| **LMS** | Library Management System |
| **MARC** | Machine-Readable Cataloging |
| **MySQL** | My Structured Query Language (Relational Database) |
| **OPAC** | Online Public Access Catalog |
| **PDF** | Portable Document Format |
| **PHP** | PHP: Hypertext Preprocessor |
| **REST** | Representational State Transfer |
| **SRS** | Software Requirements Specification |
| **SSL/TLS** | Secure Sockets Layer / Transport Layer Security |
| **SQL** | Structured Query Language |
| **UI/UX** | User Interface / User Experience |
| **URL** | Uniform Resource Locator |
| **UUID** | Universal Unique Identifier |
| **XML** | Extensible Markup Language |

### 1.4 References

| Document | Source | Purpose |
|----------|--------|---------|
| IEEE Std 830-1998 | IEEE | SRS Best Practices |
| MARC 21 Format | Library of Congress | Bibliographic Data Standards |
| DDC 23 | OCLC/Dewey | Classification System |
| WCAG 2.1 | W3C | Accessibility Guidelines |
| ISO 27001 | ISO | Information Security Standards |
| GDPR | EU | Data Protection Compliance |

### 1.5 Overview

This SRS document follows the IEEE 830-1998 standard structure and is organized into three main chapters:

1. **Introduction**: Provides background and context for the DLMS
2. **Overall Description**: Offers a high-level view of the system without diving into specific requirements
3. **Specific Requirements**: Contains detailed functional and non-functional requirements that the system must satisfy

---

## 2. OVERALL DESCRIPTION

### 2.1 Product Perspective

The OSTSC Digital Library Management System is a new, self-contained web application designed to modernize library operations. The system replaces manual/legacy processes with an integrated, automated solution.

#### 2.1.1 System Context

```
┌─────────────────────────────────────────────────────────────────────────┐
│                           OSTSC DLMS SYSTEM                              │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐    │
│  │   PUBLIC    │  │   MEMBER    │  │   ADMIN     │  │   STAFF     │    │
│  │   MODULE    │  │   PORTAL    │  │   PANEL     │  │   MODULE    │    │
│  └──────┬──────┘  └──────┬──────┘  └──────┬──────┘  └──────┬──────┘    │
│         │               │               │               │            │
│         └───────────────┴───────────────┴───────────────┘            │
│                                  │                                      │
│                    ┌─────────────┴─────────────┐                     │
│                    │      CORE SERVICES         │                     │
│                    │  (Authentication, Search,  │                     │
│                    │   Notifications, Reports)  │                     │
│                    └─────────────┬─────────────┘                     │
│                                  │                                      │
│                    ┌─────────────┴─────────────┐                     │
│                    │     DATA LAYER            │                     │
│                    │     (MySQL Database)      │                     │
│                    └───────────────────────────┘                     │
└─────────────────────────────────────────────────────────────────────────┘
```

#### 2.1.2 Module Description

| Module | Description | Primary Users |
|--------|-------------|---------------|
| **Public OPAC** | Web-based catalog for searching and discovering library materials | General public, researchers |
| **Member Portal** | Self-service area for account management and reservations | Registered members |
| **Admin Dashboard** | Comprehensive system administration interface | System administrators |
| **Circulation Module** | Book checkout, return, and renewal processing | Library staff |
| **Cataloging Module** | Bibliographic record creation and management | Catalogers |
| **Room Reservation** | Study room booking system | Members, staff |
| **Event Management** | Library event creation and registration | Staff, Members |
| **Digital Collections** | E-resources and digital repository management | All users |
| **Reporting Module** | Statistical reports and data analytics | Administrators |

### 2.2 Product Functions

#### 2.2.1 Core Functions Summary

| Function Category | Key Features |
|-------------------|---------------|
| **Catalog Management** | Add/Edit/Delete bibliographic records; Multi-format support (books, journals, theses, AV); Authority control (authors, subjects); Barcode generation; Classification (DDC); OPAC visibility control |
| **Circulation** | Check-out/Check-in; Automatic due date calculation; Loan renewal; Hold/Reservation system; Overdue tracking; Fine calculation and management; Lost/damaged item processing |
| **Member Management** | Registration and profile management; Role-based access (Admin, Staff, Member); Card number generation; Account status control (Active/Suspended/Pending); Borrowing history; Wishlist functionality |
| **Search & Discovery** | Quick search; Advanced search with filters; Keyword, author, title, ISBN, subject searches; Relevance ranking; Faceted navigation; New arrivals display; Staff picks recommendations |
| **Room Reservation** | Real-time availability checking; Time slot booking; Conflict prevention; Capacity management; Reservation status tracking |
| **Event Management** | Event creation and scheduling; Participant registration; Capacity management; Upcoming/past event filtering |
| **Digital Resources** | E-book links; E-journal access; Database integration; Digital collection repository; Access control by user type |
| **Communication** | Email notifications (welcome, due reminders, overdue); System announcements; Feedback/complaint handling; Newsletter subscription; Contact form |
| **Administration** | System settings management; User role configuration; Circulation rule customization; Backup and restore; Import/Export; Audit logging; System diagnostics |

### 2.3 User Classes and Characteristics

#### 2.3.1 User Classes

| User Class | Description | Access Level |
|------------|-------------|--------------|
| **Guest/Public** | Unauthenticated users browsing the OPAC | Read-only access to public catalog and event listings |
| **Registered Member** | Library members with active accounts | Self-service: account view, reservations, wishlist, event registration |
| **Staff/Cataloguer** | Library employees managing catalog | Add/edit catalog records, manage authorities, process acquisitions |
| **Circulation Staff** | Staff handling loans and returns | Process checkouts, returns, renewals, manage fines |
| **Librarian** | Senior staff overseeing operations | All circulation functions + reports + room/event management |
| **System Administrator** | IT personnel managing the system | Full system access including settings, backup, user management |

#### 2.3.2 User Characteristics

| Characteristic | Description |
|---------------|-------------|
| **Technical Proficiency** | Varies from basic (public users) to advanced (administrators) |
| **Frequency of Use** | Daily for staff; Occasional for members; One-time for public |
| **Interface Preference** | Responsive design for multi-device access |
| **Language** | English (primary); Extensible for multilingual support |
| **Accessibility** | WCAG 2.1 compliant interface requirements |

### 2.4 Operating Environment

#### 2.4.1 Hardware Requirements

**Server-Side:**
| Component | Minimum | Recommended |
|-----------|---------|-------------|
| CPU | Dual-core 2.0 GHz | Quad-core 3.0 GHz+ |
| RAM | 4 GB | 8-16 GB |
| Storage | 100 GB | 500 GB+ SSD |
| Network | 100 Mbps | 1 Gbps |

**Client-Side:**
- Any device capable of running a modern web browser
- Minimum screen resolution: 1024x768
- Recommended: 1920x1080 or higher

#### 2.4.2 Software Requirements

**Server:**
| Software | Version | Purpose |
|----------|---------|---------|
| Web Server | Apache 2.4+ / Nginx 1.18+ | HTTP server |
| PHP | 8.0+ | Server-side scripting |
| MySQL | 8.0+ / MariaDB 10.5+ | Database |
| SSL Certificate | TLS 1.2+ | HTTPS encryption |

**Client:**
| Software | Purpose |
|----------|---------|
| Chrome 90+ / Firefox 88+ / Safari 14+ / Edge 90+ | Web browser |
| PDF Reader | Document viewing |
| Email Client | Notification emails |

#### 2.4.3 Network Requirements

- Internet connectivity for cloud deployment
- Local network (LAN) for intranet deployment
- Firewall configuration for HTTP/HTTPS (ports 80/443)
- DNS resolution for domain access

### 2.5 Design and Implementation Constraints

| Constraint | Description |
|------------|-------------|
| **Technology Stack** | PHP 8.0+, MySQL 8.0+, HTML5, CSS3, Vanilla JavaScript |
| **Architecture** | Server-side rendering with AJAX for dynamic content |
| **Database** | Relational database (MySQL/MariaDB) using PDO |
| **Browser Compatibility** | All modern browsers (Chrome, Firefox, Safari, Edge) |
| **Responsive Design** | Mobile-first approach with breakpoints at 768px and 1024px |
| **Security** | OWASP guidelines, prepared statements for SQL, CSRF protection |
| **Accessibility** | WCAG 2.1 Level AA compliance |
| **Performance** | Page load time < 3 seconds under normal conditions |

### 2.6 User Documentation

The following documentation shall be provided:

| Document | Audience | Contents |
|----------|----------|----------|
| User Manual | End Users | OPAC usage, account management, reservation guide |
| Staff Manual | Library Staff | Circulation procedures, cataloging guidelines |
| Administrator Guide | System Admins | Installation, configuration, backup, troubleshooting |
| API Documentation | Developers | REST endpoints, data formats, integration guide |
| Quick Start Guide | All Users | Getting started with essential features |
| Video Tutorials | All Users | Step-by-step visual guides for common tasks |

### 2.7 Assumptions and Dependencies

#### 2.7.1 Assumptions

| Assumption | Description |
|------------|-------------|
| A1 | Users have access to modern web browsers |
| A2 | Library staff have basic computer literacy |
| A3 | Internet connectivity is available (for cloud deployment) |
| A4 | Library has an existing ISBN/ean for book identification |
| A5 | Email service is configured for notifications |
| A6 | System will be deployed on a single-server configuration initially |

#### 2.7.2 Dependencies

| Dependency | Description | Criticality |
|------------|-------------|-------------|
| D1 | PHP 8.0+ runtime environment | Critical |
| D2 | MySQL 8.0+ database server | Critical |
| D3 | Web server (Apache/Nginx) | Critical |
| D4 | SSL certificate for HTTPS | High |
| D5 | SMTP server for email | High |
| D6 | DNS configuration | Medium |

---

## 3. SPECIFIC REQUIREMENTS

### 3.1 External Interface Requirements

#### 3.1.1 User Interfaces

##### 3.1.1.1 Public OPAC Interface

| Element | Requirement |
|---------|-------------|
| **Search Bar** | Prominent placement; Auto-suggest enabled; Search by title, author, ISBN, subject |
| **Advanced Search** | Filters: Format, year range, language, location, availability |
| **Results Display** | Grid/List view options; Sort by relevance, title, author, date |
| **Book Detail Page** | Cover image, title, author, ISBN, publisher, year, description, availability status, location (shelf), related items |
| **Navigation** | Category browsing; A-Z index; New arrivals; Staff picks |
| **Responsive** | Fully functional on mobile, tablet, desktop |
| **Accessibility** | Keyboard navigation; Screen reader compatible; High contrast mode |

##### 3.1.1.2 Member Portal Interface

| Element | Requirement |
|---------|-------------|
| **Dashboard** | Current loans; Due dates; Reserved items; Fines; Account status |
| **My Loans** | Active loans list; Due dates; Renewal status; Quick return option |
| **My Reservations** | Reserved items; Queue position; Cancellation option |
| **My Wishlist** | Saved books; Remove/add items |
| **My Profile** | Personal information; Change password; Notification preferences |
| **Loan History** | Past borrowing records with dates |

##### 3.1.1.3 Admin Dashboard Interface

| Element | Requirement |
|---------|-------------|
| **Dashboard Home** | Statistics overview; Recent activity; Quick actions; Alerts |
| **Navigation Menu** | Categorized menu items; Collapsible sidebar; Breadcrumbs |
| **Data Tables** | Sortable columns; Pagination; Search/filter; Bulk actions; Export |
| **Forms** | Input validation; Auto-save drafts; File upload support |
| **Charts** | Circulation trends; Book distribution; Member activity |
| **Notifications** | Toast messages; Badge counts; Admin alerts |

##### 3.1.1.4 Visual Design

| Element | Specification |
|---------|---------------|
| **Color Palette** | Primary: #dc2626 (Red); Secondary: #1e40af (Blue); Accent: #f59e0b (Amber); Dark: #1f2937; Light: #f9fafb |
| **Typography** | Headings: Lora (serif); Body: Inter (sans-serif); Font sizes: 14-18px body, 24-48px headings |
| **Layout** | 12-column grid system; Container max-width: 1280px; Spacing: 8px base unit |
| **Icons** | Font Awesome 6.4.0 icon library |
| **Animations** | Subtle transitions (0.3s); Hover effects; Scroll animations |
| **Loading States** | Skeleton loaders; Spinner indicators; Progress bars |

#### 3.1.2 Hardware Interfaces

| Interface | Requirement |
|-----------|-------------|
| **Barcode Scanner** | USB HID keyboard emulation; Support Code 39, Code 128, EAN-13 |
| **Label Printer** | Thermal label printers for barcode/label printing |
| **Card Printer** | ID card printing with member photos and barcodes |
| **Receipt Printer** | 80mm thermal receipt printers for transaction printing |

#### 3.1.3 Software Interfaces

| Interface | Specification |
|-----------|---------------|
| **Database** | MySQL 8.0+ via PDO (PHP Data Objects) |
| **Email** | SMTP integration via PHPMailer or native mail() |
| **PDF Generation** | TCPDF or FPDF library for reports and labels |
| **Barcode** | Custom barcode generation library (Code39, Code128, EAN13) |
| **External APIs** | RESTful API endpoints for third-party integrations |
| **Authentication** | Session-based with password hashing (bcrypt) |

#### 3.1.4 Communication Interfaces

| Interface | Specification |
|-----------|---------------|
| **HTTP/HTTPS** | TLS 1.2+ encryption required |
| **Email Notifications** | SMTP with authentication; HTML email support |
| **SMS Gateway** | Optional SMS notifications via API |
| **Webhooks** | Event-based notifications for integrations |

### 3.2 Functional Requirements

#### 3.2.1 Authentication and Authorization

| ID | Requirement | Priority |
|----|-------------|----------|
| AUTH-001 | System shall provide secure login with email/password | Must Have |
| AUTH-002 | System shall support password hashing with bcrypt algorithm | Must Have |
| AUTH-003 | System shall implement session-based authentication | Must Have |
| AUTH-004 | System shall provide "Remember Me" functionality with secure tokens | Should Have |
| AUTH-005 | System shall implement password reset via email | Must Have |
| AUTH-006 | System shall enforce minimum password length (8 characters) | Must Have |
| AUTH-007 | System shall implement role-based access control (RBAC) | Must Have |
| AUTH-008 | System shall lock accounts after 5 failed login attempts | Should Have |
| AUTH-009 | System shall implement CSRF token protection on all forms | Must Have |
| AUTH-010 | System shall log all authentication events for audit | Must Have |

#### 3.2.2 Member Management

| ID | Requirement | Priority |
|----|-------------|----------|
| MEM-001 | System shall allow new member registration with validation | Must Have |
| MEM-002 | System shall generate unique member card numbers | Must Have |
| MEM-003 | System shall store member details (name, email, phone, address) | Must Have |
| MEM-004 | System shall support member account statuses (Active, Suspended, Pending) | Must Have |
| MEM-005 | System shall allow members to update their profile information | Must Have |
| MEM-006 | System shall allow members to change their password | Must Have |
| MEM-007 | System shall display member borrowing history | Must Have |
| MEM-008 | System shall allow staff to search and manage member accounts | Must Have |
| MEM-009 | System shall allow staff to suspend/reactivate member accounts | Must Have |
| MEM-010 | System shall generate printable member ID cards with barcodes | Should Have |
| MEM-011 | System shall limit library card validity period (configurable) | Should Have |

#### 3.2.3 Catalog Management

| ID | Requirement | Priority |
|----|-------------|----------|
| CAT-001 | System shall allow adding new bibliographic records | Must Have |
| CAT-002 | System shall support the following metadata fields: Title, Author(s), ISBN, Publisher, Publication Year, Edition, Pages, Language, Description, Subject(s), Classification (DDC), Cover Image | Must Have |
| CAT-003 | System shall support multiple item types: Book, Reference, Journal, Thesis, AV Material, E-resource | Must Have |
| CAT-004 | System shall allow multiple copies (items) per bibliographic record | Must Have |
| CAT-005 | System shall generate unique barcodes for each item | Must Have |
| CAT-006 | System shall support category/classification organization | Must Have |
| CAT-007 | System shall allow editing and deleting catalog records | Must Have |
| CAT-008 | System shall support withdrawal (retirement) of items | Should Have |
| CAT-009 | System shall maintain item location (shelf number) | Must Have |
| CAT-010 | System shall support authority records for authors and subjects | Should Have |
| CAT-011 | System shall allow catalog import from CSV/MARC | Should Have |
| CAT-012 | System shall support barcode/label printing | Should Have |
| CAT-013 | System shall allow marking items as "Featured" or "New Arrival" | Should Have |
| CAT-014 | System shall support OPAC visibility control per item | Must Have |

#### 3.2.4 Circulation Management

| ID | Requirement | Priority |
|----|-------------|----------|
| CIR-001 | System shall support book checkout with member and item validation | Must Have |
| CIR-002 | System shall automatically calculate due dates based on circulation rules | Must Have |
| CIR-003 | System shall support book return processing | Must Have |
| CIR-004 | System shall support loan renewal with configurable limits | Must Have |
| CIR-005 | System shall track item status (Available, Borrowed, Lost, Damaged) | Must Have |
| CIR-006 | System shall prevent checkout if member has outstanding fines (configurable) | Should Have |
| CIR-007 | System shall prevent checkout if member exceeds borrowing limit | Must Have |
| CIR-008 | System shall support hold/reservation of unavailable items | Should Have |
| CIR-009 | System shall send due date reminder notifications | Should Have |
| CIR-010 | System shall calculate and manage overdue fines | Must Have |
| CIR-011 | System shall allow fine waiver by authorized staff | Should Have |
| CIR-012 | System shall generate overdue notices/slips | Should Have |
| CIR-013 | System shall support lost/damaged item reporting and billing | Should Have |
| CIR-014 | System shall maintain complete loan history | Must Have |
| CIR-015 | System shall support quick checkout via barcode scanning | Should Have |
| CIR-016 | System shall configure circulation rules (loan period, limits, fines) | Must Have |

#### 3.2.5 OPAC (Online Public Access Catalog)

| ID | Requirement | Priority |
|----|-------------|----------|
| OPAC-001 | System shall provide a quick search box on the homepage | Must Have |
| OPAC-002 | System shall support keyword search across all catalog fields | Must Have |
| OPAC-003 | System shall support advanced search with filters (title, author, ISBN, subject, year, format) | Must Have |
| OPAC-004 | System shall display search results with pagination | Must Have |
| OPAC-005 | System shall provide sorting options (relevance, title, author, year) | Should Have |
| OPAC-006 | System shall display item availability status | Must Have |
| OPAC-007 | System shall display detailed item information on detail page | Must Have |
| OPAC-008 | System shall allow users to browse by category/subject | Must Have |
| OPAC-009 | System shall display new arrivals section | Should Have |
| OPAC-010 | System shall display staff picks/recommendations | Should Have |
| OPAC-011 | System shall show item location and shelf number | Must Have |
| OPAC-012 | System shall be fully responsive for mobile devices | Must Have |
| OPAC-013 | System shall support A-Z browsing index | Should Have |
| OPAC-014 | System shall provide "Related Items" recommendations | Should Have |

#### 3.2.6 Room Reservation

| ID | Requirement | Priority |
|----|-------------|----------|
| ROOM-001 | System shall manage study room inventory | Must Have |
| ROOM-002 | System shall store room details (name, number, floor, capacity) | Must Have |
| ROOM-003 | System shall allow members to reserve rooms | Must Have |
| ROOM-004 | System shall prevent double-booking of time slots | Must Have |
| ROOM-005 | System shall support time slot based reservations | Must Have |
| ROOM-006 | System shall allow reservation cancellation | Must Have |
| ROOM-007 | System shall display room availability calendar | Should Have |
| ROOM-008 | System shall allow staff to manage all reservations | Must Have |
| ROOM-009 | System shall support reservation status (Pending, Approved, Cancelled) | Should Have |
| ROOM-010 | System shall limit maximum reservation duration per day | Should Have |

#### 3.2.7 Event Management

| ID | Requirement | Priority |
|----|-------------|----------|
| EVT-001 | System shall allow staff to create library events | Must Have |
| EVT-002 | System shall store event details (title, description, date, time, location, organizer) | Must Have |
| EVT-003 | System shall allow member event registration | Should Have |
| EVT-004 | System shall manage event capacity limits | Should Have |
| EVT-005 | System shall display upcoming events on public pages | Must Have |
| EVT-006 | System shall allow event filtering by date/month | Should Have |
| EVT-007 | System shall allow staff to view event registrations | Should Have |
| EVT-008 | System shall send event reminders to registered members | Should Have |

#### 3.2.8 Digital Collections

| ID | Requirement | Priority |
|----|-------------|----------|
| DIG-001 | System shall manage e-resource links (e-books, e-journals, databases) | Must Have |
| DIG-002 | System shall store resource metadata (title, type, URL, publisher, access type) | Must Have |
| DIG-003 | System shall support access control based on user type | Should Have |
| DIG-004 | System shall maintain digital collection repository | Should Have |
| DIG-005 | System shall display digital resources on public page | Must Have |

#### 3.2.9 Communication and Notifications

| ID | Requirement | Priority |
|----|-------------|----------|
| COM-001 | System shall send welcome email to new members | Should Have |
| COM-002 | System shall send due date reminder emails | Should Have |
| COM-003 | System shall send overdue notification emails | Should Have |
| COM-004 | System shall send hold available notification | Should Have |
| COM-005 | System shall provide in-app notification system | Must Have |
| COM-006 | System shall allow staff to send system-wide announcements | Should Have |
| COM-007 | System shall handle member feedback/complaints | Should Have |
| COM-008 | System shall provide newsletter subscription functionality | Should Have |
| COM-009 | System shall provide contact form for inquiries | Must Have |
| COM-010 | System shall support SMS notifications (optional) | May Have |

#### 3.2.10 Reporting and Analytics

| ID | Requirement | Priority |
|----|-------------|----------|
| RPT-001 | System shall generate circulation statistics | Must Have |
| RPT-002 | System shall display most borrowed books | Should Have |
| RPT-003 | System shall display most active members | Should Have |
| RPT-004 | System shall show monthly/yearly loan trends | Should Have |
| RPT-005 | System shall display category distribution | Should Have |
| RPT-006 | System shall show overdue statistics | Should Have |
| RPT-007 | System shall generate visual charts/graphs | Should Have |
| RPT-008 | System shall support data export (CSV, PDF) | Should Have |
| RPT-009 | System shall generate low stock alerts | Should Have |

#### 3.2.11 System Administration

| ID | Requirement | Priority |
|----|-------------|----------|
| ADM-001 | System shall provide centralized settings management | Must Have |
| ADM-002 | System shall support database backup | Must Have |
| ADM-003 | System shall support database restore | Must Have |
| ADM-004 | System shall support data import (CSV) | Should Have |
| ADM-005 | System shall support data export (CSV) | Should Have |
| ADM-006 | System shall maintain audit log of all transactions | Must Have |
| ADM-007 | System shall provide system diagnostics/health check | Should Have |
| ADM-008 | System shall support user activity tracking | Should Have |
| ADM-009 | System shall allow cache management | Should Have |
| ADM-010 | System shall support multi-language (i18n) | Should Have |

#### 3.2.12 Wishlist and Favorites

| ID | Requirement | Priority |
|----|-------------|----------|
| WIS-001 | System shall allow members to add books to wishlist | Must Have |
| WIS-002 | System shall allow members to view and manage wishlist | Must Have |
| WIS-003 | System shall allow members to remove items from wishlist | Must Have |
| WIS-004 | System shall notify members when wishlist items become available | Should Have |

#### 3.2.13 Acquisitions

| ID | Requirement | Priority |
|----|-------------|----------|
| ACQ-001 | System shall allow staff to record acquisition requests | Should Have |
| ACQ-002 | System shall track request status | Should Have |
| ACQ-003 | System shall allow budget/cost tracking | Should Have |
| ACQ-004 | System shall notify requesters of status changes | Should Have |

### 3.3 Performance Requirements

| ID | Requirement | Target | Priority |
|----|-------------|--------|----------|
| PERF-001 | Page load time (OPAC) | < 3 seconds | Must Have |
| PERF-002 | Page load time (Admin) | < 5 seconds | Should Have |
| PERF-003 | Search response time | < 2 seconds | Must Have |
| PERF-004 | Checkout transaction time | < 1 second | Must Have |
| PERF-005 | Concurrent users support | 50+ simultaneous | Should Have |
| PERF-006 | Database query response | < 500ms | Must Have |
| PERF-007 | System availability | 99.5% uptime | Should Have |
| PERF-008 | Recovery time objective (RTO) | < 4 hours | Should Have |
| PERF-009 | Recovery point objective (RPO) | < 1 hour | Should Have |

### 3.4 Security Requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| SEC-001 | All communications via HTTPS (TLS 1.2+) | Must Have |
| SEC-002 | Password hashing with bcrypt (cost factor 12) | Must Have |
| SEC-003 | SQL injection prevention (prepared statements) | Must Have |
| SEC-004 | XSS prevention (output encoding) | Must Have |
| SEC-005 | CSRF token protection on all forms | Must Have |
| SEC-006 | Session timeout after inactivity (30 minutes) | Must Have |
| SEC-007 | Secure session management (HttpOnly, Secure flags) | Must Have |
| SEC-008 | Role-based access control enforcement | Must Have |
| SEC-009 | Input validation on all user inputs | Must Have |
| SEC-010 | Audit logging of sensitive operations | Must Have |
| SEC-011 | Regular security updates/patches | Must Have |
| SEC-012 | Database credentials encryption at rest | Should Have |
| SEC-013 | Rate limiting on login attempts | Should Have |
| SEC-014 | Secure file upload validation | Should Have |
| SEC-015 | Content Security Policy headers | Should Have |

### 3.5 Software Quality Attributes

#### 3.5.1 Reliability

| Attribute | Requirement |
|-----------|-------------|
| Mean Time Between Failures (MTBF) | > 2000 hours |
| Error rate | < 0.1% of transactions |
| Data integrity | 100% accuracy in transactions |
| Backup integrity | Verified restore capability |

#### 3.5.2 Maintainability

| Attribute | Requirement |
|-----------|-------------|
| Code documentation | Inline comments for complex logic |
| Modular architecture | Separate modules with defined interfaces |
| Configuration management | Database-driven settings |
| Version control | Git-compatible repository |

#### 3.5.3 Usability

| Attribute | Requirement |
|-----------|-------------|
| Learning curve | Basic features usable within 1 hour |
| Navigation | Intuitive menu structure |
| Help system | Context-sensitive help available |
| Error messages | Clear, user-friendly messages |

#### 3.5.4 Portability

| Attribute | Requirement |
|-----------|-------------|
| Browser compatibility | Chrome, Firefox, Safari, Edge (latest 2 versions) |
| Operating system | Linux, Windows Server compatible |
| Database portability | Compatible with MySQL/MariaDB |
| Responsive design | Desktop, tablet, mobile |

#### 3.5.5 Scalability

| Attribute | Requirement |
|-----------|-------------|
| User capacity | Support 10,000+ registered members |
| Catalog capacity | Support 100,000+ bibliographic records |
| Transaction capacity | Handle 1000+ daily transactions |
| Growth path | Vertical scaling (hardware upgrade) |

### 3.6 Database Requirements

#### 3.6.1 Database Schema (Core Tables)

| Table | Purpose | Key Fields |
|-------|---------|------------|
| `users` | Member and staff accounts | id, name, email, password, role, phone, card_number, status |
| `categories` | Book classification | id, name, description, parent_id |
| `books` | Bibliographic records | id, title, author, isbn, publisher, year, language, classification, category_id, opac_visible, is_featured, is_new_arrival |
| `items` | Physical copies | id, book_id, barcode, status, shelf_location |
| `loans` | Circulation records | id, item_id, user_id, loan_date, due_date, return_date, renewal_count, status |
| `fines` | Fine management | id, user_id, loan_id, amount, reason, status, paid_date |
| `reservations` | Item holds | id, item_id, user_id, reservation_date, status |
| `wishlists` | Member wishlists | id, user_id, book_id |
| `rooms` | Study rooms | id, name, room_number, floor, capacity, status |
| `room_reservations` | Room bookings | id, room_id, user_id, date, start_time, end_time, status |
| `events` | Library events | id, title, description, event_date, start_time, end_time, location, max_participants, status |
| `event_registrations` | Event signups | id, event_id, user_id, status |
| `feedback` | Member feedback | id, user_id, name, email, message_type, message, admin_response, status |
| `contact_messages` | Contact form | id, name, email, subject, message, status |
| `newsletter` | Subscribers | id, email, status, subscribed_at |
| `eresources` | Digital links | id, title, resource_type, url, publisher, access_type |
| `digital_collections` | Digital archive | id, title, description, collection_type, author_name, year, access_type, status |
| `circulation_rules` | Loan policies | id, rule_number, title, description, loan_period, max_books, fine_rate, is_active |
| `announcements` | System notices | id, title, content, type, is_published, start_date, end_date |
| `notifications` | User alerts | id, user_id, title, message, type, is_read |
| `audit_log` | Activity tracking | id, user_id, action, table_name, record_id, details, ip_address, created_at |
| `settings` | Configuration | id, setting_key, setting_value |
| `authorities` | Authority records | id, type, name, use_count |
| `acquisitions` | Purchase requests | id, title, author, isbn, publisher, suggested_by, status, cost, notes |
| `notices` | Member notices | id, title, content, notice_type, sent_to, is_sent |

#### 3.6.2 Database Conventions

| Convention | Standard |
|------------|----------|
| Naming | snake_case for tables and columns |
| Primary Keys | `id` (INT, AUTO_INCREMENT) |
| Foreign Keys | `{table}_id` naming convention |
| Timestamps | `created_at`, `updated_at` (DATETIME) |
| Soft Deletes | `deleted_at` (nullable DATETIME) where applicable |
| Indexes | Index on frequently queried columns |
| Charset | utf8mb4_unicode_ci |
| Engine | InnoDB |

### 3.7 API Requirements

#### 3.7.1 REST API Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/search` | GET | Search catalog |
| `/api/books` | GET/POST | List/Create books |
| `/api/books/{id}` | GET/PUT/DELETE | Book operations |
| `/api/loans` | GET/POST | List/Create loans |
| `/api/loans/{id}` | GET/PUT | Loan operations |
| `/api/members` | GET/POST | List/Create members |
| `/api/members/{id}` | GET/PUT | Member operations |
| `/api/auth/login` | POST | User authentication |
| `/api/auth/logout` | POST | Session termination |
| `/api/barcode` | GET | Barcode generation |

#### 3.7.2 API Response Format

```json
{
  "success": true,
  "data": { },
  "message": "Operation successful",
  "meta": {
    "total": 100,
    "page": 1,
    "per_page": 20
  }
}
```

#### 3.7.3 API Authentication

- JWT tokens for API authentication (when implemented)
- API key authentication for third-party integrations
- Rate limiting: 100 requests per minute per IP

---

## 4. APPENDICES

### 4.1 Database Schema Details

#### 4.1.1 Users Table

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member', 'staff') DEFAULT 'member',
    phone VARCHAR(20),
    address TEXT,
    card_number VARCHAR(50) UNIQUE,
    status ENUM('active', 'suspended', 'pending') DEFAULT 'pending',
    email_verified_at TIMESTAMP NULL,
    remember_token VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_card_number (card_number),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 4.1.2 Books Table

```sql
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    author VARCHAR(255),
    isbn VARCHAR(20),
    publisher VARCHAR(255),
    publish_year INT,
    edition VARCHAR(50),
    pages INT,
    language VARCHAR(50) DEFAULT 'English',
    description TEXT,
    shelf_number VARCHAR(50),
    classification VARCHAR(50),
    item_type ENUM('book', 'reference', 'journal', 'thesis', 'av', 'ebook') DEFAULT 'book',
    category_id INT,
    cover_image VARCHAR(255),
    withdrawn TINYINT(1) DEFAULT 0,
    opac_visible TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    is_new_arrival TINYINT(1) DEFAULT 0,
    children_section TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_isbn (isbn),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 4.1.3 Items Table

```sql
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    barcode VARCHAR(50) UNIQUE NOT NULL,
    status ENUM('available', 'borrowed', 'reserved', 'lost', 'damaged', 'withdrawn') DEFAULT 'available',
    shelf_location VARCHAR(50),
    acquisition_date DATE,
    cost DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_barcode (barcode),
    INDEX idx_status (status),
    INDEX idx_book (book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 4.1.4 Loans Table

```sql
CREATE TABLE loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    user_id INT NOT NULL,
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    renewal_count INT DEFAULT 0,
    status ENUM('active', 'returned', 'overdue', 'lost') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_user (user_id),
    INDEX idx_item (item_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 4.1.5 Categories Table

```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    parent_id INT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4.2 Module Specifications

#### 4.2.1 Public Module

| File | Functions |
|------|-----------|
| `index.php` | Homepage with featured books, events, new arrivals |
| `opac.php` | Search interface with filters and results |
| `opac-detail.php` | Individual book/item detail page |
| `login.php` | User authentication form |
| `register.php` | New member registration form |
| `my-account.php` | Member dashboard |
| `my-reservations.php` | Reserved items list |
| `wishlist.php` | Member wishlist management |
| `events.php` | Public events listing |
| `rooms.php` | Room availability and booking |
| `eresources.php` | Digital resources links |
| `new-arrivals.php` | Recently added items |
| `staff-picks.php` | Staff recommendations |
| `feedback-public.php` | Public feedback view |
| `contact.php` | Contact form |
| `about.php` | Library information |
| `circulation-rules.php` | Public circulation policies |
| `help.php` | Help/FAQ page |
| `newsletter.php` | Newsletter subscription |
| `sitemap.php` | Site map |
| `privacy.php` | Privacy policy |
| `terms.php` | Terms of service |
| `forgot-password.php` | Password reset |

#### 4.2.2 Admin Module

| File | Functions |
|------|-----------|
| `dashboard.php` | Statistics overview, charts, recent activity |
| `books.php` | Book catalog CRUD operations |
| `members.php` | Member management |
| `loans.php` | Circulation management |
| `fines.php` | Fine management |
| `rooms-admin.php` | Room management |
| `events-admin.php` | Event management |
| `feedback-admin.php` | Feedback handling |
| `reports.php` | Statistical reports |
| `settings.php` | System configuration |
| `cataloging.php` | Advanced cataloging |
| `authorities.php` | Authority records |
| `labels.php` | Barcode/label printing |
| `acquisitions.php` | Acquisition requests |
| `announcements.php` | Announcements management |
| `backup.php` | Database backup |
| `import-export.php` | Data import/export |
| `audit-log.php` | Activity logs |
| `notices.php` | Member notices |
| `newsletter.php` | Newsletter management |
| `contact-messages.php` | Contact form messages |
| `digital-collections.php` | Digital repository |
| `member-cards.php` | ID card printing |
| `circulation-rules.php` | Loan policy configuration |
| `system-test.php` | System diagnostics |

#### 4.2.3 API Module

| File | Functions |
|------|-----------|
| `search.php` | Catalog search API |
| `export.php` | Data export |
| `barcode.php` | Barcode generation |
| `set-language.php` | Language switching |

### 4.3 Glossary

| Term | Definition |
|------|------------|
| **Barcode** | Machine-readable representation of data in visual pattern |
| **Bibliography** | Complete list of books and sources consulted |
| **Call Number** | Unique identifier assigned to library materials for shelf arrangement |
| **Cataloging** | Process of creating metadata for library materials |
| **Check-out** | Process of lending an item to a member |
| **Check-in** | Process of returning a borrowed item |
| **Classification** | System for organizing library materials by subject |
| **Due Date** | Date by which borrowed item must be returned |
| **Fine** | Monetary penalty for late return |
| **Hold/Reserve** | Request to be notified when unavailable item becomes available |
| **Item** | Individual copy of a bibliographic record |
| **Loan Period** | Duration for which an item can be borrowed |
| **MARC** | Standard format for cataloging records |
| **OPAC** | Online Public Access Catalog - public search interface |
| **Overdue** | Item not returned by due date |
| **Renewal** | Extension of loan period |
| **Reserve** | See Hold |
| **Shelf Location** | Physical location of item in library |
| **Staff Pick** | Book recommended by library staff |
| **Withdrawal** | Removal of item from active collection |

---

## DOCUMENT CONTROL

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0 | March 19, 2026 | System | Initial SRS document |

---

**END OF DOCUMENT**

---

*This Software Requirements Specification document is confidential and intended solely for the use of the individuals or entities to which it has been provided. Reproduction, distribution, or use without explicit written consent is prohibited.*
