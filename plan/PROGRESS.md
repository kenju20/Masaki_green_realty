# Progress — Masaki Green Realty build

Live status of the build. Updated in every section's pull request (DEC-068).
Order: plan/docs/BUILD_PLAN.md. Approver: Kennedy Karanja on the owner's behalf (DEC-066).
Status values: planned · in progress · in review · done.

## Now
| Item | Value |
| --- | --- |
| Phase | A — Frontend design and content |
| Section | F9 Price wording |
| Status | in review (PR #11 on `section/a-f9-price-wording`) |
| Next | F10 Photos (WebP), after F9 is approved and merged |
| Last updated | 2026-11-26 |

## Sections
| Phase | Section | Status | Branch / PR | Notes |
| --- | --- | --- | --- | --- |
| A | F1 Logo set | done (merged 2026-11-26) | section/a-f1-logo-set, PR #2 | DEC-060, DEC-067 |
| A | F2 Footer | done (merged 2026-11-26) | section/a-f2-footer, PR #3 | DEC-057. 5 new service links open the Services page top until F5 adds their sections |
| A | F3 Remove Google Maps links | done (merged 2026-11-26) | section/a-f3-remove-map-links, PR #4 | DEC-053, DEC-032, DEC-069 (map-like pictures replaced by address cards) |
| A | F4 Modern hero | done (merged 2026-11-26) | section/a-f4-modern-hero, PR #5 | DEC-058, DEC-070 (same image, new layout, quick links, WebP hero) |
| A | F5 Services page | done (merged 2026-11-26) | section/a-f5-services, PR #7 | DEC-056, DEC-058, DEC-072 (no Mortgage & Financing). Source: plan/source/ profile (DEC-071) |
| A | F6 Team section | done (merged 2026-11-26) | section/a-f6-team, PR #8 | DEC-043 to DEC-046, DEC-073, DEC-074 |
| A | F7 FAQ rewrite | done (merged 2026-11-26) | section/a-f7-faq, PR #9 | DEC-048, DEC-061. Legal answers are drafts for a lawyer; payment currency left out (DEC-075) |
| A | F8 Privacy, Terms, Cookies | done (merged 2026-11-26) | section/a-f8-legal-pages, PR #10 | DEC-055, DEC-076, DEC-077. Drafts; lawyer check required; 2 PENDING CONFIRMATION items |
| A | F9 Price wording | in review | section/a-f9-price-wording, PR #11 | DEC-050; neutral "shown as listed" wording while DEC-075 is open. The converted price itself is F19 |
| A | F10 Photos (WebP) | planned | | Question 3 |
| A | F11 Insights / blog | planned | | Question 6. Sample article "TZS or USD?" explains USD pricing, the topic of DEC-075; sample, removed in F25 |
| A | F12 Code warnings | planned | | Lint now shows 5 warnings, not 3 (newer oxlint) |
| A | F13 Newsletter placement | planned | | |
| A | F14 Contact details + enquiry type | planned | | Question 4 |
| B–E | F15–F25, B1–B20 | planned | | See BUILD_PLAN.md |

## Blockers
- **Legal (DEC-075):** Tanzania's foreign currency regulations (GN 198 of 2025) require prices in TZS; the plan allows USD. Owner to get a lawyer's advice. Blocks final wording in F9 and backend B8, F18, F19.
- None for F1.
- Later: PND-003 cPanel checks (cron, disk and inode limits, PHP extensions) block B11 and B12.

## Questions for the owner (asked when each section comes up)
1. ~~F5 service names~~ Answered: profile names used; Mortgage & Financing removed (DEC-072). Owner to review the drafted service text in the F5 pull request.
2. ~~F4 hero image~~ Answered: keep the Amber Coast image (DEC-070).
3. F10: convert photos to WebP once on the build machine (no new package), or add a Vite image plugin (new package)? F4 used the one-time method for the hero image only.
4. F14: replace the 7 enquiry types with Sales, Rentals, Management, Support, General, or keep 7 and map each to a mailbox?
5. ~~F6 Mseba bio~~ Answered: fix the three typos (DEC-073).
6. F11: what is wrong with Insights today?
8. ~~About mission, vision, values~~ Answered: keep the current ones (DEC-074).
9. ~~F8 legal name~~ Answered: Masaki Green Realty Limited (DEC-076).
10. PDPC registration: is Masaki Green Realty Limited registered with the Personal Data Protection Commission? Registration number for the Privacy Policy.
11. Hosting server country: if outside Tanzania, a PDPC permit may be needed for transfers abroad.
12. Confirm the legal@ mailbox exists (DEC-077).
7. Footer social icons: Facebook, Instagram, X, LinkedIn used (no links). Change the list if the company uses other networks.
