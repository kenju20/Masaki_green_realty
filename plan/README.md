# Masaki Green Realty — Project Plan

This folder is the full plan for the Masaki Green Realty website: a company-run real estate site for Tanzania (not a marketplace), with a React frontend (repo root), a Laravel backend (to be built) and MariaDB, hosted on shared cPanel.

**AI agents and developers: read [`../AGENTS.md`](../AGENTS.md) first.** Alex is the only person who approves decisions.

## Status (2026-11-26)
- Planning: done. Decisions DEC-001 to DEC-123 approved.
- Building: Phase A (frontend, F1–F14) done. Phase B done (B1–B3, F15, F16). Phase C done (B4–B8, F17–F22). Phase D done. Phase E: B13a–c, F26a, F26b, B14–B19 and F25 done, B20 (release) in review; then the staging install and go-live (plan/docs/GO_LIVE.md). Live status in [PROGRESS.md](PROGRESS.md).
- Backend: planned, not started.

## Read in this order
| # | File | What it holds |
| --- | --- | --- |
| 0 | [PROGRESS.md](PROGRESS.md) | Live build status: current section, blockers, questions for the owner |
| 1 | [project-management/DECISIONS.md](project-management/DECISIONS.md) | Every approved decision and the pending ones. Overrides everything else |
| 2 | [project-management/MASTER_CHECKLIST.md](project-management/MASTER_CHECKLIST.md) | Everything done and waiting, by area, with the "Waiting on Alex" list |
| 3 | [docs/PROJECT_SCOPE.md](docs/PROJECT_SCOPE.md) | In scope, out of scope, hosting risks |
| 4 | [docs/BUILD_PLAN.md](docs/BUILD_PLAN.md) | Build order: frontend and backend items in phases A to F |
| 5 | [docs/BACKEND_CHECKLIST.md](docs/BACKEND_CHECKLIST.md) | The 20 backend sections in detail |
| 6 | [docs/FRONTEND_REVIEW.md](docs/FRONTEND_REVIEW.md) | Review of the current React prototype and Alex's answers |
| 7 | [docs/HOSTING.md](docs/HOSTING.md) | Server facts and limits (no SSH, Composer or FFmpeg) |
| 8 | [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Manual cPanel install, cron, updates, backups |
| 9 | [docs/BRAND_AND_CONTACTS.md](docs/BRAND_AND_CONTACTS.md) | Logo rules, colours, phone, address, email routing |
| 10 | [docs/TEAM.md](docs/TEAM.md) | About page team text (original wording) |
| 11 | [docs/LOCATION_PICKER_SPEC.md](docs/LOCATION_PICKER_SPEC.md) | B21 spec: typed locations on listings (DEC-124) |
| 11a | [docs/updates/1.1.0-b21-typed-locations.md](docs/updates/1.1.0-b21-typed-locations.md) | B21 update notes: the changed files, the SQL file and the steps for the live site |
| 11b | [docs/LISTING_MEDIA_SPEC.md](docs/LISTING_MEDIA_SPEC.md) | B22 spec: listing videos, upload progress, card photo carousel (DEC-125) |
| 11c | [docs/updates/1.1.1-listing-media.md](docs/updates/1.1.1-listing-media.md) | B22 update notes: full release 1.1.1, the steps for the live site and the checks afterwards |
| 12 | [project-management/CHANGELOG.md](project-management/CHANGELOG.md) | History of changes, newest first |

## Folder layout
```
AGENTS.md                 rules for any AI agent (repo root)
CLAUDE.md                 points to AGENTS.md
plan/
  README.md               this index
  docs/                   scope, build plan, backend checklist, hosting, deployment, brand, team, frontend review
  project-management/     decisions, changelog, master checklist
  assets/brand/           approved logo set (logo/README.md lists every file and the HTML head tags)
  assets/team/            team photos (originals + web sizes)
  assets/photos-original/ original listing photos (source for the WebP copies, DEC-078)
  source/                 final company profile PDF (DEC-071)
```

## Still to write (during the build)
PROJECT_REQUIREMENTS.md v1.2 (requirements updated with DEC-014 onwards). [docs/DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md) written in B2 (32 tables). Started in B1: [project-management/TASK_TRACKER.md](project-management/TASK_TRACKER.md) and [project-management/KNOWN_ISSUES.md](project-management/KNOWN_ISSUES.md). Backend code: [`../backend/`](../backend/README.md) (DEC-081).

## Not in this repo
- Passwords and API keys (they go only in `.env` on the server).
- Alex's other draft PDFs (the older company profile, requirements v1.1, developer quotation). Their confirmed content is already in the decisions and docs.

## Source documents
- [source/Masaki_Green_Realty_profile_Final.pdf](source/Masaki_Green_Realty_profile_Final.pdf): the final company profile, the content source for About, Team and Services (DEC-024, DEC-071). It lacks Ms. Joy Samuel Massawe's page; her text is in docs/TEAM.md (DEC-045). Team section shows only two people (DEC-044).
