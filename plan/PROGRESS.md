# Progress — Masaki Green Realty build

Live status of the build. Updated in every section's pull request (DEC-068).
Order: plan/docs/BUILD_PLAN.md. Approver: Kennedy Karanja on the owner's behalf (DEC-066).
Status values: planned · in progress · in review · done.

## Now
| Item | Value |
| --- | --- |
| Phase | A — Frontend design and content |
| Section | F1 Logo set |
| Status | in review (pull request open on `section/a-f1-logo-set`) |
| Next | F2 Footer, after F1 is approved and merged |
| Last updated | 2026-11-26 |

## Sections
| Phase | Section | Status | Branch / PR | Notes |
| --- | --- | --- | --- | --- |
| A | F1 Logo set | in review | section/a-f1-logo-set | DEC-060, DEC-067 |
| A | F2 Footer | planned | | Needs the full service list first (see question 1) |
| A | F3 Remove Google Maps links | planned | | |
| A | F4 Modern hero | planned | | Needs a hero image (question 2) |
| A | F5 Services page | planned | | |
| A | F6 Team section | planned | | Question 5 |
| A | F7 FAQ rewrite | planned | | Draft for owner review; legal points flagged |
| A | F8 Privacy, Terms, Cookies | planned | | Drafts; lawyer check advised |
| A | F9 Price wording | planned | | |
| A | F10 Photos (WebP) | planned | | Question 3 |
| A | F11 Insights / blog | planned | | Question 6 |
| A | F12 Code warnings | planned | | Lint now shows 5 warnings, not 3 (newer oxlint) |
| A | F13 Newsletter placement | planned | | |
| A | F14 Contact details + enquiry type | planned | | Question 4 |
| B–E | F15–F25, B1–B20 | planned | | See BUILD_PLAN.md |

## Blockers
- None for F1.
- Later: PND-003 cPanel checks (cron, disk and inode limits, PHP extensions) block B11 and B12.

## Questions for the owner (asked when each section comes up)
1. F2/F5: add the full service list (about 9 services) before the footer links to it?
2. F4: which hero image — a real listing photo, or a new photo from the owner (stock needs a licence)?
3. F10: convert photos to WebP once on the build machine (no new package), or add a Vite image plugin (new package)?
4. F14: replace the 7 enquiry types with Sales, Rentals, Management, Support, General, or keep 7 and map each to a mailbox?
5. F6: keep Mr. Mseba's bio exactly as written, including typos ("thepast", "an therefore", "United State"), or fix spacing and spelling only?
6. F11: what is wrong with Insights today?
7. Footer social icons (F2): which networks?
