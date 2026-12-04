# ADR 0004: iOS-first target and Modern-Noble design direction

- **Status:** Accepted
- **Date:** 2026-12-04
- **Deciders:** Project author
- **Supersedes:** the "Android first" wording in [ADR 0001](0001-tech-stack.md)

## Context

The original plan targeted Android first. The author wants to build and show the app on iOS. Flutter is cross-platform, so the choice affects design conventions and the testing setup, not the language or backend.

Building and running an iOS app requires a Mac with Xcode. Testing on a real iPhone with a free Apple ID is limited, and TestFlight or App Store release needs a paid Apple Developer Program membership. This is a portfolio project, so a paid membership is optional.

## Decision

- Target **iOS first** for the patient app and follow Apple Human Interface Guidelines (Cupertino-style components where they fit).
- Android stays possible later because the app is written in Flutter. It is not a v1 goal.
- The staff admin panel is a desktop-first web interface.
- The visual direction is **"CareConnect Modern-Noble"**: Modern's typography (Plus Jakarta Sans), pill buttons and progress bars, with Noble's warm ivory and cream backgrounds and a deep teal primary colour. The design system is in `docs/design/design-system/`.
- The UI was designed in Google Stitch before any Flutter or Blade code. Stitch exports are design references, not production code.

## Alternatives considered

| Option | Why not chosen |
|---|---|
| Android first | Easier on Windows, but not the platform the author wants to show |
| Equal iOS and Android effort | Doubles design and testing work for a solo project |
| Classic, Simple or Noble concepts alone | Modern's typography and components read as more current; Noble's colours were kept for warmth |

## Consequences

- Positive: one clear platform for design and testing; design is already confirmed before coding.
- Negative: iOS builds need a Mac (local or cloud). Development on Windows can use Flutter's Android emulator or web target for most logic and UI, with iOS checks on a Mac.
- Negative: on-device testing without a paid Apple account is limited (short-lived builds, few devices).
- Follow-up: record the testing setup once the author confirms Mac and iPhone availability.
