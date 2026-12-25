# Security Policy

## Supported Versions

Security fixes are maintained on the `main` branch of this repository.

## Reporting a Vulnerability

If you discover a security vulnerability in **First Job**, please report it responsibly rather than opening a public issue:

- Contact the maintainers via [scovell.xyz/contact.php](https://scovell.xyz/contact.php) or through GitHub Private Vulnerability Reporting on `thescovells/first-job`.
- Include steps to reproduce, affected files/endpoints, and any potential impact.

We aim to acknowledge reports within 72 hours and remediate confirmed issues promptly.

## Security Architecture

- **Credentials & Admin Config:** Database credentials load from `../api/db-config.php`; master admin emails load from a gitignored `config.local.php` or the `MASTER_ADMINS` environment variable (zero personal emails or secrets in version control).
- **Session Isolation:** PHP sessions use `first_job_session` scoped strictly to `/first-job/` with `HttpOnly`, `Secure`, and `SameSite=Lax`.
- **CSRF Protection:** All facilitator forms and state-changing `POST` API actions validate a per-session cryptographic CSRF token.
- **SQL Injection & XSS:** All queries use `PDO` prepared statements and user-supplied output is escaped with `htmlspecialchars()`.
- **Web Server Hardening:** `.htaccess` disables directory listing, blocks `.git/`, `.env`, `.vscode/`, `data/`, config/SQL/SQLite/markdown/log files, and sets `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy` headers.
