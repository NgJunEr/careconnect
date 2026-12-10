# Product Requirements Document (PRD)

**Project:** CareConnect (working title)
**Status:** Draft v0.5
**Last updated:** 2026-12-10
**Owner:** Project author

## Changelog

| Version | Date | Change |
|---|---|---|
| 0.1 | 2026-11-28 | Initial draft (patient mobile app only) |
| 0.2 | 2026-12-01 | Added staff admin panel (Laravel Blade); appointment flow is now request, then staff confirmation; FHIR R4 confirmed |
| 0.3 | 2026-12-04 | iOS-first decision (Q2 closed, G1 updated); license chosen (Q5 closed); UI design confirmed, see [design/README.md](design/README.md) |
| 0.4 | 2026-12-07 | State management chosen (Q3 closed, see [ADR 0005](adr/0005-state-management.md)); F1 (sign in) working end to end |
| 0.5 | 2026-12-10 | Feature status updated: appointments, clinical records, medications, health summary, staff accounts, audit log and patient registration are built |

## 1. Problem and vision

Patients often have to juggle appointments, medications, and health records across several places, while clinic staff need one place to manage them. CareConnect has two sides:

- **Patient mobile app (Flutter):** a patient sees their upcoming care, requests appointments, takes medications on time, and views their own health summary.
- **Staff admin panel (Laravel Blade web app):** clinic staff register and manage patients, review and confirm appointment requests, manage medication and health records, and control what the mobile app shows.

Because this is a portfolio and learning project, the second goal is to demonstrate sound engineering: clean architecture, standards-based data (FHIR R4), role-based access, and documented security design (HIPAA-informed).

## 2. Goals and non-goals

### Goals
- G1. Deliver a working Flutter app (iOS first; Android is possible later because Flutter is cross-platform) talking to a Laravel API.
- G2. Model clinical data using FHIR R4 resources.
- G3. Document security and privacy design clearly enough for a reviewer to follow.
- G4. Keep the repo understandable to a newcomer without the author present.
- G5. Deliver a staff admin panel that controls the data and workflows the mobile app depends on.

### Non-goals
- No real patient data, ever. All data is synthetic.
- No claim of regulatory compliance or certification. The project is *HIPAA-informed*, not "HIPAA compliant".
- No separate clinician mobile app. Staff use the web admin panel only.
- No payments, insurance, or telehealth video in v1.
- No multi-clinic or multi-tenant support in v1.

## 3. Users

| Persona | Channel | Description | Main needs |
|---|---|---|---|
| Patient (primary) | Mobile app | Adult managing own care | Request and view appointments, medication schedule, health summary |
| Receptionist | Admin panel | Front-desk staff | Register patients, handle appointment requests, reschedule and cancel |
| Clinician (nurse or doctor) | Admin panel | Clinical staff | View patient records, manage medications, allergies, conditions, vitals |
| Administrator | Admin panel | System owner | Manage staff accounts and roles, review audit logs, configure the system |

## 4. Scope (MVP)

### 4.1 Patient mobile app

| ID | Feature | Priority | Status |
|---|---|---|---|
| F1 | Register, log in, log out, session timeout | Must | Register, sign in and sign out working (app and API); session timeout pending |
| F2 | Patient profile (FHIR `Patient`) | Must | Done (API and app screen) |
| F3 | Appointments: list, view, **request**, cancel (FHIR `Appointment`) | Must | Done |
| F4 | Medications: list and daily schedule (FHIR `MedicationRequest`) | Should | Done (marking a dose as taken is not built) |
| F5 | Medication reminders (local notifications) | Should | Not started |
| F6 | Health summary: allergies, conditions, vitals (FHIR `AllergyIntolerance`, `Condition`, `Observation`) | Should | Done |
| F7 | Biometric or PIN app lock | Should | Not started |
| F9 | Export my data (JSON/PDF) | Could | Not started |

### 4.2 Staff admin panel (Laravel Blade)

| ID | Feature | Priority | Status |
|---|---|---|---|
| A1 | Staff login with session timeout and role-based access (receptionist, clinician, administrator) | Must | Login, roles and forced first-password change working; session timeout and 2FA (A10) pending |
| A2 | Dashboard: today's appointments, pending requests, counts | Should | Not started (a basic home page with links exists) |
| A3 | Patient management: register, search, view, edit, deactivate; link to the patient's mobile account | Must | Done (deactivating is locking the mobile account, see A8) |
| A4 | Appointment management: review requests, confirm (booked), reschedule, cancel, mark fulfilled or no-show; staff-created appointments appear in the app | Must | Done |
| A5 | Clinical records management: medications, allergies, conditions, vitals entered by clinicians and shown in the app | Must | Done |
| A6 | Staff account management: create, deactivate, assign roles (administrator only) | Must | Done |
| A7 | Audit log viewer: filter by user, patient, action, date (administrator only); includes **staff** actions | Must | Done |
| A8 | Mobile account control: reset app access, lock or unlock a patient account | Should | Lock and unlock done; resetting a patient's app password not built |
| A9 | Announcements or notices shown in the mobile app | Could | Not started |
| A10 | Two-factor authentication for staff | Should | Not started |

### 4.3 Shared

| ID | Feature | Priority |
|---|---|---|
| F8 | Server-side audit log of record access by patients **and** staff | Must |

Priority uses MoSCoW: Must, Should, Could. (F8 keeps its original ID to avoid renumbering; A7 is its viewer.) F8 is done and also records sign-in, failed sign-in and sign-out.

## 5. Key workflow: appointment lifecycle

1. Patient requests an appointment in the app (preferred date, reason). FHIR status: `proposed`.
2. Staff sees it under "Pending requests" in the admin panel (A4).
3. Staff confirms a time (status `booked`), reschedules, or declines (status `cancelled` with a reason).
4. The patient sees the updated status in the app.
5. After the visit, staff marks it `fulfilled` or `noshow`.
6. A patient may cancel their own request or booking from the app (status `cancelled`); staff see the change.
7. Staff can also book an appointment directly for a patient (status `booked`); it appears in the app without a request.

Every state change is written to the audit log with the acting user.

## 6. Non-functional requirements

- **Security:** see [COMPLIANCE.md](COMPLIANCE.md). Encryption in transit (TLS 1.2+), encrypted storage on device for sensitive data, no PHI in logs. Staff access is role-based, with the minimum necessary permissions per role.
- **Quality:** automated tests for API, admin panel authorization rules, and critical app flows; CI runs on every pull request.
- **Accessibility:** support system font scaling, sufficient contrast, screen reader labels (app); semantic HTML and keyboard navigation (admin panel).
- **Performance:** list screens load in under 2 seconds on a mid-range device with a typical connection (target, to be measured).
- **Maintainability:** documented architecture, linted code, ADRs for decisions.

## 7. Success criteria

- MVP features F1 to F4, A1, A3 to A7 and F8 work end to end: a patient can request an appointment in the app and staff can confirm it in the admin panel, and the patient sees the result. **Met**, apart from session timeout (F1, A1).
- Docs allow a new developer to run the project locally in under 30 minutes.
- A reviewer can trace each FHIR resource to the feature that uses it.
- Role permissions are covered by automated tests (for example, a receptionist cannot edit clinical records). **Met.**

## 8. Open questions

| # | Question | Status |
|---|---|---|
| Q1 | Final app name? | Open |
| Q2 | Android only first, or test on iOS too? | Closed: iOS first (see [ADR 0004](adr/0004-ios-first-and-design-direction.md)) |
| Q3 | State management choice (Riverpod vs Bloc)? | Closed: Riverpod (see [ADR 0005](adr/0005-state-management.md)) |
| Q4 | Hosting for the demo API and admin panel (free tier, local only)? | Open |
| Q5 | Which license for the repo (MIT recommended for portfolio)? | Closed: MIT |
| Q6 | How do staff offer appointment times: free-text confirmation (simple) or defined schedules and slots (FHIR `Schedule` and `Slot`)? | Closed for v1: staff type the time; no schedules or slots |
| Q7 | Role and permission package for the admin panel (Spatie Permission vs custom policies)? | Decided in practice: custom role middleware; ADR still to be written |
| Q8 | Admin panel UI kit (plain Blade with Tailwind, or a ready-made admin template)? | Open (plain Blade so far) |