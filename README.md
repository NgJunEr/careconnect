# CareConnect (working title)

A healthcare system with two sides: a patient-facing mobile app built with **Flutter**, and a staff **admin panel** built with **Laravel Blade**. Both are served by one **Laravel** application, with a **FHIR R4**-aligned data model and **HIPAA-oriented** security design.

> **Status:** Planning / Phase 0. No application code yet.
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

Not applicable yet. This section will be filled in at the end of Phase 1 (setup instructions for `mobile/` and `api/`).

## Disclaimer

This project is for educational purposes. It does not provide medical advice, diagnosis, or treatment, and it has not been assessed against any regulatory framework.
