# ADR 0003: Staff admin panel as Laravel Blade inside the same application

- **Status:** Accepted
- **Date:** 2026-12-01
- **Deciders:** Project author

## Context

The patient mobile app alone is not enough for a realistic healthcare workflow. Someone on the clinic side has to register patients, confirm appointment requests, enter clinical records, and review who accessed what. The author works mainly in Laravel and wants a staff web interface that controls the data and workflows the mobile app depends on.

## Decision

- Build a **staff admin panel** with **Laravel Blade** server-rendered views under the `/admin` route prefix.
- Host it in the **same Laravel application** as the REST API (`api/`), sharing models, services, policies, and the audit log.
- Use **separate authentication**: session guard with CSRF for staff, token guard for patients.
- Use **role-based access control** with three initial roles: receptionist, clinician, administrator.
- The admin panel is the only way to confirm appointments and enter clinical records in v1. The mobile app can request appointments but cannot confirm them.

## Alternatives considered

| Option | Why not chosen |
|---|---|
| Separate SPA (React or Vue) calling the API | More moving parts and a second auth flow; Blade is faster to build and plays to the author's strengths |
| Separate Laravel project for the admin panel | Duplicates models and rules, or needs an internal API between the two |
| Filament or Laravel Nova admin package | Fast, but hides the design and access-control work this project wants to show; may be revisited for the UI layer only |
| No admin panel (seed data only) | Unrealistic workflow; no way to demonstrate the staff side or role-based access |

## Consequences

- Positive: one codebase, one deployment, shared business rules and audit logging.
- Positive: demonstrates role-based access, a second authentication model, and server-rendered security practices (CSRF, output escaping).
- Negative: the application now has two trust boundaries. Tests must prove a patient cannot reach admin features and staff roles cannot exceed their permissions.
- Negative: more scope. The roadmap is extended and MoSCoW priorities in the PRD must be protected.
- Follow-up decisions needed: role package (Spatie Permission vs custom policies), UI approach (plain Blade and Tailwind vs a template), and whether to map the audit log to FHIR `AuditEvent` later.
