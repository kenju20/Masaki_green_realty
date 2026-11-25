# Brand and Contacts — Masaki Green Realty

Updated 2026-11-25 (logo set added, DEC-037). Source: Alex (email list and logo), decision register DEC-001 to DEC-005, DEC-036.

## 1. Logo

| Item | Detail |
| --- | --- |
| File | `assets/brand/masaki-logo.png` (1206 × 670 px, PNG, white background, no transparency) |
| Design | Navy city towers and house outline, green roof line, hill and tree; "Masaki" in navy, "Green" in green, "Realty" in navy |
| Colours measured in the file | Navy about #03264F, green about #218A0A. These match the approved brand colours below |

Usage rules:
- Use the supplied logo only. Do not redraw, recolour, stretch or crop it.
- The original file has a white background. A full website logo set was made from it (DEC-037, awaiting Alex's review): transparent colour, **reversed** (navy parts white, for the navy header), **all-white** (footer), icon mark, favicons/app icons, social share images and SVGs, in `assets/brand/logo/`. See `assets/brand/logo/README.md` for each file, its size and use, and the HTML `<head>` tags.
- Header: `masaki-logo-full-reversed-180w` (360w for retina). Footer: `masaki-logo-full-white-180w`. Light pages: `masaki-logo-full-color-*`.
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
