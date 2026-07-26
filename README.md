# PassionCore Hospital Management System

Responsive PHP and MariaDB/MySQL hospital management application for XAMPP.

## Local URL

`http://localhost/PassionCoreHMS/`

## Core modules

- Authentication, roles, user management, and audit logging
- Patients and electronic medical records
- Doctors, departments, schedules, appointments, and queues
- Consultations, vital signs, diagnoses, and follow-up
- Prescriptions, medicine batches, dispensing, and stock alerts
- Laboratory test catalog, orders, samples, and results
- Wards, rooms, beds, admissions, transfers, and discharge
- Service pricing, invoices, payments, receipts, and CSV reports

## Environment

- PHP 8.2+
- MariaDB/MySQL
- Apache
- XAMPP

For production, copy `config/app.local.php.example` to
`config/app.local.php`, update its deployment path, and keep secure cookies
enabled. See `documentation/DEPLOYMENT.md` for the complete release and
rollback checklist.

Database setup is maintained in `database/schema.sql`.

## Database backup and restore

Backups are stored outside the web application by default:

```powershell
powershell -ExecutionPolicy Bypass -File D:\Projects\PassionCoreHMS\database\backup_database.ps1
```

Restore a backup to a separate test database:

```powershell
powershell -ExecutionPolicy Bypass -File D:\Projects\PassionCoreHMS\database\restore_database.ps1 `
  -BackupFile "D:\Projects\PassionCoreHMS_Backups\passioncore_hms-YYYYMMDD-HHMMSS.sql" `
  -Database passioncore_hms_restore_test
```

Restoring over the live database is destructive and therefore requires an
explicit confirmation switch:

```powershell
powershell -ExecutionPolicy Bypass -File D:\Projects\PassionCoreHMS\database\restore_database.ps1 `
  -BackupFile "D:\Projects\PassionCoreHMS_Backups\passioncore_hms-YYYYMMDD-HHMMSS.sql" `
  -Database passioncore_hms `
  -ConfirmLiveRestore
```

Stop Apache before restoring the live database. Keep MySQL running.

## Automated regression checks

Keep Apache and MySQL running, then execute:

```powershell
powershell -ExecutionPolicy Bypass -File D:\Projects\PassionCoreHMS\tests\run.ps1
```

The suite validates PHP syntax, HTTP availability, local Bootstrap loading,
blocked sensitive paths, and database integrity across appointments,
consultations, prescriptions, laboratory orders, admissions, beds, invoices,
and payments. Database checks are read-only and leave operational data
unchanged.

## Demonstration environment

Use the isolated, fictional dataset described in
`documentation/DEMO.md`. The reset command creates a database whose name ends
in `_demo` and generates a fresh temporary password for all role-based demo
accounts.

## Client presentation package

- `documentation/CLIENT_PRESENTATION.md` - product overview, screenshots,
  20-minute demo script, boundaries, and presentation checklists
- `documentation/PRICING_TEMPLATE.md` - discovery-based commercial worksheet
- `documentation/CLIENT_ONBOARDING.md` - scope, security, migration,
  infrastructure, training, and acceptance checklist
- `documentation/PRE_SALES_QA.md` - final demo go/no-go criteria and automated
  acceptance command
