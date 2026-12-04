# ADR 0001: Technology stack

- **Status:** Accepted
- **Date:** 2026-11-28
- **Deciders:** Project author

## Context

The project is a patient-facing healthcare app built as a portfolio and learning exercise. The author works professionally with Laravel and React Native in healthcare IT, and wants to learn Flutter while building something relevant to their field. The project should demonstrate healthcare standards knowledge (HL7 FHIR) and security design (HIPAA-informed).

## Decision

- **Client:** Flutter (Dart). Target platform is iOS first; see [ADR 0004](0004-ios-first-and-design-direction.md), which supersedes the original "Android first" wording.
- **Backend:** Laravel REST API.
- **Data model:** FHIR R4 resources exposed as JSON by the API.
- **Compliance approach:** FHIR plus HIPAA-oriented design documentation, using synthetic data only.
- **Repository:** single GitHub monorepo with `mobile/`, `api/`, and `docs/`.

## Alternatives considered

| Option | Why not chosen |
|---|---|
| React Native client | Already known; does not serve the goal of learning Flutter |
| Firebase or Supabase backend | Faster start, but less relevant to the author's day-to-day stack and hides backend design the project wants to show |
| Public FHIR server as the only backend | Good for learning FHIR, but no custom auth, audit, or business logic to demonstrate |
| Simple custom data model without FHIR | Less effort, but loses the standards-based showcase value |

## Consequences

- Positive: the backend is familiar, so effort goes into Flutter and FHIR; the repo shows end-to-end skills.
- Positive: the FHIR data model makes the API interoperable in principle.
- Negative: hand-mapping FHIR resources takes effort; scope is limited to six resources.
- Negative: a Laravel API must be run locally or hosted for the demo.
- The "HIPAA-informed" wording must be kept honest. The project must never claim compliance.

## Follow-up decisions needed

- State management (Riverpod vs Bloc)
- Laravel auth package (Sanctum vs Passport)
- Demo hosting
