import { COMPANY } from './company.js'

// Legal pages (F8, DEC-055). Drafts under Tanzanian law, including the Personal
// Data Protection Act, 2022 (PDPA). They describe what the website does today;
// sections are added when accounts, the newsletter and agent applications go live
// (B18). Facts not yet confirmed are marked PENDING CONFIRMATION. A lawyer check is
// required before launch. Sources are listed in the F8 pull request.
export const LEGAL_UPDATED = '2026-11-26'
const L = COMPANY.legalName
export const LEGAL = {
  privacy: {
    title: 'Privacy Policy',
    intro: `This policy explains how ${L} collects and uses personal data when you use this website or contact us, and the rights you have under the Personal Data Protection Act, 2022 of Tanzania.`,
    sections: [
      ['Who we are', [`${L} (“we”, “us”) is the data controller for personal data collected through this website. Address: ${COMPANY.addressLine}. General contact: ${COMPANY.email}, ${COMPANY.phoneDisplay}.`, `For data protection requests, write to ${COMPANY.legalEmail}.`, 'Registration with the Personal Data Protection Commission: PENDING CONFIRMATION.']],
      ['Personal data we collect', ['We collect only what we need:', { list: ['Enquiry details you give us: your name, phone number and/or email address, the type of enquiry, the property or service you ask about, and your message.', 'Messages you choose to send us on WhatsApp, by phone or by email, and the details in them.', 'Your consent to be contacted about your enquiry.', 'If you sign up for our newsletter: your email address, when you agreed and confirmed, and whether you signed up on the home page or in the footer.'] }, 'We do not ask for sensitive personal data through this website. Please do not send identity documents or payment details through the enquiry form.']],
      ['How we use it and why', [{ list: ['To answer your enquiry, arrange viewings and provide the services you ask for. The basis is your consent and your request.', 'To keep records of our dealings with you, as required by law.', 'To protect our website and services from misuse.', 'To send our newsletter with news and property updates, only if you signed up and confirmed your email address. The basis is your consent, which you can withdraw at any time with the unsubscribe link in every email.'] }, 'We do not sell your personal data, and we do not use it for marketing unless you have agreed to receive it.']],
      ['Who we share it with', [{ list: ['Our staff who handle your enquiry.', 'Where your enquiry is about a listing published by an approved agent, that agent, so they can respond.', 'Service providers who host our website and email, acting on our instructions.', 'Public authorities where the law requires it.'] }]],
      ['Transfers outside Tanzania', ['Some of our service providers, such as website hosting, email or WhatsApp, may store or process data outside Tanzania. Where personal data is transferred outside Tanzania, we will do so only as the Personal Data Protection Act allows. Server location and any required permit: PENDING CONFIRMATION.']],
      ['How long we keep it', ['We keep enquiry information only as long as needed to deal with your enquiry and our relationship with you, or as long as the law requires. We then delete it or make it anonymous.', 'If you apply to become an agent and your application is not approved, we delete the application, including your photo, one month after our decision.', 'We keep your newsletter subscription until you unsubscribe. After that we keep only your email address and the date you unsubscribed, so that we do not email you again. If you sign up but do not confirm, we do not send you the newsletter.']],
      ['How we protect it', ['We use reasonable technical and organisational measures to protect personal data against loss, misuse and unauthorised access, and we limit access to the people who need it.']],
      ['Your rights', ['Under the Personal Data Protection Act you may, subject to the law:', { list: ['ask for access to the personal data we hold about you;', 'ask us to correct inaccurate data;', 'ask us to delete data or stop processing it;', 'object to processing, including for direct marketing;', 'withdraw your consent at any time, without affecting earlier processing.'] }, `To use these rights, write to ${COMPANY.legalEmail}. We may need to confirm your identity before we act.`]],
      ['Complaints', [`If you are unhappy with how we handle your personal data, please contact us first at ${COMPANY.legalEmail}. You also have the right to complain to the Personal Data Protection Commission (PDPC) of Tanzania (pdpc.go.tz).`]],
      ['Saved properties and browser storage', ['Saved properties, comparison selections and recently viewed properties are stored in your own browser on your device. They are not sent to us. See our Cookies page.']],
      ['Changes to this policy', ['We will update this policy when the website changes. The date at the top shows the latest version.']],
    ],
  },
  terms: {
    title: 'Terms and Conditions',
    intro: `These terms apply to your use of this website, operated by ${L}. By using the website you agree to them.`,
    sections: [
      ['About us', [`This website is operated by ${L}, ${COMPANY.addressLine}. Contact: ${COMPANY.email}, ${COMPANY.phoneDisplay}.`]],
      ['Listings', ['Properties on this website are listed by Masaki Green Realty and by estate agents we have approved. Every listing is reviewed and approved by our team before it is published. Property owners and members of the public cannot submit listings through this website.']],
      ['Property information', ['We aim to keep property information accurate and up to date, but details such as availability, price, size and features can change and may contain errors. Please confirm all details with us before making any decision. Nothing on this website is an offer or forms part of any contract.']],
      ['Prices', ['Each listing shows its price in the currency it was listed in; that price is the official one. The same price is also shown in the other currency (Tanzanian Shillings or US Dollars) as an approximate conversion at the exchange rate and date stated, for guidance only. Prices can change and are confirmed only in writing. Taxes, fees and other costs are not included unless stated.']],
      ['Images', ['Images are for illustration. Where an image is an artist’s impression or not of the specific property, this is noted.']],
      ['Enquiries', ['Sending an enquiry does not reserve a property or create any agreement. We will reply as soon as we can.']],
      ['Use of the website', ['You agree not to misuse the website, including by trying to gain unauthorised access, sending harmful code, or copying content for commercial use without our permission.']],
      ['Intellectual property', [`The website content, including text, photos, logos and design, belongs to ${L} or its licensors and may not be copied without permission.`]],
      ['Links to other websites', ['We are not responsible for the content of external websites linked from this site, including WhatsApp and social media.']],
      ['Liability', ['We provide this website “as is”. To the extent the law allows, we are not liable for loss arising from reliance on information on this website. Nothing in these terms limits any liability that cannot be limited under Tanzanian law.']],
      ['Governing law', ['These terms are governed by the laws of the United Republic of Tanzania, and the courts of Tanzania have jurisdiction over any dispute.']],
      ['Changes', ['We may update these terms. The date at the top shows the latest version.']],
    ],
  },
  cookies: {
    title: 'Cookies and Browser Storage',
    intro: 'This page explains what this website stores in your browser.',
    sections: [
      ['What this website stores', [{ list: ['Saved properties, comparison selections and recently viewed properties, in your browser’s local storage, so they are still there next time you visit on the same device.', 'Whether you have closed the preview notice, in session storage, until you close the browser tab.'] }, 'This information stays on your device and is not sent to us.']],
      ['Analytics and advertising', ['This website does not use analytics or advertising cookies at present. If we add analytics tools such as Google Analytics, we will update this page and ask for your consent before any such cookies are set.']],
      ['Managing storage', ['You can clear stored information at any time in your browser settings. The website will keep working without it.']],
    ],
  },
}
