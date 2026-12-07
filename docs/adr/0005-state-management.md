# ADR 0005: State management with Riverpod

- **Status:** Accepted
- **Date:** 2026-12-07
- **Deciders:** Project author

## Context

The Flutter app needs a way to hold and share state across screens: the signed-in patient, the result of an API call, loading and error states for actions such as signing in or requesting an appointment. The PRD (Q3) left this as an open choice between **Riverpod** and **Bloc**.

## Decision

Use **Riverpod** (`flutter_riverpod`) for all app state:

- Data access goes through a repository interface in each feature's `domain/` folder (for example `AuthRepository`), with a concrete implementation in `data/` (for example `ApiAuthRepository`) exposed as a `Provider`.
- UI-facing state (loading, success, error) is held in a `Notifier` or `AsyncNotifier` exposed as a `NotifierProvider`, one per screen-level action (for example `SignInController`).
- Widgets read state with `ConsumerWidget` / `ConsumerStatefulWidget` and never call a repository directly.
- Tests override providers with fakes via `ProviderContainer(overrides: [...])` or a `ProviderScope` wrapped around the widget under test, so no test hits the network.

This pattern was established in the sign-in feature (`lib/features/auth/`) and is the template for every feature that follows (appointments, medications, health summary).

## Alternatives considered

| Option | Why not chosen |
|---|---|
| Bloc | More structure and boilerplate (events, states, bloc classes per feature) than a solo project needs; better suited to larger teams with stricter conventions |
| `setState` / plain `ChangeNotifier` | No clean way to share state across screens or override dependencies in tests |
| GetX | Less explicit dependency injection; testing story is weaker than Riverpod's provider overrides |

## Consequences

- Positive: less boilerplate per feature; a provider's dependencies are declared and overridable, which keeps widget tests fast and free of real network calls.
- Positive: the pattern is now proven by the sign-in feature's tests (repository, controller and widget levels).
- Negative: contributors unfamiliar with Riverpod have a small learning curve (providers, `ref.watch` vs `ref.read`).
- Follow-up: as more features are added, shared concerns (e.g. "the current patient") may move into a dedicated `core` provider rather than being re-derived per feature.
