# Architecture

**Status:** Draft v0.2
**Last updated:** 2026-12-01

## Changelog

| Version | Date | Change |
|---|---|---|
| 0.1 | 2026-11-28 | Initial draft (Flutter app + Laravel API) |
| 0.2 | 2026-12-01 | Added staff admin panel (Laravel Blade) in the same Laravel project; separate auth guards and roles |

## 1. Overview

```
┌──────────────┐  HTTPS / JSON (FHIR-shaped)   ┌──────────────────────────────┐   ┌───────────────┐
│ Flutter app  │ ────────────────────────────▶ │  Laravel application (api/)  │   │ MySQL/Postgres│
│ (mobile/)    │ ◀──────────────────────────── │                              │──▶│ (synthetic)   │
│  patients    │      token auth (API guard)    │  ┌────────────────────────┐  │   └───────────────┘
└──────────────┘                                │  │ REST API  /api/v1/...  │  │
                                                │  ├────────────────────────┤  │
┌──────────────┐  HTTPS / HTML (Blade)          │  │ Admin panel /admin/... │  │
│ Browser      │ ────────────────────────────▶ │  │ (Blade, web guard)     │  │
│  staff       │ ◀──────────────────────────── │  ├────────────────────────┤  │
└──────────────┘      session auth + CSRF       │  │ Shared domain layer    │  │
                                                │  │ (models, services,     │  │
                                                │  │  policies, audit log)  │  │
                                                │  └────────────────────────┘  │
                                                └──────────────────────────────┘
```

- One Laravel application serves two front doors: the **REST API** for the mobile app and the **Blade admin panel** for staff.
- Both use the same **domain layer** (models, service/action classes, policies, audit logging), so a rule such as "confirming an appointment" is written once.
- The mobile app never talks to the database directly. The admin panel is the staff's tool for managing the same data the app reads and writes.
- The API exposes **FHIR R4-shaped JSON** for clinical resources, plus a small set of non-FHIR endpoints (auth, device registration). The admin panel uses ordinary Blade views and forms, not FHIR JSON.

### Why one application (summary)

Sharing models, policies, and the audit log avoids duplicating business rules and keeps the project small enough for one developer. See [ADR 0003](adr/0003-staff-admin-panel.md).

## 2. Flutter app (`mobile/`)

**Approach:** feature-first folders with a layered structure inside each feature.

```
mobile/lib/
├── core/            # networking, error handling, theme, secure storage, routing
├── features/
│   ├── auth/
│   ├── appointments/
│   ├── medications/
│   ├── health_summary/
│   └── profile/
│       ├── data/          # API client, DTOs, repository implementation
│       ├── domain/        # entities, repository interfaces, use cases
│       └── presentation/  # screens, widgets, state
└── main.dart
```

**Key choices (to be formalised as ADRs):**
- State management: Riverpod or Bloc (undecided, see PRD Q3).
- Navigation: `go_router`.
- HTTP: `dio` with interceptors for auth refresh and logging (with PHI redaction).
- Secure storage: `flutter_secure_storage` for tokens; no clinical data cached in plain text.
- FHIR models: hand-written DTOs for the few resources used, mapped to domain entities. A full FHIR library is avoided to keep the learning surface small.
- Testing: unit tests for domain and data layers, widget tests for key screens, integration tests for login and appointment request.

## 3. Laravel application (`api/`)

### 3.1 Structure

```
api/app/
├── Domain/                 # shared by API and admin panel
│   ├── Appointments/       # models, actions (RequestAppointment, ConfirmAppointment, ...)
│   ├── Patients/
│   ├── Clinical/           # medications, allergies, conditions, observations
│   └── Audit/              # audit logging
├── Http/
│   ├── Controllers/
│   │   ├── Api/V1/         # patient-facing JSON controllers
│   │   └── Admin/          # staff-facing Blade controllers
│   ├── Requests/           # Form Requests (validation)
│   └── Resources/Fhir/     # API Resources producing FHIR-shaped JSON
├── Policies/               # authorization rules
└── Models/
api/resources/views/admin/  # Blade views and layouts for the admin panel
api/routes/api.php          # /api/v1/...
api/routes/admin.php        # /admin/...
```

(Folder names are a plan and may change; the layering is the decision.)

### 3.2 Authentication and authorization

| | Patient (mobile) | Staff (admin panel) |
|---|---|---|
| Interface | REST API `/api/v1` | Blade web `/admin` |
| Account type | `patients` / patient user | `staff` users, separate table or flagged type |
| Guard | API token guard (Sanctum or Passport, pending ADR) | Session `web` guard with CSRF protection |
| Session | Short-lived access token plus refresh rotation | Idle timeout, secure cookies, optional 2FA (A10) |
| Authorization | Ownership policies: a patient sees only their own records | Role-based access (receptionist, clinician, administrator) plus policies |

Patient and staff identities are **never interchangeable**: a patient token cannot open `/admin`, and a staff session cannot call patient endpoints as a patient.

### 3.3 Roles and permissions (initial matrix)

| Capability | Receptionist | Clinician | Administrator |
|---|:-:|:-:|:-:|
| View patient demographics | ✔ | ✔ | ✔ |
| Register and edit patients | ✔ | ✔ | ✔ |
| View and manage appointments | ✔ | ✔ | ✔ |
| View clinical records (medications, allergies, conditions, vitals) | ✖ | ✔ | ✖ |
| Create and edit clinical records | ✖ | ✔ | ✖ |
| Lock or unlock a patient's mobile account | ✔ | ✖ | ✔ |
| Manage staff accounts and roles | ✖ | ✖ | ✔ |
| View audit log | ✖ | ✖ | ✔ |

The matrix follows the "minimum necessary" rule: for example, the administrator manages the system but does not read clinical content by default. The matrix is enforced in policies and covered by automated tests.

### 3.4 Conventions

- Controllers stay thin; business logic lives in service or action classes in the domain layer.
- API Resources transform Eloquent models into FHIR-shaped JSON.
- Form Requests validate input for both API and admin forms.
- Policies enforce ownership (patients) and roles (staff).
- Audit logging records who (patient or staff user), what action, which resource, when, and the outcome; no clinical content.
- Versioned API routes: `/api/v1/...`. Admin routes are grouped under `/admin` with their own middleware.
- Admin panel hardening: CSRF tokens on all forms, output escaping in Blade, secure and HTTP-only cookies, rate limiting on login, and no PHI in URLs.

### 3.5 Planned API endpoints (v1, patient-facing)

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/v1/auth/register` | Create account |
| POST | `/api/v1/auth/login` | Obtain tokens |
| POST | `/api/v1/auth/refresh` | Refresh access token |
| POST | `/api/v1/auth/logout` | Revoke tokens |
| GET | `/api/v1/Patient/me` | Own profile |
| GET/POST/DELETE | `/api/v1/Appointment` | List, request, cancel (a new request is stored as `proposed`) |
| GET | `/api/v1/MedicationRequest` | List medications |
| GET | `/api/v1/Observation` | Vitals and results |
| GET | `/api/v1/AllergyIntolerance` | Allergies |
| GET | `/api/v1/Condition` | Conditions |

### 3.6 Planned admin panel areas (staff-facing)

| Area | Route prefix | Features |
|---|---|---|
| Dashboard | `/admin` | Today's appointments, pending requests (A2) |
| Patients | `/admin/patients` | Register, search, view, edit, deactivate (A3), mobile account control (A8) |
| Appointments | `/admin/appointments` | Pending requests, confirm, reschedule, cancel, fulfil, no-show (A4) |
| Clinical records | `/admin/patients/{id}/records` | Medications, allergies, conditions, vitals (A5) |
| Staff | `/admin/staff` | Accounts and roles (A6) |
| Audit log | `/admin/audit` | Filterable viewer (A7) |

## 4. Data and FHIR mapping

FHIR **R4** is the target version (see [ADR 0002](adr/0002-fhir-r4.md)).

| Feature | FHIR resource | Notes |
|---|---|---|
| Profile | `Patient` | Name, birth date, gender, contact |
| Appointments | `Appointment` | Status: proposed (patient request), booked (staff confirmed), cancelled, fulfilled, noshow |
| Medications | `MedicationRequest` | Dosage instructions drive reminders; created by clinicians in the admin panel |
| Vitals | `Observation` | Category `vital-signs`, LOINC codes where practical |
| Allergies | `AllergyIntolerance` | Entered by clinicians |
| Conditions | `Condition` | Entered by clinicians |

Only the fields the app actually needs are implemented. Unsupported fields are documented, not silently dropped.

Staff-only data that is **not** exposed as FHIR to the mobile app: staff accounts, roles, and the audit log (the audit log may later be mapped to FHIR `AuditEvent`; see ROADMAP).

## 5. Environments

| Environment | Purpose | Data |
|---|---|---|
| Local | Development | Seeded synthetic data and seeded demo staff accounts |
| CI | Automated tests | Ephemeral synthetic data |
| Demo (optional) | Portfolio showcase | Synthetic only; demo staff credentials must be clearly labeled and never reused |

## 6. Cross-cutting concerns

- **Configuration:** environment variables, never committed secrets (`.env.example` only).
- **Error handling:** consistent error envelope from the API (FHIR `OperationOutcome` style); mapped to friendly messages in the app. The admin panel shows validation errors and flash messages.
- **Logging:** structured logs, no PHI or tokens.
- **CI/CD:** GitHub Actions for Flutter analyze/test and Laravel tests/lint on every pull request.
- **Branching:** trunk-based with short-lived feature branches and pull requests, Conventional Commits.
