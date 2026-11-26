// FAQ content (F7, DEC-048, DEC-061).
// - No fees, rates or timelines that have not been confirmed.
// - Legal answers are general information about Mainland Tanzania, checked against
//   official and law-firm sources (listed in the F7 pull request), and are DRAFTS
//   for a lawyer's review before launch (DEC-055).
// - Payment currency: answered after the lawyer's go-ahead (DEC-095); both TZS and USD
//   are always shown (DEC-097). Wording approved with F19.
const LEGAL_NOTE = 'General information about Mainland Tanzania, not legal advice. Laws change, so please confirm the current position with a lawyer before you commit. Zanzibar has its own land laws.'

export const FAQ_GROUPS = [
  {
    group: 'Working with us',
    items: [
      { q: 'What services does Masaki Green Realty provide?', a: 'We offer property sales, property rentals, property management, and real estate investment and advisory. We also offer property consultation, legal inputs, joint ventures and partnerships, and sales and marketing opportunities for business partners. See our Services page for details.' },
      { q: 'Which areas do you cover?', a: 'We are based at 190 Kimweri Road, Masaki, Dar es Salaam, and serve clients and property opportunities across Tanzania.' },
      { q: 'Do you only deal with luxury properties?', a: 'No. We serve both the general and the premium real estate market, from apartments and family homes to commercial premises, land and investment property.' },
      { q: 'Who lists the properties on this website?', a: 'Properties are listed by Masaki Green Realty and by estate agents we have approved. Every listing is checked and approved by our team before it is published.' },
      { q: 'How do I contact you?', a: 'You can call or WhatsApp us on +255 657 633 698, email info@masakigreenrealty.co.tz, use the enquiry form on any property page, or visit our office in Masaki.' },
      { q: 'Which currency do I pay in?', a: 'Every listing shows its price in Tanzanian Shillings (TZS) and US Dollars (USD). The listed price is the official one; the other amount is an approximate conversion at the exchange rate shown. The currency and method of payment are set out in your sale or lease agreement, so please ask us before you commit.' },
    ],
  },
  {
    group: 'Buying in Tanzania',
    note: LEGAL_NOTE,
    items: [
      { q: 'What do I actually own when I buy land or property?', a: 'All land in Tanzania is public land held by the President as trustee for all citizens. What you buy is a right of occupancy: the right to occupy and use the land for a set term, commonly 33, 66 or 99 years, subject to conditions and annual land rent. A granted right of occupancy, recorded on a certificate of title, is one of the strongest forms of land holding.' },
      { q: 'How do I check a property before I buy?', a: 'Visit the property and speak to neighbours to check for boundary disputes. Then have a lawyer carry out an official search at the Registrar of Titles at the Ministry of Lands. The search confirms the registered owner and shows any registered encumbrances, such as a mortgage.' },
      { q: 'Do I need a lawyer?', a: 'We strongly recommend it. Our Legal Inputs team of real estate attorneys and conveyancers can take you from due diligence on the property to the completion of the deal.' },
      { q: 'Are there taxes and fees when buying?', a: 'Yes. A property transfer usually involves government taxes and fees, such as stamp duty and registration fees, and the seller may pay capital gains tax. Rates change, so ask your lawyer or our team for the current figures before you agree a price.' },
      { q: 'What does “Price on request” mean?', a: 'For some properties the price is shared directly with interested buyers or tenants. Send an enquiry and we will provide the details.' },
    ],
  },
  {
    group: 'Renting',
    items: [
      { q: 'How do I arrange a property viewing?', a: 'Use the enquiry form on the property page, or contact us by phone or WhatsApp quoting the property reference number (for example MGR-0001). We will arrange a suitable time.' },
      { q: 'What should a lease agreement include?', a: 'A written lease should state the rent, how often and how far in advance it is paid, any deposit, the length of the lease, who pays utilities, service charges and repairs, and the notice period. Read it carefully before you sign, and ask us to explain anything that is unclear.' },
      { q: 'What should I have ready when I apply to rent?', a: 'Your identification (a passport for foreign tenants) and contact details, or company registration details if a business is renting. The landlord will tell you if anything else is needed.' },
      { q: 'What does “Reserved” mean?', a: 'A reserved property has an offer or arrangement in progress. You can still enquire, and we will let you know if it becomes available again.' },
    ],
  },
  {
    group: 'International buyers and tenants',
    note: LEGAL_NOTE,
    items: [
      { q: 'Can foreigners rent property in Tanzania?', a: 'Yes. Foreign individuals and companies can rent homes, apartments, offices and commercial space. If you plan to live in Tanzania you will usually also need a residence permit (see below).' },
      { q: 'Can foreigners buy land or property?', a: 'Not in the same way as citizens. Under section 20 of the Land Act, non-citizens cannot be granted land except for investment purposes under the Tanzania Investment Act. A foreign investor with an approved investment project can obtain a derivative right of occupancy through the Tanzania Investment Centre (TIC). A company whose majority shareholders are non-citizens is treated as foreign for this purpose.' },
      { q: 'Can a non-citizen inherit land?', a: 'The Court of Appeal has held that the same restriction applies to inheritance, so non-citizens cannot acquire land in Tanzania by inheritance either, except for investment purposes.' },
      { q: 'What about Tanzanians in the diaspora with another citizenship?', a: 'Proposals to let members of the diaspora hold land through a special status and a “special derivative right” have been tabled in Parliament but, as far as we know, have not become law. Please check the current position with a lawyer.' },
      { q: 'Do I need a permit to live or work in Tanzania?', a: 'Foreigners who intend to live in Tanzania for investment, business, employment or another legal purpose need a residence permit. There are three classes: Class A for investors and the self-employed, Class B for employees with skills not readily available locally, and Class C for others such as researchers, retired persons, missionaries and volunteers. Class B and C permits must normally be obtained before you arrive. Applications are made online through the Immigration Department (immigration.go.tz).' },
      { q: 'Can I start looking for a property from abroad?', a: 'Yes. Send an enquiry or WhatsApp us with the property reference number, and we will discuss how best to help you view the property and take the next steps.' },
    ],
  },
  {
    group: 'Property owners and agents',
    items: [
      { q: 'Can you help me sell or let my property?', a: 'Yes. Contact us with details of your property and we will discuss how we can help you reach prospective buyers or tenants.' },
      { q: 'Can I post my property on the website myself?', a: 'No. Property owners cannot post listings directly. Contact us and our team will discuss your property with you. Listings are published by Masaki Green Realty and approved agents after our review.' },
      { q: 'I am an estate agent. Can I work with you?', a: 'Yes. Agents can apply to join Masaki Green Realty. Once approved by our team, agents can list properties, and every listing is reviewed before it goes live. An online application form is coming soon; until then, please contact us.' },
      { q: 'What does property management include?', a: 'Our property management service helps owners oversee their investment and keep their property maintained. Contact us to discuss what your property needs.' },
    ],
  },
  {
    group: 'Using this website',
    items: [
      { q: 'What does the reference number on a listing mean?', a: 'Every property has a unique reference number. Quoting it when you contact us helps us identify the exact property you are asking about.' },
      { q: 'How do saved properties work?', a: 'Tap the heart on any property to save it. Saved properties are kept in your browser on this device, so you do not need an account.' },
      { q: 'How does property comparison work?', a: 'Select “Compare” on up to four properties, then open the comparison page to view them side by side. Each price is shown in its listed currency and, approximately, in the other currency.' },
    ],
  },
]
