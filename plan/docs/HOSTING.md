# Hosting Compatibility Report — Masaki Green Realty

Status: partly verified (2026-11-25). SSH, Composer and FFmpeg are NOT available (Alex, 2026-11-25). Source: cPanel "Server Information" shared by Alex, plus Alex's confirmation that PHP 8.5 is installed.
Related: DEC-013, DEC-022, DEC-026 and PND-003 in project-management/DECISIONS.md.

## Confirmed server details

| Item | Value |
| --- | --- |
| Hosting package | Basic (shared hosting) |
| cPanel version | 138.0 (build 28) |
| Web server | Apache 2.4.71 |
| Database | MariaDB 10.11.19 |
| PHP | **8.3 on the live domain** (`ea-php83`, Alex's choice, 2026-12-02, DEC-126). 8.5 is also installed |
| Architecture / OS | x86_64, Linux (kernel 6.12, EL10, CloudLinux "lve") |
| Shared IP address | 169.58.230.169 |
| Mail | sendmail at /usr/sbin/sendmail |
| Perl | 5.32.1 |

## What this means for the build

- **Laravel (DEC-026, DEC-081):** Laravel 13 supports PHP 8.3–8.5 and MariaDB 10.11. The live domain runs **PHP 8.3** (Alex switched back from 8.5 because the site works on 8.3, DEC-126); 8.5 also works. Live php.ini (checked 2026-12-02): upload_max_filesize 256M, post_max_size 260M, memory_limit 512M, max_execution_time 300. The `vendor` folder is built on the developer's computer targeting PHP 8.3, which runs on 8.5.
- **Database (DEC-022):** ship complete .sql files (schema + seed data) to import with phpMyAdmin. Target MariaDB 10.11 syntax.
- **Email:** sendmail is present, so enquiry emails can be sent from the server. SMTP through the domain's mailbox is still recommended for better delivery.
- **Shared "Basic" plan:** CPU, memory, disk space and file-count (inode) limits apply. Property photos are fine; many large videos may hit the disk limit.

## Not available (confirmed 2026-11-25)

SSH, Composer and FFmpeg. (Alex said "I don't have both"; read as none of the three. Correct this if Composer turns out to exist.)

## Deployment without SSH or Composer

1. Build the release on a development machine: `composer install --no-dev --optimize-autoloader`, build the React frontend and pre-rendered pages.
2. Zip the whole Laravel app including the `vendor` folder; upload with cPanel File Manager and extract.
3. Place the contents of Laravel's `public` folder in `public_html` and adjust the paths in `index.php` (full steps: docs/DEPLOYMENT.md §2.2).
4. Create the database and user in cPanel, then import the release's `.sql` files (schema, then seed data) in phpMyAdmin. No `php artisan migrate` on the server.
5. Fill `.env` through File Manager. Do not upload cached config from the build machine.
6. Replace `php artisan storage:link`: public uploads are saved straight into `public_html/uploads` (docs/DEPLOYMENT.md §2.4).
7. For upgrades: each release ships an incremental `.sql` upgrade file next to the full schema.
8. Automated deployment (DEC-013) is not possible without SSH; cPanel Git Version Control over HTTPS may be checked later as an option.

## Still unknown

| Item | Why it matters | How to check |
| --- | --- | --- |
| Cron jobs | Daily Bank of Tanzania rate update (DEC-021) and email queues | cPanel > Advanced > Cron Jobs |
| Disk space and inode limits | Photo and video storage | cPanel home page, right-hand statistics panel |
| PHP extensions | Laravel needs e.g. pdo_mysql, mbstring, openssl, fileinfo, gd (image resizing and PDF brochures) | cPanel > Software > Select PHP Version > Extensions |

## Watermarking

Not included for photos or videos (DEC-030, 2026-11-25).
