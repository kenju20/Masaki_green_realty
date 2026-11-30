# Test plan

How the Masaki Green Realty site is tested (B19, DEC-121): the automatic checks, what each area is covered by, and the step-by-step manual test for a new install.

## 1. The automatic checks

| Check | What it covers | How to run it |
| --- | --- | --- |
| **Laravel tests** (`backend/tests`, 334 tests) | Every rule on the server: roles, approvals, listings, search, prices, emails, SEO, brochures, dashboards, security, personal data, SQL files | `cd backend && php artisan test` |
| **Browser tests** (`e2e/`, 15 journeys × desktop and phone) | The website as a visitor uses it, in a real browser, plus a staff sign-in and the listing form's Location box (`e2e/staff-locations.spec.js`). Every page is also checked for script errors and content blocked by the security policy | `npm run e2e:prepare` once (fills the throw-away database `mgr_e2e`), then `npm run e2e`. Locally with Chrome: `PW_CHROME=/usr/bin/google-chrome npm run e2e` |
| **Lint and release build** | Code mistakes in the website, and that the release (pre-rendered pages included) builds | `npm run lint` and `npm run build:release` |
| **GitHub Actions** (`.github/workflows/tests.yml`) | All of the above on every pull request and on `main`: Laravel tests on **PHP 8.3 and 8.5**, again on **MariaDB 10.11**, lint and build, browser tests | Runs by itself. The result shows on the pull request; a failed browser run attaches its report |

The browser tests use their own throw-away database and test accounts (`EndToEndSeeder`). That seeder refuses to run on the live site and is never in the `.sql` files.

## 2. Coverage by area

"Laravel" names the test files in `backend/tests/Feature`. "Browser" names the journeys in `e2e/visitor-journeys.spec.js`. "By hand" is what only a person can check, done in the manual test (§3).

| Area | Laravel | Browser | By hand |
| --- | --- | --- | --- |
| Sign-in, roles, permissions | StaffAuthTest, PermissionsTest, ClientAuthTest, SecurityTest (every staff page × guest, client, agent, admin) | client sign-in; creating an account; staff sign-in | First Super admin password (§3.1) |
| Agent applications and agents | AgentApplicationTest, AgentAdminTest, DashboardTest | agent application with a photo | Approval email arrives |
| Listings: create, rules, approval | PropertyTest, ListingMediaTest | — | Upload real photos and a video |
| Typed locations: add, duplicates, review, approval rule (B21) | LocationPickerTest | Location box by keyboard; new area added and approved; works without JavaScript | Type a known area and add a new one on the live site (update notes) |
| Public listings and search filters | PublicListingsApiTest (every filter and sort), SpaTest | search; property page; save and compare; not found | — |
| Prices and currency (both always shown) | ExchangeRateTest, PriceDisplayListTest, PublicListingsApiTest | property page (≈ TZS) | First rate from the Bank of Tanzania (K-016) |
| Enquiries and routing | EnquiryTest, EmailTest | enquiry from a property page; missing fields | Emails reach the real mailboxes (K-022) |
| Emails and scheduled jobs | EmailTest, ScheduledJobsTest | — | Cron runs on the server (K-023) |
| Newsletter | NewsletterTest, PersonalDataTest | newsletter sign-up | Confirmation email arrives |
| Insights, FAQ, legal pages, team, settings | InsightsTest, ContentTest, PageContentTest, SettingsTest | Insights, FAQ and legal pages | Lawyer's review (K-018) |
| SEO, sitemap, robots | SeoTest | — | Share a link in WhatsApp; Search Console (T-011) |
| PDF brochures | BrochureTest | brochure download (desktop) | Open the PDF and look at it |
| Dashboards, users, activity log, profile | DashboardTest | staff sign-in | — |
| API errors and notes | ApiErrorsTest (also checks `plan/docs/API.md` lists exactly the routes) | every journey checks for errors | — |
| Security headers, uploads folder, personal data | SecurityTest, PersonalDataTest | every journey checks for blocked content | Uploads rule file is present on the server |
| Languages | MultilingualTest | — | Only when a second language is added |
| Database files and release safety | DatabaseTest, SqlFilesTest, ReleaseSafetyTest, BrowserTestDataTest | — | Import on the server (§3.1) |

## 3. Manual test for a new install

For the test install in B20 (and any new install). Do the install in DEPLOYMENT.md §2 first. Tick each line. If anything doesn't match "Expect", stop and send a screenshot.

### 3.1 Install and first sign-in
| Step | Expect |
| --- | --- |
| Import the SQL files (§2.5) | 34 tables; `users` has one row, the Super admin, with an empty password; 8 published listings; 28 FAQ questions; 6 draft articles |
| `/admin/forgot-password` with `admin@masakigreenrealty.co.tz` | An email with a "Reset password" link arrives within a few minutes |
| Follow the link, set a password, sign in at `/admin/login` | The admin home: "Welcome", items waiting, Site health |
| Super admin > Email > Send test email | "Sent"; the email arrives at admin@ |
| Super admin > Email, 5 minutes after adding the cron line | "Running", with the time of the last run |
| Super admin > Exchange rate > Update now from the Bank of Tanzania | Today's (or the last working day's) rate and its date. If it fails: enter a rate by hand and send the error message |

### 3.2 The website (on a computer and on a phone)
| Step | Expect |
| --- | --- |
| Open Home, Properties, a property, Insights, Contact, FAQ, Privacy, Terms, Cookies, About, Services | Each loads over https with no error |
| Properties: filter by For rent, then search for "pool" | Only matching listings; the address shows the filters |
| A property page | Price in its currency plus "≈" the other currency, with the rate and its date; photos; "Listed by" or the agent |
| Brochure (PDF) | `MGR-XXXX-brochure.pdf` with photos, both prices and the company details |
| Save and Compare two listings, then open Compare | Both listings side by side |
| View page source of a property page | Its own `<title>`, description, price and an `application/ld+json` block |
| `/robots.txt` | Does **not** say `Disallow: /` on its own; ends with the `Sitemap:` line |
| Share a property link in WhatsApp | Its photo and title appear |
| Newsletter: sign up with your own email | "Check your email"; the confirmation email arrives; its link opens "Subscription confirmed" |

### 3.3 Enquiries and agents
| Step | Expect |
| --- | --- |
| Send an enquiry from a company listing for sale | Thank-you message; email to the sales mailbox (reply goes to you); confirmation email to you; it shows in Admin > Enquiries |
| Apply at `/become-an-agent` with a photo | Thank-you message; confirmation email; the application in Admin > Agent applications |
| Approve it | The agent gets a "set your password" email; they sign in at `/agent/login` |
| As the agent: add a listing, upload 2 photos and a short video, send it for approval | Photos appear as `-800.webp` and `-1600.webp` under `public_html/uploads/properties/<reference>/`; Admin gets an email |
| As admin: approve it | The listing is on the website; the agent gets "Your listing is live" |
| Send an enquiry on that listing | It shows in Admin > Enquiries and in the agent's My leads **without** the visitor's phone and email; the agent gets a copy without them |

### 3.4 Client accounts, staff and privacy
| Step | Expect |
| --- | --- |
| `/account/register`, then the verification link, then sign in and out | Each works; sign-in only after verifying |
| `/account/forgot-password` | A reset email; the new password works |
| Super admin > Users > add an Admin | They get an invitation email and set their own password |
| Super admin > Personal data: search your test email | Shows your enquiry, newsletter entry and account; Download gives a file; Delete removes them |
| Open a page that doesn't exist, e.g. `/admin/xyz` and `/api/xyz` | A plain "not found" page or message, no code details (`APP_DEBUG=false`) |
| File Manager > `public_html/uploads` (Show Hidden Files) | `.htaccess` is there |

### 3.5 After the test
Delete the test enquiries, accounts and listing (Personal data tool and Admin), and do the restore drill (DEPLOYMENT.md §5, T-012).

## 4. Rehearsal on the developer's computer (2026-11-27)

The install was set up the way it will be on cPanel:
- the app in `masaki-app` outside `public_html`, with the changed `index.php`;
- the database built only from the release's `.sql` files (schema, seed, real listings, content, Insights drafts);
- the uploads folder from the release;
- `.env` from `.env.example` with `APP_ENV=production`, `APP_DEBUG=false`, file sessions, the database queue and no cron.

Then the checks in §3 and DEPLOYMENT §2.9 were run in a browser. **All 27 checks passed:**
- **Install and accounts:**
  - the import gave the expected counts;
  - the Super admin password was set through "Forgot password";
  - the test email was sent;
  - client sign-up, email verification, sign-in, sign-out and password reset worked.
- **Agents and listings:**
  - an agent application was sent and approved, and the agent set their password and signed in;
  - the agent added a listing, uploaded photos (both sizes made) and a video, and sent it for approval; the admin approved it.
- **Enquiries and emails:**
  - an enquiry on the agent's listing reached Admin > Enquiries and the agent's My leads, without the visitor's contact details;
  - emails went to the sales mailbox, the visitor and the agent.
- **Website:**
  - both prices and the PDF brochure;
  - the search filter;
  - page source with its title, price and structured data;
  - robots and sitemap set for the live site.
- **Errors:** no debug details shown, and no script errors or blocked content.
- **Exchange rate:** "Update now" reported a plain failure, because this computer can't reach the Bank of Tanzania; a rate entered by hand worked.

Without cron, every email went out straight after the page.

**What this rehearsal can't show, and B20 must check on the server:**
- PHP 8.5: GitHub Actions now tests it; the server itself is still checked in B20;
- https, so secure cookies were off for the rehearsal;
- Apache reading the `.htaccess` files, since PHP's own test server ignores them;
- the real mail server, the Bank of Tanzania page and cron (K-016, K-022, K-023).
