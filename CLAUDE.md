# Communifund Assistance System (CAS)

Plain-PHP (no framework) web app: public applicants verify by OTP and file assistance requests
(educational, medical, burial, employment, transportation); admins review them, update status, and export reports.
MySQL via `mysqli`, own router in `public/index.php`, routes in `routes/web.php`.

## Commands
- Install: `composer install` (then `cp .env.example .env`)
- DB: import `database/complete_schema.sql`, `database/migrations/002_request_logs_and_access.sql`, `database/seeders.sql` (or `php storage/setup_database.php`)
- Admin user: `php scripts/create_admin.php "Name" "email" "Password123#"`
- Run: `composer start` → http://127.0.0.1:8000 (admin at `/login`)
- Test/lint: `composer check` (php -l only; no test suite)

## Key coding rules
- Add routes in `routes/web.php` with explicit middleware list (`csrf`, `rate_limit`, `admin_only`); controllers in `app/controllers/`, models in `app/models/`.
- Always use mysqli prepared statements; never build SQL from user input (including column names).
- Escape all view output with `htmlspecialchars()`; every POST form needs `csrf_token` (`generate_csrf_token()`).
- Never put secrets in code or docs; config comes from `.env` via `app_env()`.
- Uploads go to `storage/uploads/requests/` and are served only via `RequestController::document`.
- Match existing style: snake_case helpers, PascalCase classes, flash messages via `$_SESSION['success_message'|'error_message']`.
- Do not log OTPs or personal data in new code.
- Routes shared with applicants (no `auth` middleware) that give admins extra access must check `admin_session_is_active()`, never `$_SESSION['role']` alone. Change request status only via `Request::changeStatus` (see `allowedNextStatuses`).
- No browser `alert()`/`confirm()`: use `AppDialog` or `data-confirm` (views/components/dialog.php).
- Admin text is for non-technical staff: plain language, no jargon; technical notes go in collapsed "IT support" blocks.

## Documentation
Read docs/SYSTEM.md before starting any task that touches unfamiliar parts of the system. After making changes, update the relevant sections of docs/SYSTEM.md and mark finished items in 'Recommended changes' as done.
