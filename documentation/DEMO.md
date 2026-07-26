# PassionCoreHMS demonstration guide

All seeded people, clinical records, contact details, and payments are
fictional. Demo email addresses use the reserved `.test` domain.

## Create or reset the isolated demo database

```powershell
powershell -ExecutionPolicy Bypass -File .\database\setup_demo.ps1 -ConfirmReset
```

The command only accepts database names ending in `_demo`, recreates
`passioncore_hms_demo`, and prints a newly generated temporary password.
Rerun it after a presentation to remove changes and rotate the password.

To use the demo dataset, point the ignored `config/database.local.php` file at
`passioncore_hms_demo`. Never run the setup command against a client database.

## Demo accounts

- `administrator@demo.passioncore.test`
- `receptionist@demo.passioncore.test`
- `doctor@demo.passioncore.test`
- `nurse@demo.passioncore.test`
- `laboratory@demo.passioncore.test`
- `pharmacist@demo.passioncore.test`
- `accountant@demo.passioncore.test`

All accounts use the temporary password printed by the reset command.

## Suggested 20-minute walkthrough

1. Administrator: dashboard, user roles, hospital settings, and audit logs.
2. Receptionist: patient registration, appointment booking, queue, and check-in.
3. Nurse: vital signs and ward/bed status.
4. Doctor: consultation, diagnosis, prescription, and laboratory order.
5. Laboratory: sample collection, results, and verification.
6. Pharmacist: batch stock, expiry controls, and dispensing.
7. Accountant: invoice, payment, receipt, and reports.
8. Administrator: return to audit logs to demonstrate traceability.

## Before every presentation

- Reset the demo database and note the new temporary password.
- Confirm Apache and MySQL are running.
- Run `tests/run.ps1`.
- Verify all seven accounts can sign in.
- Use only fictional demo records.
- Close unrelated browser tabs and hide local configuration files.

## After every presentation

- Reset the demo database to discard presentation changes and rotate passwords.
- Do not retain exported CSV files or screenshots containing client-entered data.
- Never reuse demo passwords for production or personal accounts.
