# Production deployment checklist

## Before deployment

- Use PHP 8.2 or newer, Apache, and MariaDB/MySQL.
- Serve the application only over HTTPS.
- Keep the repository, database tools, documentation, and configuration paths
  blocked by the supplied `.htaccess`.
- Set PHP `display_errors=Off` and `log_errors=On` at the server level.
- Store application logs outside the public web root and restrict their access.
- Copy `config/app.local.php.example` to `config/app.local.php`.
- Set `environment` to `production`, set the correct `url_path`, and keep
  `force_secure_cookies` enabled.
- Copy `config/database.local.php.example` to `config/database.local.php`.
- Use a dedicated database account with a unique password. Do not use `root`.
- Grant the application account only the permissions required by the schema.
- Confirm both local configuration files are excluded from Git.
- Make `uploads` writable by the web-service account but disable script
  execution in that directory at the server level.

## Database release procedure

1. Put the application in a maintenance window.
2. Create a backup outside the web root with `database/backup_database.ps1`.
3. Record the backup file size and SHA-256 value printed by the script.
4. Test the backup with `database/restore_database.ps1` using a separate
   database name.
5. Compare restored table counts and run `tests/database_regression.php`
   against the restored database.
6. Apply schema changes only after the restore test succeeds.
7. Retain encrypted backups according to the hospital's data-retention policy.

## Verification

Run:

```powershell
powershell -ExecutionPolicy Bypass -File .\tests\run.ps1
```

Confirm:

- the login page uses HTTPS and returns HTTP 200;
- security headers are present;
- sensitive paths return HTTP 403;
- cookies include `Secure`, `HttpOnly`, and `SameSite=Lax`;
- all database regression checks pass;
- temporary accounts and test passwords have been removed;
- a restore test has succeeded from the latest production backup.

## Rollback

1. Stop application traffic.
2. Restore the last verified backup to a separate database.
3. Point the application configuration to the restored database.
4. Run the regression suite.
5. Resume traffic only after the checks pass.
