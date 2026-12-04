# Design

UI/UX for CareConnect, generated in Google Stitch and confirmed before coding (see [ADR 0004](../adr/0004-ios-first-and-design-direction.md)). All names, dates and clinical data shown are fictional.

## Contents

| Folder | What it holds |
|---|---|
| `design-system/` | "CareConnect Modern-Noble" design system: colours, typography, components |
| `patient-app/` | 13 iPhone screens, one `code.html` per screen (F1 to F9) |
| `staff-panel/` | Desktop staff screens, one `code.html` per screen (A1 to A8, including two-factor and receptionist variants) |

Open any `code.html` in a browser to view the screen.

## How to use these files

- They are **design references**, not production code. The Flutter app and Laravel Blade views are built separately to match them.
- Role rules shown in the designs follow the permission matrix in [ARCHITECTURE.md](../ARCHITECTURE.md): receptionists do not see clinical records, staff accounts or the audit log.
- If a design changes, update these files and the PRD in the same pull request.

## Screen map

| ID | Screen | Side |
|---|---|---|
| F1 | Sign in, register, session timeout | Patient |
| F2 | Profile and settings | Patient |
| F3 | Appointments, request, detail | Patient |
| F4 | Medications list and detail | Patient |
| F5 | Reminder settings | Patient |
| F6 | Health summary | Patient |
| F7 | PIN and biometric lock | Patient |
| F9 | Export my data | Patient |
| A1 | Staff login and two-factor verification | Staff |
| A2 | Dashboard | Staff |
| A3 | Patient list, register, record, receptionist record | Staff |
| A4 | Appointment requests and all appointments | Staff |
| A5 | Clinical records editor | Staff |
| A6 | Staff accounts | Staff |
| A7 | Audit log | Staff |
| A8 | Mobile account lock | Staff |
