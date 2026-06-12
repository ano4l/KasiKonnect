# Deliverable 3 - User Manual Package

This folder contains the KasiKonnect user manual package for Deliverable 3.

## Contents

- `01-user-manual.md` - the full user manual with technical stack, system features, and step-by-step operating guide.
- `02-screenshot-index.md` - index of all screenshots used in the manual.
- `03-feature-matrix.md` - customer and administrator feature matrix mapped to the application pages.
- `04-submission-checklist.md` - checklist against the Deliverable 3 user manual requirements.
- `05-quality-audit.md` - package and DOCX structural verification summary.
- `KasiKonnect-Deliverable-3-User-Manual.docx` - polished Word version of the user manual with embedded screenshots.
- `build_user_manual_docx.py` - deterministic builder script used to generate the Word manual from the packaged content.
- `screenshots/` - 27 live desktop screenshots captured from the running Docker PHP app at `http://localhost:8080`.

## Screenshot Notes

The screenshots are clean, unannotated captures. Arrows and circles were not added because the manual captions and numbered steps identify each relevant screen without risking inaccurate callout placement.

## Enhanced Submission Artifact

The `.docx` file is the recommended submission artifact when the assessor expects a single user manual document. Keep the Markdown files and screenshot folder in the package as supporting evidence/source material.

## Demo Accounts Used

| Role | Username | Password | Purpose |
|---|---|---|---|
| Customer | `lerato_buyer` | `User@123` | Customer browsing, offers, inbox, reporting, and booking screens |
| Administrator | `admin` | `Admin@123` | Admin dashboard and management screens |

Change demo passwords before using the app outside a controlled assessment/demo environment.
