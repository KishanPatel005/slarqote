# SolarQuot — Solar Quotation Maker

Mobile-first, multi-tenant solar quotation maker (Core PHP 8 + MySQL, procedural, no Composer).
Create branded A4 solar proposals, calculate GST/subsidy, download PDF, share on WhatsApp.

## Features
- Super Admin panel: client accounts (trial/active), extend trial, upgrade, suspend, reset password, usage stats
- Tenant workspace: 3-step onboarding, company profile/branding, bank + UPI QR, proposal defaults, subsidy rules (Central + State), sales team with max-discount cap
- 3-level catalog: categories → products → quick kits
- 4 quotation modes: Residential, Cleaning & AMC, Commercial/Industrial, Custom
- 8.9% composite GST, flat GST modes, meter/GEDA charges, discounts, dual subsidy
- Per-quote checkboxes for every PDF section, per-quote text overrides (scope/milestones/T&C/do's-don'ts)
- Quotation theme color + accent + PDF font (auto-extracted from company logo)
- A4 PDF download (smart pagination: BOM never cut at page bottom; amount in words; Indian ₹ formatting; icons; photos)
- Project photo gallery per mode (Residential / Commercial / Industrial) + custom uploads
- WhatsApp share, public token link, duplicate/revise with version, status & follow-up tracker, search/filters

## Requirements
- PHP 8.0+ (extensions: pdo_mysql, gd)
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite not required; works in subfolder or domain root

## Local install (XAMPP)
1. Copy/clone into `C:\xampp\htdocs\slarqote`
2. Create DB and import dump:
   ```
   mysql -u root -e "CREATE DATABASE slarqote CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root slarqote < sql/slarqote.sql
   ```
3. Open `http://localhost/slarqote/login.php`

Default logins:
- Super Admin: `super@cwc.com` / `Admin@123`
- Demo Tenant Admin: `demo@solar.com` / `Admin@123`

## Deploy on VPS (domain root)
1. Clone repo into web root (e.g. `/var/www/html`)
2. Import DB: `mysql -u USER -p DBNAME < sql/slarqote.sql`
3. Edit `config.php`:
   - `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
   - `APP_URL`: `''` when site is at domain root, `'/subfolder'` if in a subfolder
   (or set environment variables DB_HOST/DB_USER/DB_PASS/DB_NAME/APP_URL)
4. Ensure `uploads/` is writable: `chmod -R 775 uploads`
5. Point domain document root to the project folder. Done.

Notes:
- `uploads/.htaccess` disables PHP execution inside uploads (Apache). On Nginx, deny `\.php$` in `/uploads`.
- Change the default passwords immediately after first login.
