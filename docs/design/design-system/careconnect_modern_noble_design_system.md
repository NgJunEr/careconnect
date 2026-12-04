---
name: "CareConnect Modern-Noble"
description: "Warm ivory-and-teal healthcare design system combining Modern's friendly Plus Jakarta Sans typography, pill buttons, and progress bars with Noble's warm cream surfaces across an iPhone-first Apple HIG patient app and desktop-first staff panel."
---

## Overview

CareConnect Modern-Noble is a dual-product healthcare system for a small clinic, uniting an **iPhone-first Patient Mobile App** (Flutter with Cupertino-style components following Apple's Human Interface Guidelines: large navigation titles, bottom tab bar, bottom sheets, iOS-style toggles and pickers, and swipe gestures) and a **desktop-first Staff Admin Panel** (Laravel Blade). It pairs the approachable, consumer-health clarity of **Modern** (Plus Jakarta Sans typography, rounded cards with subtle shadows, pill buttons, and gentle progress visuals) with the calm, warm ivory/cream surfaces of **Noble** (`#FAF9F6` light / `#121714` dark) and CareConnect's deep clinical teal (`#0F766E` / `#005C55`).

## Colors

The palette pairs warm ivory/cream backgrounds (`#FAF9F6` and `#F3F1EC` in light mode; deep forest-charcoal `#121714` and `#1A221E` in dark mode) with CareConnect's deep clinical teal (`#005C55` / `#0F766E`) and dedicated WCAG AA status badge tokens for `Pending`, `Booked`, `Completed`, and `Cancelled`.

- **Primary & Containers:** Deep clinical teal for pill CTAs, active tabs, iOS toggles, and progress indicators.
- **Status Roles (`pending`, `booked`, `completed`, `cancelled`):** High-contrast semantic pairs for appointment lifecycle badges, always paired with a label and icon.
- **Warm Surfaces & Outlines:** Ivory/cream canvas with crisp white cards and warm stone outlines (`#E7E5E4` / `#2C3630`).

```yaml
colors:
  brand-teal: "#0F766E"
  light:
    primary: "#005C55"
    on-primary: "#FFFFFF"
    primary-container: "#0F766E"
    on-primary-container: "#FFFFFF"
    secondary: "#466460"
    on-secondary: "#FFFFFF"
    secondary-container: "#E2EFEA"
    on-secondary-container: "#143D2B"
    tertiary: "#8C6A28"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#F7EBD2"
    on-tertiary-container: "#4A350B"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#690005"
    background: "#FAF9F6"
    on-background: "#1C1917"
    surface: "#FAF9F6"
    surface-dim: "#E7E5E4"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F3F1EC"
    surface-container: "#ECE9E2"
    surface-container-high: "#E7E5E4"
    surface-container-highest: "#DDD9D0"
    on-surface: "#1C1917"
    surface-variant: "#ECE9E2"
    on-surface-variant: "#57534E"
    outline: "#78716C"
    outline-variant: "#E7E5E4"
    inverse-surface: "#292524"
    inverse-on-surface: "#FAF9F6"
    inverse-primary: "#80D5CB"
    pending: "#FEF3C7"
    on-pending: "#78350F"
    booked: "#CCFBF1"
    on-booked: "#115E59"
    completed: "#DCFCE7"
    on-completed: "#166534"
    cancelled: "#FEE2E2"
    on-cancelled: "#991B1B"
  dark:
    primary: "#80D5CB"
    on-primary: "#003733"
    primary-container: "#0F766E"
    on-primary-container: "#FFFFFF"
    secondary: "#ACCDC8"
    on-secondary: "#173532"
    secondary-container: "#243831"
    on-secondary-container: "#D6F8F2"
    tertiary: "#E2C37A"
    on-tertiary: "#2E2004"
    tertiary-container: "#4A350B"
    on-tertiary-container: "#F7EBD2"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#121714"
    on-background: "#F5F5F4"
    surface: "#121714"
    surface-dim: "#0E1210"
    surface-bright: "#232C27"
    surface-container-lowest: "#0E1210"
    surface-container-low: "#1A221E"
    surface-container: "#212B26"
    surface-container-high: "#2A352F"
    surface-container-highest: "#34413A"
    on-surface: "#F5F5F4"
    surface-variant: "#2C3630"
    on-surface-variant: "#A8A29E"
    outline: "#78716C"
    outline-variant: "#2C3630"
    inverse-surface: "#F5F5F4"
    inverse-on-surface: "#1C1917"
    inverse-primary: "#006A63"
    pending: "#451A03"
    on-pending: "#FDE68A"
    booked: "#134E4A"
    on-booked: "#99F6E4"
    completed: "#14532D"
    on-completed: "#BBF7D0"
    cancelled: "#450A0A"
    on-cancelled: "#FECACA"
```

## Typography

CareConnect Modern-Noble uses **Plus Jakarta Sans** across headlines and body text for a warm, modern consumer-health voice, paired with **Source Code Pro** (`tabular-nums`) for vital sign readouts, timestamps, and record IDs.

```yaml
typography:
  display-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 30px
    fontWeight: 800
    lineHeight: 36px
    letterSpacing: -0.35px
  headline-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 22px
    fontWeight: 700
    lineHeight: 28px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 26px
    letterSpacing: 0px
  title-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0.1px
  label-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.25px
  label-sm:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.25px
  mono-md:
    fontFamily: "Source Code Pro"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

Both products share a strict **4px/8px spacing scale**:

- **Patient Mobile App (`390px` viewport):** Single-column fluid layout with `16px` (`gutter-md`) horizontal page margins, `16px`–`24px` vertical card gaps, and a persistent Material 3 bottom navigation bar (`80px` height) with `48px` minimum touch targets.
- **Staff Admin Panel (`1280px` desktop-first responsive):** Fixed `256px` left role-aware navigation sidebar (`<aside>`) paired with a fluid main content area (`24px`–`32px` padding) and a 12-column responsive grid (`16px`–`24px` gutters) that collapses to a single column with a drawer toggle on smaller viewports.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

CareConnect uses **tonal surface layering** and **low-contrast ghost outlines** (`outline-variant`) rather than heavy drop shadows. Cards sit on `surface-container-lowest` (`#FFFFFF` in light mode, `#0B0F0E` in dark mode) over a `surface` (`#F7FAF8` / `#101414`) canvas, with `1px` `outline-variant` borders for crisp definition. Modals and confirmation dialogs use `surface-container-high` with a soft scrim (`scrim/40`) and subtle elevation shadow.

## Shapes

Generous, approachable rounding softens clinical data: `16px` (`lg`) for cards and panels, `12px` (`md`) for buttons and form inputs, `9999px` (`full`) for status badges, avatars, and pills, and `24px` (`xl`) for modals and bottom sheets.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Motion is calm, predictable, and respects `prefers-reduced-motion`. Interactive state changes (button presses, tab switches, toggles) respond in `120ms`, while dialogs and bottom sheets enter smoothly over `220ms` with a decelerating curve. Nothing bounces or loops decoratively.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 160ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone:** Warm, clear, and reassuring for patients; concise and unambiguous for clinic staff. Avoid medical jargon when plain language works, and never blame the user in error messages.
- **Capitalisation:** Sentence case for headings, form labels, table headers, and button labels (`Request appointment`, `Confirm visit`, `Lock mobile access`).
- **Status terminology:** Always use the exact four lifecycle terms—`Pending`, `Booked`, `Completed`, `Cancelled`—across both apps.
- **States:** Every list or table defines an explicit empty state with a helpful next action, a skeleton/loading state, an inline error banner with retry guidance, and a confirmation dialog for destructive actions (such as cancelling an appointment or locking a patient account).
- **Formatting:** Dates use `MMM D, YYYY` (e.g., `Dec 3, 2026`), times use 12-hour format (`10:30 AM`), and clinical numbers (BP `118/76 mmHg`, HR `72 bpm`, weight `68.4 kg`) use `tabular-nums`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Modal** → `@components/modal.html` — `modal-standard`, `modal-alert`, `modal-drawer`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
