# Civil Registration Information and Records Management System (CRIRMS)

**Organization:** Local Government Unit (LGU) — Diplahan, Zamboanga Sibugay, Philippines  
**Office:** Office of the Municipal Civil Registrar

CRIRMS is a web-based Civil Registration and Records Management System built with **Laravel 13**, **PHP 8.4**, **MySQL 8.x** (with SQLite compatibility for local evaluation and automated testing), **Blade**, **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, and **Dompdf**.

---

## System Overview

### Core Capabilities
- **Civil Registration Modules:** Live Birth, Marriage, Death, and Fetal Death registration with draft saving, verification workflow, voiding with mandatory audit reasons, and formal post-verification annotations.
- **Immutable Registry Snapshots:** Participant records (`record_participants`) preserve `recorded_full_name` and separate name components (`recorded_first_name`, `recorded_middle_name`, `recorded_last_name`, `recorded_extension_name`) as entered on the source certificate without automatic name splitting or silent overwriting from the Persons directory.
- **Concurrency-Safe Registry Numbering:** `RegistryNumberService` uses database transactions and row locking (`lockForUpdate()`) on `registry_number_counters` scoped per `registry_book_id`. Issued numbers are never recycled on voiding, and manual overrides require explicit permission (`records.override_number`) plus a logged reason.
- **Private Multi-Document Management:** Supporting documents (PDF, JPG, JPEG, PNG, TIFF) are stored on the private `local` filesystem (`storage/app/private/documents/`), verified by MIME/header and SHA-256 hash, served only through policy-checked preview/download routes, and detached softly with a mandatory reason.
- **Role-Based Access Control (RBAC):** Six roles (`Super Admin`, `Administrator`, `Registrar`, `Verifier`, `Encoder`, `Viewer`) backed by granular permissions, account lockout, login throttling, security headers, and immutable audit trails. Licensing (`licenses.manage`) and `Super Admin` account management are restricted exclusively to `Super Admin`.
- **Search, Persons, Locations & Maintenance:** Multi-criteria global search with CSV export, manual person linking, hierarchical PSGC location management (including Diplahan barangays and CSV import), and CRUD for all reference tables.
- **Dashboard, Reports & Backups:** Real-time statistics and Chart.js visualizations, 18 operational reports exportable to PDF, Excel (`.xls`), CSV, and print view, plus private ZIP database/document backups with SHA-256 verification.

---

## Requirements
- PHP `>= 8.3` (tested on PHP `8.4.12`) with extensions: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `xml`
- Composer `2.x`
- Node.js `>= 20` and NPM
- MySQL `8.x` (for LGU production/Laragon MySQL deployment) or SQLite (for local/testing)

---

## Installation & Environment Configuration

1. **Install PHP and JS dependencies:**
   ```powershell
   composer install
   npm install
   npm run build
   ```
2. **Configure environment:**
   Copy `.env.example` to `.env` if not present and generate the application key:
   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```
3. **Database Setup (MySQL 8.x for Production / Laragon):**
   Create a dedicated least-privilege MySQL database and user (e.g., `crirms` / `crirms_app`) in HeidiSQL, phpMyAdmin, or MySQL CLI, then update `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=crirms
   DB_USERNAME=crirms_app
   DB_PASSWORD=your_strong_database_password
   ```
   *(For quick local evaluation without MySQL running, keep `DB_CONNECTION=sqlite` and ensure `database/database.sqlite` exists.)*

4. **Run Migrations & Seeders:**
   ```powershell
   php artisan migrate
   php artisan db:seed
   ```
   > **Note on Seeders:** In `local` or `testing` environments, `DemoUsersSeeder` creates sample accounts using `CRIRMS_DEMO_PASSWORD` (default local password: `Crirms@Local2026!`) and `DemoCivilRecordsSeeder` creates fictional sample records. In `production`, `DemoUsersSeeder` is skipped automatically unless explicitly enabled.

5. **Provision Production Administrator / Super Admin:**
   ```powershell
   php artisan crirms:provision-admin
   php artisan crirms:provision-admin --role="Super Admin"
   ```
   Follow the interactive prompts to create an Administrator or Super Admin account with a strong password (minimum 12 characters).

---

## Storage, Queue Worker, and Scheduler

- **Private Document & Backup Storage:** Files are stored in `storage/app/private/documents/` and `storage/app/private/backups/` via the `local` disk (`config/filesystems.php`). Do **not** expose `storage/app/private` under `public/`.
- **Queue Worker:**
  ```powershell
  php artisan queue:work
  ```
- **Scheduler (Automated Daily Database Backup at 02:00):**
  Configure Windows Task Scheduler or cron to run every minute:
  ```powershell
  php artisan schedule:run
  ```
  You can also trigger a manual backup via CLI:
  ```powershell
  php artisan crirms:backup --type=DATABASE
  php artisan crirms:backup --type=FULL
  ```

---

## Local Development & Testing Commands

- **Start local development servers:**
  ```powershell
  php artisan serve
  npm run dev
  ```
- **Run automated PHPUnit test suite:**
  ```powershell
  php artisan test --compact
  ```
- **Check code formatting:**
  ```powershell
  vendor/bin/pint --format agent
  ```

---

## User Guides

### Administrator Guide
- **User & Role Management (`Users & Security`):** Create staff accounts, assign roles, activate/deactivate accounts, unlock locked accounts, and customize the permission matrix per role.
- **System Settings & Licensing (`System Settings`):** Update LGU metadata, internal sequence padding, document upload limits (`15 MB` / `10` files default), failed-login lockout thresholds, optional ClamAV scanning hook, and deployment license records.
- **Audit Trails (`Audit Trails`):** Inspect immutable logs across authentication, registry modifications, overrides, document actions, and maintenance changes.
- **Backup & Restore (`Backup & Restore`):** Create `DATABASE` or `FULL` private ZIP backups, verify SHA-256 checksums, and download archives securely.

### Registrar & Verifier Guide
- **Review & Verification:** Open `Draft` or `For Review` records, confirm required fields and supporting attachments, and click **Verify Record** (or **Save & Verify** on creation). Verified records are locked against ordinary draft edits.
- **Formal Corrections & Voiding:** Use **Add Formal Annotation** on verified records to record clerical corrections or legal references without erasing original certificate snapshots. Use **Void Record** with a mandatory reason when a record must be voided (registry numbers are never recycled).
- **Registry Books & Reports:** Open/close/archive registry books per year and office, and export operational reports to PDF, Excel, CSV, or Print View.

### Encoder Guide
- **Creating & Editing Drafts:** Navigate to `Civil Registration` (`Live Birth`, `Marriage`, `Death`, `Fetal Death`), enter separate participant names and event details, leave Internal Registry Number blank for automatic sequence assignment, attach supporting scans via **Click to Browse** or drag-and-drop, and click **Save Draft**.
- **Submitting for Review:** Open a completed draft and click **Submit for Review** to notify authorized Verifiers and Registrars.
- **Double-Click Retrieval:** Double-click any row in registration tables or search results to open the record directly.

---

## Production Deployment & Data Privacy Checklist
- Enable HTTPS (`APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`) and set `APP_DEBUG=false`, `APP_ENV=production`.
- Restrict database user privileges to the application schema (`SELECT, INSERT, UPDATE, DELETE` — avoid `SUPER` in web runtime).
- Keep `storage/app/private` outside the web server document root and back up both MySQL and `storage/app/private` off-host.
- Technical safeguards (RBAC, private storage, audit trails, lockout, security headers) support the Philippine Data Privacy Act of 2012 (R.A. 10173), but formal privacy impact assessment, retention schedules, and official PSA/MCR form validation remain the responsibility of the LGU Data Protection Officer and Municipal Civil Registrar before production rollout.
