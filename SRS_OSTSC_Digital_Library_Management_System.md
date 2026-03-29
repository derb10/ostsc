# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

---

<div align="center">

# OROMIA SCIENCE CAFE LIBRARY MANAGEMENT SYSTEM

### FOR

# OROMIA SCIENCE AND TECHNOLOGY AUTHORITY

### Finfine, Oromia Region, Ethiopia

---

![Logo Placeholder]

---

**Document Reference:** OSTA-OSCLMS-SRS-2026-001

**Version:** 1.0

**Date:** March 19, 2026

**Classification:** Technical Proposal Document

**Status:** Final

---

**Prepared By:**

**Dereja Bidira**  
Technology Incubation Center Coordinator  
Oromia Science and Technology Authority (OSTA)

**Contact:**  
Email: derefilansi@gmail.com  
Phone: +251 924 936 988  
Address: Finfine, Oromia Region, Ethiopia

---

**Submitted To:**

**Technology Capacity Building Directorate**  
Oromia Science and Technology Authority  
Adama, Ethiopia

</div>

---

## DOCUMENT CONTROL

### Version History

| Version | Date | Author | Description |
|---------|------|--------|-------------|
| 1.0 | March 19, 2026 | Dereja Bidira | Initial SRS Document |

### Approvals

| Role | Name | Signature | Date |
|------|------|-----------|------|
| Technology Incubation Center Coordinator | Dereja Bidira | _________________ | __________ |
| Technology Capacity Building Director | Habtamu Birhanu | _________________ | __________ |
| Director General | Mokenin Beyena | _________________ | __________ |

### Document Distribution

| Organization | Contact Person | Copies |
|--------------|----------------|--------|
| Oromia Science and Technology Authority | Procurement Division | 3 |
| Technology Capacity Building Directorate | Habtamu Birhanu | 2 |
| Library Department | Library Coordinator | 2 |
| Bidders (Upon Request) | - | PDF |

---

## TABLE OF CONTENTS

1. [Introduction](#1-introduction)
2. [Overall Description](#2-overall-description)
3. [Specific Requirements](#3-specific-requirements)
4. [Supporting Information](#4-supporting-information)
5. [Appendices](#5-appendices)

---

## 1. INTRODUCTION

### 1.1 Purpose of This Document

This Software Requirements Specification (SRS) document provides a comprehensive and detailed description of the **Digital Library Management System (DLMS)** proposed for the Oromia Science and Technology Authority (OSTA). The document is designed to serve as a complete requirements baseline for software development, procurement, and quality assurance activities.

This SRS document is intended to:

1. **Provide a complete understanding** of all functional and non-functional requirements for the DLMS
2. **Serve as a contractual baseline** between OSTA and selected software vendor/developer
3. **Guide the development team** in designing and implementing the system according to specifications
4. **Enable verification and validation** teams to develop acceptance criteria and test plans
5. **Facilitate communication** between stakeholders, including technical and non-technical parties
6. **Support procurement evaluation** by providing clear, measurable requirements for bid assessment

This document follows the **IEEE Std 830-1998 (Recommended Practice for Software Requirements Specifications)** standard and adheres to modern software engineering best practices.

### 1.2 Scope of the System

The Digital Library Management System (DLMS) is a comprehensive, web-based software solution designed to automate, manage, and streamline all library operations of the Oromia Science and Technology Authority. The system shall replace existing manual/semi-automated processes with a fully integrated digital solution.

#### 1.2.1 System Boundaries

The DLMS encompasses the following functional boundaries:

**Included in Scope:**
- Library catalog management (books, journals, theses, e-resources)
- Circulation management (checkout, return, renewal, reservations)
- Member management and authentication
- Online Public Access Catalog (OPAC) for public searching
- Study room reservation system
- Event management and registration
- Digital collection and e-resource management
- Communication and notification system
- Administrative functions (reports, settings, backup, audit)
- Print functionality (receipts, labels, member cards, reports)

**Out of Scope:**
- Physical RFID/tagging hardware integration (may be added later)
- Inter-library loan (ILL) system
- Digital asset management (DAM) beyond document metadata
- Integration with national library systems
- Mobile native applications (iOS/Android)

#### 1.2.2 Target Deployment Environment

- **Primary:** Cloud-hosted web application (accessible via internet)
- **Secondary:** On-premises deployment option for high-security scenarios
- **Access:** Standard web browsers (Chrome, Firefox, Safari, Edge)

### 1.3 Definitions, Acronyms, and Abbreviations

| Term | Full Form | Definition |
|------|-----------|------------|
| **API** | Application Programming Interface | Standardized methods for communication between software components |
| **CRUD** | Create, Read, Update, Delete | Four basic database operations |
| **CSS** | Cascading Style Sheets | Style sheet language for HTML presentation |
| **CSV** | Comma-Separated Values | File format for tabular data exchange |
| **DDC** | Dewey Decimal Classification | Library classification system |
| **OSCLMS** | Oromia Science Cafe Library Management System | The system described in this document |
| **ETB** | Ethiopian Birr | Currency of Ethiopia |
| **HTML** | HyperText Markup Language | Standard markup language for web pages |
| **HTTPS** | HyperText Transfer Protocol Secure | Encrypted web communication protocol |
| **IEEE** | Institute of Electrical and Electronics Engineers | Professional standards organization |
| **ISBN** | International Standard Book Number | Unique identifier for books |
| **ISSN** | International Standard Serial Number | Unique identifier for serial publications |
| **JSON** | JavaScript Object Notation | Lightweight data interchange format |
| **MARC** | Machine-Readable Cataloging | Standard format for library catalog records |
| **MySQL** | My Structured Query Language | Relational database management system |
| **OPAC** | Online Public Access Catalog | Public web interface for library catalog |
| **OSTA** | Oromia Science and Technology Authority | The client organization |
| **OSTSC** | Oromia Science and Technology Center/Science Cafe | Library location (Adama) |
| **PDF** | Portable Document Format | Platform-independent document format |
| **PHP** | PHP: Hypertext Preprocessor | Server-side scripting language |
| **PDO** | PHP Data Objects | Database access abstraction |
| **REST** | Representational State Transfer | Architectural style for web services |
| **SRS** | Software Requirements Specification | This document type |
| **SSL/TLS** | Secure Sockets Layer/Transport Layer Security | Encryption protocols |
| **SQL** | Structured Query Language | Language for database operations |
| **UI/UX** | User Interface/User Experience | Design and interaction aspects |
| **WCAG** | Web Content Accessibility Guidelines | Accessibility standards |

### 1.4 References

| Reference | Description | Relevance |
|-----------|-------------|-----------|
| IEEE Std 830-1998 | IEEE Recommended Practice for Software Requirements Specifications | Document structure and content guidelines |
| ISO/IEC 25010:2011 | Systems and software engineering — Systems and software Quality Requirements and Evaluation (SQuaRE) | Quality model for requirements |
| WCAG 2.1 Level AA | Web Content Accessibility Guidelines | Accessibility compliance |
| OWASP Top 10 (2021) | Open Web Application Security Project | Security requirements baseline |
| GDPR | General Data Protection Regulation | Data protection compliance reference |
| Ethiopian ICT Policy 2016 | National ICT Policy | Regional compliance considerations |

### 1.5 Overview of the Rest of the Document

This SRS document is organized into five main sections:

1. **Section 1: Introduction** - Provides context, scope, definitions, and references (this section)
2. **Section 2: Overall Description** - Offers a high-level perspective of the system without detailed requirements
3. **Section 3: Specific Requirements** - Contains all detailed functional and non-functional requirements
4. **Section 4: Supporting Information** - Additional documentation, assumptions, and dependencies
5. **Section 5: Appendices** - Supporting technical details, data dictionaries, and supplementary information

The requirements in Section 3 are organized by system module, with each requirement having a unique identifier, priority level, and verification method.

---

## 2. OVERALL DESCRIPTION

### 2.1 Product Perspective

The Digital Library Management System is a new, self-contained web application developed to modernize library operations at the Oromia Science and Technology Authority. The system replaces fragmented manual processes with a unified, automated platform accessible to all stakeholders.

#### 2.1.1 System Context Diagram

```
┌─────────────────────────────────────────────────────────────────────────────────────────┐
│                           DIGITAL LIBRARY MANAGEMENT SYSTEM                                │
│  ┌─────────────────────────────────────────────────────────────────────────────────┐   │
│  │                              OSTSC DLMS Architecture                               │   │
│  │                                                                                   │   │
│  │  ┌──────────────┐    ┌──────────────┐    ┌──────────────┐    ┌──────────────┐    │   │
│  │  │   PUBLIC     │    │   MEMBER     │    │   STAFF      │    │   ADMIN      │    │   │
│  │  │   MODULE     │    │   PORTAL     │    │   MODULE     │    │   PANEL      │    │   │
│  │  │              │    │              │    │              │    │              │    │   │
│  │  │ • OPAC       │    │ • Dashboard  │    │ • Cataloging │    │ • Dashboard  │    │   │
│  │  │ • Search     │    │ • My Loans   │    │ • Circulation│    │ • Users      │    │   │
│  │  │ • Events     │    │ • Reservations│   │ • Reports    │    │ • Settings   │    │   │
│  │  │ • E-resources│    │ • Wishlist   │    │ • Room Mgmt  │    │ • Backup     │    │   │
│  │  │ • About      │    │ • Profile    │    │ • Event Mgmt │    │ • Audit Log  │    │   │
│  │  └──────┬───────┘    └──────┬───────┘    └──────┬───────┘    └──────┬───────┘    │   │
│  │         │                   │                   │                   │            │   │
│  │         └───────────────────┴───────────────────┴───────────────────┘            │   │
│  │                                    │                                              │   │
│  │                    ┌───────────────┴───────────────┐                            │   │
│  │                    │      CORE BUSINESS LOGIC       │                            │   │
│  │                    │                                │                            │   │
│  │                    │  • Authentication & Authorization │                            │   │
│  │                    │  • Catalog Management            │                            │   │
│  │                    │  • Circulation Engine            │                            │   │
│  │                    │  • Notification Service          │                            │   │
│  │                    │  • Report Generator              │                            │   │
│  │                    │  • Search Engine                 │                            │   │
│  │                    └───────────────┬───────────────┘                            │   │
│  │                                    │                                              │   │
│  │                    ┌───────────────┴───────────────┐                            │   │
│  │                    │      DATA ACCESS LAYER        │                            │   │
│  │                    │     (MySQL Database)          │                            │   │
│  │                    └───────────────────────────────┘                            │   │
│  │                                                                                   │   │
│  └─────────────────────────────────────────────────────────────────────────────────┘   │
│                                          │                                               │
└──────────────────────────────────────────┼───────────────────────────────────────────────┘
                                           │
                ┌──────────────────────────┼──────────────────────────┐
                │                          │                          │
    ┌───────────┴───────────┐  ┌──────────┴───────────┐  ┌──────────┴───────────┐
    │   Email Server        │  │   External APIs     │  │   Print Services    │
    │   (SMTP)              │  │   (E-resources)      │  │   (PDF/Receipts)     │
    └───────────────────────┘  └─────────────────────┘  └─────────────────────┘
```

#### 2.1.2 Module Overview

| Module | Description | Primary Users |
|--------|-------------|---------------|
| **Public OPAC Module** | Web-based catalog search for discovering library materials | General public, researchers, students |
| **Member Portal Module** | Self-service area for account management and reservations | Registered library members |
| **Staff Module** | Operational tools for cataloging, circulation, and event management | Library staff, catalogers |
| **Admin Module** | System administration, configuration, and reporting | System administrators |

### 2.2 Product Functions Summary

#### 2.2.1 Core Functional Areas

| Functional Area | Key Functions |
|-----------------|---------------|
| **Catalog Management** | Add/Edit/Delete bibliographic records; Multi-format support (books, journals, theses, AV); Authority control; Barcode generation; DDC Classification; OPAC visibility control |
| **Circulation Management** | Check-out/Check-in processing; Automatic due date calculation; Loan renewal; Hold/Reservation system; Overdue tracking; Fine calculation and management; Lost/damaged item processing |
| **Member Management** | Registration and profile management; Role-based access control; Card number generation; Account status management; Borrowing history tracking |
| **OPAC & Discovery** | Quick search; Advanced search with filters; Keyword, author, title, ISBN, subject searches; Availability display; New arrivals; Staff picks |
| **Room Reservation** | Real-time availability checking; Time slot booking; Conflict prevention; Capacity management |
| **Event Management** | Event creation and scheduling; Participant registration; Capacity management; Event filtering |
| **Digital Resources** | E-book links; E-journal access; Database integration; Digital collection repository |
| **Communication** | Email notifications; System announcements; Feedback handling; Newsletter subscription; Contact form |
| **Reporting & Analytics** | Circulation statistics; Usage reports; Member activity; Data export (CSV/PDF) |
| **System Administration** | Settings management; User role configuration; Database backup/restore; Audit logging; Import/Export |

### 2.3 User Classes and Characteristics

#### 2.3.1 User Class Definitions

| User Class | Description | Access Rights |
|------------|-------------|---------------|
| **Guest/Visitor** | Unauthenticated users browsing the OPAC | Read-only access to public catalog, event listings, e-resource links |
| **Registered Member** | Library members with active accounts | Self-service: account view, loans, reservations, wishlist, event registration, profile update |
| **Library Staff** | Library employees handling daily operations | Full circulation functions, cataloging, room/event management, member lookup |
| **Cataloguer** | Staff managing bibliographic records | Create/edit catalog records, authority management, acquisitions |
| **Administrator** | System administrators managing the platform | Full system access, settings, backup, user management, audit logs |

#### 2.3.2 User Characteristics Summary

| Characteristic | Guest | Member | Staff | Admin |
|----------------|-------|--------|-------|-------|
| Technical Proficiency | Basic to Intermediate | Intermediate | Advanced | Expert |
| Frequency of Use | Occasional | Weekly | Daily | Weekly |
| Primary Device | Mobile/Desktop | Mobile/Desktop | Desktop | Desktop |
| Interface Complexity | Simple | Moderate | Comprehensive | Full |
| Accessibility Needs | Standard | Standard | Standard | Standard |

### 2.4 Operating Environment

#### 2.4.1 Server Requirements

| Component | Minimum Specification | Recommended Specification |
|-----------|----------------------|---------------------------|
| **Processor (CPU)** | Dual-core 2.0 GHz | Quad-core 3.0 GHz or higher |
| **Memory (RAM)** | 4 GB | 8 GB - 16 GB |
| **Storage** | 100 GB HDD | 500 GB SSD or higher |
| **Network** | 100 Mbps | 1 Gbps |
| **Uptime** | 99% | 99.5% |

#### 2.4.2 Software Requirements

| Software | Version | Purpose |
|----------|---------|---------|
| **Operating System** | Linux (Ubuntu 20.04+) / Windows Server 2019+ | Server platform |
| **Web Server** | Apache 2.4+ / Nginx 1.18+ | HTTP/HTTPS server |
| **PHP** | 8.0+ | Server-side scripting |
| **Database** | MySQL 8.0+ / MariaDB 10.5+ | Relational database |
| **SSL Certificate** | TLS 1.2+ (Valid CA-signed) | HTTPS encryption |

#### 2.4.3 Client Requirements

| Component | Specification |
|-----------|---------------|
| **Browsers** | Chrome 90+, Firefox 88+, Safari 14+, Edge 90+ |
| **Screen Resolution** | Minimum 1024x768, Recommended 1920x1080 |
| **Internet Connection** | Minimum 2 Mbps, Recommended 10 Mbps |
| **Plugins** | PDF viewer, JavaScript enabled |

### 2.5 Design and Implementation Constraints

| Constraint | Description |
|------------|-------------|
| **Technology Stack** | PHP 8.0+, MySQL 8.0+, HTML5, CSS3, Vanilla JavaScript |
| **Architecture Pattern** | Server-side rendering with AJAX for dynamic content |
| **Database** | Relational database (MySQL/MariaDB) using PDO |
| **Security** | OWASP guidelines compliance; prepared statements for SQL |
| **Accessibility** | WCAG 2.1 Level AA compliance |
| **Performance** | Page load < 3 seconds; search response < 2 seconds |
| **Responsive Design** | Mobile-first approach with breakpoints at 768px and 1024px |
| **Browser Support** | All modern browsers (Chrome, Firefox, Safari, Edge) |
| **Localization** | English primary; extensible for multilingual support |
| **Currency** | Ethiopian Birr (ETB) for all financial transactions |

### 2.6 User Documentation Requirements

The following documentation shall be delivered with the system:

| Document | Format | Audience |
|----------|--------|----------|
| **User Manual** | PDF, HTML Help | End users (Members, Public) |
| **Staff Guide** | PDF | Library staff |
| **Administrator Guide** | PDF | System administrators |
| **API Documentation** | HTML, Swagger/OpenAPI | Developers, integrators |
| **Installation Guide** | PDF | IT staff |
| **Quick Start Guide** | PDF, Video | All users |
| **Online Help** | Context-sensitive | All users |

### 2.7 Assumptions and Dependencies

#### 2.7.1 General Assumptions

| ID | Assumption | Impact if Incorrect |
|----|------------|-------------------|
| A1 | Users have access to modern web browsers | Requires additional browser support |
| A2 | Library staff have basic computer literacy | Requires additional training |
| A3 | Internet connectivity is available | Affects cloud deployment options |
| A4 | Email service is available for notifications | Affects communication features |
| A5 | Library has existing ISBN/EAN for books | Affects cataloging workflow |
| A6 | System will be deployed on single-server initially | Affects scalability planning |

#### 2.7.2 External Dependencies

| Dependency | Description | Criticality |
|------------|-------------|-------------|
| D1 | PHP 8.0+ runtime environment | Critical |
| D2 | MySQL 8.0+ database server | Critical |
| D3 | Web server (Apache/Nginx) | Critical |
| D4 | SSL certificate for HTTPS | High |
| D5 | SMTP server for email notifications | High |
| D6 | DNS configuration for domain | Medium |

---

## 3. SPECIFIC REQUIREMENTS

### 3.1 External Interface Requirements

#### 3.1.1 User Interfaces

##### 3.1.1.1 Public OPAC Interface

| Req ID | UI Element | Description | Priority |
|--------|------------|-------------|----------|
| UI-001 | Search Bar | Prominent placement; Auto-suggest; Search by title, author, ISBN, subject | Must Have |
| UI-002 | Advanced Search | Filters: Format, year range, language, location, availability | Must Have |
| UI-003 | Results Display | Grid/List view options; Pagination; Sort by relevance, title, author, date | Must Have |
| UI-004 | Book Detail Page | Cover placeholder, title, author, ISBN, publisher, year, description, availability, location | Must Have |
| UI-005 | Category Browsing | Category navigation; A-Z index; New arrivals; Staff picks | Should Have |
| UI-006 | Responsive Design | Fully functional on mobile, tablet, desktop | Must Have |
| UI-007 | Accessibility | Keyboard navigation; Screen reader compatible; High contrast support | Must Have |

##### 3.1.1.2 Member Portal Interface

| Req ID | UI Element | Description | Priority |
|--------|------------|-------------|----------|
| UI-010 | Member Dashboard | Current loans; Due dates; Reserved items; Fines summary; Account status | Must Have |
| UI-011 | My Loans | Active loans list; Due dates; Renewal options; Quick return reference | Must Have |
| UI-012 | My Reservations | Reserved items; Queue position; Cancellation option | Must Have |
| UI-013 | My Wishlist | Saved books; Add/Remove items; Notification option | Must Have |
| UI-014 | My Profile | Personal information; Password change; Notification preferences | Must Have |
| UI-015 | Loan History | Past borrowing records with dates | Should Have |

##### 3.1.1.3 Admin Dashboard Interface

| Req ID | UI Element | Description | Priority |
|--------|------------|-------------|----------|
| UI-020 | Dashboard Home | Statistics overview; Recent activity; Quick actions; Alerts | Must Have |
| UI-021 | Navigation | Categorized sidebar menu; Collapsible; Breadcrumbs | Must Have |
| UI-022 | Data Tables | Sortable columns; Pagination; Search/filter; Bulk actions | Must Have |
| UI-023 | Forms | Input validation; Auto-save drafts; File upload support | Must Have |
| UI-024 | Charts | Circulation trends; Book distribution; Member activity | Should Have |
| UI-025 | Notifications | Toast messages; Badge counts; Admin alerts | Should Have |

##### 3.1.1.4 Visual Design Specifications

| Element | Specification |
|---------|---------------|
| **Primary Color** | #c41e3a (Oromia Red) |
| **Secondary Color** | #1a1a1a (Oromia Black) |
| **Accent Color** | #f59e0b (Amber) |
| **Background** | #ffffff (White) |
| **Typography (Headings)** | Lora, serif (fallback: Georgia) |
| **Typography (Body)** | Inter, sans-serif (fallback: Segoe UI) |
| **Font Sizes** | Body: 14-16px; Headings: 24-48px |
| **Layout Grid** | 12-column; Max-width: 1280px; Base spacing: 8px |
| **Icons** | Font Awesome 6.4.0 |
| **Border Radius** | 8-16px (rounded corners) |
| **Animations** | Transitions: 0.3s; Hover effects; Scroll animations |
| **Loading States** | Skeleton loaders; Spinner indicators |

#### 3.1.2 Hardware Interfaces

| Interface | Specification | Priority |
|-----------|---------------|----------|
| HI-001 | Barcode Scanner Support | USB HID keyboard emulation; Code 39, Code 128, EAN-13 support | Should Have |
| HI-002 | Label Printer Support | Thermal printers for barcode/label printing | Should Have |
| HI-003 | Receipt Printer Support | 80mm thermal receipt printers | Should Have |
| HI-004 | Card Printer Support | ID card printing with member photos and barcodes | May Have |

#### 3.1.3 Software Interfaces

| Interface | Specification | Priority |
|-----------|---------------|----------|
| SI-001 | Database Interface | MySQL 8.0+ via PDO | Must Have |
| SI-002 | Email Interface | SMTP integration; HTML email support | Must Have |
| SI-003 | PDF Generation | Report and label printing | Should Have |
| SI-004 | Barcode Generation | Code39, Code128, EAN13 | Should Have |
| SI-005 | REST API | JSON endpoints for future integrations | Should Have |

#### 3.1.4 Communication Interfaces

| Interface | Specification | Priority |
|-----------|---------------|----------|
| CI-001 | HTTP/HTTPS | TLS 1.2+ encryption required | Must Have |
| CI-002 | Email Notifications | SMTP with authentication; HTML support | Must Have |
| CI-003 | SMS Gateway | Optional API integration | May Have |
| CI-004 | Webhooks | Event-based notifications | May Have |

---

### 3.2 Functional Requirements

#### 3.2.1 Authentication and Authorization

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| AUTH-001 | System shall provide secure login with email and password | Must Have | Test |
| AUTH-002 | System shall support password hashing with bcrypt algorithm (cost factor 10+) | Must Have | Code Review |
| AUTH-003 | System shall implement session-based authentication with secure cookie settings | Must Have | Security Audit |
| AUTH-004 | System shall provide "Remember Me" functionality with secure remember tokens | Should Have | Test |
| AUTH-005 | System shall implement password reset via email with time-limited tokens | Must Have | Test |
| AUTH-006 | System shall enforce minimum password length of 8 characters | Must Have | Test |
| AUTH-007 | System shall implement role-based access control (RBAC) with configurable roles | Must Have | Test |
| AUTH-008 | System shall prevent brute force attacks by locking accounts after 5 failed attempts for 15 minutes | Should Have | Security Audit |
| AUTH-009 | System shall implement CSRF token protection on all state-changing forms | Must Have | Code Review |
| AUTH-010 | System shall log all authentication events (login, logout, failed attempts) | Must Have | Log Review |
| AUTH-011 | System shall support session timeout after 30 minutes of inactivity | Must Have | Test |
| AUTH-012 | System shall require password confirmation for sensitive operations | Should Have | Test |

#### 3.2.2 Member Management

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| MEM-001 | System shall allow new member registration with required field validation | Must Have | Test |
| MEM-002 | System shall generate unique member card numbers in format: OSTSC-XXXXXX | Must Have | Test |
| MEM-003 | System shall store member details: name, email, phone, address | Must Have | Test |
| MEM-004 | System shall support account statuses: Active, Suspended, Pending | Must Have | Test |
| MEM-005 | System shall allow members to update their own profile information | Must Have | Test |
| MEM-006 | System shall allow members to change their password securely | Must Have | Test |
| MEM-007 | System shall display member borrowing history with pagination | Must Have | Test |
| MEM-008 | System shall allow staff to search and manage member accounts | Must Have | Test |
| MEM-009 | System shall allow staff to suspend or reactivate member accounts with reason | Must Have | Test |
| MEM-010 | System shall generate printable member ID cards with barcodes | Should Have | Test |
| MEM-011 | System shall support configurable membership validity period (default: 1 year) | Should Have | Test |
| MEM-012 | System shall require email verification for new member registration | Should Have | Test |
| MEM-013 | System shall support bulk member import from CSV | May Have | Test |

#### 3.2.3 Catalog Management

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| CAT-001 | System shall allow authorized staff to add new bibliographic records | Must Have | Test |
| CAT-002 | System shall support metadata fields: Title, Author(s), ISBN, Publisher, Publication Year, Edition, Pages, Language, Description, Subject(s), DDC Classification, Cover placeholder | Must Have | Test |
| CAT-003 | System shall support item types: Book, Reference, Journal, Thesis, AV Material, E-resource | Must Have | Test |
| CAT-004 | System shall support multiple copies (items) per bibliographic record | Must Have | Test |
| CAT-005 | System shall generate unique barcodes for each item in format: BKXXXXXX | Must Have | Test |
| CAT-006 | System shall support hierarchical category/classification organization | Must Have | Test |
| CAT-007 | System shall allow editing and deleting catalog records with proper authorization | Must Have | Test |
| CAT-008 | System shall support withdrawal (retirement) of items with reason tracking | Should Have | Test |
| CAT-009 | System shall maintain item location (shelf number) for each copy | Must Have | Test |
| CAT-010 | System shall support authority records for authors and subjects | Should Have | Test |
| CAT-011 | System shall support catalog import from CSV format | Should Have | Test |
| CAT-012 | System shall support barcode/label printing for items | Should Have | Test |
| CAT-013 | System shall allow marking items as "Featured" or "New Arrival" | Should Have | Test |
| CAT-014 | System shall support OPAC visibility control per item | Must Have | Test |
| CAT-015 | System shall track item status: Available, Borrowed, Reserved, Lost, Damaged, Withdrawn | Must Have | Test |
| CAT-016 | System shall support cover image upload or URL reference | Should Have | Test |
| CAT-017 | System shall support Ethiopian Collection flag for local content | Should Have | Test |
| CAT-018 | System shall support Children's Section flag for age-appropriate content | Should Have | Test |

#### 3.2.4 Circulation Management

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| CIR-001 | System shall support book checkout with member and item validation | Must Have | Test |
| CIR-002 | System shall automatically calculate due dates based on configurable circulation rules | Must Have | Test |
| CIR-003 | System shall support book return processing with date recording | Must Have | Test |
| CIR-004 | System shall support loan renewal with configurable maximum renewals (default: 2) | Must Have | Test |
| CIR-005 | System shall prevent checkout if member exceeds borrowing limit (default: 5 books) | Must Have | Test |
| CIR-006 | System shall prevent checkout if member has unpaid fines exceeding threshold | Should Have | Test |
| CIR-007 | System shall support hold/reservation of unavailable items with queue management | Should Have | Test |
| CIR-008 | System shall send due date reminder notifications (1 day before due) | Should Have | Test |
| CIR-009 | System shall calculate overdue fines automatically (configurable rate, default: 5.00 ETB/day) | Must Have | Test |
| CIR-010 | System shall allow staff to waive fines with authorization and reason | Should Have | Test |
| CIR-011 | System shall generate printable receipts for checkout and return transactions | Should Have | Test |
| CIR-012 | System shall generate overdue notices/slips for overdue items | Should Have | Test |
| CIR-013 | System shall support lost item reporting and replacement billing | Should Have | Test |
| CIR-014 | System shall maintain complete, immutable loan history | Must Have | Test |
| CIR-015 | System shall configure circulation rules: loan period, limits, fines | Must Have | Test |
| CIR-016 | System shall prevent double checkout of same item | Must Have | Test |
| CIR-017 | System shall display overdue items prominently in admin dashboard | Should Have | Test |
| CIR-018 | System shall support quick checkout via barcode number entry | Should Have | Test |

#### 3.2.5 Online Public Access Catalog (OPAC)

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| OPAC-001 | System shall provide a quick search box on the homepage | Must Have | Test |
| OPAC-002 | System shall support keyword search across title, author, ISBN, subject, classification | Must Have | Test |
| OPAC-003 | System shall support advanced search with filters: category, language, item type, availability | Must Have | Test |
| OPAC-004 | System shall display search results with pagination (default: 12 per page) | Must Have | Test |
| OPAC-005 | System shall provide sorting options: relevance, title A-Z, author A-Z, year (newest/oldest) | Should Have | Test |
| OPAC-006 | System shall display item availability status (available copies / total copies) | Must Have | Test |
| OPAC-007 | System shall display detailed item information on dedicated detail page | Must Have | Test |
| OPAC-008 | System shall allow browsing by category/subject | Must Have | Test |
| OPAC-009 | System shall display new arrivals section (configurable limit, default: 10) | Should Have | Test |
| OPAC-010 | System shall display staff picks/recommendations | Should Have | Test |
| OPAC-011 | System shall show item location (shelf number) on detail page | Must Have | Test |
| OPAC-012 | System shall be fully responsive for mobile devices | Must Have | Test |
| OPAC-013 | System shall support A-Z browsing index | Should Have | Test |
| OPAC-014 | System shall provide "Related Items" based on category | Should Have | Test |
| OPAC-015 | System shall support saved searches for registered users | May Have | Test |
| OPAC-016 | System shall display circulation rules publicly | Should Have | Test |

#### 3.2.6 Room Reservation System

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| ROOM-001 | System shall manage study room inventory with details | Must Have | Test |
| ROOM-002 | System shall store room details: name, number, floor, capacity, description | Must Have | Test |
| ROOM-003 | System shall allow registered members to reserve rooms | Must Have | Test |
| ROOM-004 | System shall prevent double-booking of same time slot | Must Have | Test |
| ROOM-005 | System shall support time slot based reservations with start/end times | Must Have | Test |
| ROOM-006 | System shall allow members to cancel their own reservations | Must Have | Test |
| ROOM-007 | System shall display room availability calendar (date-based) | Should Have | Test |
| ROOM-008 | System shall allow staff to approve/reject pending reservations | Should Have | Test |
| ROOM-009 | System shall support reservation statuses: Pending, Approved, Cancelled | Should Have | Test |
| ROOM-010 | System shall limit maximum reservation duration per day (configurable, default: 4 hours) | Should Have | Test |
| ROOM-011 | System shall allow staff to manage all reservations | Must Have | Test |
| ROOM-012 | System shall store reservation purpose (optional field) | Should Have | Test |

#### 3.2.7 Event Management

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| EVT-001 | System shall allow staff to create library events | Must Have | Test |
| EVT-002 | System shall store event details: title, description, date, time, location, organizer | Must Have | Test |
| EVT-003 | System shall allow member event registration | Should Have | Test |
| EVT-004 | System shall manage event capacity limits with waitlist | Should Have | Test |
| EVT-005 | System shall display upcoming events on public pages | Must Have | Test |
| EVT-006 | System shall allow event filtering by date/month | Should Have | Test |
| EVT-007 | System shall allow staff to view event registrations | Should Have | Test |
| EVT-008 | System shall send event reminders to registered members | Should Have | Test |
| EVT-009 | System shall support event status: Upcoming, Completed, Cancelled | Should Have | Test |
| EVT-010 | System shall display past events archive | Should Have | Test |

#### 3.2.8 Digital Collections and E-Resources

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| DIG-001 | System shall manage e-resource links: e-books, e-journals, databases | Must Have | Test |
| DIG-002 | System shall store resource metadata: title, type, URL, publisher, access type | Must Have | Test |
| DIG-003 | System shall support access types: Open, Restricted, Subscription | Should Have | Test |
| DIG-004 | System shall maintain digital collection repository with metadata | Should Have | Test |
| DIG-005 | System shall display digital resources on public page | Must Have | Test |
| DIG-006 | System shall support collection types: Thesis, Journal, Multimedia | Should Have | Test |
| DIG-007 | System shall allow authorized staff to add/edit digital resources | Must Have | Test |
| DIG-008 | System shall display eresource description and access instructions | Should Have | Test |

#### 3.2.9 Communication and Notifications

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| COM-001 | System shall send welcome email to new members upon registration | Should Have | Test |
| COM-002 | System shall send due date reminder emails (1 day before) | Should Have | Test |
| COM-003 | System shall send overdue notification emails (on due date + configurable grace period) | Should Have | Test |
| COM-004 | System shall send hold available notification when reserved item is returned | Should Have | Test |
| COM-005 | System shall provide in-app notification system with read/unread status | Must Have | Test |
| COM-006 | System shall allow staff to create and publish system-wide announcements | Should Have | Test |
| COM-007 | System shall handle member feedback/complaints with status tracking | Should Have | Test |
| COM-008 | System shall provide newsletter subscription/unsubscription functionality | Should Have | Test |
| COM-009 | System shall provide public contact form with captcha | Must Have | Test |
| COM-010 | System shall log all outgoing notifications for audit | Should Have | Test |
| COM-011 | System shall allow staff to view and respond to contact messages | Must Have | Test |

#### 3.2.10 Reporting and Analytics

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| RPT-001 | System shall generate circulation statistics (total loans, active, overdue) | Must Have | Test |
| RPT-002 | System shall display most borrowed books (top 10) | Should Have | Test |
| RPT-003 | System shall display most active members (top 10) | Should Have | Test |
| RPT-004 | System shall show monthly/yearly loan trends with charts | Should Have | Test |
| RPT-005 | System shall display books by category distribution | Should Have | Test |
| RPT-006 | System shall show overdue statistics and trends | Should Have | Test |
| RPT-007 | System shall display visual charts/graphs (bar, line, pie) | Should Have | Test |
| RPT-008 | System shall support data export to CSV format | Should Have | Test |
| RPT-009 | System shall support report printing | Should Have | Test |
| RPT-010 | System shall provide recent activity log | Should Have | Test |
| RPT-011 | System shall support date range filtering for all reports | Should Have | Test |
| RPT-012 | System shall display pending fines total | Should Have | Test |

#### 3.2.11 System Administration

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| ADM-001 | System shall provide centralized settings management interface | Must Have | Test |
| ADM-002 | System shall support full database backup with download | Must Have | Test |
| ADM-003 | System shall support database restore from backup file | Must Have | Test |
| ADM-004 | System shall support data import from CSV | Should Have | Test |
| ADM-005 | System shall support data export to CSV | Should Have | Test |
| ADM-006 | System shall maintain audit log of all significant operations | Must Have | Test |
| ADM-007 | System shall provide system health diagnostics | Should Have | Test |
| ADM-008 | System shall allow user activity tracking | Should Have | Test |
| ADM-009 | System shall support configurable library information (name, address, phone, email) | Must Have | Test |
| ADM-010 | System shall support configurable opening hours | Should Have | Test |
| ADM-011 | System shall display welcome message on homepage | Should Have | Test |
| ADM-012 | System shall support circulation rule configuration | Must Have | Test |

#### 3.2.12 Wishlist and Favorites

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| WIS-001 | System shall allow registered members to add books to wishlist | Must Have | Test |
| WIS-002 | System shall allow members to view and manage their wishlist | Must Have | Test |
| WIS-003 | System shall allow members to remove items from wishlist | Must Have | Test |
| WIS-004 | System shall prevent duplicate wishlist entries | Must Have | Test |
| WIS-005 | System shall notify members when wishlist items become available | Should Have | Test |

#### 3.2.13 Acquisitions Management

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| ACQ-001 | System shall allow staff to record acquisition requests | Should Have | Test |
| ACQ-002 | System shall track request status: Pending, Ordered, Received | Should Have | Test |
| ACQ-003 | System shall allow budget/cost tracking per request | Should Have | Test |
| ACQ-004 | System shall support recording of suggested_by member | Should Have | Test |
| ACQ-005 | System shall allow staff notes per request | Should Have | Test |

#### 3.2.14 Circulation Rules Management

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| CR-001 | System shall allow staff to manage circulation rules | Must Have | Test |
| CR-002 | System shall store rules with number, title, and description | Must Have | Test |
| CR-003 | System shall allow enabling/disabling rules | Should Have | Test |
| CR-004 | System shall display rules publicly on circulation rules page | Should Have | Test |
| CR-005 | Default rules shall include: Guarantee letter required, timely return, good condition, no food/drinks, page care, etc. | Must Have | Review |

---

### 3.3 Performance Requirements

| Req ID | Requirement | Target | Priority |
|--------|-------------|--------|----------|
| PERF-001 | Page load time for OPAC pages | < 3 seconds | Must Have |
| PERF-002 | Page load time for Admin pages | < 5 seconds | Should Have |
| PERF-003 | Search response time | < 2 seconds | Must Have |
| PERF-004 | Checkout transaction processing time | < 1 second | Must Have |
| PERF-005 | Concurrent users support | 50+ simultaneous users | Should Have |
| PERF-006 | Database query response time | < 500ms for standard queries | Must Have |
| PERF-007 | System availability/uptime | 99.5% during operating hours | Should Have |
| PERF-008 | Recovery Time Objective (RTO) | < 4 hours | Should Have |
| PERF-009 | Recovery Point Objective (RPO) | < 1 hour | Should Have |
| PERF-010 | Memory usage under normal load | < 70% of available RAM | Should Have |
| PERF-011 | Support minimum catalog size | 100,000 bibliographic records | Should Have |
| PERF-012 | Support minimum members | 10,000 registered members | Should Have |

---

### 3.4 Security Requirements

| Req ID | Requirement | Priority | Verification |
|--------|-------------|----------|--------------|
| SEC-001 | All communications via HTTPS (TLS 1.2+) | Must Have | Security Audit |
| SEC-002 | Password hashing with bcrypt (cost factor 10+) | Must Have | Code Review |
| SEC-003 | SQL injection prevention via prepared statements | Must Have | Code Review |
| SEC-004 | XSS prevention via output encoding (htmlspecialchars) | Must Have | Code Review |
| SEC-005 | CSRF token protection on all forms | Must Have | Test |
| SEC-006 | Session timeout after 30 minutes inactivity | Must Have | Test |
| SEC-007 | Secure session cookies (HttpOnly, Secure, SameSite) | Must Have | Security Audit |
| SEC-008 | Role-based access control enforcement on all pages | Must Have | Test |
| SEC-009 | Input validation on all user inputs (server-side) | Must Have | Code Review |
| SEC-010 | Comprehensive audit logging of sensitive operations | Must Have | Log Review |
| SEC-011 | Regular security updates and patching policy | Must Have | Policy Review |
| SEC-012 | Rate limiting on login attempts | Should Have | Test |
| SEC-013 | Secure file upload validation | Should Have | Code Review |
| SEC-014 | Content Security Policy headers | Should Have | Security Audit |
| SEC-015 | Database credentials stored securely (not in code) | Must Have | Code Review |
| SEC-016 | Error messages should not expose system details | Must Have | Test |

---

### 3.5 Software Quality Attributes

#### 3.5.1 Reliability

| Attribute | Requirement | Metric |
|-----------|-------------|--------|
| Mean Time Between Failures (MTBF) | > 2000 hours | Calculation |
| Error rate | < 0.1% of transactions | Monitoring |
| Data integrity | 100% accuracy in transactions | Validation |
| Backup integrity | Verified restore capability monthly | Test |

#### 3.5.2 Maintainability

| Attribute | Requirement |
|-----------|-------------|
| Code documentation | Inline comments for complex logic |
| Modular architecture | Separate modules with defined interfaces |
| Configuration management | Database-driven settings (no hardcoding) |
| Version control compatibility | Git-compatible repository structure |

#### 3.5.3 Usability

| Attribute | Requirement |
|-----------|-------------|
| Learning curve | Basic features usable within 1 hour |
| Navigation | Intuitive menu structure with breadcrumbs |
| Help system | Context-sensitive help available |
| Error messages | Clear, user-friendly, actionable messages |
| Language | English primary; extensible for multilingual |

#### 3.5.4 Portability

| Attribute | Requirement |
|-----------|-------------|
| Browser compatibility | Chrome, Firefox, Safari, Edge (latest 2 versions) |
| Operating system | Linux, Windows Server compatible |
| Database portability | Compatible with MySQL/MariaDB |
| Responsive design | Desktop, tablet, mobile optimization |

#### 3.5.5 Scalability

| Attribute | Requirement |
|-----------|-------------|
| User capacity | Support 10,000+ registered members |
| Catalog capacity | Support 100,000+ bibliographic records |
| Transaction capacity | Handle 1,000+ daily transactions |
| Growth path | Vertical scaling (hardware upgrade) |

---

### 3.6 Database Requirements

#### 3.6.1 Database Schema Overview

The system shall implement the following core tables with relationships as defined:

| Table Name | Primary Purpose | Key Fields |
|------------|---------------|------------|
| `users` | Member and staff accounts | id, name, email, password, role, phone, card_number, status |
| `categories` | Book classification | id, name, description, parent_id |
| `books` | Bibliographic records | id, title, author, isbn, publisher, year, language, classification, item_type, category_id, opac_visible, is_featured, is_new_arrival |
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
| `contact_messages` | Contact form submissions | id, name, email, subject, message, status |
| `newsletter` | Newsletter subscribers | id, email, status |
| `eresources` | Digital resource links | id, title, resource_type, url, publisher, access_type |
| `digital_collections` | Digital repository | id, title, description, collection_type, author_name, year, access_type, status |
| `circulation_rules` | Loan policies | id, rule_number, title, description, is_active |
| `announcements` | System notices | id, title, content, type, is_published, start_date, end_date |
| `notifications` | User alerts | id, user_id, title, message, type, is_read |
| `settings` | Configuration | id, setting_key, setting_value |
| `audit_log` | Activity tracking | id, user_id, action, table_name, record_id, details, ip_address, created_at |
| `authorities` | Authority records | id, type, name, use_count |
| `acquisitions` | Purchase requests | id, title, author, isbn, publisher, suggested_by, status, cost, notes |
| `notices` | Member notices | id, title, content, notice_type, sent_to, is_sent |

#### 3.6.2 Database Conventions

| Convention | Standard |
|------------|----------|
| Naming Convention | snake_case for tables and columns |
| Primary Keys | `id` (INT, AUTO_INCREMENT) |
| Foreign Keys | `{table}_id` naming convention |
| Timestamps | `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP |
| Indexes | Index on frequently queried columns |
| Character Set | utf8mb4_unicode_ci |
| Storage Engine | InnoDB (supports transactions) |

#### 3.6.3 Data Integrity Requirements

| Requirement | Description |
|-------------|-------------|
| Referential Integrity | Foreign keys with appropriate ON DELETE/UPDATE actions |
| Unique Constraints | Email (users), barcode (items), card_number (users) |
| Not Null Constraints | Required fields properly enforced |
| Default Values | Appropriate defaults for optional fields |

---

### 3.7 API Requirements (Future Integration)

#### 3.7.1 REST API Endpoints (Planned)

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/v1/search` | GET | Search catalog |
| `/api/v1/books` | GET/POST | List/Create books |
| `/api/v1/books/{id}` | GET/PUT/DELETE | Book operations |
| `/api/v1/loans` | GET/POST | List/Create loans |
| `/api/v1/loans/{id}` | GET/PUT | Loan operations |
| `/api/v1/members` | GET/POST | List/Create members |
| `/api/v1/members/{id}` | GET/PUT | Member operations |
| `/api/v1/auth/login` | POST | User authentication |
| `/api/v1/auth/logout` | POST | Session termination |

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

---

## 4. SUPPORTING INFORMATION

### 4.1 Library Information

**Institution:** Oromia Science and Technology Authority (OSTA)  
**Library Name:** Oromia Science Cafe (OSTSC) Library  
**Location:** Finfine, Oromia Region, Ethiopia  
**Mission:** To provide comprehensive information services supporting education, research, and innovation in science and technology for the Oromia region through the Science Cafe Library.

### 4.2 Document Author Information

**Author:** Dereja Bidira  
**Position:** Technology Incubation Center Coordinator  
**Organization:** Oromia Science and Technology Authority  
**Qualifications:**
- Bachelor's Degree in Computer Science / Information Technology
- 5+ years experience in ICT project management
- Specialized training in library information systems

### 4.3 Compliance and Standards

The system shall comply with the following standards and regulations:

| Standard | Description | Requirement Level |
|----------|-------------|-------------------|
| IEEE 830-1998 | Software Requirements Specification standard | Must Follow |
| WCAG 2.1 Level AA | Web accessibility guidelines | Must Comply |
| OWASP Top 10 | Application security guidelines | Must Follow |
| ISO/IEC 25010 | Software quality requirements | Should Follow |
| GDPR Principles | Data protection principles | Should Follow |

### 4.4 Risk Assessment

| Risk | Likelihood | Impact | Mitigation |
|------|------------|--------|------------|
| Budget overrun | Medium | High | Clear scope; phased development |
| Resource constraints | Medium | Medium | Prioritized requirements; agile approach |
| Technology changes | Low | Medium | Standard technologies; modular design |
| User adoption | Medium | High | Training; change management |
| Data migration issues | Low | High | Careful planning; testing |

---

## 5. APPENDICES

### Appendix A: Complete Database Schema (DDL)

```sql
-- =====================================================
-- OSTSC Digital Library Management System
-- Database Schema Definition
-- Version: 1.0
-- Date: March 19, 2026
-- =====================================================

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    phone VARCHAR(20),
    card_number VARCHAR(50) UNIQUE,
    status ENUM('active', 'suspended', 'pending') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_card_number (card_number),
    INDEX idx_status (status),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    parent_id INT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_parent (parent_id),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Books Table
CREATE TABLE IF NOT EXISTS books (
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
    classification VARCHAR(100),
    item_type ENUM('book', 'reference', 'journal', 'thesis', 'av', 'ebook') DEFAULT 'book',
    category_id INT,
    withdrawn TINYINT(1) DEFAULT 0,
    opac_visible TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    is_new_arrival TINYINT(1) DEFAULT 0,
    children_section TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_title (title(255)),
    INDEX idx_author (author),
    INDEX idx_isbn (isbn),
    INDEX idx_category (category_id),
    INDEX idx_opac_visible (opac_visible),
    INDEX idx_withdrawn (withdrawn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Items Table (Physical Copies)
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    barcode VARCHAR(100) UNIQUE NOT NULL,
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

-- Loans Table
CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    user_id INT NOT NULL,
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    renewal_count INT DEFAULT 0,
    status ENUM('active', 'returned', 'overdue') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_user (user_id),
    INDEX idx_item (item_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status (status),
    INDEX idx_loan_date (loan_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fines Table
CREATE TABLE IF NOT EXISTS fines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    loan_id INT,
    amount DECIMAL(10,2) NOT NULL,
    reason VARCHAR(255),
    status ENUM('pending', 'paid', 'waived') DEFAULT 'pending',
    paid_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_loan (loan_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rooms Table
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    room_number VARCHAR(20),
    floor VARCHAR(20),
    capacity INT DEFAULT 2,
    description TEXT,
    status ENUM('active', 'maintenance') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Room Reservations Table
CREATE TABLE IF NOT EXISTS room_reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    reservation_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    purpose TEXT,
    status ENUM('pending', 'approved', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_room (room_id),
    INDEX idx_user (user_id),
    INDEX idx_date (reservation_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Events Table
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    location VARCHAR(255),
    organizer VARCHAR(255),
    max_participants INT,
    status ENUM('upcoming', 'completed', 'cancelled') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_event_date (event_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Event Registrations Table
CREATE TABLE IF NOT EXISTS event_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('registered', 'attended', 'cancelled') DEFAULT 'registered',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (event_id, user_id),
    INDEX idx_event (event_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Feedback Table
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    name VARCHAR(255),
    email VARCHAR(255),
    message_type ENUM('feedback', 'complaint') DEFAULT 'feedback',
    rating INT,
    message TEXT NOT NULL,
    admin_response TEXT,
    status ENUM('pending', 'reviewed', 'responded') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact Messages Table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Newsletter Table
CREATE TABLE IF NOT EXISTS newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    status ENUM('active', 'unsubscribed') DEFAULT 'active',
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wishlists Table
CREATE TABLE IF NOT EXISTS wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, book_id),
    INDEX idx_user (user_id),
    INDEX idx_book (book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff Picks Table
CREATE TABLE IF NOT EXISTS staff_picks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    staff_name VARCHAR(255),
    recommendation TEXT,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    INDEX idx_book (book_id),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Circulation Rules Table
CREATE TABLE IF NOT EXISTS circulation_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rule_number INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rule_number (rule_number),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- E-Resources Table
CREATE TABLE IF NOT EXISTS eresources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    resource_type ENUM('ebook', 'ejournal', 'database') NOT NULL,
    url VARCHAR(500),
    description TEXT,
    publisher VARCHAR(255),
    access_type ENUM('open', 'restricted', 'subscription') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type (resource_type),
    INDEX idx_access (access_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings Table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'overdue', 'reservation', 'system') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcements Table
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('info', 'event', 'holiday') DEFAULT 'info',
    is_published TINYINT(1) DEFAULT 0,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_published (is_published),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Authorities Table
CREATE TABLE IF NOT EXISTS authorities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('author', 'subject') NOT NULL,
    name VARCHAR(255) NOT NULL,
    use_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_name (name),
    INDEX idx_use_count (use_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Acquisitions Table
CREATE TABLE IF NOT EXISTS acquisitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    author VARCHAR(255),
    isbn VARCHAR(20),
    publisher VARCHAR(255),
    suggested_by INT,
    status ENUM('pending', 'ordered', 'received') DEFAULT 'pending',
    cost DECIMAL(10,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (suggested_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_suggested_by (suggested_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Digital Collections Table
CREATE TABLE IF NOT EXISTS digital_collections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    description TEXT,
    collection_type ENUM('thesis', 'journal', 'multimedia') DEFAULT 'thesis',
    author_name VARCHAR(255),
    year INT,
    access_type ENUM('open', 'restricted') DEFAULT 'open',
    status ENUM('published', 'archived') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (collection_type),
    INDEX idx_status (status),
    INDEX idx_access (access_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notices Table
CREATE TABLE IF NOT EXISTS notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    notice_type ENUM('overdue', 'news', 'system') DEFAULT 'news',
    sent_to ENUM('all', 'member') DEFAULT 'all',
    is_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (notice_type),
    INDEX idx_sent (is_sent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Log Table
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(100),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_table (table_name),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Appendix B: Default Circulation Rules

| Rule # | Title | Description |
|--------|-------|-------------|
| 1 | Guarantee Letter Required | A guarantee letter is required for book borrowing. |
| 2 | Timely Return | Members should return borrowed books timely. |
| 3 | Good Condition | Members should return books in good condition. |
| 4 | Renewal Notice | Notify library ahead of time for renewals. |
| 5 | No Food/Drinks | Avoid food and drinks while reading. |
| 6 | Page Care | Don't unfold pages of books. |
| 7 | Book Integrity | Do not dismantle books. |
| 8 | Page Count Verification | Library registers page count before/after. |
| 9 | Reading Location | Do not read books in inappropriate places. |
| 10 | No Writing on Books | Don't write or highlight on books. |
| 11 | No Transfer | Don't pass books to third parties. |
| 12 | Keep Book Jacket | Removing book jackets is forbidden. |
| 13 | Alert Reading | Don't borrow unless you're alert enough to read. |
| 14 | Personal Care | Keep borrowed books safe. |
| 15 | Lost/Damaged Replacement | Pay current market price for lost/damaged books. |

### Appendix C: Default Settings

| Setting Key | Default Value |
|-------------|---------------|
| library_name | Oromia Science and Technology Science Cafe (OSTSC) |
| library_address | Finfine, Oromia Region, Ethiopia |
| library_phone | +251 924 936 988 |
| library_email | admin@ostsc.org.et |
| opening_hours_weekday | 8:00 AM - 8:00 PM |
| opening_hours_saturday | 9:00 AM - 6:00 PM |
| opening_hours_sunday | Closed |
| loan_duration_days | 14 |
| max_books_per_member | 5 |
| max_renewal_count | 2 |
| overdue_fine_per_day | 5.00 |
| membership_duration_years | 1 |
| email_notifications | 1 |
| sms_notifications | 0 |
| newsletter_enabled | 1 |
| welcome_message | Welcome to OSTSC Library! |

### Appendix D: Default Categories

| Category Name | Description |
|---------------|-------------|
| All Books | Complete book collection |
| Elementary and High School Text Books | Educational textbooks for K-12 |
| Computer Science | Computing and IT resources |
| Philosophy and Psychology | Philosophy, ethics, and psychology |
| Religion | Religious and spiritual texts |
| Social Sciences | Sociology, economics, politics |
| Languages | Language learning resources |
| Natural Science | Biology, chemistry, physics |
| Literature | Fiction, poetry, drama |
| History and Geography | Historical and geographical studies |
| Technology | Engineering and applied sciences |
| Art and Creation | Visual arts and creative works |
| Ethiopian Collection | Ethiopian and Eritrean heritage |
| Reference | Dictionaries, encyclopedias, atlases |

### Appendix E: Glossary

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
| **OPAC** | Online Public Access Catalog - public search interface |
| **Overdue** | Item not returned by due date |
| **Renewal** | Extension of loan period |
| **Shelf Location** | Physical location of item in library |
| **Staff Pick** | Book recommended by library staff |
| **Withdrawal** | Removal of item from active collection |

---

## DOCUMENT END

---

**© 2026 Oromia Science and Technology Authority (OSTA) - Science Cafe Library**  
**All Rights Reserved**

---

*This document contains confidential information intended solely for the use of the Oromia Science and Technology Authority, Technology Capacity Building Directorate, and authorized bidders. Reproduction, distribution, or use without explicit written consent is prohibited.*
