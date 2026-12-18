# Roadmap

**Status:** Draft v0.5
**Last updated:** 2026-12-10

Legend: ☐ not started, ◐ in progress, ☑ done

## Phase 0: Planning (done)
- ☑ Define product, scope, and architecture drafts
- ☑ Add staff admin panel to scope (ADR 0003); confirm FHIR R4 (ADR 0002)
- ◐ Decide open questions in PRD (platform, license and state management done; name, hosting still open)
- ☑ Create GitHub repo, add license, branch protection
- ☑ UI/UX design generated in Google Stitch and confirmed (`docs/design/`, ADR 0004)

## Phase 1: Foundations (done, with a few loose ends)
- ☑ Monorepo skeleton: `docs/`, `api/` (Laravel 13) and `mobile/` (Flutter)
- ☑ CI: Laravel tests (`test`), Flutter analyze and test (`mobile`) on every pull request; dependency audit as its own check (`audit`), also run weekly, and not required to merge
- ◐ Laravel: patient API auth — register, login, logout done (Sanctum) and recorded in the audit log; token refresh and rotation not yet designed
- ☑ Laravel: staff auth (session guard), roles and permissions, forced password change for new staff
- ◐ Laravel: admin layout matching the confirmed design not yet built (the panel uses a plain layout)
- ☑ Flutter: app shell, Modern-Noble theme, routing (go_router), secure token storage, sign-in and register screens calling the real API
- ◐ ADRs: state management done (0005); Laravel auth package (Sanctum, in use but not yet written up as its own ADR), role and permission approach (custom middleware, in use, not yet written up), admin UI approach still open
- ☑ Getting-started section in README

## Phase 2: Core features (MVP)
- ☑ Patient profile (F2): API and app screen
- ☑ Appointments (F3): list, request, cancel in the app
- ☑ Admin: patient management (A3): list, search, view, register, edit
- ☑ Admin: appointment management (A4): confirm, reschedule, cancel, fulfil, no-show, and staff-booked appointments
- ☑ Admin: clinical records entry (A5): medications, allergies, conditions, vitals (clinicians only)
- ☑ Medications list and daily schedule in the app (F4), with marking doses as taken and a clinician dose history
- ☑ Admin: staff accounts and roles (A6)
- ☑ Audit log across API and admin (F8), plus viewer (A7), including sign-in and sign-out events
- ☑ Ownership and role permission tests (patient vs staff, each role)
- ☐ STRIDE threat model (including admin panel)

## Phase 3: Enhancements
- ☐ Medication reminders (F5)
- ☑ Health summary (F6): allergies, conditions and latest vitals in the app (built early)
- ◐ App lock (F7): 6-digit PIN done; biometrics not built (needs a real device)
- ☐ Admin: dashboard (A2), staff 2FA (A10)
- ◐ Admin: mobile account control (A8): lock and unlock done; resetting a patient's app password not built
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