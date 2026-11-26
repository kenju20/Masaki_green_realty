# Brand and Contacts — Masaki Green Realty

Updated 2026-11-26 (logo set approved DEC-060; header size DEC-067). Source: Alex (email list and logo), decision register DEC-001 to DEC-005, DEC-036.

## 1. Logo

| Item | Detail |
| --- | --- |
| File | `assets/brand/masaki-logo.png` (1206 × 670 px, PNG, white background, no transparency) |
| Design | Navy city towers and house outline, green roof line, hill and tree; "Masaki" in navy, "Green" in green, "Realty" in navy |
| Colours measured in the file | Navy about #03264F, green about #218A0A. These match the approved brand colours below |

Usage rules:
- Use the supplied logo only. Do not redraw, recolour, stretch or crop it.
- The original file has a white background. A full website logo set was made from it (DEC-037, approved by DEC-060): transparent colour, **reversed** (navy parts white, for the navy header), **all-white** (footer), icon mark, favicons/app icons, social share images and SVGs, in `assets/brand/logo/`. See `assets/brand/logo/README.md` for each file, its size and use, and the HTML `<head>` tags.
- Header: the website header is white, so it uses `masaki-logo-full-color-180w` (360w for retina), shown 88 px tall, about 140 px wide (DEC-067). Use `masaki-logo-full-reversed-*` only on a navy background. Footer (navy): `masaki-logo-full-white-180w` / `360w`, 88 px tall, no white box. Light pages and the print brochure: `masaki-logo-full-color-*`.
- Keep clear space around the logo of at least the height of the letter "M".
- Minimum display width: about 140 px on screen so "Realty" stays readable.

## 2. Colours (approved)

| Role | Hex | Use |
| --- | --- | --- |
| Primary navy | #07274e | Header, footer, headings, major brand areas (DEC-003) |
| Secondary green | #238411 | Main buttons, highlights, status badges, links on hover (DEC-004) |
| White | #FFFFFF | Page backgrounds, cards (DEC-005) |

Neutral greys only where needed for borders, muted text and subtle backgrounds. No new permanent colours without Alex's approval.

## 3. Company contacts

| Item | Value |
| --- | --- |
| Business name | Masaki Green Realty |
| Legal name (legal pages) | Masaki Green Realty Limited (DEC-076) |
| Tagline | Buy. Sell. Invest. |
| Website | https://masakigreenrealty.co.tz |
| Phone / WhatsApp | +255 657 633 698 |
| Address | 190 Kimweri Road, Masaki, Dar es Salaam, Tanzania |

## 4. Email addresses (created, DEC-036)

| Address | Purpose |
| --- | --- |
| info@masakigreenrealty.co.tz | General enquiries |
| sales@masakigreenrealty.co.tz | Property sales |
| rentals@masakigreenrealty.co.tz | Rental enquiries |
| management@masakigreenrealty.co.tz | Property management |
| support@masakigreenrealty.co.tz | Customer assistance |
| admin@masakigreenrealty.co.tz | Administration |
| legal@masakigreenrealty.co.tz | Data protection requests under the PDPA 2022; shown on the Privacy Policy only (DEC-077). Mailbox to be confirmed as created |

Passwords are **never** written in docs, code, Git or chat logs. On the server they go only into `.env` (see docs/DEPLOYMENT.md §2.6).

## 5. Where website emails go (proposed routing, based on each address's purpose)

| Website event | Sent to | Copy to |
| --- | --- | --- |
| Enquiry on a For Sale property | sales@ | The listing's agent |
| Enquiry on a For Rent property | rentals@ | The listing's agent |
| Contact form: general | info@ | — |
| Contact form or service enquiry: Property Management | management@ | — |
| Contact form or service enquiry: Sales / Investment and Advisory | sales@ | — |
| Contact form: help with the website or an account | support@ | — |
| New agent application, listing waiting for approval, system alerts | admin@ | — |
| Emails to visitors, clients and agents (confirmations, approvals, password resets) | Sent **from** info@ (reply-to the matching address above) | — |

Admin sees all leads in the dashboard regardless of email routing (DEC-017).

### 5.1 "What is this about?" choices on the contact and service forms (DEC-080)
The form has 8 visitor-friendly choices (7 from DEC-080, plus support@ from DEC-108); each has a route key in `src/data/company.js` (`ENQUIRY_ROUTES`). The backend maps the key to the mailbox (B10). Addresses are never shown on the website (DEC-049).

| Visitor's choice | Route key | Mailbox |
| --- | --- | --- |
| Buying a property | sales | sales@ |
| Selling a property | sales | sales@ |
| Renting a property | rentals | rentals@ |
| Letting my property | rentals | rentals@ |
| Property management | management | management@ |
| Investment advice | sales | sales@ |
| General enquiry (incl. consultation, legal inputs, joint ventures, marketing opportunities) | general | info@ |
| Help with this website or my account (DEC-108) | support | support@ |
| Property page enquiry, For Sale / For Rent (no choice shown) | sales / rentals (`PROPERTY_ROUTES`) | sales@ / rentals@, copy to the listing's agent |

Since F23 the forms send to the backend (`POST /api/enquiries`), which stores the lead and emails the mailbox (B10, B11).
