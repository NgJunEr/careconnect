# FHIR and HIPAA Design Notes

**Status:** Draft v0.2
**Last updated:** 2026-12-01

> This project uses synthetic data only and is **not** HIPAA compliant or certified. These notes document how a real system would apply HIPAA Security Rule principles, as a design exercise. They are not legal advice.

## 1. Scope

If this app were real, it would handle electronic protected health information (ePHI). The Security Rule's safeguards are grouped as administrative, physical, and technical. This document covers the **technical safeguards** that apply to the code in this repo, and lists the administrative and physical items as out of scope.

## 2. Technical safeguards mapped to design

| HIPAA technical safeguard | Design control in this project | Where |
|---|---|---|
| Access control: unique user ID | Each patient and each staff member has a unique account; no shared logins | API auth + admin auth |
| Access control: role-based, minimum necessary | Staff roles (receptionist, clinician, administrator) with a permission matrix enforced in policies and tests; receptionists cannot read clinical records, administrators do not read clinical content by default | Admin panel |
| Access control: automatic logoff | Short access token life; app locks after inactivity; staff sessions expire after idle timeout | API + app + admin panel |
| Access control: encryption at rest | Database and backups encrypted in a real deployment; app stores only tokens in secure storage | Infra + app |
| Audit controls | Server-side audit log of every read or write of a patient resource by patients **and staff** (who, role, what resource type, when, outcome; no clinical content); viewable only by administrators | Shared domain layer |
| Integrity | Validation on input; database constraints; no client-side trust | API |
| Person or entity authentication | Password hashing (bcrypt/argon2), optional biometric app lock, optional two-factor authentication for staff | API + app + admin panel |
| Transmission security | TLS 1.2+ only; certificate validation; consider pinning; secure and HTTP-only cookies for the admin panel | App + API + admin panel |

## 3. Privacy-by-design rules for contributors

1. No real patient data in the repo, issues, screenshots, or logs.
2. No PHI or tokens in logs, crash reports, or analytics.
3. Minimum necessary: endpoints return only the fields the app needs.
4. Secrets only via environment variables; `.env` is gitignored.
5. A patient can only access their own records (enforced by policies, covered by tests).
6. Sensitive screens hide content in the app switcher where the platform allows.
7. Dependencies are reviewed and kept updated (Dependabot).
8. Admin panel: CSRF protection on every form, Blade output escaping (no raw output of user data), no PHI in URLs or query strings, and rate limiting on staff login.
9. Demo staff credentials are seeded for local use only, clearly labeled, and never reused anywhere else.

## 4. FHIR usage

- Version: **FHIR R4 (4.0.1)**, see [ADR 0002](adr/0002-fhir-r4.md).
- Resources used: `Patient`, `Appointment`, `MedicationRequest`, `Observation`, `AllergyIntolerance`, `Condition`.
- Validation: sample payloads are validated against the official FHIR validator or a public test server during development.
- Terminologies: LOINC for observations and RxNorm or a documented local code system for medications, where practical.
- Out of scope for v1: SMART on FHIR authorization, FHIR subscriptions, bulk data.

## 5. Out of scope (documented, not implemented)

- Business Associate Agreements, workforce training, risk analysis, and breach notification procedures (administrative safeguards).
- Physical safeguards for servers and devices.
- Regional regulation. Because the author is in Malaysia, a real deployment would also need to consider the Personal Data Protection Act 2010 (PDPA) and Ministry of Health requirements. This should be reviewed by a qualified professional before any real use.

## 6. Threat model (starting list)

| Threat | Mitigation |
|---|---|
| Stolen or lost phone | App lock, secure token storage, short sessions |
| Token theft | Short-lived tokens, refresh rotation, revocation on logout |
| Broken access control (IDOR) | Ownership policies and tests on every resource endpoint |
| PHI leakage via logs | Redaction in logging; code review checklist |
| Insecure transport | TLS enforced, no cleartext traffic allowed |
| Vulnerable dependencies | Dependabot, CI checks |
| Staff account takeover | Strong passwords, optional 2FA, login rate limiting, idle timeout, audit of staff logins |
| Staff over-access (privilege creep) | Role matrix, policies, tests for every role; administrator actions are audited |
| Patient reaching admin features | Separate guards for patients and staff; tests that a patient token is rejected on `/admin` |
| Cross-site request forgery or script injection in the admin panel | CSRF tokens, Blade escaping, content security policy where practical |

A fuller threat model (STRIDE) will be added in Phase 2.
