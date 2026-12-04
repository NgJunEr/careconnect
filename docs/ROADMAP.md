# Roadmap

**Status:** Draft v0.3
**Last updated:** 2026-12-04

Legend: ☐ not started, ◐ in progress, ☑ done

## Phase 0: Planning (done)
- ☑ Define product, scope, and architecture drafts
- ☑ Add staff admin panel to scope (ADR 0003); confirm FHIR R4 (ADR 0002)
- ◐ Decide open questions in PRD (platform and license done; name, state management, hosting still open)
- ☑ Create GitHub repo, add license, branch protection
- ☑ UI/UX design generated in Google Stitch and confirmed (`docs/design/`, ADR 0004)

## Phase 1: Foundations (current)
- ◐ Monorepo skeleton: `docs/` and `api/` (Laravel 13) done; `mobile/` not yet created
- ☐ CI: Flutter analyze/test, Laravel tests and lint
- ☐ Laravel: patient API auth (register, login, refresh, logout), seeders with synthetic data
- ☐ Laravel: staff auth (session guard), roles and permissions, admin layout (A1)
- ☐ Flutter: app shell, theme, routing, secure storage, login screen
- ☐ ADRs: state management, Laravel auth package, role and permission package, admin UI approach
- ☐ Getting-started section in README

## Phase 2: Core features (MVP)
- ☐ Patient profile (F2)
- ☐ Appointments: list, request, cancel in the app (F3)
- ☐ Admin: patient management (A3)
- ☐ Admin: appointment management, confirm and reschedule (A4)
- ☐ Admin: clinical records entry (A5)
- ☐ Medications list and daily schedule in the app (F4)
- ☐ Admin: staff accounts and roles (A6)
- ☐ Audit log across API and admin, plus viewer (F8, A7)
- ☐ Ownership and role permission tests (patient vs staff, each role)
- ☐ STRIDE threat model (including admin panel)

## Phase 3: Enhancements
- ☐ Medication reminders (F5)
- ☐ Health summary (F6)
- ☐ App lock with biometrics or PIN (F7)
- ☐ Admin: dashboard (A2), mobile account control (A8), staff 2FA (A10)
- ☐ Accessibility pass (app and admin panel)
- ☐ Consider mapping the audit log to FHIR `AuditEvent`

## Phase 4: Polish and showcase
- ☐ Data export (F9), admin announcements (A9)
- ☐ Screenshots (app and admin panel), demo video of the request-then-confirm flow, architecture diagram in README
- ☐ Performance and security review
- ☐ Tagged release v1.0.0

## Working agreements
- Each phase ends with updated docs and a tagged milestone.
- Scope changes are recorded here and in the PRD in the same pull request.
