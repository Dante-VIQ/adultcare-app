# Security notes

Audit of the `amazing_palace` branch (Dec 2026) and what changed on `security-hardening`.

## Fixed in code

| Area          | Problem                                                                                                                                | Fix                                                                                                                                                      |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Authorization | Any `master` could set any role string, including `engineer`, on anyone (or themselves)                                                | Role must exist; `assign-role` gate: no self-change, engineers untouchable, masters cannot grant `master`/`engineer`                                     |
| Authorization | Livewire admin components relied on route middleware only (Livewire calls them directly via `/livewire/update`)                        | `AuthorizesAdmin` trait re-checks role on every request; role middleware is Livewire-persistent                                                          |
| Authorization | Employee page: any property/field could be edited via a tampered `editingField`; `deleteDocument` could delete any employee's document | Field whitelist, `#[Locked]` ids, documents scoped to the employee                                                                                       |
| Auth          | Privileged roles were granted by email address with no email verification, so anyone could register the owner's address first          | `User` implements `MustVerifyEmail`; promotion requires a verified email; staff routes require `verified`; migration verifies existing staff             |
| Auth          | Open public registration                                                                                                               | Closed unless `REGISTRATION_ENABLED=true`                                                                                                                |
| Auth          | 8-character passwords                                                                                                                  | 12+ chars, mixed case, numbers, breach check (production)                                                                                                |
| Data exposure | HR documents (incl. driver's licence scans) stored in `public/uploads`                                                                 | New uploads go to private storage, served by an authenticated route; `php artisan employees:secure-documents` migrates old ones                          |
| Uploads       | Testimonial/licence files were stored with the client-supplied extension (a PNG named `x.php`)                                         | Extension comes from the detected file type, random names; `public/uploads/.htaccess` blocks script execution                                            |
| Abuse         | No rate limits on public forms                                                                                                         | Throttles on appointment, booking submit/availability, testimonials, CSP reports, Livewire uploads                                                       |
| Privacy       | Booking failures logged the whole request (names, phones, care notes); personal email hard-coded as fallback recipient                 | Removed                                                                                                                                                  |
| Sessions      | Cookie not forced secure, session not encrypted in `.env.example`, debug on in `.env.example`                                          | Secure cookie in production, encryption on, debug off                                                                                                    |
| Headers       | Conflicting CSP in `.htaccess` (allowed scripts from any `https:` host)                                                                | One policy, in `config/security.php`, sent by `SecurityHeaders` middleware (CSP, nosniff, frame, referrer, permissions, HSTS, no-store on private pages) |
| Booking links | Confirmation links never expired                                                                                                       | 48-hour signed links                                                                                                                                     |

## Do these by hand

1. Run `php artisan migrate` then `php artisan employees:secure-documents --dry-run`, then without `--dry-run`.
2. `public/uploads/employee_documents/*` and `public/images/attachments.zip` are **committed to git**; the files stay in history. If they are sensitive, remove them with `git filter-repo` and treat them as exposed.
3. Set in production `.env`: `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` (if behind a proxy), and `FACILITY_EMAIL`/`MASTER_EMAILS`.
4. Roll the CSP out with `CSP_REPORT_ONLY=true` first, check `storage/logs` for "CSP violation report", add hosts via `CSP_*_EXTRA`, then switch to enforcing.
5. Build assets on deploy: `npm ci && npm run build` (Tailwind is now compiled by Vite, not the CDN).

## Shared-hosting deployment

Composer dependency installation must not execute `artisan` as a Composer script in this project. The `post-autoload-dump` hook only runs Laravel's autoload cleanup, so `composer install` works on hosts where `proc_open` is disabled.

1. If possible, ask the hosting provider to enable `proc_open`, `exec`, and `shell_exec` for a PHP CLI version that satisfies `composer.json` (PHP 8.5 for this branch).
2. Otherwise, build dependencies and assets on a capable machine:
    ```sh
    composer install --no-dev --prefer-dist --optimize-autoloader --no-scripts
    npm ci
    npm run build
    ```
    Upload the resulting `vendor/`, `public/build/`, and application files through your hosting panel or FTP. Do not run Composer or Artisan commands on the restricted host.
3. Configure `.env` and cache only through PHP-hosted endpoints or an enabled SSH/CLI environment. Never enable `proc_open` with application code; it is controlled by PHP configuration.

## Known gaps / next steps

- CSP still needs `'unsafe-inline'` and `'unsafe-eval'` for scripts (inline page scripts and Livewire's Alpine). Nonces + Livewire's CSP-safe build would remove them.
- No two-factor authentication for staff.
- `employees.drivers_license_number` is stored in plain text; encrypt it (needs a data migration).
- Testimonials are published without moderation.
- Leftover "Ride Aide" code (`AdminBookingController`, old views) references columns that do not exist.
