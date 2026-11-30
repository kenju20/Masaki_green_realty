# API notes for the frontend

The JSON API that the React website uses (B17, DEC-119). Laravel serves it on the same domain at `/api/...` (DEC-025). The source is `backend/routes/api.php`. A test (`tests/Feature/ApiErrorsTest.php`) fails if an address is added or removed there without updating the list below.

## Basics

- **Format:** JSON in and out. Send `Accept: application/json`. Forms are sent as JSON, except the two agent-application forms, which are `multipart/form-data` because of the photo.
- **Same domain, cookie sessions (Laravel Sanctum, DEC-083):** no tokens are kept in the browser. Before the first form, the site calls `GET /sanctum/csrf-cookie` once. It then sends the `XSRF-TOKEN` cookie back as the `X-XSRF-TOKEN` header with every POST or PUT (`src/lib/api.js`). If a form gets `419`, the site fetches a new cookie and tries once more.
- **Language (B9, DEC-107):** add `?lang=sw` to get content in that language. Unknown or switched-off languages, or content with no translation, fall back to English. Each listing and article says which language its text is in (`locale`). The answer carries a `Content-Language` header. Error and validation messages are in English until a Swahili message file (`backend/lang/sw/`) is supplied.
- **Public data only:** listings appear only when published and not hidden (`Property::public()`). Agents' phone and email appear only when the admin allows it (DEC-086).
- **Prices (DEC-009, DEC-021):** `price.amount` and `price.currency` are exactly as entered and are the official price. `price.approx` is the other currency at the saved rate, with the rate and its date. `amount` is `null` and `on_request` is `true` for "Price on request". TZS and USD are never compared with each other.

## Errors

Every error has the same shape, with a plain-words message the site can show as it is:

```json
{ "message": "Please sign in to continue." }
```

| Status | When | Message (unless the address gives its own, e.g. "Article not found.") |
| --- | --- | --- |
| 401 | Sign-in needed | Please sign in to continue. |
| 403 | Signed in, but not allowed | You don't have permission to do that. |
| 404 | Unknown address or item | This address doesn't exist. |
| 405 | Wrong method (e.g. DELETE) | This address doesn't accept that kind of request. |
| 410 | A listing that was published and then removed | "This property is no longer listed.", plus `"gone": true` and `"similar": [cards]` |
| 413 | Upload too large for the server | The file is too large. |
| 419 | Security cookie expired | Your session has expired. Refresh the page and try again. |
| 422 | Form check failed | The first problem, plus `"errors": { "field": ["message"] }` for every field |
| 429 | Too many requests | Too many requests. Please wait a moment and try again. Also `"retry_after": seconds` and a `Retry-After` header |
| 500 | Anything unexpected | Something went wrong on our side. Please try again in a moment. |
| 503 | Site being updated | The website is being updated. Please try again in a few minutes. |

Internal details (file names, SQL, stack traces) never appear in API answers, even if `APP_DEBUG` is accidentally on; they go to the log. The messages live in `backend/lang/en/api.php`.

## Endpoint list

"Used by" is the website page or part that calls it; "—" means it works but the website doesn't call it yet. Limits are per visitor's connection.

| Method | Address | What it does | Who | Limit | Used by |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/api/settings` | Public company details: `company` (name, phone, WhatsApp, email, address, social links) | Anyone | — | Every page (embedded in the page) |
| `GET` | `/api/languages` | Languages for the switcher: `default`, `languages`, `show_switcher` | Anyone | — | — |
| `GET` | `/api/properties` | Search listings (filters below). `data`: cards; `meta`: total, page, per_page, last_page, from, to, sort | Anyone | 120/min | Home (featured), Properties |
| `GET` | `/api/properties/{slug}` | One listing: `property` (card plus description, highlights, floors, amenities, images, videos, agent) and `similar`. 410 if removed | Anyone | 120/min | Property page |
| `GET` | `/api/properties/by-refs` | Cards for up to 50 references: `?refs=MGR-0001,MGR-0002` | Anyone | 120/min | Saved, Recently viewed |
| `GET` | `/api/properties/compare` | Side-by-side details for up to 4 references: `?refs=` | Anyone | 120/min | Compare |
| `GET` | `/api/property-filters` | Filter choices with counts: transactions, categories, locations (region → city → area; reviewed locations only, B21), amenities, currencies, availability, sorts | Anyone | 120/min | Properties filters |
| `GET` | `/api/exchange-rate` | The saved USD/TZS rate: `rate` (rate, rate_date, source, source_label) or `null` | Anyone | 120/min | — |
| `GET` | `/api/agents/{slug}` | An agent's public profile: `agent` (only the details the admin allows) | Anyone | — | — |
| `POST` | `/api/agent-applications` | Become an agent (form with photo): name, email, phone, photo, bio, areas, specialty, accept_terms | Anyone | 5/hour | Become an agent |
| `GET` | `/api/agent-applications/{application}` | An application to correct, from the signed link in the email (`?expires=&signature=`) | Link holder | 20/min | Become an agent (update link) |
| `POST` | `/api/agent-applications/{application}` | Send the corrected application (same fields, signed link) | Link holder | 5/hour | Become an agent (update link) |
| `POST` | `/api/enquiries` | Website enquiry: name, email or phone, property (reference) or type, source, message, consent. `website` is a spam trap and must stay empty | Anyone | 5 per 10 min | Property page, Contact, Services |
| `POST` | `/api/newsletter` | Sign up (double opt-in): email, consent, source (`home` or `footer`). Same answer whether or not the email is already on the list | Anyone | 5 per 10 min | Home, footer |
| `GET` | `/api/newsletter/confirm/{subscriber}` | Confirmation link from the email; goes on to `/newsletter/confirmed` | Link holder | — | Email link |
| `POST` | `/api/newsletter/unsubscribe` | Unsubscribe with the 48-character token from the email | Link holder | 20 per 10 min | Unsubscribe page |
| `GET` | `/api/insights` | Published articles: `?per_page=` (up to 50), `?category=`, `?tag=`. `data` and `meta` (total, page, pages) | Anyone | — | Home, Insights |
| `GET` | `/api/insights/categories` | Active article categories | Anyone | — | — |
| `GET` | `/api/insights/{slug}` | One published article: `article` | Anyone | — | Article page |
| `GET` | `/api/faq` | FAQ groups with their questions | Anyone | — | FAQ |
| `GET` | `/api/pages/{key}` | Legal page text; `key` is `privacy`, `terms` or `cookies` | Anyone | — | Privacy, Terms, Cookies |
| `GET` | `/api/team` | Team members shown on About | Anyone | — | About |
| `GET` | `/api/auth/session` | The signed-in client, or `user: null`. Never an error | Anyone | — | Account, header |
| `POST` | `/api/auth/register` | Create a client account: name, email, phone, password, password_confirmation, accept_privacy. Sends a verification email | Signed out | 6/min | Account |
| `POST` | `/api/auth/login` | Sign in: email, password, remember. `needs_verification: true` if the email isn't verified yet | Signed out | 5 tries/min | Account |
| `POST` | `/api/auth/forgot-password` | Email a reset link (same answer whether or not the account exists) | Signed out | 6/min | Account |
| `POST` | `/api/auth/reset-password` | Set a new password: token, email, password, password_confirmation | Signed out | 6/min | Reset password page |
| `POST` | `/api/auth/email/resend` | Send the verification link again | Anyone | 6/min | Account |
| `GET` | `/api/auth/email/verify/{id}/{hash}` | Verification link from the email (signed); goes on to the account page | Link holder | 20/min | Email link |
| `GET` | `/api/auth/me` | The signed-in client: `user` | Client | — | — |
| `PUT` | `/api/auth/profile` | Change name, email, phone. A new email must be verified again (`email_verification_sent`) | Client | — | Account |
| `PUT` | `/api/auth/password` | Change password: current_password, password, password_confirmation | Client | — | Account |
| `POST` | `/api/auth/logout` | Sign out | Client | — | Account |

### Listing search parameters (`GET /api/properties`)

| Parameter | Meaning |
| --- | --- |
| `tx` | `sale` or `rent` |
| `cat` | One category, by slug or name |
| `region`, `city`, `area` | Location names (from `/api/property-filters`) |
| `cur`, `min`, `max` | Price range in **one** currency (`TZS` or `USD`). `min`/`max` are ignored without `cur` (DEC-009) |
| `beds`, `baths` | At least this many |
| `smin`, `smax` | Size range in m² |
| `status` | Availability (`available`, `reserved`) |
| `am` | Amenity slugs or names, separated by `,` or `\|`; every one must be present |
| `q` | Words to find; each word must match the reference, title, short description, highlights, category, location or an amenity |
| `sort` | `featured` (default), `newest`, `price-asc`, `price-desc`, `size-desc`. Sorting by price without `cur` keeps TZS and USD apart (`meta.mixed_currency_price_sort`) |
| `page`, `per_page` | Page number; 1–48 per page (default 12) |

## Not part of the API

These are web addresses served by Laravel, not JSON: `/property/{slug}/brochure.pdf` (PDF brochure, B16), `/sitemap.xml` and `/robots.txt` (B14), the staff pages under `/admin` and `/agent`, and `/reset-password` for staff.
