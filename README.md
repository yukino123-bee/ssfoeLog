# Communifund Assistance System — local setup

## Requirements

- PHP 8.1+ with `mysqli`
- Composer
- MySQL 8+ or MariaDB

## Run locally

1. Start MySQL.
2. Copy `.env.example` to `.env` and adjust the database values if needed.
3. Run `composer install` once to install the PHP dependencies.
4. Import `database/complete_schema.sql` and `database/seeders.sql` into MySQL.
5. Create an administrator account: `php scripts/create_admin.php "Admin Name" "admin@example.com" "SecurePassword123#"`
6. Run `composer start`, then open <http://127.0.0.1:8000>.

No administrator credentials are seeded by default. Provision the first administrator
using `php scripts/create_admin.php`. SMS is disabled locally unless explicitly enabled in `.env`.
