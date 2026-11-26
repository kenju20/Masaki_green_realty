// SAMPLE INSIGHTS ARTICLES — demonstration content for the presentation prototype.
// General guidance only: no market statistics, no company announcements.
// Have content reviewed (and legal points checked by a qualified advocate) before publishing.

export const ARTICLE_CATEGORIES = [
  'Property Investment',
  'Buying and Selling Guides',
  'Renting and Leasing',
  'Property Management',
  'Tanzania Real Estate Market',
  'Property News and Updates',
  'Home and Lifestyle',
]

export const ARTICLES = [
  {
    slug: 'checklist-before-renting-a-home-in-dar-es-salaam',
    title: 'What to check before renting a home in Dar es Salaam',
    category: 'Renting and Leasing',
    date: '2026-11-12',
    readMins: 5,
    image: 'living',
    tags: ['Renting', 'Tenants', 'Dar es Salaam'],
    summary: 'A practical checklist for tenants: water, power, access, security and the lease terms worth confirming before you sign.',
    body: [
      { h: 'Visit more than once' },
      { p: 'A property can feel very different in the morning, the evening and after heavy rain. If you can, visit at different times of day to get a sense of traffic, noise and how the access road holds up in wet weather.' },
      { h: 'Ask about water and power' },
      { p: 'Ask how water is supplied and stored, whether there is a storage tank, and how the property is supplied during power interruptions. Find out whether backup power covers the whole home or only common areas.' },
      { h: 'Check security and access' },
      { p: 'Look at the gate, perimeter, lighting and any guarding arrangements. If you are renting an apartment, check lift access, parking allocation and visitor arrangements.' },
      { h: 'Read the lease carefully' },
      { list: ['The rent amount, currency and payment schedule', 'How much is paid in advance and what the deposit covers', 'Who pays for utilities, service charges and repairs', 'The notice period and renewal terms', 'An inventory of furniture and fittings, if furnished'] },
      { p: 'Agree everything in writing before you pay. If any term is unclear, ask for it to be explained or reviewed before signing.' },
    ],
  },
  {
    slug: 'questions-to-ask-before-buying-property-in-tanzania',
    title: 'Buying property in Tanzania: questions to ask before you commit',
    category: 'Buying and Selling Guides',
    date: '2026-11-05',
    readMins: 6,
    image: 'house',
    tags: ['Buying', 'Due diligence'],
    summary: 'Ownership, documents, boundaries and costs: the key questions buyers should ask before agreeing a purchase.',
    body: [
      { p: 'Buying property is a major decision. Taking time to ask the right questions early can save cost and stress later.' },
      { h: 'Who owns the property?' },
      { p: 'Confirm who the legal owner is and that they are entitled to sell. Ask to see the ownership documents and have them verified through the appropriate official records. We recommend engaging a qualified advocate to carry out this check.' },
      { h: 'What exactly is included?' },
      { p: 'Confirm the plot boundaries, the size of the land and buildings, and which fixtures and fittings are included in the price. A survey can help confirm boundaries on the ground.' },
      { h: 'Are there any outstanding obligations?' },
      { p: 'Ask whether there are any unpaid charges, disputes or other claims connected with the property, and how they will be resolved before completion.' },
      { h: 'What will the full cost be?' },
      { p: 'Beyond the purchase price, budget for professional fees, applicable taxes and registration costs, and any repairs or improvements you plan to make. Your advocate can advise on what applies to your purchase.' },
      { h: 'Is the property right for your plans?' },
      { p: 'Think about access, utilities, nearby services and how the area may change. If you plan to build or extend, check what permissions will be needed.' },
    ],
  },
  {
    slug: 'preparing-your-property-for-rent-landlord-checklist',
    title: 'Preparing your property for rent: a landlord’s checklist',
    category: 'Property Management',
    date: '2026-10-28',
    readMins: 4,
    image: 'kitchen',
    tags: ['Landlords', 'Letting'],
    summary: 'Simple steps that help owners present a property well, attract suitable tenants and reduce problems during a tenancy.',
    body: [
      { p: 'A well-prepared property is easier to let and easier to manage. These steps help owners get ready.' },
      { h: 'Fix before you list' },
      { p: 'Repair leaks, faulty electrics, broken fittings and anything a tenant would notice on a viewing. Small repairs made before listing are usually cheaper than disputes later.' },
      { h: 'Clean and present' },
      { p: 'A fresh coat of paint, a clean kitchen and bathrooms, and a tidy garden make a strong first impression in photographs and in person.' },
      { h: 'Prepare clear information' },
      { list: ['Accurate size, bedrooms and bathrooms', 'What is included: furniture, appliances, parking', 'How water, power and security are provided', 'Rent, currency, payment terms and deposit'] },
      { h: 'Plan ongoing maintenance' },
      { p: 'Decide how repairs will be reported and handled during the tenancy. If you do not have time to oversee the property yourself, a property management service can help.' },
    ],
  },
  {
    slug: 'why-property-prices-are-shown-in-tzs-or-usd',
    // Shown again in F19 after the lawyer's go-ahead (DEC-095, DEC-097); text updated to match the site
    title: 'Understanding property prices listed in TZS and USD',
    category: 'Property Investment',
    date: '2026-10-20',
    readMins: 3,
    image: 'tower',
    tags: ['Pricing', 'Currency'],
    summary: 'Why some properties are listed in Tanzanian Shillings and others in US Dollars, and how to read the two prices on our website.',
    body: [
      { p: 'When browsing property in Tanzania you will see some prices set in Tanzanian Shillings (TZS) and others in US Dollars (USD). On our website, every listing shows both: the price in the currency it was listed in, which is the official price, and an approximate amount in the other currency.' },
      { h: 'How the converted amount works' },
      { p: 'The converted amount uses the exchange rate shown with it, normally the Bank of Tanzania rate, and the date of that rate. Exchange rates move, so treat it as a guide when comparing a TZS-priced property with a USD-priced one, and confirm the price and the payment currency with us before making a decision.' },
      { h: 'Ask us' },
      { p: 'If you have questions about how a particular price is quoted or paid, contact us and we will explain.' },
    ],
  },
  {
    slug: 'choosing-an-office-space-for-your-business',
    title: 'Choosing office space for your business',
    category: 'Tanzania Real Estate Market',
    date: '2026-10-09',
    readMins: 4,
    image: 'officeInt',
    tags: ['Commercial', 'Offices'],
    summary: 'Location, layout, power, parking and lease terms: what businesses should weigh up when choosing an office.',
    body: [
      { p: 'The right office supports your team and your clients. Before you commit, consider the following.' },
      { h: 'Location and access' },
      { p: 'Think about how staff and clients will reach you, parking availability and nearby services such as banks and restaurants.' },
      { h: 'Layout and room to grow' },
      { p: 'Decide whether you need open-plan space, private offices or meeting rooms, and whether the space can accommodate growth during your lease.' },
      { h: 'Power, connectivity and building services' },
      { p: 'Ask about backup power, internet options, lifts, security and air conditioning, and who maintains them.' },
      { h: 'Lease terms' },
      { list: ['Rent, currency and payment schedule', 'Service charges and what they cover', 'Lease length, renewal and break options', 'Who is responsible for fit-out and repairs'] },
    ],
  },
  {
    slug: 'making-a-rented-home-feel-like-yours',
    title: 'Simple ways to make a rented home feel like yours',
    category: 'Home and Lifestyle',
    date: '2026-09-25',
    readMins: 3,
    image: 'bedroom',
    tags: ['Lifestyle', 'Tenants'],
    summary: 'Low-commitment ideas for adding personality and comfort to a rental, without breaching your lease.',
    body: [
      { p: 'You can make a rented home comfortable and personal without permanent changes.' },
      { h: 'Start with textiles and light' },
      { p: 'Rugs, cushions, curtains and lamps change the feel of a room quickly and move with you when you leave.' },
      { h: 'Bring the outdoors in' },
      { p: 'Plants suited to indoor light add colour and life, and a few pots on a balcony or veranda create an inviting space.' },
      { h: 'Ask before you change' },
      { p: 'Before painting, drilling or replacing fittings, check your lease and ask your landlord. Many are happy to agree reasonable changes in writing.' },
    ],
  },
]

// Articles shown on the website (hidden ones are left out everywhere)
export const PUBLISHED = ARTICLES.filter((a) => !a.hidden)
export const findArticle = (slug) => PUBLISHED.find((a) => a.slug === slug)

// Cover icon and the service an article points to, by category (F11). An article
// can override the service with its own "service" field (any of the 8 service slugs).
export const CATEGORY_META = {
  'Property Investment': { icon: 'trend', service: 'investment' },
  'Buying and Selling Guides': { icon: 'home', service: 'sales' },
  'Renting and Leasing': { icon: 'key', service: 'rentals' },
  'Property Management': { icon: 'clipboard', service: 'management' },
  'Tanzania Real Estate Market': { icon: 'building', service: 'investment' },
  'Property News and Updates': { icon: 'info', service: 'sales' },
  'Home and Lifestyle': { icon: 'sun', service: 'rentals' },
}
