# מדעים סביון: school science hub

Plain PHP + MariaDB/MySQL, for InfinityFree. This is an early core, not the finished first version.
What works and what is left: `docs/plan.md`, section "Status".

## Run locally (Windows)

Needs PHP 8.4 and MariaDB 11.4 (`winget install PHP.PHP.8.4`, `winget install MariaDB.Server`).

```powershell
powershell -ExecutionPolicy Bypass -File tools\dev.ps1          # http://127.0.0.1:8080
powershell -ExecutionPolicy Bypass -File tools\dev.ps1 -Test    # automated tests
```

The first run creates `public/config/config.php` (never committed). Open `/admin` and use the
setup key from that file to choose a password.

## Deploy by hand

1. In the InfinityFree control panel, create a MySQL database.
2. Upload the **contents** of `public/` into `htdocs/`, except `public/config/`.
3. In the File Manager create `htdocs/config/config.php` from `config.example.php` and fill in
   the database details and your own long setup key.
4. Install the free SSL certificate for the domain.
5. Open `https://your-domain/admin`, enter the setup key and choose the teachers' password.

Never delete or overwrite `htdocs/config/` or `htdocs/uploads/`.

## Error log

If the site shows an error page, open `htdocs/uploads/private/errors.log` in the File Manager.
It holds no passwords or other config values.

## Reset the teachers' password

In phpMyAdmin open the `settings` table and delete the row `password_hash`. `/admin` then asks
for the setup key and a new password, and old sessions stay signed out.

## Backups

The in-site backup is not built yet. Until it is, export the database from phpMyAdmin.
