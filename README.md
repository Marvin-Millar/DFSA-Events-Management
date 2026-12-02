# DFSA Event Management System

A Laravel event management system for the Drinks Federation of South Africa: a
public events site with RSVP, a queued confirmation email, and a Filament admin
panel for creating and managing events and attendees.

* **Laravel 12** · PHP 8.2+ · Blade · **Tailwind CSS v4** · Alpine.js
* **Filament v3** admin panel at `/admin`
* SQLite by default, MySQL with a one-line change
* Full-width, DFSA-branded public pages
* QR check-in, printable badges, contact cards and Excel reporting

---

## Requirements

* **PHP 8.2 or newer**
* These PHP extensions enabled: `intl`, `mbstring`, `openssl`, `pdo_sqlite`
  (or `pdo_mysql`), `tokenizer`, `xml`, `ctype`, `curl`, `fileinfo`, `zip`, `gd`
* Composer 2

`intl` is required by Filament and is **not** enabled by default in XAMPP or
WAMP. Composer will refuse to install without it.

<details>
<summary>Enabling <code>intl</code> on XAMPP (Windows)</summary>

1. Open `C:\xampp\php\php.ini` in a text editor.
2. Find `;extension=intl` and delete the leading semicolon so it reads
   `extension=intl`.
3. While you are there, check that `extension=pdo_sqlite`, `extension=fileinfo`
   and `extension=zip` are also uncommented.
4. Save, close the terminal, open a new one, and confirm:

   ```bash
   php -m | findstr intl
   ```

Do **not** use `--ignore-platform-req=ext-intl`. It gets past the install, but
the admin panel then breaks at runtime.

</details>

---

## Getting it running

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

Then open <http://localhost:8000>.

* Public site: <http://localhost:8000/events>
* Admin panel: <http://localhost:8000/admin>
  * **admin@drinksfederationsa.co.za** / **password**

Front-end assets are already compiled into `public/build`, so **you do not need
Node or npm to run the app.** You only need it if you want to change the styling:

```bash
npm install
npm run dev      # live reload while developing
npm run build    # recompile for production
```

> The dev server is single-threaded by default, which makes the Filament admin
> feel slow. `.env.example` sets `PHP_CLI_SERVER_WORKERS=4`; to use it, run
> `php artisan serve --no-reload`.

---

## What the seeder creates

| Event | Format | Purpose |
| --- | --- | --- |
| Illicit and Counterfeit Alcohol Training and Awareness | In Person | Full example with banner, venue, agenda, capacity |
| Responsible Trading Webinar for Licensed Retailers | Online | Shows that capacity is never enforced online |
| DFSA Annual Industry Summit | Hybrid | Multi-day event — one registration covers all days |
| Provincial Compliance Workshop (Western Cape) | In Person | Draft — proves unpublished events stay hidden |

Delete them once you have real events; nothing else depends on them.

---

## Email

Locally `MAIL_MAILER=log`, so confirmation emails land in
`storage/logs/laravel.log` and nothing breaks before you have credentials.

**For launch**, set these in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.office365.com     # or smtp.gmail.com, smtp.mailgun.org …
MAIL_PORT=587
MAIL_USERNAME=events@drinksfederationsa.co.za
MAIL_PASSWORD=your-password
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS="events@drinksfederationsa.co.za"
MAIL_FROM_NAME="DFSA Events"

# Optional: send the events team a copy of every RSVP
MAIL_RSVP_NOTIFY=events@drinksfederationsa.co.za
```

The confirmation email is a `ShouldQueue` mailable. `QUEUE_CONNECTION=sync`
(the default) sends it during the request, so it works with nothing but
`php artisan serve`. On a real server, switch to a background queue:

```dotenv
QUEUE_CONNECTION=database
```

```bash
php artisan queue:work        # or a supervisor / systemd service
```

A mail failure is logged and never loses a registration — the attendee is
saved first, the email is sent afterwards.

---

## MySQL instead of SQLite

Create the database, then in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dfsa_events
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate:fresh --seed
```

Nothing in the schema is SQLite-specific.

---

## The admin panel

`/admin`, powered by Filament.

**Events** — create, edit, delete, publish. Three tabs:

* *Details* — name, slug, tagline, summary, full description, status
* *Where & when* — format, venue/address/map link (in person & hybrid),
  joining link (online & hybrid), capacity, RSVP closing date, and a repeater
  for **event days** (add a row per day; attendees register once for the whole
  event)
* *Media* — banner, partner logo, agenda PDF

**Attendees** — searchable and filterable by event, status, type and province,
with CSV export (all filtered rows, or just the selected ones) and a
"mark as attended" bulk action. Each event also has its own attendee tab on
its edit page.

Add more administrators:

```bash
php artisan dfsa:admin
```

---

## QR codes, badges and contact cards

Every attendee gets **two** tokens at registration, and they are deliberately
different:

| Token | Printed on | Opens | Who scans it |
| --- | --- | --- | --- |
| `qr_token` | the confirmation email | the check-in screen (staff only) | the registration desk |
| `contact_token` | the badge | the public contact card | other attendees |

The badge is held up to strangers all day, so it must not carry the code that
checks people in. Scanning a badge shows a contact card with name, role, company
and email — **never the mobile number** — plus a "Save to contacts" vCard.

### Badges

`100 × 135 mm`, built from the approved DFSA artwork: logo top left, QR top
right, name and position centred, event name under a rule, the four-colour strip,
and the green band carrying the attendee type and company.

* An optional **partner logo** sits under the DFSA logo; leave it blank and the
  layout closes up on its own.
* Names, positions and company names are measured against the real font file and
  sized to fit, so a long name never collides with the line beneath it and a long
  company name wraps to two lines inside the white rules.
* Set **Badge headline** and **Badge second line** on the event to control the
  two weights of the event name. Leave them blank and the event name is used.

Download them from the admin panel: a single badge from the attendee's row menu,
a selected batch from the bulk actions, or every badge for an event from the
Attendees tab on the event.

---

## Event day check-in

**Admin → Event day check-in.** Pick the event and the day, then either scan or
search.

* **Scanning** uses the device camera in the browser. It needs HTTPS (or
  localhost) and camera permission. The same badge scanned twice on one day is a
  no-op, not a duplicate.
* **Any generic QR app** works too: the code holds a URL, and opening it shows
  the attendee and a confirm button. Staff must be signed in.
* **No QR code?** Search by name, email, company or reference and press
  *Mark attended*.
* **Multi-day events** record one attendance per attendee per day.
* **Online events** hide the scanner entirely — mark attendance by hand from the
  chat confirmations, which is what the spec asks for.

Attendance is stored per day in `attendances`, with the time, whether it came
from a scan or a person, and which administrator recorded it.

---

## Reporting and exports

The Attendees screen exports whatever is currently filtered:

* **Excel workbook** — the full record including days attended, first check-in,
  how they were checked in, and a no-show column. This is the offline backup to
  print or carry on a laptop when the venue has no signal.
* **CSV** — the same columns, for spreadsheets.
* **Everlytic contact list** — email, name, company, mobile, type, province,
  event and status, ready for a communication workflow.

Each event's Attendees tab has its own **Guest list (Excel)** button for exactly
that event.

No-shows are only counted once an event has finished, so an upcoming event never
reports people as missing.

---

## RSVP rules

* All required fields are validated server-side, including POPIA and terms consent.
* One email address may register once per event.
* Registration closes after `rsvp_closing_date`, when the event is full, once the
  event has finished, and for anything not published.
* Capacity is **never** enforced for online events, even if a number is set.
* Multi-day events take a single registration covering every day.
* Capacity is re-checked inside a database transaction, so two simultaneous
  submissions cannot overshoot the limit.

---

## Tests

```bash
php artisan test
```

32 feature tests cover the listing, event pages, draft visibility, RSVP
validation, duplicate emails, closed RSVPs, full capacity, the online-capacity
exemption, multi-day registration, the confirmation email, admin access control,
QR check-in (including repeat scans and per-day attendance), no-show accounting,
badge rendering at the approved size with and without a partner logo, the
contact card hiding the mobile number, and the export columns.

---

## Where things live

```
app/Enums/                     EventFormat, EventStatus, AttendeeType, Province, …
app/Models/                    Event, EventDay, Attendee, User
app/Http/Controllers/          EventController, RsvpController
app/Http/Requests/             RsvpRequest (all RSVP validation)
app/Mail/                      RsvpConfirmationMail
app/Filament/Resources/        EventResource, AttendeeResource
app/Support/                   QrCode, BadgeRenderer, AttendeeExport
resources/views/layouts/       public.blade.php  (header, footer, colour bar)
resources/views/events/        index, show, rsvp, registered
resources/views/emails/        rsvp-confirmation.blade.php
resources/views/pdf/           badge.blade.php   (the printed badge layout)
resources/views/               contact-card.blade.php, check-in.blade.php
resources/fonts/               Jost, embedded in the badge PDF
resources/css/app.css          brand colours and fonts (@theme block)
public/images/                 DFSA logos and the demo banner
public/uploads/                event banners, partner logos, agenda PDFs
```

### Uploads

Banners, partner logos and agenda PDFs are written straight into
`public/uploads`. Laravel's default is `storage/app/public` reached through a
`public/storage` symlink created by `php artisan storage:link` — but on shared
hosting that command is easy to miss, and a missing symlink silently breaks
every image on the site. Writing into the document root removes the failure
mode: there is nothing to link and nothing to forget.

Image URLs are still absolute, built from `APP_URL`, because the confirmation
email needs a full URL to show the banner. **If `APP_URL` is wrong, every image
breaks** — that is the first thing to check if banners stop appearing.

### Branding

Colours and fonts are the `@theme` block at the top of `resources/css/app.css`
(`--color-navy-600`, `--color-brand-green`, …). Replace `public/images/dfsa-logo.png`
and `public/images/dfsa-logo-white.png` with the official assets, run
`npm run build`, and the whole site follows.

---

## Still open

* **Badge artwork sign-off** — the layout is built to the supplied
  `Badge.pdf` (100 × 135 mm). Colours and positions were measured off that file;
  DFSA should check a printed proof before a run.
* **Contact card styling** — designed on brand while Letitia's sample is
  outstanding. It is a single Blade file, `resources/views/contact-card.blade.php`.
* **Everlytic** — the export produces a file to upload. A direct API sync would
  be a separate piece of work.
