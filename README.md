# PEDIA-Care — Pediatric Clinic Patient Records & Appointment Management System

A full-stack, role-based web application for managing pediatric clinic operations, including patient records, appointment scheduling, real-time outpatient queueing, clinical encounters, and billing/invoicing.

All clinic branding, contact details, operating hours, currency, base URL, and database credentials are dynamically configured via `.env`.

---

## Features

- **Role-Based Access Control (RBAC)**
  - **Administrator:** Clinic dashboard, user management, pediatrician schedules, patient registry, clinical records, and billing.
  - **Pediatrician:** Practice dashboard, patient consultations, clinical encounter & medical records, and personal schedule management.
  - **Staff / Receptionist:** Front desk operations, appointment booking, patient registry, queue management, and billing/payments.
  - **Patient:** Personal health dashboard, appointment booking, live queue status, health records, and billing history.
- **Appointment & Real-Time Queueing:** Scheduled visits, slot availability, and live outpatient queue tracking.
- **Clinical & Medical Records:** Vital signs, physical exams, immunizations, prescriptions, and visit history.
- **Billing & Official Receipts:** Invoice generation, line-item management, payment tracking, and printable official receipts.
- **100% Environment-Driven Configuration:** Clinic name, address, contact info, hours, currency symbol, and URLs are all loaded from `.env`.

---

## Tech Stack

- **Backend:** PHP 8.x (PDO, custom MVC-style router, middleware, and service layer)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (ES Modules)
- **Dependency Management:** Composer (PHP) & npm (Node.js)

---

## Project Structure

```text
app/
├── configs/          # App, database, pricing, and .env helper configs
├── controllers/      # Request handlers
├── core/             # Autoloader, router, session, CSRF, navigation, realtime queue
├── database/         # Database connection and schema migrations
├── middleware/       # Role-based access and component protection
├── models/           # Data models
├── public/           # Public entry points, pages, components, APIs, scripts, styles
├── server/           # WebSocket server for real-time queue updates
├── services/         # Business logic layer
├── .env.example      # Environment variable template with descriptions
├── .gitignore        # Excludes .env, vendor/, node_modules/, uploads/, etc.
├── bootstrap.php     # Application bootstrapper
├── composer.json     # PHP dependencies
├── index.php         # Front controller
└── package.json      # Node.js dependencies
```

---

## Prerequisites

- **PHP** 8.1 or higher (with `pdo_mysql`, `mbstring`, `json` extensions)
- **MySQL** 8.0+ or **MariaDB**
- **Apache** (with `mod_rewrite` enabled) or **Nginx**
- **Composer**
- **Node.js & npm** (optional, for frontend packages / WebSocket server)

---

## Installation & Setup

### 1. Clone the Repository
```bash
git clone <your-repository-url>
cd PEDIA-Care/app
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Configure Environment Variables
Copy `.env.example` to `.env`:
```bash
cp .env.example .env
```
Open `.env` and fill in your own values (every variable includes a comment explaining what it does):
- **Application:** `APP_NAME`, `APP_SHORT_NAME`, `APP_SUBTITLE`, `APP_BASE_URL`, `APP_LANDING_PAGE`, `APP_TIMEZONE`
- **Database:** `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_CHARSET`
- **Clinic Info:** `CLINIC_NAME`, `CLINIC_TAGLINE`, `CLINIC_ADDRESS`, `CLINIC_PHONE`, `CLINIC_MOBILE`, `CLINIC_EMAIL`
- **Operating Hours:** `CLINIC_HOURS_WEEKDAYS`, `CLINIC_HOURS_SATURDAY`, `CLINIC_HOURS_SUNDAY`
- **Currency:** `CURRENCY_SYMBOL`, `CURRENCY_CODE`
- **Session & Paths:** `SESSION_LIFETIME`, `SESSION_COOKIE_NAME`, `SESSION_SECURE`, `SESSION_HTTPONLY`, `PAGINATION_PER_PAGE`, `UPLOAD_PATH`, `STORAGE_PATH`

### 4. Set Up the Database
1. Create a MySQL database matching `DB_DATABASE` in your `.env`.
2. Run the schema migrations in `database/migrations.php`.

### 5. Run the Application
Point your web server (e.g., WAMP/XAMPP/Apache) to the `app/` directory and visit your configured `APP_BASE_URL` (e.g., `http://localhost/PEDIA-care`).

---

## Security Notes

- **Never commit `.env`** — It is excluded by `.gitignore`. Always use `.env.example` as the template.
- **File Uploads & Storage** — `uploads/` and `storage/` are ignored by Git to protect patient and clinic files.
- **CSRF & Session Protection** — Built-in CSRF token validation, `HttpOnly` session cookies, and role-based route middleware.
