# Tahanap

Tahanap helps students and workers find boarding-house rooms near schools and
workplaces. Its tagline is **“Hanap-tahanan, malapit lang.”**

## Current features

- Public home page, approved listing search, filters, pagination, and listing details.
- Mobile filter bottom sheet and phone-sized list/map toggle.
- Walking times along real streets and paths, with a straight-line estimate until the route is known.
- Free beds in shared rooms (“2 of 4 beds left”) and the date a room becomes available, with an
  “Opening soon” search filter and a reminder to the landlord when the date arrives.
- Leaflet maps using OpenStreetMap tiles, with attribution.
- Exact addresses, phone numbers, and map coordinates shown only to users with a
  verified email.
- Tenant favorites and guest-accessible, side-by-side comparison of up to three listings.
- Tenant inquiries and visit requests with explicit consent and tenant-visible statuses.
- Landlord registration and self-service listing, room, photo, and 360° tour management.
- Landlord inquiry inbox, in-app replies between tenant and landlord, and visit-request responses.
- Landlord statistics (views, saves, inquiries, visit requests), with charts for the last 7 days,
  30 days, or 12 weeks, and a preview of unpublished listings.
- House rules per room (visitors, pets, smoking, minimum stay, and advance rent), with search filters.
- Estimated move-in cost per room and a badge for verified landlords.
- Reviews from tenants who say they went to a confirmed visit, public landlord replies, and listing reports
  for admins to review. When the landlord says the tenant did not come, an admin decides.
- Reminders to the tenant and landlord in the 24 hours before a confirmed visit. Deleting a listing or an
  account, or taking down a reported listing, cancels its upcoming visits and tells the other person.
- Changing or resetting a password signs the account out on every other device.
- Saved searches (up to 10 per tenant) with a daily email about new matches.
- Visiting hours per listing: tenants pick an open one-hour time, and can reschedule or
  cancel from their account.
- Monthly "still available?" emails. Listings without an answer after 14 days are hidden
  until the landlord shows them again.
- Landlord verification with an ID or permit that only admins can open, and a record of
  who approved it.
- Account suspension, which signs the person out, hides their listings, and cancels their
  upcoming visits. Changing someone's role also cancels their visits, and listings are public only
  while their owner is a landlord.
- Page descriptions, link previews, `/sitemap.xml`, and `/robots.txt`.
- Email notifications for inquiries, replies, visits, and listing approval or rejection.
- A notification bell for visits, listing reviews, verification, tenant reviews, and saved-search matches.
- English and Filipino, chosen per visitor and saved to the account.
- Admin listing approval, featured listings (up to 3), reports, user search, user-role management, landlord verification, and reference-point management.
- Two-step sign-in for admins, which each admin can turn on or off, with an authenticator app, and a history of admin actions kept for one year.
- A dashboard warning for admins when emails cannot be sent, with a test email button. Emails that
  failed in the last 3 days can be sent again; outdated ones are skipped.
  Failed emails are deleted after a week.
- A backup download for admins (database, photos, and verification documents), and a reminder after 7 days without one.
- Terms of use, privacy notice, and a contact page.
- Privacy consent, role-specific dashboards, and rate limits on login, sign-up, and contact requests.
- Hero and card animations that respect `prefers-reduced-motion`.
- Dashboards that show what needs attention, a step-by-step listing form, and a phone menu bar.

## Requirements

- PHP 8.4.1 or later and Composer, with the GD (WebP support), EXIF, and Zip extensions
- Node.js and npm
- MySQL

## Local setup

From the project directory in PowerShell:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
```

Create a MySQL database named `tahanap`, then set `DB_DATABASE`, `DB_USERNAME`,
and `DB_PASSWORD` in `.env` to match your local MySQL setup. The supplied
`.env.example` uses `127.0.0.1:3306` and the common XAMPP `root` account with
an empty password; change these values when your setup differs.

Run the schema and sample data seeders, then expose uploaded files:

```powershell
php artisan migrate --seed
php artisan storage:link
```

Start the application, Vite, the queue worker, and the scheduler in separate terminals:

```powershell
php artisan serve
npm run dev
php artisan queue:work
php artisan schedule:work
```

The queue worker sends notification emails. With the default `log` mailer they are
written to `storage/logs/laravel.log` instead of being delivered. The scheduler sends
saved-search alerts at 8:00 AM; run `php artisan saved-searches:alert` to send them now.
It also looks up missing walking routes every 10 minutes; run `php artisan walking-routes:update`
to do it now. Notifications read more than 90 days ago are deleted every night.

Open `http://localhost:8000`. Use the same address as `APP_URL`, because links in
emails point there.

## InfinityFree and Namecheap packages

`php resources/infinityfree/build.php` makes a ready-to-upload package in `dist/infinityfree`, with an installer that
writes `.env` and adds the first admin. Follow `START-HERE.txt` in that folder. The package turns on
`RUN_TASKS_ON_VISITS`, which sends emails and runs the scheduled commands after page visits, because that host has no
cron jobs or queue workers. Leave it off where `queue:work` and the scheduler run.

`php resources/infinityfree/build.php namecheap` makes the same kind of package for Namecheap Shared Hosting in
`dist/namecheap`. Each host has its own `host.php` (installer wording) and `START-HERE.txt` in `resources`.

## Contact details

The contact page shows what you set in `.env`: `CONTACT_EMAIL`, `CONTACT_PHONE`, and
`CONTACT_HOURS` (for example `"Mon–Fri, 9 AM–5 PM"`). Everyone can see these, so use details meant
for the public. Until an email or phone is set, the page says the details are not available yet.

## Demo accounts

The database seeder creates one tenant, landlord, and admin account. Each uses
the password `password` for local development only.

| Role | Email |
| --- | --- |
| Tenant | `tenant@tahanap.test` |
| Landlord | `landlord@tahanap.test` |
| Admin | `admin@tahanap.test` |

Admins are asked to set up two-step sign-in the first time they sign in. They can choose “Not now”, and turn it
on or off later in their profile, under Security. If an admin loses both their phone and
their recovery codes, run this on the server:

```powershell
php artisan admin:reset-two-step admin@tahanap.test
```

Seeding is idempotent for these accounts and the sample listings. Do not use
the demo password or seeded accounts in a deployed environment.

The seeder creates 20 sample listings and four reference points. Some sample
listings are pending approval; the rest are approved and available to search,
subject to their room availability.

## Verification

Run the full PHP test suite:

```powershell
php artisan test --compact
```

Tests use an in-memory SQLite database and cover authentication and roles,
listing permissions and approval, uploads, search filters, favorites and
comparison limits, inquiry/visit consent and ownership, admin management, and
location privacy.

GitHub Actions runs the same tests on SQLite and MySQL, builds the frontend, and checks the code
style on every push and pull request. Every Monday, and when a package changes, it also checks the packages
for known security problems. See the **Actions** tab on GitHub for the results.

Build the production frontend assets:

```powershell
npm run build
```

## Maps and media

Maps use OpenStreetMap tiles and display attribution. OSM tile access requires
network connectivity.

Walking distances come from an OSRM service and are saved in the `walking_routes` table. Only map
positions are sent. Walking times assume 80 meters per minute. Until a route is known, the label says
“approximate” and uses straight-line distance multiplied by 1.3.

- `WALKING_ROUTES_URL`: the default is the free public server run by FOSSGIS, which allows light use
  only (at most one request per second). Use your own OSRM server for heavy traffic, or leave the
  value empty to use estimates only.
- `WALKING_ROUTES_USER_AGENT`: set this to your site’s name and address before going live, so the
  service can identify it.

Uploaded listing photos and panorama images are resized, converted to WebP, and
stored on Laravel's `public` disk. A listing can have up to 20 photos. The panorama viewer uses Pannellum; listings without a panorama retain
the photo gallery.

## Backups

`php artisan app:backup` saves the database, listing photos, and verification documents in
one ZIP file and checks it. It runs daily and keeps 7 days of backups.

- `BACKUP_PATH`: use another drive or a synced folder. The default, `storage/app/backups`,
  would be lost together with the server.
- `BACKUP_PASSWORD`: encrypts the ZIP file, which contains personal data and IDs. Keep the
  password somewhere other than the server.
- `BACKUP_MYSQLDUMP`: full path to `mysqldump` when it is not in the system path, such as
  `C:/xampp/mysql/bin/mysqldump.exe`.

To restore, unzip the file with 7-Zip or a similar tool, import `database.sql` into an empty
database (or replace the SQLite file with `database.sqlite`), then copy `files/listings` to
`storage/app/public/listings` and `files/verifications` to `storage/app/private/verifications`.

## Configuration notes

- Configure production database, session, cache, mail, and storage settings in
  the deployment environment; never copy local credentials into production.
- Run `php artisan db:seed --class=AmenitySeeder --force` in production so landlords
  can choose utilities and amenities. It does not create demo accounts.
- Listing uploads can total 35 MB per save. Set PHP's `post_max_size` to at least
  `40M` and `upload_max_filesize` to at least `20M`.
- Allow PHP 512 MB of memory for resizing large photos.
- Run `php artisan schedule:run` every minute with cron. It runs the daily backup (2:00 AM),
  availability checks (7:00 AM), saved-search alerts (8:00 AM), and hourly visit reminders
  (7:00 AM to 9:00 PM).
- Keep `APP_KEY` safe. The admins' two-step keys are encrypted with it. After changing it, run
  `php artisan admin:reset-two-step` for each admin.
- Set `ERROR_ALERT_EMAIL` to get an email about unexpected errors, at most once every
  15 minutes for the same error. This needs a working mailer.
- Serve the site over HTTPS and set `APP_DEBUG=false`. Security headers are added to every
  page by `AddSecurityHeaders`; new outside images or scripts must be allowed there. The
  content policy is off while `npm run dev` is running.
- Behind a proxy or load balancer, configure trusted proxies in `bootstrap/app.php`.
  Otherwise all visitors share one sign-up limit (10 per minute, 30 per hour).
- Filipino text is in `lang/fil.json` and `lang/fil/`. A test fails when a phrase has
  no translation.
- Dates and times use Philippine time (`Asia/Manila`).
- The default mailer logs messages locally. Configure a real mail transport
  before relying on email delivery, and set `APP_URL` so email links work.
- Keep `php artisan queue:work` running in production, and restart it after each
  deployment. No emails are sent
  without it, and new users cannot use their accounts until they verify.
- Run `php artisan migrate --force` as part of production deployment after
  reviewing the migrations.
