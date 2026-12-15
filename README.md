# MicroFinance Pro — NGO Microfinance Field Officer Management System

**Course:** CSE 315 — Software Engineering (Group 08)  
**Process Model:** RAD (Rapid Application Development)  
**Focus:** Software Maintenance & Reengineering  

MicroFinance Pro is a centralized, offline-first Progressive Web Application (PWA) built with **PHP 8+, MySQL, Bootstrap 5, Chart.js, Service Workers, and IndexedDB** to replace error-prone Excel-based borrower and instalment tracking for NGOs.

---

## Key Features

- **Role-Based Authentication:** Secure PHP session login (`password_hash` / `password_verify`) with CSRF protection for **Branch Managers** and **Field Officers**.
- **Offline-First Instalment Collection:** Field Officers can collect payments even without internet. Transactions are saved in **IndexedDB** with a unique UUID (`transaction_uuid`) and automatically synchronized to MySQL when connectivity returns.
- **Duplicate-Safe Synchronization:** Server-side `transaction_uuid` uniqueness checks and database transactions (`BEGIN` / `COMMIT` / `ROLLBACK`) prevent duplicate payments.
- **Branch Manager Analytics Dashboard:** Real-time KPIs and **Chart.js** visualizations (Daily Collection, Monthly Collection, Loan Status Distribution, Field Officer Performance).
- **Borrower & Loan Management:** Full CRUD for borrowers, loan creation, automatic remaining balance calculation (`Total Repayable - Total Paid`), and overdue tracking.
- **Reporting & CSV Export:** Date-range collection reports, overdue loan reports, print-friendly views, and one-click CSV export.
- **Simulated SMS Notifications:** Logs payment confirmations and overdue reminders in `notifications` (clearly labeled as simulated when no SMS gateway is configured).

---

## Demo Login Credentials

> **Password for all demo accounts:** `password`

| Role | Username | Name |
| :--- | :--- | :--- |
| **Branch Manager** | `manager1` | Tariqul Islam |
| **Field Officer** | `officer1` | Farhana Akter |
| **Field Officer** | `officer2` | Mahmudul Hasan |
| **Field Officer** | `officer3` | Nusrat Jahan |

---

## Local Setup (XAMPP)

1. **Copy Project:** Place the project folder inside `htdocs` (e.g., `C:\xampp\htdocs\MicroFinance-Pro`).
2. **Start Services:** Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. **Import Database:**
   - Open `http://localhost/phpmyadmin`
   - Create a database named `microfinance_pro` (or import `database/database.sql` directly, which creates the database and seeds 15 borrowers, 3 officers, 1 manager, loans, and payments).
4. **Run Application:** Open `http://localhost/MicroFinance-Pro/` in your browser.

---

## Software Engineering Documentation (RAD, Reengineering & Maintenance)

### RAD Process Model Stages
1. **Requirements Planning:** Identified Excel-based bottlenecks (duplicate records, calculation errors, offline field collection gaps).
2. **User Design:** Designed role-specific dashboards for Field Officers (mobile-first collection) and Branch Managers (analytics & reports).
3. **Construction:** Built modular PHP 8+ backend APIs, MySQL relational schema, Bootstrap 5 UI, and IndexedDB/Service Worker offline sync.
4. **Cutover:** Prepared database seed scripts, QA test cases, and shared-hosting deployment configuration.

### Reengineering
- **Reverse Engineering:** Analyzed legacy Excel sheets to extract borrower, loan, instalment, and overdue rules.
- **Forward Engineering:** Normalized data into 6 relational MySQL tables (`users`, `borrowers`, `loans`, `payments`, `notifications`, `sync_logs`) and added offline-first PWA synchronization.

### Four Types of Maintenance
- **Corrective:** Fixes instalment calculation errors and prevents duplicate payment entries via `transaction_uuid`.
- **Adaptive:** Designed to work across modern mobile browsers and configurable for external SMS gateways.
- **Perfective:** Added Chart.js analytics, CSV export, and instant search/filtering.
- **Preventive:** Implemented PDO prepared statements, CSRF tokens, `sync_logs` audit trails, `ON DELETE RESTRICT` financial foreign keys, soft-deletion for borrowers with financial history, and safe Service Worker caching (never caching `/api/` or authenticated pages).

---

## Free Online Deployment (InfinityFree)

1. Create a free account on **InfinityFree** and set up a MySQL database in the Control Panel.
2. Import `database/database.sql` into phpMyAdmin.
3. Update `config/database.php` (or set environment variables) with your InfinityFree MySQL host, database name, username, and password.
4. Upload all project files via FTP (`htdocs/`).
5. Enable free SSL/HTTPS in InfinityFree so Service Workers and PWA installation work in production.

---

## Team Information (CSE 315 — Group 08)

- **Member 1:** [Your Name] — [Student ID]
- **Member 2:** [Teammate Name] — [Student ID]
- **Member 3:** [Teammate Name] — [Student ID]
