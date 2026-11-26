# Progress — Masaki Green Realty build

Live status of the build. Updated in every section's pull request (DEC-068).
Order: plan/docs/BUILD_PLAN.md. Approver: Kennedy Karanja on the owner's behalf (DEC-066).
Status values: planned · in progress · in review · done.

## Now
| Item | Value |
| --- | --- |
| Phase | A — Frontend design and content |
| Section | F5 Services page |
| Status | in review (PR #7 on `section/a-f5-services`) |
| Next | F6 Team section, after F5 is approved and merged |
| Last updated | 2026-11-26 |

## Sections
| Phase | Section | Status | Branch / PR | Notes |
| --- | --- | --- | --- | --- |
| A | F1 Logo set | done (merged 2026-11-26) | section/a-f1-logo-set, PR #2 | DEC-060, DEC-067 |
| A | F2 Footer | done (merged 2026-11-26) | section/a-f2-footer, PR #3 | DEC-057. 5 new service links open the Services page top until F5 adds their sections |
| A | F3 Remove Google Maps links | done (merged 2026-11-26) | section/a-f3-remove-map-links, PR #4 | DEC-053, DEC-032, DEC-069 (map-like pictures replaced by address cards) |
| A | F4 Modern hero | done (merged 2026-11-26) | section/a-f4-modern-hero, PR #5 | DEC-058, DEC-070 (same image, new layout, quick links, WebP hero) |
| A | F5 Services page | in review | section/a-f5-services, PR #7 | DEC-056, DEC-058, DEC-072 (no Mortgage & Financing). Source: plan/source/ profile (DEC-071) |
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
1. ~~F5 service names~~ Answered: profile names used; Mortgage & Financing removed (DEC-072). Owner to review the drafted service text in the F5 pull request.
2. ~~F4 hero image~~ Answered: keep the Amber Coast image (DEC-070).
3. F10: convert photos to WebP once on the build machine (no new package), or add a Vite image plugin (new package)? F4 used the one-time method for the hero image only.
4. F14: replace the 7 enquiry types with Sales, Rentals, Management, Support, General, or keep 7 and map each to a mailbox?
5. F6: keep Mr. Mseba's bio exactly as written, including typos ("thepast", "an therefore", "United State"), or fix spacing and spelling only?
6. F11: what is wrong with Insights today?
8. F6 (About): the final profile's mission, vision and core values (Quality, Agility, Professionalism, Ability, Competence) differ from the site's (from the older profile: Trust, Integrity, Transparency, Excellence). DEC-024 names the final profile as the About source. Which to show?
9. F8: the final profile says "Masaki Green Realty Limited … registered company under the Laws of the United Republic of Tanzania". Use "Limited" on legal pages?
7. Footer social icons: Facebook, Instagram, X, LinkedIn used (no links). Change the list if the company uses other networks.
