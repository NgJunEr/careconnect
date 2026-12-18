# CareConnect (working title)

A healthcare system with two sides: a patient-facing mobile app built with **Flutter**, and a staff **admin panel** built with **Laravel Blade**. Both are served by one **Laravel** application, with a **FHIR R4**-aligned data model and **HIPAA-oriented** security design.

> **Status:** Phase 2 (MVP) is built: patients register, sign in, request and cancel appointments, see their medications and health summary in the Flutter app, and staff manage everything in the admin panel.
> **Purpose:** Portfolio and learning project. It uses **synthetic data only**. It is **not** a medical device and must **never** be used with real patient information.

## Why this project exists

To practise building a production-style healthcare app end to end: mobile client, API, standards-based data, and security and compliance documentation that a reviewer can read and trust.

## Documentation map

| Document | What it answers |
|---|---|
| [docs/PRD.md](docs/PRD.md) | What are we building, for whom, and what is in or out of scope? |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | How is it structured (Flutter app, Laravel API, data, auth)? |
| [docs/COMPLIANCE.md](docs/COMPLIANCE.md) | How do FHIR and HIPAA design controls apply? |
| [docs/ROADMAP.md](docs/ROADMAP.md) | What gets built in which order, and what is done? |
| [docs/adr/0001-tech-stack.md](docs/adr/0001-tech-stack.md) | Why Flutter + Laravel + FHIR? |
| [docs/adr/0002-fhir-r4.md](docs/adr/0002-fhir-r4.md) | Why FHIR R4 and not R5? |
| [docs/adr/0003-staff-admin-panel.md](docs/adr/0003-staff-admin-panel.md) | Why a Blade admin panel inside the same Laravel app? |

## Repository layout (planned)

```
careconnect/
├── README.md
├── docs/                 # all project documentation (this folder)
│   ├── PRD.md
│   ├── ARCHITECTURE.md
│   ├── COMPLIANCE.md
│   ├── ROADMAP.md
│   └── adr/              # Architecture Decision Records
├── mobile/               # Flutter app (patients)
└── api/                  # Laravel app: REST API (/api/v1) + Blade admin panel (/admin) for staff
```

A monorepo is used so one commit can change the API contract, the admin panel, and the app together.

## System at a glance

| Side | Users | Technology | Entry point |
|---|---|---|---|
| Mobile app | Patients | Flutter | `mobile/` |
| Admin panel | Receptionists, clinicians, administrators | Laravel Blade | `/admin` in `api/` |
| REST API | The mobile app | Laravel, FHIR R4-shaped JSON | `/api/v1` in `api/` |

Example flow: a patient requests an appointment in the app, staff confirm it in the admin panel, and the patient sees it as booked.

## Documentation conventions

- Every significant technical decision gets an ADR in `docs/adr/` (never edit an accepted ADR; supersede it with a new one).
- Docs are updated in the same pull request as the change they describe.
- Each doc has a "Last updated" line and a status.
- Open questions are tracked in the PRD, not buried in chat or code comments.

## Getting started

You can run the Laravel app (API and staff admin panel) and the Flutter patient app.

### Requirements

- PHP 8.4.1 or newer (8.5 recommended) and [Composer](https://getcomposer.org/)
- Git
- Node.js LTS (needed later for the admin panel's front-end build)

### Run the Laravel app locally

```powershell
git clone https://github.com/NgJunEr/careconnect.git
cd careconnect/api
composer install
Copy-Item .env.example .env      # macOS/Linux: cp .env.example .env
php artisan key:generate
php artisan migrate              # creates a local SQLite database
php artisan db:seed              # creates demo staff accounts and one demo patient
php artisan serve
```

Open <http://127.0.0.1:8000/admin/login>.

### Demo staff accounts (local development only)

These accounts are fictional and exist only in your local database. Never reuse these credentials anywhere real.

| Role | Email | Password |
|---|---|---|
| Receptionist | `Receptionist@mail.com` | `admin123` |
| Clinician | `Clinician@mail.com` | `admin123` |
| Administrator | `Administrator@mail.com` | `admin123` |

`php artisan db:seed` also creates one demo patient for the Flutter app: `maya.lin@careconnect.clinic` / `correct-horse-battery` (fictional, local only).

### Run the Flutter app

```powershell
cd mobile
flutter pub get
flutter run -d chrome
```

### Run the tests

```powershell
cd api
php artisan test

cd ../mobile
flutter analyze
flutter test
```

The same tests run on every pull request through GitHub Actions. A separate dependency audit runs on every pull request and every Monday, so newly published advisories show up even when no code changes.

### Design

The confirmed UI/UX design is in [docs/design](docs/design/README.md).

## Disclaimer

This project is for educational purposes. It does not provide medical advice, diagnosis, or treatment, and it has not been assessed against any regulatory framework.
