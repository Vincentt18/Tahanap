# Tahanap

Tahanap helps students and workers find boarding-house rooms near schools and
workplaces. Its tagline is **“Hanap-tahanan, malapit lang.”**

## Current features

- Public home page, approved listing search, filters, pagination, and listing details.
- Mobile filter bottom sheet and phone-sized list/map toggle.
- Approximate walking-time estimates based on straight-line distance.
- Leaflet maps using OpenStreetMap tiles, with attribution.
- Exact addresses, phone numbers, and map coordinates shown only to users with a
  verified email.
- Tenant favorites and guest-accessible, side-by-side comparison of up to three listings.
- Tenant inquiries and visit requests with explicit consent and tenant-visible statuses.
- Landlord registration and self-service listing, room, photo, and 360° tour management.
- Landlord inquiry inbox and visit-request responses.
- Email notifications for new inquiries, new visit requests, and visit responses.
- Admin listing approval, user-role management, landlord verification, and reference-point management.
- Privacy consent, role-specific dashboards, login throttling, and rate-limited contact requests.
- GSAP section/card animations that respect `prefers-reduced-motion`.

## Requirements

- PHP 8.3 or later and Composer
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

Start the application, Vite, and the queue worker in separate terminals:

```powershell
php artisan serve
npm run dev
php artisan queue:work
```

The queue worker sends notification emails. With the default `log` mailer they are
written to `storage/logs/laravel.log` instead of being delivered.

Open `http://localhost:8000`. Use the same address as `APP_URL`, because links in
emails point there.

## Demo accounts

The database seeder creates one tenant, landlord, and admin account. Each uses
the password `password` for local development only.

| Role | Email |
| --- | --- |
| Tenant | `tenant@tahanap.test` |
| Landlord | `landlord@tahanap.test` |
| Admin | `admin@tahanap.test` |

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

Build the production frontend assets:

```powershell
npm run build
```

## Maps and media

Maps use OpenStreetMap tiles and display attribution. OSM tile access requires
network connectivity. The walking-time label is approximate: the estimator
uses straight-line distance multiplied by 1.3, divided by 80 meters per minute.

Uploaded listing photos and panorama images are stored on Laravel's `public`
disk. The panorama viewer uses Pannellum; listings without a panorama retain
the photo gallery.

## Configuration notes

- Configure production database, session, cache, mail, and storage settings in
  the deployment environment; never copy local credentials into production.
- Run `php artisan db:seed --class=AmenitySeeder --force` in production so landlords
  can choose utilities and amenities. It does not create demo accounts.
- Listing uploads can total 35 MB per save. Set PHP's `post_max_size` to at least
  `40M` and `upload_max_filesize` to at least `20M`.
- Dates and times use Philippine time (`Asia/Manila`).
- The default mailer logs messages locally. Configure a real mail transport
  before relying on email delivery, and set `APP_URL` so email links work.
- Keep `php artisan queue:work` running in production, and restart it after each
  deployment. Verification, inquiry, and visit emails are not sent
  without it, and new users cannot use their accounts until they verify.
- Run `php artisan migrate --force` as part of production deployment after
  reviewing the migrations.
