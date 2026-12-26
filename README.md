# 🇳🇵 NEC PREP

<div align="center">

<img width="100%" src="https://capsule-render.vercel.app/api?type=waving&color=0:65101E,50:861426,100:A51F2D&height=230&section=header&text=NEC%20PREP&fontSize=68&fontColor=FBF3E5&fontAlignY=38&animation=fadeIn&desc=Nepal%20Engineering%20Council%20Licence%20Examination%20Preparation%20Portal&descAlignY=60&descSize=14" />

<img src="https://readme-typing-svg.demolab.com?font=Inter&weight=600&size=21&duration=3000&pause=1000&color=861426&center=true&vCenter=true&width=750&lines=Prepare+with+Knowledge.;Practice+with+Confidence.;Achieve+with+Excellence.;Your+NEC+Licence+Preparation+Starts+Here." alt="NEC PREP Animated Tagline"/>

<br/>

<a href="https://www.php.net/">
<img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4"/>
</a>
<a href="https://www.mysql.com/">
<img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL"/>
</a>
<img src="https://img.shields.io/badge/Architecture-MVC-861426?style=for-the-badge" alt="MVC"/>
<img src="https://img.shields.io/badge/Database-PDO-D5AA43?style=for-the-badge" alt="PDO"/>
<img src="https://img.shields.io/badge/Hosting-Shared%20Hosting-65101E?style=for-the-badge" alt="Shared Hosting"/>

<br/><br/>

**A smarter, structured and secure approach to engineering licence examination preparation.**

</div>

---

## 📖 About NEC PREP

**NEC PREP (Nepal Engineering Council Licence Examination Preparation Portal)** is a comprehensive, full-stack web-based examination preparation platform designed specifically for engineering graduates preparing for the Nepal Engineering Council Licence Examination.

The platform provides an integrated learning and assessment environment where administrators can manage students, organize the official syllabus, publish learning materials, maintain a structured question bank, configure examination blueprints, and analyze student performance.

Students can access learning resources, practice topic-wise questions, participate in simulated examinations, monitor their progress, and review detailed examination results.

Built using **PHP 8.4, MySQL 8 / MariaDB, PHP MVC architecture, and PDO**, NEC PREP is designed to operate on affordable shared hosting environments such as InfinityFree.

### 🎯 Project Vision

To make engineering licence examination preparation more accessible, structured, reliable, and effective through a centralized digital learning and assessment platform.

### Core Principles

| Principle | Description |
|---|---|
| Accuracy | No fabricated official syllabus or examination content |
| Accessibility | Lightweight application compatible with shared hosting |
| Security | Secure authentication, authorization, and examination handling |
| Reliability | Server-authoritative examination logic |
| Maintainability | Modular MVC architecture |
| Affordability | No expensive server infrastructure or background services required |

---

## ✨ Platform Features

### 🔐 01. Authentication & Access Control

A secure authentication system with separate access for administrators and students.

- Separate administrator and student login.
- Backend-controlled role-based redirection.
- One-time administrator initialization through `/setup`.
- Secure password hashing and verification.
- Session regeneration after authentication.
- Idle and absolute session timeouts.
- Login rate limiting.
- CSRF protection.
- Authentication and administrative audit logging.
- Role-based middleware for administrative routes.

### 👨‍🎓 02. Student Management

A centralized student management system.

- Create and manage student accounts.
- Automatically generated usernames.
- Secure initial password generation.
- Mandatory password change on first login.
- Reset student passwords.
- Activate and deactivate student accounts.
- Student profile management.
- Student activity and examination history.

### 📚 03. Hierarchical Syllabus Management

A structured syllabus system following a hierarchical content model.

```text
Chapter
   └── Unit
        └── Topic
             └── Subtopic
```

Features:

- Create, edit, and organize syllabus components.
- Publish and unpublish syllabus content.
- Reorder chapters, units, and topics.
- Archive content with dependency protection.
- Organize learning materials according to official NEC documentation.

> **Official syllabus policy:** No fabricated NEC syllabus content is bundled with the application. Administrators must enter the syllabus using the appropriate official NEC documentation.

### 📝 04. Digital Learning Resources & Notes

A centralized learning resource library supporting multiple formats.

| Resource Type | Supported Formats |
|---|---|
| External Resources | Google Drive, Dropbox, OneDrive, HTTPS |
| Documents | PDF, DOC, DOCX |
| Images | JPG, JPEG, PNG |
| Written Notes | Sanitized rich HTML content |

Additional capabilities:

- Upload and manage learning materials.
- PHP-mediated file downloads.
- MIME type and extension validation.
- File size restrictions.
- Rich-text notes with HTML whitelist sanitization.
- Student notes library.
- Search and filtering.
- Pagination.

### 🧠 05. Comprehensive Question Bank

A centralized multiple-choice question management system.

**Question management**

- Single-answer MCQ questions.
- Configurable marks.
- Negative marking.
- Difficulty classification.
- Detailed answer explanations.
- Question images.
- Publish and archive functionality.

**Bulk question management**

- CSV import.
- XLSX import.
- Import validation and error reporting.
- Duplicate question detection.
- Preview before insertion.
- Transactional database insertion.

### 📊 06. Examination Blueprint Management

Flexible examination configuration through four blueprint types.

| Blueprint | Description |
|---|---|
| Unit Test | Assessment based on a specific unit |
| Chapter Test | Assessment covering selected chapters |
| Mock Examination | Full-length simulated examination |
| Custom Examination | Administrator-defined question distribution |

Advanced capabilities:

- Chapter, unit, and topic-wise distribution.
- Configurable difficulty percentages.
- Largest-remainder allocation algorithm.
- Question bank availability analysis.
- Publication blocking when sufficient questions are unavailable.
- Immutable blueprint versioning.
- Blueprint duplication.
- Blueprint archiving.

### ⏱️ 07. Advanced Examination Engine

A server-authoritative examination engine designed for reliable and consistent assessment.

**Question management and randomization**

- Per-attempt question snapshots.
- Seeded question randomization.
- Seeded answer-option randomization.
- Previous-attempt question exclusion.
- Recent-question avoidance.
- Explicit fallback strategies when question availability is limited.

**Examination interface**

- Server-authoritative examination timer.
- Automatic answer saving.
- Previous and next question navigation.
- Question palette.
- Examination status indicators.
- Automatic examination finalization after the deadline.

**Question palette**

| Status | Meaning |
|---|---|
| Not Visited | Question has not been opened |
| Answered | Answer has been selected |
| Not Answered | Question visited without an answer |
| Marked | Question marked for review |
| Answered + Marked | Answered and marked for review |

**Browser monitoring**

- Fullscreen exit detection.
- Browser tab visibility monitoring.
- Window blur detection.
- Configurable examination violation tracking.

> Examination integrity is enforced primarily through server-side validation. Browser monitoring provides supplementary signals and cannot guarantee prevention of all client-side manipulation.

### 🏆 08. Results & Performance Evaluation

- Server-side examination scoring.
- Positive and negative marking.
- Configurable pass criteria.
- Chapter-wise performance breakdown.
- Detailed answer review.
- Explanation visibility controlled by publication settings.
- Historical examination records.
- Individual student performance analysis.

### 📈 09. Analytics & Reporting

**Administrator analytics**

- Total registered students.
- Active and inactive students.
- Examination participation.
- Chapter-wise performance.
- Question usage statistics.
- Unused question identification.
- Difficulty distribution.
- Filtered analytical reports.
- CSV data export.

**Student analytics**

- Examination history.
- Performance trends.
- Chapter-wise progress.
- Score analysis.
- Visual performance charts using Chart.js.

---

## 🛠️ Technology Stack

NEC PREP uses a lightweight and shared-hosting-compatible technology stack.

| Layer | Technology |
|---|---|
| Backend | PHP 8.4 |
| Architecture | PHP MVC |
| Database | MySQL 8 / MariaDB 10.4+ |
| Database Access | PDO |
| Frontend | HTML5, CSS3, JavaScript |
| UI System | Custom Bootstrap-style design system |
| Charts | Chart.js |
| Data Import | CSV, XLSX |
| Authentication | PHP Sessions |
| Security | CSRF, RBAC, Prepared Statements |
| Web Server | Apache |
| Local Environment | XAMPP |
| Production Hosting | InfinityFree |

### Production Compatibility

The production application does not require:

- Node.js or npm.
- SSH access.
- Cron jobs.
- WebSockets.
- Background workers.
- Persistent command-line processes.

This makes NEC PREP suitable for affordable PHP shared hosting environments.

---

## 🎨 Design System & Visual Identity

NEC PREP follows a professional institutional design language inspired by Nepalese heritage.

### Brand Color Palette

| Color | Hex Code | Purpose |
|---|---|---|
| Institutional Maroon | `#861426` | Primary branding |
| Deep Maroon | `#65101E` | Navigation and emphasis |
| Accent Maroon | `#A51F2D` | Interactive elements |
| Warm Cream | `#FBF3E5` | Main background |
| Warm White | `#FFFDF8` | Cards and content surfaces |
| Antique Gold | `#D5AA43` | Decorative highlights |
| Dark Brown | Theme-defined | Primary text |

### Visual Characteristics

- Original SVG emblem featuring a book, gear, and Himalayan silhouette.
- Mithila-inspired decorative patterns.
- Subtle decorative borders and corner ornaments.
- Playfair Display typography for headings.
- Inter typography for body content.
- Responsive layouts.
- Consistent component styling.
- System-font fallbacks for improved accessibility.

**Examination interface principle:** The examination screen intentionally avoids decorative elements to minimize distractions and maintain focus.

---

## 🏗️ Application Architecture

NEC PREP follows the **Model-View-Controller (MVC)** architectural pattern with a modular service-oriented application structure.

### Project Structure

```text
NEC-PREP/
│
├── app/
│   ├── Controllers/
│   │   ├── Admin/
│   │   └── Student/
│   │
│   ├── Models/
│   ├── Services/
│   ├── Core/
│   ├── Middleware/
│   ├── Validators/
│   └── Helpers/
│
├── config/
│   ├── app.php
│   └── database.php
│
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── migrations/
│
├── assets/
│   ├── css/
│   ├── js/
│   ├── images/
│   └── icons/
│
├── views/
│   ├── layouts/
│   ├── public/
│   ├── auth/
│   ├── admin/
│   ├── student/
│   ├── exam/
│   └── errors/
│
├── routes/
│   └── web.php
│
├── storage/
│   ├── uploads/
│   │   ├── notes/
│   │   ├── images/
│   │   └── questions/
│   └── logs/
│
├── tests/
│   └── smoke.php
│
├── index.php
├── .htaccess
├── .env.example
├── DEPLOYMENT.md
├── DATABASE_SETUP.md
├── TESTING.md
└── README.md
```

### Architecture Responsibilities

| Component | Responsibility |
|---|---|
| Controllers | Handle HTTP requests and workflows |
| Models | Manage database operations |
| Services | Implement business logic |
| Middleware | Enforce authentication and authorization |
| Validators | Validate user input and imported data |
| Helpers | Provide reusable utilities |
| Views | Render application interfaces |
| Routes | Centralize URL and controller mapping |
| Config | Manage application configuration |
| Storage | Maintain uploads, logs, and application files |

---

## 🔒 Security Architecture

Security is a core design requirement rather than an optional feature.

| Security Area | Implementation |
|---|---|
| Password Storage | `password_hash()` |
| Password Verification | `password_verify()` |
| SQL Injection Prevention | PDO prepared statements |
| CSRF Protection | Tokens on all POST requests |
| Session Security | Session regeneration and expiration |
| Authorization | Role-based middleware |
| Login Protection | Rate limiting |
| XSS Prevention | Context-aware output escaping |
| File Upload Security | MIME, extension, and size validation |
| Download Security | PHP-mediated access control |
| Directory Traversal | Path validation and restrictions |
| Activity Monitoring | Administrative audit logs |
| Examination Integrity | Server-authoritative validation |

All administrative routes must pass through the appropriate authentication and authorization middleware.

---

## ⚙️ System Requirements

Before installation, ensure that your environment supports the following:

| Requirement | Minimum / Recommended |
|---|---|
| PHP | 8.1+ / 8.4 recommended |
| MySQL | 8.0+ |
| MariaDB | 10.4+ |
| Web Server | Apache |
| PHP Extension | `pdo_mysql` |
| PHP Extension | `zip` |
| PHP Extension | `fileinfo` |
| PHP Extension | `mbstring` |
| Apache Module | `mod_rewrite` |

---

## 🚀 Installation & Setup

### 1. Clone or Download the Project

Place the project inside your XAMPP web directory.

```bash
cd C:\xampp\htdocs
```

Expected project location:

```text
C:\xampp\htdocs\nec-preparation-platform
```

### 2. Start XAMPP Services

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 3. Create the Database

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Import the following SQL files in the specified order:

```text
database/schema.sql
database/seed.sql
```

The schema creates the `nec_prep` database and required tables.

The seed file contains platform settings only. It does not insert fabricated syllabus content.

### 4. Configure Environment Variables

Create a `.env` file in the project root using `.env.example` as the template.

Example local configuration:

```env
APP_NAME="NEC PREP"
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/nec-preparation-platform

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nec_prep
DB_USER=root
DB_PASS=
```

For production, use the database credentials supplied by your hosting provider.

**Security reminder:** Never commit your actual `.env` file or production credentials to version control.

### 5. Configure Storage Permissions

Ensure that PHP can write to:

```text
storage/
storage/uploads/
storage/logs/
```

On Windows with XAMPP, the default permissions are generally sufficient.

### 6. Initialize the Administrator Account

Open:

```text
http://localhost/nec-preparation-platform/setup
```

Create the first administrator account.

The setup endpoint is designed for one-time initialization and permanently locks after successful administrator creation.

### 7. Access the Application

**Student / General Login**

```text
http://localhost/nec-preparation-platform/login
```

**Administrator Login**

```text
http://localhost/nec-preparation-platform/login/admin
```

After logging in, administrators can:

1. Configure the official NEC syllabus.
2. Create student accounts.
3. Upload learning resources.
4. Populate the question bank.
5. Configure examination blueprints.
6. Analyze question availability.
7. Publish examinations.
8. Monitor student participation and performance.

### 8. Run Smoke Tests

From the project root:

```bash
php tests/smoke.php
```

---

## 🌐 Production Deployment

NEC PREP is designed for deployment on InfinityFree and compatible Apache/PHP shared hosting providers.

### Deployment Checklist

- Configure the production PHP version.
- Create the production MySQL database.
- Import the database schema and platform settings.
- Configure production environment variables.
- Upload application files.
- Configure the front controller and rewrite rules.
- Protect application internals and storage directories.
- Ensure upload and log directories are writable.
- Initialize the administrator through the one-time setup process.
- Verify authentication, uploads, examinations, and results.

### Shared Hosting Optimizations

- No dependency on Node.js.
- No dependency on SSH.
- No dependency on cron scheduling.
- Lazy expiration of examination attempts.
- Server-side autosave.
- Database-driven application workflows.
- Controlled file uploads with a practical 10 MB limit.

For larger learning materials, external document links are recommended.

**Detailed deployment guide:** [DEPLOYMENT.md](DEPLOYMENT.md)

---

## 🧪 Testing & Verification

Testing documentation is maintained separately to keep the development workflow organized.

| Document | Purpose |
|---|---|
| `TESTING.md` | Testing procedures and verification |
| `DATABASE_SETUP.md` | Database structure and setup |
| `DEPLOYMENT.md` | Production deployment instructions |
| `tests/smoke.php` | Basic application smoke testing |

### Important Testing Areas

- Authentication and role restrictions.
- Student account management.
- Syllabus dependencies.
- File upload and download validation.
- Question import and duplicate detection.
- Blueprint availability calculations.
- Examination timer and autosave.
- Deadline-based examination finalization.
- Negative marking and result calculations.
- Historical blueprint version integrity.

---

## 📌 Important Project Notes

1. **Official syllabus:** No fabricated NEC syllabus content is bundled. Administrators must enter the syllabus using official NEC documentation.

2. **File uploads:** The practical upload limit is 10 MB. External links should be used for larger documents.

3. **Examination expiration:** Expired in-progress attempts are finalized lazily when a subsequent request triggers the expiration check. No cron job is required.

4. **Historical consistency:** Examination attempts reference immutable blueprint versions and question snapshots. Updating a published blueprint does not modify historical examination records.

5. **Hosting limitations:** Production functionality is designed around standard PHP and MySQL capabilities available in shared hosting environments.

---

## 🗺️ Development Roadmap

The following roadmap represents the intended implementation and verification direction. Checklist items should be updated to reflect actual implementation and testing.

### Core Platform

- [x] PHP MVC architecture foundation
- [x] MySQL/PDO database architecture
- [x] Separate administrator and student authentication
- [x] One-time administrator setup
- [x] Hierarchical syllabus management
- [x] Learning resource management
- [x] MCQ question bank

### Examination System

- [x] Examination blueprint system
- [x] Server-authoritative examination engine
- [x] Results and performance analysis
- [x] Administrative analytics

### Deployment & Quality

- [x] Shared-hosting deployment design
- [ ] Complete production security audit
- [ ] Comprehensive automated integration testing
- [ ] Production deployment and acceptance testing
- [ ] Performance optimization under concurrent examination load

---

## 🎯 Project Objectives

NEC PREP aims to provide:

- A centralized preparation platform for NEC Licence Examination candidates.
- Structured learning through syllabus-based organization.
- Reliable and configurable examination simulations.
- Transparent performance evaluation.
- An accessible platform suitable for students and institutions.
- An affordable deployment model without expensive server infrastructure.

---

## 👨‍💻 Project Information

| Attribute | Details |
|---|---|
| Project Name | NEC PREP |
| Full Name | Nepal Engineering Council Licence Examination Preparation Portal |
| Category | Education Technology / Examination Management System |
| Architecture | PHP MVC |
| Backend | PHP 8.4 |
| Database | MySQL / MariaDB |
| Database Layer | PDO |
| Frontend | HTML5, CSS3, JavaScript |
| Local Environment | XAMPP |
| Deployment Target | InfinityFree and compatible shared hosting |

---

## 📄 Documentation

| File | Description |
|---|---|
| `README.md` | Project overview and installation |
| `DEPLOYMENT.md` | Production deployment instructions |
| `DATABASE_SETUP.md` | Database setup and schema documentation |
| `TESTING.md` | Testing procedures |
| `.env.example` | Environment configuration template |

---

<div align="center">

<img width="100%" src="https://capsule-render.vercel.app/api?type=waving&color=0:65101E,50:861426,100:A51F2D&height=150&section=footer&animation=fadeIn"/>

# 🇳🇵 NEC PREP

### Prepare with Knowledge. Practice with Confidence. Achieve with Excellence.

**Empowering the next generation of engineering professionals.**

<sub>Designed with purpose. Built for aspiring engineers.</sub>

<br/>

<img src="https://readme-typing-svg.demolab.com?font=Inter&weight=500&size=15&duration=3500&pause=1200&color=861426&center=true&vCenter=true&width=600&lines=Learn+Smarter.;Practice+Better.;Prepare+with+Confidence." alt="NEC PREP Footer Animation"/>

</div>
