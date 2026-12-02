<?php
declare(strict_types=1);

namespace PediaCare\Database;

use PDO;
use PediaCare\Database\DatabaseConnection;

$databaseConnection = DatabaseConnection::class;

class Migrations
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $databaseConnection = DatabaseConnection::class;
        $this->db = $db ?? $databaseConnection::getConnection();
    }

    public function run(): void
    {
        try {
            $this->removeMedicineAndBillingSchema();
            $this->createUsersTable();
            $this->ensureUsersRoleEnum();
            $this->createAdministratorsTable();
            $this->renameDoctorsTableToPediatricians();
            $this->createPediatriciansTable();
            $this->ensurePediatricianPhotoColumn();
            $this->createStaffTable();
            $this->ensureStaffPhotoColumn();
            $this->createGuardiansTable();
            $this->removeGuardianSecondaryColumns();
            $this->dropGuardianUserColumn();
            $this->createCalendarTable();
            $this->createPatientsTable();
            $this->removePatientClinicalDetailColumns();
            $this->dropGuardianPatientColumn();
            $this->renameAppointmentTypesTableToService();
            $this->createServiceTable();
            $this->ensureServiceColumnNames();
            $this->ensureServicePediatricianColumn();
            $this->createSlotsTable();
            $this->ensureSlotsPediatricianColumn();
            $this->dropObsoleteDoctorScheduleTables();
            $this->createAppointmentsTable();
            $this->ensureAppointmentServiceColumn();
            $this->ensureAppointmentServiceForeignKey();
            $this->ensureAppointmentStatusSupportsArrived();
            $this->renameLegacyDoctorDailyQueuesTable();
            $this->createDoctorQueueTable();
            $this->createQueueTable();
            $this->ensureQueueDoctorQueueColumn();
            $this->createWellChildEncountersTable();
            $this->createPatientVitalSignsTable();
            $this->ensurePatientVitalSignsColumns();
            $this->migrateVitalSignsToEncounterKey();
            $this->createWellChildPhysicalExamsTable();
            $this->createWellChildScreeningsTable();
            $this->createWellChildImmunizationsTable();
            $this->createPatientPrescriptionsTable();
            $this->ensurePatientPrescriptionIndicationColumn();
            $this->createInvoiceItemCategoriesTable();
            $this->createPatientInvoicesTable();
            $this->ensurePatientInvoicesAppointmentLink();
            $this->createInvoiceItemsTable();
            $this->createPaymentsTable();
            $this->dropClinicalEncountersTable();
            $this->createIndexes();
            $this->createTriggers();
            $this->createViews();
            $this->createStoredProcedures();
            $this->dropAppointmentTypeColumn();
        } catch (\Throwable $e) {
            throw new \RuntimeException('Migration failed during execution: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function removeMedicineAndBillingSchema(): void
    {
        $this->db->exec('DROP VIEW IF EXISTS transaction_balance_summary');

        foreach (['GetTransactionSummary', 'GetExpiredMedicines'] as $procedure) {
            $this->db->exec("DROP PROCEDURE IF EXISTS {$procedure}");
        }
        foreach (['fn_medicine_subtotal', 'fn_is_medicine_expired', 'fn_transaction_balance'] as $function) {
            $this->db->exec("DROP FUNCTION IF EXISTS {$function}");
        }

        foreach (['receipts', 'payments', 'transaction_medicines', 'transactions', 'medicines'] as $table) {
            $this->db->exec("DROP TABLE IF EXISTS {$table}");
        }
    }

    public function createInvoiceItemCategoriesTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS invoice_item_categories (
            invoice_item_category_id INT AUTO_INCREMENT PRIMARY KEY,
            category_name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createPatientInvoicesTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS patient_invoices (
            invoice_id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_number VARCHAR(30) NOT NULL UNIQUE,
            appointment_id INT NOT NULL UNIQUE,
            status ENUM('Draft', 'Issued', 'Void') NOT NULL DEFAULT 'Draft',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_patient_invoice_appointment
                FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function ensurePatientInvoicesAppointmentLink(): void
    {
        $columns = $this->db->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_invoices'
              AND COLUMN_NAME = ?
        ");
        $columns->execute(['appointment_id']);
        $hasAppointmentId = (int) $columns->fetchColumn() > 0;

        $columns->execute(['clinic_encounter_id']);
        $hasClinicEncounterId = (int) $columns->fetchColumn() > 0;

        if (!$hasAppointmentId) {
            if ($hasClinicEncounterId) {

                $fkStmt = $this->db->prepare("
                    SELECT CONSTRAINT_NAME
                    FROM information_schema.KEY_COLUMN_USAGE
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'patient_invoices'
                      AND COLUMN_NAME = 'clinic_encounter_id'
                      AND REFERENCED_TABLE_NAME IS NOT NULL
                ");
                $fkStmt->execute();
                $fkNames = $fkStmt->fetchAll(PDO::FETCH_COLUMN);
                foreach ($fkNames as $fk) {
                    $this->db->exec("ALTER TABLE patient_invoices DROP FOREIGN KEY `{$fk}`");
                }

                $encounterTableExists = (int) $this->db->query("
                    SELECT COUNT(*)
                    FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'clinical_encounters'
                ")->fetchColumn() > 0;

                $this->db->exec("ALTER TABLE patient_invoices ADD COLUMN appointment_id INT NULL AFTER invoice_number");

                if ($encounterTableExists) {
                    $this->db->exec("
                        UPDATE patient_invoices pi
                        JOIN clinical_encounters ce ON pi.clinic_encounter_id = ce.clinic_encounter_id
                        SET pi.appointment_id = ce.appointment_id
                    ");
                }

                $this->db->exec("ALTER TABLE patient_invoices DROP COLUMN clinic_encounter_id");
                $this->db->exec("ALTER TABLE patient_invoices MODIFY COLUMN appointment_id INT NOT NULL");
            } else {
                $this->db->exec("ALTER TABLE patient_invoices ADD COLUMN appointment_id INT NOT NULL AFTER invoice_number");
            }
        }

        $fkExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_invoices'
              AND COLUMN_NAME = 'appointment_id'
              AND REFERENCED_TABLE_NAME = 'appointments'
        ")->fetchColumn() > 0;

        if (!$fkExists) {
            $this->db->exec("
                ALTER TABLE patient_invoices
                ADD CONSTRAINT fk_patient_invoice_appointment
                FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
            ");
        }

        $uniqueExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_invoices'
              AND COLUMN_NAME = 'appointment_id'
              AND NON_UNIQUE = 0
        ")->fetchColumn() > 0;

        if (!$uniqueExists) {
            $this->db->exec("ALTER TABLE patient_invoices ADD UNIQUE KEY uq_patient_invoice_appointment (appointment_id)");
        }
    }

    public function createInvoiceItemsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS invoice_items (
            invoice_item_id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            invoice_item_category_id INT NOT NULL,
            description VARCHAR(255) NOT NULL,
            quantity DECIMAL(10,2) NOT NULL CHECK (quantity > 0),
            unit_price DECIMAL(10,2) NOT NULL CHECK (unit_price >= 0),
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_invoice_item_invoice
                FOREIGN KEY (invoice_id) REFERENCES patient_invoices(invoice_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_invoice_item_category
                FOREIGN KEY (invoice_item_category_id) REFERENCES invoice_item_categories(invoice_item_category_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_invoice_items_invoice (invoice_id),
            INDEX idx_invoice_items_category (invoice_item_category_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createPaymentsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS payments (
            payment_id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL CHECK (amount > 0),
            payment_method VARCHAR(30) NOT NULL,
            status ENUM('Pending', 'Completed', 'Failed', 'Cancelled', 'Refunded') NOT NULL DEFAULT 'Pending',
            payment_reference VARCHAR(100) NULL,
            paid_at DATETIME NULL,
            receipt_number VARCHAR(30) NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_payment_invoice
                FOREIGN KEY (invoice_id) REFERENCES patient_invoices(invoice_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_payments_invoice (invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createUsersTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS users (
            user_id         INT AUTO_INCREMENT PRIMARY KEY,
            username        VARCHAR(50)  NOT NULL UNIQUE,
            password        VARCHAR(255) NOT NULL,
            role            ENUM('Administrator', 'Staff', 'Pediatrician', 'Patient', 'Guardian') NOT NULL,
            status          ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;";
        $this->db->exec($sql);
    }

    private function ensureUsersRoleEnum(): void
    {

        try {
            $this->db->exec("
                ALTER TABLE users
                MODIFY COLUMN role ENUM('Administrator', 'Staff', 'Receptionist', 'Pediatrician', 'Patient', 'Guardian') NOT NULL
            ");
            $this->db->exec("UPDATE users SET role = 'Staff' WHERE role = 'Receptionist'");
            $this->db->exec("
                ALTER TABLE users
                MODIFY COLUMN role ENUM('Administrator', 'Staff', 'Pediatrician', 'Patient', 'Guardian') NOT NULL
            ");
        } catch (\Throwable $e) {

        }
    }

    public function createAdministratorsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS administrators (
            administrator_id    INT AUTO_INCREMENT PRIMARY KEY,
            user_id             INT NOT NULL UNIQUE,
            admin_code          VARCHAR(30) NOT NULL UNIQUE,
            first_name          VARCHAR(100) NOT NULL,
            middle_name         VARCHAR(100) NULL,
            last_name           VARCHAR(100) NOT NULL,
            suffix              VARCHAR(20) NULL,
            contact_number      VARCHAR(30) NOT NULL,
            email               VARCHAR(150) NULL,
            status              ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_administrator_user
                FOREIGN KEY (user_id) REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_administrators_code (admin_code),
            INDEX idx_administrators_name (last_name, first_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
        $this->ensureAdministratorsColumns();
    }

    private function ensureAdministratorsColumns(): void
    {
        $cols = $this->db->query("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'administrators'
        ")->fetchAll(\PDO::FETCH_COLUMN);

        if (in_array('admin_id', $cols, true) && !in_array('administrator_id', $cols, true)) {
            $this->db->exec("ALTER TABLE administrators CHANGE COLUMN admin_id administrator_id INT AUTO_INCREMENT");
        }

        if (!in_array('admin_code', $cols, true)) {
            $this->db->exec("ALTER TABLE administrators ADD COLUMN admin_code VARCHAR(30) NOT NULL UNIQUE AFTER user_id");
        }
        if (!in_array('suffix', $cols, true)) {
            $this->db->exec("ALTER TABLE administrators ADD COLUMN suffix VARCHAR(20) NULL AFTER last_name");
        }
        if (!in_array('contact_number', $cols, true)) {
            $this->db->exec("ALTER TABLE administrators ADD COLUMN contact_number VARCHAR(30) NOT NULL AFTER suffix");
        }
    }

    private function renameDoctorsTableToPediatricians(): void
    {
        $doctorsExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'doctors'
        ")->fetchColumn() > 0;

        $pediatriciansExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'pediatricians'
        ")->fetchColumn() > 0;

        if ($doctorsExists && !$pediatriciansExists) {
            $this->db->exec("RENAME TABLE doctors TO pediatricians");
        }

        $hasDoctorId = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'pediatricians'
              AND COLUMN_NAME = 'doctor_id'
        ")->fetchColumn() > 0;

        $hasPediatricianId = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'pediatricians'
              AND COLUMN_NAME = 'pediatrician_id'
        ")->fetchColumn() > 0;

        if ($hasDoctorId && !$hasPediatricianId) {
            $this->db->exec("
                ALTER TABLE pediatricians
                CHANGE COLUMN doctor_id pediatrician_id INT AUTO_INCREMENT
            ");
        }
    }

    public function createPediatriciansTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS pediatricians (
            pediatrician_id         INT AUTO_INCREMENT PRIMARY KEY,
            user_id                 INT NOT NULL UNIQUE,
            doctor_code             VARCHAR(30) NOT NULL UNIQUE,
            first_name              VARCHAR(50) NOT NULL,
            middle_name             VARCHAR(50) NULL,
            last_name               VARCHAR(50) NOT NULL,
            suffix                  VARCHAR(20) NULL,
            sex                     ENUM('Male', 'Female', 'Other') NULL,
            date_of_birth           DATE NULL,
            specialty               VARCHAR(100) NOT NULL,
            subspecialty            VARCHAR(100) NULL,
            prc_license_number      VARCHAR(50) NOT NULL UNIQUE,
            prc_license_expiry      DATE NULL,
            ptr_number              VARCHAR(50) NULL,
            philhealth_accreditation_no VARCHAR(50) NULL,
            contact_number          VARCHAR(20) NULL,
            email                   VARCHAR(100) NULL,
            clinic_address          VARCHAR(255) NULL,
            hospital_affiliation    VARCHAR(150) NULL,
            education               TEXT NULL,
            board_certifications   TEXT NULL,
            years_experience        TINYINT UNSIGNED NULL,
            consultation_fee        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            biography               TEXT NULL,
            photo                   VARCHAR(255) NULL,
            status                  ENUM('Active', 'Inactive', 'On Leave') NOT NULL DEFAULT 'Active',
            created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_pediatrician_user
                FOREIGN KEY (user_id) REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_pediatricians_name (last_name, first_name),
            INDEX idx_pediatricians_specialty (specialty),
            INDEX idx_pediatricians_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function ensurePediatricianPhotoColumn(): void
    {
        $columnExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'pediatricians'
              AND COLUMN_NAME = 'photo'
        ")->fetchColumn() > 0;

        if (!$columnExists) {
            $this->db->exec('ALTER TABLE pediatricians ADD COLUMN photo VARCHAR(255) NULL AFTER biography');
        }
    }

    public function createStaffTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS staff (
            staff_id                    INT AUTO_INCREMENT PRIMARY KEY,
            user_id                     INT NOT NULL UNIQUE,
            staff_code                  VARCHAR(30) NOT NULL UNIQUE,
            first_name                  VARCHAR(100) NOT NULL,
            middle_name                 VARCHAR(100) NULL,
            last_name                   VARCHAR(100) NOT NULL,
            suffix                      VARCHAR(20) NULL,
            date_of_birth               DATE NULL,
            sex                         ENUM('Male', 'Female') NOT NULL,
            job_title                   VARCHAR(100) NOT NULL DEFAULT 'Clinic Receptionist',
            department                  VARCHAR(100) NOT NULL DEFAULT 'Front Desk & Queue',
            prc_license_number          VARCHAR(50) NULL,
            contact_number              VARCHAR(30) NOT NULL,
            email                       VARCHAR(150) NULL,
            residential_address         VARCHAR(255) NULL,
            emergency_contact_name      VARCHAR(100) NULL,
            emergency_contact_relationship VARCHAR(50) NULL,
            emergency_contact_number    VARCHAR(30) NULL,
            employment_type             ENUM('Full-time', 'Part-time', 'Contract') NOT NULL DEFAULT 'Full-time',
            hire_date                   DATE NULL,
            photo                       VARCHAR(255) NULL,
            status                      ENUM('Active', 'On Leave', 'Inactive') NOT NULL DEFAULT 'Active',
            created_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_staff_user
                FOREIGN KEY (user_id) REFERENCES users(user_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_staff_code (staff_code),
            INDEX idx_staff_name (last_name, first_name),
            INDEX idx_staff_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function ensureStaffPhotoColumn(): void
    {
        $columnExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'staff'
              AND COLUMN_NAME = 'photo'
        ")->fetchColumn() > 0;

        if (!$columnExists) {
            $this->db->exec('ALTER TABLE staff ADD COLUMN photo VARCHAR(255) NULL AFTER email');
        }
    }

    public function createGuardiansTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS guardians (
            guardian_id             INT AUTO_INCREMENT PRIMARY KEY,
            first_name              VARCHAR(50)  NOT NULL,
            middle_name             VARCHAR(50),
            last_name               VARCHAR(50)  NOT NULL,
            relationship            VARCHAR(30)  NOT NULL,
            contact_number          VARCHAR(20)  NOT NULL,
            email                   VARCHAR(100) NULL,
            address                 VARCHAR(255),
            created_at              TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at              TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;";
        $this->db->exec($sql);
    }

    private function removeGuardianSecondaryColumns(): void
    {
        $columnsToRemove = [
            'secondary_phone',
            'occupation',
            'workplace',
            'government_id_type',
            'government_id_no',
            'can_authorize_treatment',
            'is_emergency_contact',
            'legal_custody_status',
        ];
        $placeholders = implode(', ', array_fill(0, count($columnsToRemove), '?'));
        $stmt = $this->db->prepare("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME IN ({$placeholders})
        ");
        $stmt->execute($columnsToRemove);

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $column) {
            if (!in_array($column, $columnsToRemove, true)) {
                throw new \RuntimeException('Unexpected guardian column returned during secondary-field removal.');
            }
            $this->db->exec("ALTER TABLE guardians DROP COLUMN `{$column}`");
        }
    }

    private function dropGuardianUserColumn(): void
    {
        $columnExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME = 'user_id'
        ")->fetchColumn() > 0;

        if (!$columnExists) {
            return;
        }

        $foreignKeys = $this->db->query("
            SELECT DISTINCT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME = 'user_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($foreignKeys as $foreignKey) {
            $this->db->exec('ALTER TABLE guardians DROP FOREIGN KEY `' . str_replace('`', '``', $foreignKey) . '`');
        }

        $indexes = $this->db->query("
            SELECT DISTINCT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME = 'user_id'
              AND INDEX_NAME <> 'PRIMARY'
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($indexes as $index) {
            $this->db->exec('ALTER TABLE guardians DROP INDEX `' . str_replace('`', '``', $index) . '`');
        }

        $this->db->exec("ALTER TABLE guardians DROP COLUMN user_id");
    }

    private function dropGuardianPatientColumn(): void
    {
        $columnExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME = 'patient_id'
        ")->fetchColumn() > 0;

        if (!$columnExists) {
            return;
        }

        $foreignKeys = $this->db->query("
            SELECT DISTINCT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME = 'patient_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($foreignKeys as $foreignKey) {
            $this->db->exec('ALTER TABLE guardians DROP FOREIGN KEY `' . str_replace('`', '``', $foreignKey) . '`');
        }

        $indexes = $this->db->query("
            SELECT DISTINCT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'guardians'
              AND COLUMN_NAME = 'patient_id'
              AND INDEX_NAME <> 'PRIMARY'
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($indexes as $index) {
            $this->db->exec('ALTER TABLE guardians DROP INDEX `' . str_replace('`', '``', $index) . '`');
        }

        $this->db->exec("ALTER TABLE guardians DROP COLUMN patient_id");
    }

    public function createCalendarTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS calendar (
            calendar_id         INT AUTO_INCREMENT PRIMARY KEY,
            calendar_date       DATE NOT NULL UNIQUE,
            day_of_week         ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
            availability_status ENUM('Full Day', 'Half Day Morning', 'Half Day Afternoon', 'Custom Hours', 'Closed', 'Holiday') NOT NULL DEFAULT 'Full Day',
            is_open             TINYINT(1) NOT NULL DEFAULT 1,
            opening_time        TIME NULL,
            closing_time        TIME NULL,
            break_start_time    TIME NULL,
            break_end_time      TIME NULL,
            total_hours         DECIMAL(4,2) NOT NULL DEFAULT 8.00,
            max_appointments    INT NOT NULL DEFAULT 20,
            slot_duration_mins  INT NOT NULL DEFAULT 30,
            holiday_title       VARCHAR(100) NULL,
            notes               VARCHAR(255) NULL,
            created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT chk_calendar_hours CHECK (
                (is_open = 0) OR (opening_time IS NOT NULL AND closing_time IS NOT NULL AND closing_time > opening_time)
            )
        ) ENGINE=InnoDB;";
        $this->db->exec($sql);
    }

    private function renameAppointmentTypesTableToService(): void
    {
        $legacyTableExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointment_types'
        ")->fetchColumn() > 0;

        $serviceTableExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
        ")->fetchColumn() > 0;

        if ($legacyTableExists && $serviceTableExists) {
            throw new \RuntimeException(
                'Both appointment_types and service tables exist; resolve the duplicate service catalogs before migrating.'
            );
        }

        if ($legacyTableExists) {
            $this->db->exec("RENAME TABLE appointment_types TO service");
            $this->dropLegacyAppointmentServiceForeignKeys();
        }
    }

    public function createServiceTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS service (
            service_id            INT AUTO_INCREMENT PRIMARY KEY,
            pediatrician_id       INT NULL,
            service_name          VARCHAR(100) NOT NULL UNIQUE,
            service_code          VARCHAR(20) NULL UNIQUE,
            description           TEXT NULL,
            icon                  VARCHAR(50) NULL,
            created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_service_pediatrician
                FOREIGN KEY (pediatrician_id) REFERENCES pediatricians(pediatrician_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_service_pediatrician (pediatrician_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);

        $legacyPrimaryKeyExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND COLUMN_NAME = 'appointment_type_id'
        ")->fetchColumn() > 0;

        $servicePrimaryKeyExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND COLUMN_NAME = 'service_id'
        ")->fetchColumn() > 0;

        if ($legacyPrimaryKeyExists && !$servicePrimaryKeyExists) {
            $this->dropLegacyAppointmentServiceForeignKeys();
            $this->db->exec("
                ALTER TABLE service
                CHANGE COLUMN appointment_type_id service_id INT NOT NULL AUTO_INCREMENT
            ");
        } elseif ($legacyPrimaryKeyExists && $servicePrimaryKeyExists) {
            throw new \RuntimeException(
                'The service table contains both appointment_type_id and service_id columns; resolve the duplicate keys before migrating.'
            );
        }
    }

    private function ensureServiceColumnNames(): void
    {
        foreach (['type_name' => 'service_name', 'type_code' => 'service_code'] as $legacy => $current) {
            $columns = $this->db->query("
                SELECT COLUMN_NAME
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'service'
                  AND COLUMN_NAME IN ({$this->db->quote($legacy)}, {$this->db->quote($current)})
            ")->fetchAll(PDO::FETCH_COLUMN);

            if (in_array($legacy, $columns, true) && in_array($current, $columns, true)) {
                throw new \RuntimeException(
                    "The service table contains both {$legacy} and {$current}; resolve the duplicate service fields before migrating."
                );
            }
            if (in_array($legacy, $columns, true)) {
                $this->db->exec("ALTER TABLE service CHANGE COLUMN `{$legacy}` `{$current}` " . (
                    $current === 'service_name'
                        ? 'VARCHAR(100) NOT NULL'
                        : 'VARCHAR(20) NULL'
                ));
            }
        }
    }

    private function dropLegacyAppointmentServiceForeignKeys(): void
    {
        $foreignKeys = $this->db->query("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND COLUMN_NAME = 'appointment_type_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($foreignKeys as $foreignKey) {
            if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $foreignKey)) {
                throw new \RuntimeException('Unexpected appointment type foreign-key name.');
            }
            $this->db->exec("ALTER TABLE appointments DROP FOREIGN KEY `{$foreignKey}`");
        }
    }

    private function ensureServicePediatricianColumn(): void
    {
        $hasDoctorId = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND COLUMN_NAME = 'doctor_id'
        ")->fetchColumn() > 0;

        $hasPediatricianId = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND COLUMN_NAME = 'pediatrician_id'
        ")->fetchColumn() > 0;

        $fkDoctorExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND CONSTRAINT_NAME = 'fk_service_doctor'
        ")->fetchColumn() > 0;

        if ($fkDoctorExists) {
            $this->db->exec("ALTER TABLE service DROP FOREIGN KEY fk_service_doctor");
        }

        if ($hasDoctorId && !$hasPediatricianId) {
            $this->db->exec("ALTER TABLE service CHANGE COLUMN doctor_id pediatrician_id INT NULL");
        } elseif (!$hasDoctorId && !$hasPediatricianId) {
            $this->db->exec("ALTER TABLE service ADD COLUMN pediatrician_id INT NULL AFTER service_id");
        }

        $legacyIndexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND INDEX_NAME = 'idx_service_doctor'
        ")->fetchColumn() > 0;

        if ($legacyIndexExists) {
            $this->db->exec("ALTER TABLE service DROP INDEX idx_service_doctor");
        }

        $indexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND INDEX_NAME = 'idx_service_pediatrician'
        ")->fetchColumn() > 0;

        if (!$indexExists) {
            $this->db->exec("ALTER TABLE service ADD INDEX idx_service_pediatrician (pediatrician_id)");
        }

        $foreignKeyExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'service'
              AND COLUMN_NAME = 'pediatrician_id'
              AND REFERENCED_TABLE_NAME = 'pediatricians'
              AND REFERENCED_COLUMN_NAME = 'pediatrician_id'
        ")->fetchColumn() > 0;

        if (!$foreignKeyExists) {
            $this->db->exec("
                ALTER TABLE service
                ADD CONSTRAINT fk_service_pediatrician
                FOREIGN KEY (pediatrician_id) REFERENCES pediatricians(pediatrician_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
            ");
        }
    }

    private function ensureAppointmentServiceColumn(): void
    {
        $columns = $this->db->query("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND COLUMN_NAME IN ('appointment_type_id', 'service_id')
        ")->fetchAll(PDO::FETCH_COLUMN);

        $hasLegacyColumn = in_array('appointment_type_id', $columns, true);
        $hasServiceColumn = in_array('service_id', $columns, true);

        if ($hasLegacyColumn && $hasServiceColumn) {
            throw new \RuntimeException(
                'The appointments table contains both appointment_type_id and service_id columns; resolve the duplicate references before migrating.'
            );
        }

        if ($hasLegacyColumn) {
            $this->dropLegacyAppointmentServiceForeignKeys();

            $this->db->exec("
                ALTER TABLE appointments
                CHANGE COLUMN appointment_type_id service_id INT NULL
            ");
        }

        $legacyIndexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND INDEX_NAME = 'idx_appointments_type'
        ")->fetchColumn() > 0;
        $serviceIndexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND INDEX_NAME = 'idx_appointments_service'
        ")->fetchColumn() > 0;

        if ($legacyIndexExists) {
            $this->db->exec("ALTER TABLE appointments DROP INDEX idx_appointments_type");
        }
        if (!$serviceIndexExists) {
            $this->db->exec("ALTER TABLE appointments ADD INDEX idx_appointments_service (service_id)");
        }
    }

    private function ensureAppointmentServiceForeignKey(): void
    {
        $foreignKeyExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND COLUMN_NAME = 'service_id'
              AND REFERENCED_TABLE_NAME = 'service'
              AND REFERENCED_COLUMN_NAME = 'service_id'
        ")->fetchColumn() > 0;

        if (!$foreignKeyExists) {
            $this->db->exec("
                ALTER TABLE appointments
                ADD CONSTRAINT fk_appointment_service
                FOREIGN KEY (service_id) REFERENCES service(service_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
            ");
        }
    }

    private function ensureAppointmentStatusSupportsArrived(): void
    {
        $columnType = (string) $this->db->query("
            SELECT COLUMN_TYPE
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND COLUMN_NAME = 'status'
        ")->fetchColumn();

        if ($columnType !== '' && !str_contains($columnType, "'Arrived'")) {
            $this->db->exec("
                ALTER TABLE appointments
                MODIFY COLUMN status ENUM('Scheduled', 'Arrived', 'Completed', 'Cancelled', 'Missed') NOT NULL DEFAULT 'Scheduled'
            ");
        }
    }

    public function createSlotsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS slots (
            slot_id             INT AUTO_INCREMENT PRIMARY KEY,
            calendar_id         INT NOT NULL,
            pediatrician_id     INT NULL,
            start_time          TIME NOT NULL,
            end_time            TIME NOT NULL,
            status              ENUM('Available', 'Booked_Online', 'Booked_WalkIn', 'Unavailable') NOT NULL DEFAULT 'Available',
            created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT chk_slot_time CHECK (end_time > start_time),
            CONSTRAINT uq_slot_pediatrician_time UNIQUE (calendar_id, pediatrician_id, start_time),
            CONSTRAINT fk_slot_calendar
                FOREIGN KEY (calendar_id) REFERENCES calendar(calendar_id)
                ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_slot_pediatrician
                FOREIGN KEY (pediatrician_id) REFERENCES pediatricians(pediatrician_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_slots_calendar_status (calendar_id, status),
            INDEX idx_slots_pediatrician (pediatrician_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function ensureSlotsPediatricianColumn(): void
    {
        $hasDoctorId = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND COLUMN_NAME = 'doctor_id'
        ")->fetchColumn() > 0;

        $hasPediatricianId = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND COLUMN_NAME = 'pediatrician_id'
        ")->fetchColumn() > 0;

        $fkDoctorExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND CONSTRAINT_NAME = 'fk_slot_doctor'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ")->fetchColumn() > 0;

        if ($fkDoctorExists) {
            $this->db->exec("ALTER TABLE slots DROP FOREIGN KEY fk_slot_doctor");
        }

        $legacyDoctorTimeUq = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND INDEX_NAME = 'uq_slot_doctor_time'
        ")->fetchColumn() > 0;

        if ($legacyDoctorTimeUq) {
            $this->db->exec("ALTER TABLE slots DROP INDEX uq_slot_doctor_time");
        }

        $legacyUqSlot = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND INDEX_NAME = 'uq_slot'
        ")->fetchColumn() > 0;

        if ($legacyUqSlot) {
            $this->db->exec("ALTER TABLE slots DROP INDEX uq_slot");
        }

        $legacyDoctorIdx = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND INDEX_NAME = 'idx_slots_doctor'
        ")->fetchColumn() > 0;

        if ($legacyDoctorIdx) {
            $this->db->exec("ALTER TABLE slots DROP INDEX idx_slots_doctor");
        }

        if ($hasDoctorId && !$hasPediatricianId) {
            $this->db->exec("ALTER TABLE slots CHANGE COLUMN doctor_id pediatrician_id INT NULL");
        } elseif (!$hasDoctorId && !$hasPediatricianId) {
            $this->db->exec("ALTER TABLE slots ADD COLUMN pediatrician_id INT NULL AFTER calendar_id");
        }

        $uniqueIndexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND INDEX_NAME = 'uq_slot_pediatrician_time'
        ")->fetchColumn() > 0;

        if (!$uniqueIndexExists) {
            $this->db->exec("
                ALTER TABLE slots
                ADD CONSTRAINT uq_slot_pediatrician_time
                UNIQUE (calendar_id, pediatrician_id, start_time)
            ");
        }

        $pediatricianIndexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND INDEX_NAME = 'idx_slots_pediatrician'
        ")->fetchColumn() > 0;

        if (!$pediatricianIndexExists) {
            $this->db->exec("ALTER TABLE slots ADD INDEX idx_slots_pediatrician (pediatrician_id)");
        }

        $foreignKeyExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'slots'
              AND CONSTRAINT_NAME = 'fk_slot_pediatrician'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ")->fetchColumn() > 0;

        if (!$foreignKeyExists) {
            $this->db->exec("
                ALTER TABLE slots
                ADD CONSTRAINT fk_slot_pediatrician
                FOREIGN KEY (pediatrician_id) REFERENCES pediatricians(pediatrician_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
            ");
        }
    }

    private function dropObsoleteDoctorScheduleTables(): void
    {
        $this->db->exec("DROP TABLE IF EXISTS doctor_schedule_exception_hours");
        $this->db->exec("DROP TABLE IF EXISTS doctor_schedule_exceptions");
        $this->db->exec("DROP TABLE IF EXISTS doctor_weekly_schedules");
    }

    public function createPatientsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS patients (
            patient_id               INT AUTO_INCREMENT PRIMARY KEY,
            guardian_id              INT NOT NULL,
            user_id                  INT NULL UNIQUE,
            first_name               VARCHAR(50) NOT NULL,
            middle_name              VARCHAR(50),
            last_name                VARCHAR(50) NOT NULL,
            birth_date               DATE NOT NULL,
            birth_time               TIME NULL,
            sex                      ENUM('Male', 'Female') NOT NULL,
            blood_type               ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown') NOT NULL DEFAULT 'Unknown',
            address                  VARCHAR(255),
            contact_number           VARCHAR(20),
            philhealth_no            VARCHAR(20) NULL,
            photo                    VARCHAR(255) NULL,
            created_at               TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at               TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_patient_guardian
                FOREIGN KEY (guardian_id) REFERENCES guardians(guardian_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_patient_user
                FOREIGN KEY (user_id) REFERENCES users(user_id)
                ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB;";
        $this->db->exec($sql);
    }

    private function removePatientClinicalDetailColumns(): void
    {
        $columnsToRemove = [
            'emergency_contact_phone',
            'emergency_contact_name',
            'immunization_status',
            'known_conditions',
            'allergies',
            'current_medications',
            'delivery_type',
            'birth_length_cm',
            'birth_weight_kg',
            'gestational_age_weeks',
        ];
        $placeholders = implode(', ', array_fill(0, count($columnsToRemove), '?'));
        $stmt = $this->db->prepare("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patients'
              AND COLUMN_NAME IN ({$placeholders})
        ");
        $stmt->execute($columnsToRemove);

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $column) {
            if (!in_array($column, $columnsToRemove, true)) {
                throw new \RuntimeException('Unexpected patient column returned during clinical-field removal.');
            }
            $this->db->exec("ALTER TABLE patients DROP COLUMN `{$column}`");
        }
    }

    public function createAppointmentsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS appointments (
            appointment_id      INT AUTO_INCREMENT PRIMARY KEY,
            patient_id          INT NOT NULL,
            slot_id             INT NOT NULL,
            service_id          INT NULL,
            booking_type        ENUM('Online', 'Walk-in') NOT NULL DEFAULT 'Online',
            status              ENUM('Scheduled', 'Arrived', 'Completed', 'Cancelled', 'Missed') NOT NULL DEFAULT 'Scheduled',
            remarks             VARCHAR(255) NULL,
            created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_appointment_patient
                FOREIGN KEY (patient_id) REFERENCES patients(patient_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_appointment_slot
                FOREIGN KEY (slot_id) REFERENCES slots(slot_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_appointment_service
                FOREIGN KEY (service_id) REFERENCES service(service_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_appointments_patient (patient_id),
            INDEX idx_appointments_slot (slot_id),
            INDEX idx_appointments_service (service_id),
            INDEX idx_appointments_booking_type (booking_type),
            INDEX idx_appointments_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createQueueTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS queue (
            queue_id          INT AUTO_INCREMENT PRIMARY KEY,
            appointment_id    INT NOT NULL UNIQUE,
            doctor_queue_id   INT NULL,
            queue_number      INT NOT NULL,
            queue_status      ENUM('Waiting', 'In Progress', 'Done', 'Skipped') NOT NULL DEFAULT 'Waiting',
            called_time       TIME NULL,
            completed_time    TIME NULL,
            created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_queue_appointment
                FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
                ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_queue_doctor_queue
                FOREIGN KEY (doctor_queue_id) REFERENCES doctor_queue(doctor_queue_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT uq_queue_doctor_number UNIQUE (doctor_queue_id, queue_number),
            INDEX idx_queue_status (queue_status),
            INDEX idx_queue_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function renameLegacyDoctorDailyQueuesTable(): void
    {
        $legacyTableExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'doctor_daily_queues'
        ")->fetchColumn() > 0;
        $doctorQueueTableExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'doctor_queue'
        ")->fetchColumn() > 0;

        if ($legacyTableExists && $doctorQueueTableExists) {
            throw new \RuntimeException(
                'Both doctor_daily_queues and doctor_queue exist. Reconcile their records before rerunning migrations.'
            );
        }

        if ($legacyTableExists) {
            $this->db->exec("RENAME TABLE doctor_daily_queues TO doctor_queue");
        }
    }

    public function createDoctorQueueTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS doctor_queue (
            doctor_queue_id   INT AUTO_INCREMENT PRIMARY KEY,
            doctor_id         INT NOT NULL,
            calendar_id       INT NOT NULL,
            next_number       INT NOT NULL DEFAULT 1,
            created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT uq_doctor_queue_doctor_calendar UNIQUE (doctor_id, calendar_id),
            CONSTRAINT chk_doctor_queue_next_number CHECK (next_number > 0),
            CONSTRAINT fk_doctor_queue_doctor
                FOREIGN KEY (doctor_id) REFERENCES pediatricians(pediatrician_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_doctor_queue_calendar
                FOREIGN KEY (calendar_id) REFERENCES calendar(calendar_id)
                ON DELETE CASCADE ON UPDATE CASCADE,
            INDEX idx_doctor_queue_calendar (calendar_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function ensureQueueDoctorQueueColumn(): void
    {
        $columnExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'queue'
              AND COLUMN_NAME = 'doctor_queue_id'
        ")->fetchColumn() > 0;

        if (!$columnExists) {
            $this->db->exec("ALTER TABLE queue ADD COLUMN doctor_queue_id INT NULL AFTER appointment_id");
        }

        $uniqueIndexExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'queue'
              AND INDEX_NAME = 'uq_queue_doctor_number'
        ")->fetchColumn() > 0;

        if (!$uniqueIndexExists) {
            $this->db->exec("
                ALTER TABLE queue
                ADD CONSTRAINT uq_queue_doctor_number
                UNIQUE (doctor_queue_id, queue_number)
            ");
        }

        $foreignKeyExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'queue'
              AND COLUMN_NAME = 'doctor_queue_id'
              AND REFERENCED_TABLE_NAME = 'doctor_queue'
              AND REFERENCED_COLUMN_NAME = 'doctor_queue_id'
        ")->fetchColumn() > 0;

        if (!$foreignKeyExists) {
            $this->db->exec("
                ALTER TABLE queue
                ADD CONSTRAINT fk_queue_doctor_queue
                FOREIGN KEY (doctor_queue_id) REFERENCES doctor_queue(doctor_queue_id)
                ON DELETE RESTRICT ON UPDATE CASCADE
            ");
        }

        $this->backfillDoctorQueues();
    }

    private function backfillDoctorQueues(): void
    {
        $this->db->exec("
            INSERT INTO doctor_queue (doctor_id, calendar_id, next_number)
            SELECT s.pediatrician_id, s.calendar_id, MAX(q.queue_number) + 1
            FROM queue q
            JOIN appointments a ON a.appointment_id = q.appointment_id
            JOIN slots s ON s.slot_id = a.slot_id
            WHERE s.pediatrician_id IS NOT NULL
            GROUP BY s.pediatrician_id, s.calendar_id
            ON DUPLICATE KEY UPDATE
                next_number = GREATEST(next_number, VALUES(next_number))
        ");

        $this->db->exec("
            UPDATE queue q
            JOIN appointments a ON a.appointment_id = q.appointment_id
            JOIN slots s ON s.slot_id = a.slot_id
            JOIN doctor_queue dq
              ON dq.doctor_id = s.pediatrician_id
             AND dq.calendar_id = s.calendar_id
            SET q.doctor_queue_id = dq.doctor_queue_id
            WHERE s.pediatrician_id IS NOT NULL
        ");

        $queueNumberOffset = (int) $this->db->query("
            SELECT COALESCE(MAX(queue_number), 0) + (SELECT COUNT(*) FROM slots) + 1
            FROM queue
        ")->fetchColumn();

        $stmt = $this->db->prepare("
            UPDATE queue
            SET queue_number = queue_number + ?
            WHERE doctor_queue_id IS NOT NULL
        ");
        $stmt->execute([$queueNumberOffset]);

        $this->db->exec("
            UPDATE queue q
            JOIN appointments a ON a.appointment_id = q.appointment_id
            JOIN slots current_slot ON current_slot.slot_id = a.slot_id
            SET q.queue_number = (
                SELECT COUNT(*)
                FROM slots ordered_slot
                WHERE ordered_slot.calendar_id = current_slot.calendar_id
                  AND ordered_slot.pediatrician_id = current_slot.pediatrician_id
                  AND (
                      ordered_slot.start_time < current_slot.start_time
                      OR (
                          ordered_slot.start_time = current_slot.start_time
                          AND ordered_slot.slot_id <= current_slot.slot_id
                      )
                  )
            )
            WHERE q.doctor_queue_id IS NOT NULL
              AND current_slot.pediatrician_id IS NOT NULL
        ");

        $this->db->exec("
            UPDATE doctor_queue dq
            LEFT JOIN (
                SELECT pediatrician_id, calendar_id, COUNT(*) AS slot_count
                FROM slots
                WHERE pediatrician_id IS NOT NULL
                GROUP BY pediatrician_id, calendar_id
            ) slot_counts
              ON slot_counts.pediatrician_id = dq.doctor_id
             AND slot_counts.calendar_id = dq.calendar_id
            SET dq.next_number = COALESCE(slot_counts.slot_count, 0) + 1
        ");
    }

    private function createPatientVitalSignsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS patient_vital_signs (
            vital_sign_id INT AUTO_INCREMENT PRIMARY KEY,
            well_child_encounter_id INT NULL,
            temperature_c DECIMAL(4,1) NULL,
            pulse_rate_bpm SMALLINT UNSIGNED NULL,
            respiratory_rate_per_min SMALLINT UNSIGNED NULL,
            systolic_bp_mmhg SMALLINT UNSIGNED NULL,
            diastolic_bp_mmhg SMALLINT UNSIGNED NULL,
            oxygen_saturation_pct DECIMAL(5,2) NULL,
            weight_kg DECIMAL(7,3) NULL,
            height_cm DECIMAL(6,2) NULL,
            head_circumference_cm DECIMAL(5,2) NULL,
            measured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            notes TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_patient_vital_sign_encounter
                FOREIGN KEY (well_child_encounter_id) REFERENCES well_child_encounters(well_child_encounter_id)
                ON DELETE CASCADE ON UPDATE CASCADE,
            UNIQUE INDEX uniq_patient_vital_signs_encounter (well_child_encounter_id),
            CONSTRAINT chk_patient_vital_sign_temperature
                CHECK (temperature_c IS NULL OR temperature_c BETWEEN 25.0 AND 45.0),
            CONSTRAINT chk_patient_vital_sign_spo2
                CHECK (oxygen_saturation_pct IS NULL OR oxygen_saturation_pct BETWEEN 0.00 AND 100.00),
            CONSTRAINT chk_patient_vital_sign_pulse
                CHECK (pulse_rate_bpm IS NULL OR pulse_rate_bpm BETWEEN 1 AND 300),
            CONSTRAINT chk_patient_vital_sign_respiratory_rate
                CHECK (respiratory_rate_per_min IS NULL OR respiratory_rate_per_min BETWEEN 1 AND 150),
            CONSTRAINT chk_patient_vital_sign_systolic
                CHECK (systolic_bp_mmhg IS NULL OR systolic_bp_mmhg BETWEEN 1 AND 300),
            CONSTRAINT chk_patient_vital_sign_diastolic
                CHECK (diastolic_bp_mmhg IS NULL OR diastolic_bp_mmhg BETWEEN 1 AND 200),
            CONSTRAINT chk_patient_vital_sign_weight
                CHECK (weight_kg IS NULL OR weight_kg BETWEEN 0.001 AND 300),
            CONSTRAINT chk_patient_vital_sign_height
                CHECK (height_cm IS NULL OR height_cm BETWEEN 0.1 AND 250),
            CONSTRAINT chk_patient_vital_sign_head_circ
                CHECK (head_circumference_cm IS NULL OR head_circumference_cm BETWEEN 10.00 AND 100.00),
            CONSTRAINT chk_patient_vital_sign_blood_pressure
                CHECK ((systolic_bp_mmhg IS NULL AND diastolic_bp_mmhg IS NULL)
                    OR (systolic_bp_mmhg IS NOT NULL AND diastolic_bp_mmhg IS NOT NULL)),
            CONSTRAINT chk_patient_vital_sign_bp_order
                CHECK (systolic_bp_mmhg IS NULL OR diastolic_bp_mmhg IS NULL
                    OR diastolic_bp_mmhg < systolic_bp_mmhg)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    private function ensurePatientVitalSignsColumns(): void
    {
        $columns = $this->db->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_vital_signs'
              AND COLUMN_NAME = ?
        ");

        $columns->execute(['head_circumference_cm']);
        if ((int) $columns->fetchColumn() === 0) {
            $this->db->exec("ALTER TABLE patient_vital_signs ADD COLUMN head_circumference_cm DECIMAL(5,2) NULL AFTER height_cm");
        }

        foreach (['clinic_encounter_id', 'recorded_by_user_id', 'pain_score'] as $legacyCol) {
            $columns->execute([$legacyCol]);
            if ((int) $columns->fetchColumn() > 0) {

                $fkStmt = $this->db->prepare("
                    SELECT CONSTRAINT_NAME
                    FROM information_schema.KEY_COLUMN_USAGE
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'patient_vital_signs'
                      AND COLUMN_NAME = ?
                      AND REFERENCED_TABLE_NAME IS NOT NULL
                ");
                $fkStmt->execute([$legacyCol]);
                $fks = $fkStmt->fetchAll(PDO::FETCH_COLUMN);
                foreach ($fks as $fk) {
                    $this->db->exec("ALTER TABLE patient_vital_signs DROP FOREIGN KEY `{$fk}`");
                }
                $this->db->exec("ALTER TABLE patient_vital_signs DROP COLUMN `{$legacyCol}`");
            }
        }
    }

    private function migrateVitalSignsToEncounterKey(): void
    {
        if (!$this->vitalColumnExists('well_child_encounter_id')) {
            $this->db->exec('ALTER TABLE patient_vital_signs ADD COLUMN well_child_encounter_id INT NULL AFTER vital_sign_id');
        }

        $needsBackfill = $this->vitalColumnExists('patient_id') || $this->vitalColumnExists('appointment_id');

        if ($needsBackfill) {
            $this->backfillVitalSignEncounterKeys();
        }

        if ($needsBackfill) {
            $this->dropVitalSignLink('patient_id');
            $this->dropVitalSignLink('appointment_id');
        }

        $this->db->exec('ALTER TABLE patient_vital_signs MODIFY COLUMN well_child_encounter_id INT NOT NULL');

        $uniqueIndex = $this->db->prepare("
            SELECT COUNT(*) FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patient_vital_signs'
              AND INDEX_NAME = 'uniq_patient_vital_signs_encounter'
        ");
        $uniqueIndex->execute();
        if ((int) $uniqueIndex->fetchColumn() === 0) {
            $this->db->exec('CREATE UNIQUE INDEX uniq_patient_vital_signs_encounter ON patient_vital_signs(well_child_encounter_id)');
        }

        $foreignKey = $this->db->prepare("
            SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'patient_vital_signs'
              AND CONSTRAINT_NAME = 'fk_patient_vital_sign_encounter'
        ");
        $foreignKey->execute();
        if ((int) $foreignKey->fetchColumn() === 0) {
            $this->db->exec('ALTER TABLE patient_vital_signs ADD CONSTRAINT fk_patient_vital_sign_encounter FOREIGN KEY (well_child_encounter_id) REFERENCES well_child_encounters(well_child_encounter_id) ON DELETE CASCADE ON UPDATE CASCADE');
        }
    }

    private function backfillVitalSignEncounterKeys(): void
    {
        $rows = $this->db->query("
            SELECT vital_sign_id,
                   COALESCE(" . ($this->vitalColumnExists('appointment_id') ? 'appointment_id' : '0') . ", 0) AS appointment_id,
                   COALESCE(" . ($this->vitalColumnExists('patient_id') ? 'patient_id' : '0') . ", 0) AS patient_id
            FROM patient_vital_signs
            WHERE well_child_encounter_id IS NULL
            ORDER BY patient_id ASC, measured_at DESC, vital_sign_id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $link = $this->db->prepare('UPDATE patient_vital_signs SET well_child_encounter_id = ? WHERE vital_sign_id = ?');
        $discard = $this->db->prepare('DELETE FROM patient_vital_signs WHERE vital_sign_id = ?');

        foreach ($rows as $row) {
            $vitalSignId = (int) $row['vital_sign_id'];
            $encounterId = $this->claimEncounterForVitals((int) $row['appointment_id'], (int) $row['patient_id']);
            if ($encounterId > 0) {
                $link->execute([$encounterId, $vitalSignId]);
                continue;
            }
            $discard->execute([$vitalSignId]);
        }
    }

    private function claimEncounterForVitals(int $appointmentId, int $patientId): int
    {
        $appointments = $appointmentId > 0 ? [$appointmentId] : [];

        if ($patientId > 0) {
            $stmt = $this->db->prepare('SELECT appointment_id FROM appointments WHERE patient_id = ? ORDER BY appointment_id DESC');
            $stmt->execute([$patientId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
                if (!in_array((int) $id, $appointments, true)) {
                    $appointments[] = (int) $id;
                }
            }
        }

        $encounterStmt = $this->db->prepare('SELECT well_child_encounter_id FROM well_child_encounters WHERE appointment_id = ? LIMIT 1');
        $takenStmt = $this->db->prepare('SELECT COUNT(*) FROM patient_vital_signs WHERE well_child_encounter_id = ?');
        $createStmt = $this->db->prepare("
            INSERT INTO well_child_encounters (appointment_id, milestone_stage, status, created_at, updated_at)
            VALUES (?, 'Annual', 'Draft', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

        foreach ($appointments as $id) {
            $encounterStmt->execute([$id]);
            $encounterId = (int) $encounterStmt->fetchColumn();
            if ($encounterId <= 0) {
                $createStmt->execute([$id]);
                $encounterId = (int) $this->db->lastInsertId();
            }
            if ($encounterId <= 0) {
                continue;
            }

            $takenStmt->execute([$encounterId]);
            if ((int) $takenStmt->fetchColumn() > 0) {
                continue;
            }

            return $encounterId;
        }

        return 0;
    }

    private function vitalColumnExists(string $column): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patient_vital_signs' AND COLUMN_NAME = ?
        ");
        $stmt->execute([$column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function dropVitalSignLink(string $column): void
    {
        if (!$this->vitalColumnExists($column)) {
            return;
        }

        $fkStmt = $this->db->prepare("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patient_vital_signs'
              AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        $fkStmt->execute([$column]);
        foreach ($fkStmt->fetchAll(PDO::FETCH_COLUMN) as $fk) {
            $this->db->exec("ALTER TABLE patient_vital_signs DROP FOREIGN KEY `{$fk}`");
        }

        $indexStmt = $this->db->prepare("
            SELECT DISTINCT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patient_vital_signs'
              AND COLUMN_NAME = ? AND INDEX_NAME <> 'PRIMARY'
        ");
        $indexStmt->execute([$column]);
        foreach ($indexStmt->fetchAll(PDO::FETCH_COLUMN) as $index) {
            $this->db->exec("ALTER TABLE patient_vital_signs DROP INDEX `{$index}`");
        }

        $this->db->exec("ALTER TABLE patient_vital_signs DROP COLUMN `{$column}`");
    }

    public function createWellChildEncountersTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS well_child_encounters (
            well_child_encounter_id INT AUTO_INCREMENT PRIMARY KEY,
            appointment_id INT NOT NULL UNIQUE,
            milestone_stage VARCHAR(30) NULL DEFAULT NULL,
            feeding_modality ENUM(
                'Exclusive Breastfeeding',
                'Formula',
                'Mixed Breast & Formula',
                'Transitioning to Solids',
                'Table Foods'
            ) NULL,
            feeding_details VARCHAR(255) NULL,
            sleep_pattern VARCHAR(255) NULL,
            elimination_pattern VARCHAR(255) NULL,
            anticipatory_guidance TEXT NULL,
            clinical_assessment TEXT NULL,
            treatment_plan TEXT NULL,
            next_visit_target_date DATE NULL,
            status ENUM('Draft', 'Completed') NOT NULL DEFAULT 'Draft',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_wce_appointment
                FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
                ON DELETE RESTRICT ON UPDATE CASCADE,
            INDEX idx_wce_milestone_stage (milestone_stage),
            INDEX idx_wce_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createWellChildPhysicalExamsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS well_child_physical_exams (
            physical_exam_id INT AUTO_INCREMENT PRIMARY KEY,
            well_child_encounter_id INT NOT NULL UNIQUE,
            general_appearance ENUM('Normal', 'Abnormal', 'Deferred') NULL DEFAULT NULL,
            head_fontanelles ENUM('Normal / Open Flat', 'Bulging', 'Sunken', 'Closed / Fused', 'Abnormal') NULL DEFAULT NULL,
            eyes_red_reflex ENUM('Normal / Symmetric', 'Abnormal', 'Absent', 'Strabismus Detected') NULL DEFAULT NULL,
            ears_nose_throat ENUM('Normal', 'Abnormal', 'Deferred') NULL DEFAULT NULL,
            teeth_and_gums ENUM('Normal', 'Early Caries', 'Teething', 'Erupted Teeth Normal', 'Deferred') NULL DEFAULT NULL,
            cardiovascular ENUM('Normal', 'Innocent Flow Murmur', 'Pathologic Murmur', 'Abnormal Pulses') NULL DEFAULT NULL,
            respiratory_lungs ENUM('Normal Clear', 'Wheezing', 'Stridor', 'Retractions / Distress', 'Abnormal') NULL DEFAULT NULL,
            abdomen_and_umbilicus ENUM('Normal Soft', 'Umbilical Hernia', 'Organomegaly', 'Tenderness', 'Abnormal') NULL DEFAULT NULL,
            genitourinary ENUM('Normal Male', 'Normal Female', 'Undescended Testicle(s)', 'Phimosis', 'Labial Adhesions', 'Abnormal') NULL DEFAULT NULL,
            musculoskeletal_hips ENUM('Normal / Stable', 'Ortolani Positive', 'Barlow Positive', 'Asymmetric Folds', 'Abnormal') NULL DEFAULT NULL,
            spine_and_back ENUM('Normal Straight', 'Sacral Dimple', 'Scoliosis Detected', 'Abnormal') NULL DEFAULT NULL,
            skin_and_integument ENUM('Clear / Normal', 'Atopic Eczema', 'Diaper Dermatitis', 'Birthmarks / Hemangioma', 'Abnormal') NULL DEFAULT NULL,
            neurological_reflexes ENUM('Normal for Age', 'Hypotonia', 'Hypertonia', 'Primitive Reflexes Intact', 'Abnormal') NULL DEFAULT NULL,
            exam_abnormal_notes TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_wcpe_encounter
                FOREIGN KEY (well_child_encounter_id) REFERENCES well_child_encounters(well_child_encounter_id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createWellChildScreeningsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS well_child_screenings (
            screening_id INT AUTO_INCREMENT PRIMARY KEY,
            well_child_encounter_id INT NOT NULL UNIQUE,
            gross_motor_status ENUM('Well Ahead for Age', 'Ahead for Age', 'Developing Well', 'On Track for Age', 'Needs Practice / Monitor', 'Behind for Age', 'Significantly Behind for Age') NULL DEFAULT 'On Track for Age',
            gross_motor_notes VARCHAR(255) NULL,
            fine_motor_status ENUM('Well Ahead for Age', 'Ahead for Age', 'Developing Well', 'On Track for Age', 'Needs Practice / Monitor', 'Behind for Age', 'Significantly Behind for Age') NULL DEFAULT 'On Track for Age',
            fine_motor_notes VARCHAR(255) NULL,
            language_status ENUM('Well Ahead for Age', 'Ahead for Age', 'Developing Well', 'On Track for Age', 'Needs Practice / Monitor', 'Behind for Age', 'Significantly Behind for Age') NULL DEFAULT 'On Track for Age',
            language_notes VARCHAR(255) NULL,
            social_emotional_status ENUM('Well Ahead for Age', 'Ahead for Age', 'Developing Well', 'On Track for Age', 'Needs Practice / Monitor', 'Behind for Age', 'Significantly Behind for Age') NULL DEFAULT 'On Track for Age',
            social_emotional_notes VARCHAR(255) NULL,
            asq_developmental_result ENUM('Exceptional Overall Progress', 'Strong Overall Progress', 'Good Overall Progress', 'Healthy & On Track for Age', 'Mild Concern / Close Follow-Up', 'Moderate Concern / Needs Evaluation', 'High Priority / Specialist Referral') NULL DEFAULT 'Healthy & On Track for Age',
            mchat_autism_result ENUM('Strong Social & Play Skills', 'Good Social Engagement', 'Low Autism Risk (Normal)', 'Typical Social Response (Pass)', 'Borderline / Follow-Up Needed', 'Moderate Autism Risk (Refer)', 'High Autism Risk (Urgent Referral)') NULL DEFAULT 'Typical Social Response (Pass)',
            vision_screening_result ENUM('Excellent Vision & Eye Alignment', 'Clear & Sharp Vision', 'Good Visual Tracking', 'Normal Vision for Age (Pass)', 'Borderline Vision / Recheck Soon', 'Vision Concern (Eye Specialist)', 'Urgent Eye Referral Needed') NULL DEFAULT 'Normal Vision for Age (Pass)',
            hearing_screening_result ENUM('Excellent Hearing & Ear Health', 'Clear Hearing Response', 'Good Sound Awareness', 'Normal Hearing for Age (Pass)', 'Borderline Hearing / Recheck', 'Hearing Concern (Audiology Refer)', 'Urgent Hearing Referral Needed') NULL DEFAULT 'Normal Hearing for Age (Pass)',
            anemia_risk_level ENUM('Optimal Iron & Healthy Blood', 'Strong Iron Nutrition', 'Low Anemia Risk (Protected)', 'Normal Iron Risk for Age', 'Mild Diet Risk (Iron Counseling)', 'Moderate Anemia Risk (Check Blood)', 'High Anemia Risk (Lab & Treatment)') NULL DEFAULT 'Normal Iron Risk for Age',
            lead_risk_level ENUM('Lead-Safe Home & Environment', 'Very Low Lead Exposure Risk', 'Low Lead Risk (Protected)', 'Normal / Safe Lead Check', 'Possible Exposure (Monitor)', 'Elevated Lead Risk (Blood Test)', 'High Lead Risk (Urgent Blood Test)') NULL DEFAULT 'Normal / Safe Lead Check',
            screening_recommendations TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_wcs_encounter
                FOREIGN KEY (well_child_encounter_id) REFERENCES well_child_encounters(well_child_encounter_id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
        $this->ensureWellChildScreeningDomainEnums();
    }

    public function ensureWellChildScreeningDomainEnums(): void
    {
        $columnSpecs = [
            'gross_motor_status' => [
                'default' => 'On Track for Age',
                'options' => [
                    'Well Ahead for Age',
                    'Ahead for Age',
                    'Developing Well',
                    'On Track for Age',
                    'Needs Practice / Monitor',
                    'Behind for Age',
                    'Significantly Behind for Age'
                ],
            ],
            'fine_motor_status' => [
                'default' => 'On Track for Age',
                'options' => [
                    'Well Ahead for Age',
                    'Ahead for Age',
                    'Developing Well',
                    'On Track for Age',
                    'Needs Practice / Monitor',
                    'Behind for Age',
                    'Significantly Behind for Age'
                ],
            ],
            'language_status' => [
                'default' => 'On Track for Age',
                'options' => [
                    'Well Ahead for Age',
                    'Ahead for Age',
                    'Developing Well',
                    'On Track for Age',
                    'Needs Practice / Monitor',
                    'Behind for Age',
                    'Significantly Behind for Age'
                ],
            ],
            'social_emotional_status' => [
                'default' => 'On Track for Age',
                'options' => [
                    'Well Ahead for Age',
                    'Ahead for Age',
                    'Developing Well',
                    'On Track for Age',
                    'Needs Practice / Monitor',
                    'Behind for Age',
                    'Significantly Behind for Age'
                ],
            ],
            'asq_developmental_result' => [
                'default' => 'Healthy & On Track for Age',
                'options' => [
                    'Exceptional Overall Progress',
                    'Strong Overall Progress',
                    'Good Overall Progress',
                    'Healthy & On Track for Age',
                    'Mild Concern / Close Follow-Up',
                    'Moderate Concern / Needs Evaluation',
                    'High Priority / Specialist Referral'
                ],
            ],
            'mchat_autism_result' => [
                'default' => 'Typical Social Response (Pass)',
                'options' => [
                    'Strong Social & Play Skills',
                    'Good Social Engagement',
                    'Low Autism Risk (Normal)',
                    'Typical Social Response (Pass)',
                    'Borderline / Follow-Up Needed',
                    'Moderate Autism Risk (Refer)',
                    'High Autism Risk (Urgent Referral)'
                ],
            ],
            'vision_screening_result' => [
                'default' => 'Normal Vision for Age (Pass)',
                'options' => [
                    'Excellent Vision & Eye Alignment',
                    'Clear & Sharp Vision',
                    'Good Visual Tracking',
                    'Normal Vision for Age (Pass)',
                    'Borderline Vision / Recheck Soon',
                    'Vision Concern (Eye Specialist)',
                    'Urgent Eye Referral Needed'
                ],
            ],
            'hearing_screening_result' => [
                'default' => 'Normal Hearing for Age (Pass)',
                'options' => [
                    'Excellent Hearing & Ear Health',
                    'Clear Hearing Response',
                    'Good Sound Awareness',
                    'Normal Hearing for Age (Pass)',
                    'Borderline Hearing / Recheck',
                    'Hearing Concern (Audiology Refer)',
                    'Urgent Hearing Referral Needed'
                ],
            ],
            'anemia_risk_level' => [
                'default' => 'Normal Iron Risk for Age',
                'options' => [
                    'Optimal Iron & Healthy Blood',
                    'Strong Iron Nutrition',
                    'Low Anemia Risk (Protected)',
                    'Normal Iron Risk for Age',
                    'Mild Diet Risk (Iron Counseling)',
                    'Moderate Anemia Risk (Check Blood)',
                    'High Anemia Risk (Lab & Treatment)'
                ],
            ],
            'lead_risk_level' => [
                'default' => 'Normal / Safe Lead Check',
                'options' => [
                    'Lead-Safe Home & Environment',
                    'Very Low Lead Exposure Risk',
                    'Low Lead Risk (Protected)',
                    'Normal / Safe Lead Check',
                    'Possible Exposure (Monitor)',
                    'Elevated Lead Risk (Blood Test)',
                    'High Lead Risk (Urgent Blood Test)'
                ],
            ],
        ];

        $legacyRankMap = [
            'Significantly Advanced' => 0,
            'Advanced' => 1,
            'Early Emerging' => 2,
            'Emerging' => 2,
            'Average / Expected for Age' => 3,
            'Achieved for Age' => 3,
            'Pass / On Schedule' => 3,
            'Low Risk (0-2)' => 3,
            'Pass' => 3,
            'Low Risk' => 3,
            'Mild Delay' => 4,
            'Moderate Delay' => 5,
            'Significantly Delayed' => 6,
            'Delayed / Not Achieved' => 6,
        ];

        foreach ($columnSpecs as $column => $spec) {
            $this->db->exec("ALTER TABLE well_child_screenings MODIFY COLUMN {$column} VARCHAR(80) NULL");

            $opts = $spec['options'];
            foreach ($legacyRankMap as $oldVal => $idx) {
                $newVal = $opts[$idx] ?? $spec['default'];
                $stmt = $this->db->prepare("UPDATE well_child_screenings SET {$column} = ? WHERE {$column} = ?");
                $stmt->execute([$newVal, $oldVal]);
            }

            $placeholders = implode(',', array_fill(0, count($opts), '?'));
            $cleanupStmt = $this->db->prepare(
                "UPDATE well_child_screenings SET {$column} = ? WHERE {$column} IS NOT NULL AND {$column} NOT IN ({$placeholders})"
            );
            $cleanupStmt->execute(array_merge([$spec['default']], $opts));

            $enumQuoted = implode(', ', array_map(fn ($v) => $this->db->quote($v), $opts));
            $defaultQuoted = $this->db->quote($spec['default']);
            $this->db->exec("ALTER TABLE well_child_screenings MODIFY COLUMN {$column} ENUM({$enumQuoted}) NULL DEFAULT {$defaultQuoted}");
        }
    }

    public function createWellChildImmunizationsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS well_child_immunizations (
            immunization_id INT AUTO_INCREMENT PRIMARY KEY,
            well_child_encounter_id INT NOT NULL,
            vaccine_name VARCHAR(100) NULL DEFAULT NULL,
            dose_number VARCHAR(20) NULL DEFAULT NULL,
            lot_number VARCHAR(50) NULL,
            expiration_date DATE NULL,
            injection_site VARCHAR(50) NULL,
            reaction_notes VARCHAR(255) NULL,
            administered_date DATE NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_wci_encounter
                FOREIGN KEY (well_child_encounter_id) REFERENCES well_child_encounters(well_child_encounter_id)
                ON DELETE CASCADE ON UPDATE CASCADE,
            INDEX idx_wci_encounter (well_child_encounter_id),
            INDEX idx_wci_vaccine (vaccine_name),
            INDEX idx_wci_date (administered_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        $this->db->exec($sql);
    }

    public function createPatientPrescriptionsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `patient_prescriptions` (
            `prescription_id` INT AUTO_INCREMENT PRIMARY KEY,
            `appointment_id` INT NOT NULL,
            `patient_weight_kg` DECIMAL(6, 3) NOT NULL COMMENT 'Age-based WHO reference weight (kg) used to calculate the dose',
            `medication_name` VARCHAR(255) NOT NULL COMMENT 'e.g. Paracetamol, Amoxicillin, Cetirizine',
            `preparation_type` VARCHAR(100) NOT NULL COMMENT 'Drops, Syrup, Suspension, Chewable, Tablet',
            `concentration` VARCHAR(100) NOT NULL COMMENT 'e.g. 100 mg/mL, 250 mg/5 mL, 125 mg/5 mL',
            `target_dosage_mg_per_kg` DECIMAL(6, 2) NULL COMMENT 'Target dose e.g. 15 mg/kg/dose or 50 mg/kg/day',
            `calculated_dose_mg` DECIMAL(8, 2) NOT NULL COMMENT 'Calculated dose in milligrams',
            `calculated_dose_ml` DECIMAL(8, 2) NOT NULL COMMENT 'Calculated dose in mL for liquids',
            `instructions` TEXT NULL COMMENT 'Special instructions e.g. with meals, for fever > 38.5C',
            `indication` VARCHAR(255) NULL COMMENT 'Condition, illness or symptom the medication was prescribed for',
            `status` ENUM('Active', 'Completed', 'Discontinued') NOT NULL DEFAULT 'Active',
            `prescribed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_rx_appointment` (`appointment_id`),
            CONSTRAINT `fk_rx_appointment`
                FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $this->db->exec($sql);
        $this->ensurePatientPrescriptionIndicationColumn();
        $this->dropPatientPrescriptionScheduleColumns();
        $this->syncPatientPrescriptionWeightComment();
    }

    private function ensurePatientPrescriptionIndicationColumn(): void
    {
        $columnExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_prescriptions'
              AND COLUMN_NAME = 'indication'
        ")->fetchColumn() > 0;

        if (!$columnExists) {
            $this->db->exec("
                ALTER TABLE patient_prescriptions
                ADD COLUMN indication VARCHAR(255) NULL
                COMMENT 'Condition, illness or symptom the medication was prescribed for'
                AFTER instructions
            ");
        }
    }

    private function syncPatientPrescriptionWeightComment(): void
    {
        $comment = 'Age-based WHO reference weight (kg) used to calculate the dose';

        $current = (string) $this->db->query("
            SELECT COLUMN_COMMENT
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_prescriptions'
              AND COLUMN_NAME = 'patient_weight_kg'
        ")->fetchColumn();

        if ($current !== '' && $current !== $comment) {
            $escaped = str_replace("'", "''", $comment);
            $this->db->exec("
                ALTER TABLE patient_prescriptions
                MODIFY COLUMN patient_weight_kg DECIMAL(6, 3) NOT NULL COMMENT '{$escaped}'
            ");
        }
    }

    private function dropPatientPrescriptionScheduleColumns(): void
    {
        $existing = $this->db->query("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'patient_prescriptions'
              AND COLUMN_NAME IN ('frequency', 'duration_days')
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($existing as $column) {
            $this->db->exec("ALTER TABLE patient_prescriptions DROP COLUMN `$column`");
        }
    }

    private function dropClinicalEncountersTable(): void
    {
        $tableExists = (int) $this->db->query("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'clinical_encounters'
        ")->fetchColumn() > 0;

        if ($tableExists) {

            $fks = $this->db->query("
                SELECT TABLE_NAME, CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
                  AND REFERENCED_TABLE_NAME = 'clinical_encounters'
            ")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($fks as $fk) {
                $table = '`' . $fk['TABLE_NAME'] . '`';
                $constraint = '`' . $fk['CONSTRAINT_NAME'] . '`';
                $this->db->exec("ALTER TABLE {$table} DROP FOREIGN KEY {$constraint}");
            }

            $this->db->exec("DROP TABLE IF EXISTS clinical_encounters");
        }

        $this->db->exec("DROP TABLE IF EXISTS checkups");
        $this->db->exec("DROP TABLE IF EXISTS clinical_encounter_vitals");
        $this->db->exec("DROP TABLE IF EXISTS clinical_encounter_diagnoses");
    }

    public function createIndexes(): void
    {
        $indexes = [
            'idx_patients_lastname'    => 'CREATE INDEX idx_patients_lastname ON patients(last_name);',
            'idx_appointments_status'  => 'CREATE INDEX idx_appointments_status ON appointments(status);',
            'idx_calendar_date_status' => 'CREATE INDEX idx_calendar_date_status ON calendar(calendar_date, availability_status, is_open);',
            'idx_patients_guardian'    => 'CREATE INDEX idx_patients_guardian ON patients(guardian_id);',
            'idx_patients_dob_sex'     => 'CREATE INDEX idx_patients_dob_sex ON patients(birth_date, sex);',
            'idx_guardians_contact'    => 'CREATE INDEX idx_guardians_contact ON guardians(contact_number, relationship);',
            'idx_guardians_email'      => 'CREATE INDEX idx_guardians_email ON guardians(email);',
            'idx_patients_user'        => 'CREATE INDEX idx_patients_user ON patients(user_id);',
        ];

        foreach ($indexes as $indexName => $statement) {
            $exists = $this->db->query("
                SELECT COUNT(*) FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME = '{$indexName}'
            ")->fetchColumn();

            if ((int) $exists === 0) {
                $this->db->exec($statement);
            }
        }
    }

    public function createTriggers(): void
    {
        $this->db->exec("DROP TRIGGER IF EXISTS trg_no_sunday_slot;");
        $this->db->exec("CREATE TRIGGER trg_no_sunday_slot
            BEFORE INSERT ON slots
            FOR EACH ROW
            BEGIN
                DECLARE v_date DATE;
                SELECT calendar_date INTO v_date FROM calendar WHERE calendar_id = NEW.calendar_id;
                IF v_date IS NOT NULL AND DAYOFWEEK(v_date) = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Clinic slots cannot be created on Sundays.';
                END IF;
            END;");

        $this->db->exec("DROP TRIGGER IF EXISTS trg_no_sunday_slot_update;");
        $this->db->exec("CREATE TRIGGER trg_no_sunday_slot_update
            BEFORE UPDATE ON slots
            FOR EACH ROW
            BEGIN
                DECLARE v_date DATE;
                SELECT calendar_date INTO v_date FROM calendar WHERE calendar_id = NEW.calendar_id;
                IF v_date IS NOT NULL AND DAYOFWEEK(v_date) = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Clinic slots cannot be scheduled on Sundays.';
                END IF;
            END;");

        $this->db->exec("DROP TRIGGER IF EXISTS trg_no_sunday_appointment;");
        $this->db->exec("DROP TRIGGER IF EXISTS trg_no_sunday_appointment_update;");

        $this->db->exec("DROP TRIGGER IF EXISTS trg_prevent_appointment_delete;");
        $this->db->exec("CREATE TRIGGER trg_prevent_appointment_delete
            BEFORE DELETE ON appointments
            FOR EACH ROW
            BEGIN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Appointments cannot be deleted. Update status to Cancelled instead.';
            END;");

        $this->db->exec("DROP TRIGGER IF EXISTS trg_checkup_source_check;");
        $this->db->exec("DROP TRIGGER IF EXISTS trg_checkup_source_check_update;");
        $this->db->exec("DROP TRIGGER IF EXISTS trg_clinical_encounter_source_check;");
        $this->db->exec("DROP TRIGGER IF EXISTS trg_clinical_encounter_source_check_update;");
    }

    public function createViews(): void
    {
        $this->db->exec("CREATE OR REPLACE VIEW patient_appointment_schedule AS
            SELECT
                a.appointment_id,
                p.patient_id,
                CONCAT(
                    p.first_name, ' ',
                    COALESCE(CONCAT(p.middle_name, ' '), ''),
                    p.last_name
                ) AS patient_name,
                c.calendar_date AS schedule_date,
                s.start_time,
                s.end_time,
                COALESCE(at.service_name, 'Well-Child Visit & Preventive Care') AS service_name,
                a.status AS appointment_status,
                a.remarks
            FROM appointments a
            JOIN patients p
                ON a.patient_id = p.patient_id
            JOIN slots s
                ON a.slot_id = s.slot_id
            JOIN calendar c
                ON s.calendar_id = c.calendar_id
            LEFT JOIN service at
                ON at.service_id = a.service_id;");

        $this->db->exec("CREATE OR REPLACE VIEW daily_queue_board AS
            SELECT
                q.queue_id,
                q.doctor_queue_id,
                q.queue_number,
                COALESCE(dq.doctor_id, s.pediatrician_id) AS pediatrician_id,
                CONCAT_WS(
                    ' ',
                    NULLIF(d.first_name, ''),
                    NULLIF(d.middle_name, ''),
                    NULLIF(d.last_name, ''),
                    NULLIF(d.suffix, '')
                ) AS pediatrician_name,
                a.booking_type,
                c.calendar_date AS queue_date,
                s.start_time AS slot_start_time,
                s.end_time AS slot_end_time,
                q.called_time,
                q.completed_time,
                q.queue_status,
                p.patient_id,
                CONCAT(p.last_name, ', ', p.first_name) AS patient_name,
                a.appointment_id,
                COALESCE(at.service_name, 'Well-Child Visit & Preventive Care') AS service_name
            FROM queue q
            JOIN appointments a
                ON q.appointment_id = a.appointment_id
            JOIN patients p
                ON a.patient_id = p.patient_id
            JOIN slots s
                ON a.slot_id = s.slot_id
            JOIN calendar c
                ON s.calendar_id = c.calendar_id
            LEFT JOIN doctor_queue dq
                ON q.doctor_queue_id = dq.doctor_queue_id
            LEFT JOIN pediatricians d
                ON COALESCE(dq.doctor_id, s.pediatrician_id) = d.pediatrician_id
            LEFT JOIN service at
                ON at.service_id = a.service_id;");

    }

    public function createStoredProcedures(): void
    {
        $this->db->exec("DROP PROCEDURE IF EXISTS GetPatientAppointments;");
        $this->db->exec("CREATE PROCEDURE GetPatientAppointments(IN p_patient_id INT)
            BEGIN
                SELECT
                    a.appointment_id,
                    p.patient_id,
                    CONCAT(
                        p.first_name, ' ',
                        COALESCE(CONCAT(p.middle_name, ' '), ''),
                        p.last_name
                    ) AS patient_name,
                    c.calendar_date AS schedule_date,
                    s.start_time,
                    s.end_time,
                    COALESCE(at.service_name, 'Well-Child Visit & Preventive Care') AS service_name,
                    a.status AS appointment_status,
                    a.remarks
                FROM appointments a
                JOIN patients p
                    ON a.patient_id = p.patient_id
                JOIN slots s
                    ON a.slot_id = s.slot_id
                JOIN calendar c
                    ON s.calendar_id = c.calendar_id
                LEFT JOIN service at
                    ON at.service_id = a.service_id
                WHERE p.patient_id = p_patient_id
                ORDER BY c.calendar_date DESC, s.start_time DESC;
            END;");

        $this->db->exec("DROP PROCEDURE IF EXISTS GetPatientCheckUpHistory;");
        $this->db->exec("CREATE PROCEDURE GetPatientCheckUpHistory(IN p_patient_id INT)
            BEGIN
                SELECT
                    wce.well_child_encounter_id AS checkup_id,
                    DATE(wce.created_at) AS checkup_date,
                    u.username AS pediatrician,
                    wce.clinical_assessment AS notes,
                    'Well-Child Visit' AS visit_source
                FROM well_child_encounters wce
                JOIN appointments a
                    ON a.appointment_id = wce.appointment_id
                JOIN slots s
                    ON s.slot_id = a.slot_id
                JOIN pediatricians d
                    ON d.pediatrician_id = s.pediatrician_id
                JOIN users u
                    ON u.user_id = d.user_id
                WHERE a.patient_id = p_patient_id
                ORDER BY wce.created_at DESC, wce.well_child_encounter_id DESC;
            END;");

        $this->db->exec("DROP PROCEDURE IF EXISTS GetDailyClinicReport;");
        $this->db->exec("CREATE PROCEDURE GetDailyClinicReport(IN p_date DATE)
            BEGIN
                SELECT
                    (SELECT COUNT(*)
                     FROM appointments a
                     JOIN slots s ON a.slot_id = s.slot_id
                     JOIN calendar c ON s.calendar_id = c.calendar_id
                     WHERE c.calendar_date = p_date) AS appointment_count,
                    (SELECT COUNT(*)
                     FROM queue q
                     JOIN appointments a ON q.appointment_id = a.appointment_id
                     JOIN slots s ON a.slot_id = s.slot_id
                     JOIN calendar c ON s.calendar_id = c.calendar_id
                     WHERE c.calendar_date = p_date) AS queue_count,
                    (SELECT COUNT(*) FROM well_child_encounters WHERE DATE(created_at) = p_date) AS encounter_count;
            END;");
    }

    public function dropAppointmentTypeColumn(): void
    {
        try {
            $exists = $this->db->query("
                SELECT COUNT(*)
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME   = 'appointments'
                  AND COLUMN_NAME  = 'appointment_type'
            ")->fetchColumn();

            if ((int) $exists > 0) {
                $this->db->exec("ALTER TABLE appointments DROP COLUMN appointment_type");
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Failed to drop appointment_type column: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }
}

if (php_sapi_name() === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/bootstrap.php';
    echo "Running database migrations..." . PHP_EOL;
    $migration = new Migrations();
    $migration->run();
    echo "Database migrations completed successfully!" . PHP_EOL;
}
