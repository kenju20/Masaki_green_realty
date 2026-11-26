// Verified company information — source: Masaki Green Realty company profile
// and Website Project Requirements v1.1. Do not add facts that are not in those documents.
export const COMPANY = {
  name: 'Masaki Green Realty',
  // Registered legal name, used on the legal pages (DEC-076; final company profile)
  legalName: 'Masaki Green Realty Limited',
  tagline: 'Buy. Sell. Invest.',
  promise: 'Your Trusted Property Partner in Tanzania.',
  website: 'https://masakigreenrealty.co.tz',
  domain: 'masakigreenrealty.co.tz',
  phoneDisplay: '+255 657 633 698',
  phoneHref: 'tel:+255657633698',
  whatsappNumber: '255657633698',
  whatsappDisplay: '+255 657 633 698',
  // Only info@ is listed in the company profile. Other proposed addresses
  // (sales@, rentals@, management@, support@) are NOT shown until confirmed active.
  email: 'info@masakigreenrealty.co.tz',
  // Data protection requests only, shown on the Privacy Policy (DEC-077)
  legalEmail: 'legal@masakigreenrealty.co.tz',
  address: ['190 Kimweri Road', 'Masaki', 'Dar es Salaam, Tanzania'],
  addressLine: '190 Kimweri Road, Masaki, Dar es Salaam, Tanzania',
  mission: 'To make real estate simple, accessible and rewarding.',
  vision: 'To be a trusted real estate partner across Tanzania.',
  values: [
    { name: 'Trust', text: 'Building lasting relationships through reliability.' },
    { name: 'Integrity', text: 'Conducting business honestly and ethically.' },
    { name: 'Transparency', text: 'Promoting clear and open communication.' },
    { name: 'Excellence', text: 'Delivering professional and dependable services.' },
  ],
}

export const waLink = (text) =>
  `https://wa.me/${COMPANY.whatsappNumber}${text ? `?text=${encodeURIComponent(text)}` : ''}`

export const SERVICES = [
  {
    slug: 'sales',
    name: 'Property Sales',
    icon: 'home',
    short: 'Assisting clients in buying and selling residential and commercial properties through professional guidance and reliable property information.',
    long: [
      'Whether you are buying your first home, moving your family, acquiring commercial premises or selling a property you own, we guide you through each stage with clear, reliable information.',
      'We work across residential and commercial property, in both the general and premium market, so buyers can compare suitable options and sellers can reach serious prospective buyers.',
    ],
    points: ['Residential and commercial properties', 'Guidance for buyers and sellers', 'Reliable property information', 'Support from enquiry to completion'],
    interest: 'Buying a property',
    cta: 'Enquire about property sales',
  },
  {
    slug: 'rentals',
    name: 'Property Rentals',
    icon: 'key',
    short: 'Connecting property owners with prospective tenants while helping individuals and businesses find suitable rental properties.',
    long: [
      'For tenants, we help individuals, families and businesses find rental homes, apartments, offices and commercial spaces that suit their needs and budget.',
      'For property owners, we connect your property with prospective tenants and help make the letting process straightforward.',
    ],
    points: ['Residential and commercial rentals', 'Homes, apartments, offices and retail', 'Support for owners and tenants', 'Clear, open communication'],
    interest: 'Renting a property',
    cta: 'Enquire about rentals',
  },
  {
    slug: 'management',
    name: 'Property Management',
    icon: 'clipboard',
    short: 'Providing property management services to help property owners oversee their investments and maintain their properties.',
    long: [
      'Owning property is an investment that needs ongoing attention. Our property management service helps owners oversee their properties and keep them well maintained.',
      'We aim to give owners dependable support and transparent communication, so their investment is looked after.',
    ],
    points: ['Oversight of your property investment', 'Help keeping properties maintained', 'Dependable, professional service', 'Transparent communication with owners'],
    interest: 'Property management',
    cta: 'Enquire about property management',
  },
  {
    slug: 'investment',
    name: 'Real Estate Investment & Advisory',
    icon: 'trend',
    short: 'Supporting clients in exploring property investment opportunities and making informed real estate decisions.',
    long: [
      'Property can be an important long-term investment. We support individuals, businesses and investors in exploring residential, commercial and investment property opportunities across Tanzania.',
      'Our aim is to help you make informed decisions with professional property guidance.',
    ],
    points: ['Residential, commercial and investment property', 'Opportunities across Tanzania', 'Professional property guidance', 'Support for informed decisions'],
    interest: 'Investment advice',
    cta: 'Enquire about investment advisory',
  },
]

// "What is this about?" choices on the contact and service enquiry forms (DEC-080).
export const ENQUIRY_TYPES = [
  'Buying a property',
  'Selling a property',
  'Renting a property',
  'Letting my property',
  'Property management',
  'Investment advice',
  'General enquiry',
  'Help with this website or my account', // support@ (DEC-108)
]

// Where each choice is routed when the backend sends enquiries (B10, F23; DEC-049, DEC-080).
// Only route keys live here: the mailbox addresses are kept in the backend settings and in
// plan/docs/BRAND_AND_CONTACTS.md §5, and are never shown on the website (only info@ is).
export const ENQUIRY_ROUTES = {
  'Buying a property': 'sales',
  'Selling a property': 'sales',
  'Renting a property': 'rentals',
  'Letting my property': 'rentals',
  'Property management': 'management',
  'Investment advice': 'sales',
  'General enquiry': 'general',
  'Help with this website or my account': 'support',
}
// Property-page enquiries have no choice: they are routed by the listing type
export const PROPERTY_ROUTES = { sale: 'sales', rent: 'rentals' }

// Advisory and opportunity services from the final company profile
// (plan/source/Masaki_Green_Realty_profile_Final.pdf, DEC-056, DEC-071). Text is
// reworded for the web from the profile's own sentences; no facts added.
// Mortgage & Financing is NOT offered (DEC-072).
export const MORE_SERVICES = [
  {
    slug: 'consultation',
    name: 'Property Consultation',
    icon: 'users',
    short: 'Expert opinion tailored to who you are and what you need from a property.',
    long: [
      'Our advice depends on the client. When we locate a high-end property for a diplomat, a foreign expat or an investor, we consider your brand, your business mission and your need for security and relaxation, then advise on suitable properties in prime areas.',
      'Our expert opinion also covers the financial and insurance matters around the property.',
    ],
    points: ['Advice tailored to each client', 'Suitable properties in prime areas', 'For diplomats, expats and investors', 'Financial and insurance matters around the property'],
  },
  {
    slug: 'legal',
    name: 'Legal Inputs',
    icon: 'file',
    short: 'Real estate attorneys and conveyancers to guide you from due diligence to completion.',
    long: [
      'Our team of real estate attorneys and conveyancers takes clients from the first stage, due diligence on the property, through the type of transaction that suits the property, to the execution of the deal.',
    ],
    points: ['Due diligence on the property', 'The right type of transaction for the property', 'Support until the deal is executed', 'Real estate attorneys and conveyancers'],
  },
  {
    slug: 'joint-ventures',
    name: 'Joint Ventures & Partnerships',
    icon: 'link',
    short: 'Helping developers and owners connect with other stakeholders in the market.',
    long: [
      'Real estate developers and owners can learn about other stakeholders in the market. Those developing condominium properties can partner with management companies that maintain and preserve the standard of their buildings.',
      'You can also meet development partners across the value chain, such as architects, engineers and contractors.',
    ],
    points: ['Connections for developers and owners', 'Management partners for condominiums', 'Architects, engineers and contractors', 'Partners across the value chain'],
  },
  {
    slug: 'marketing',
    name: 'Sales & Marketing Opportunities',
    icon: 'layers',
    short: 'A platform and spaces for business partners to market their businesses.',
    long: [
      'Our clients can learn about the main categories of real estate available to them: residential, commercial, industrial, raw land and special use. Anyone can invest in real estate directly, by buying a home, a rental or another property, or indirectly through a real estate investment company.',
    ],
    points: ['A marketing platform for business partners', 'Residential, commercial and industrial', 'Raw land and special-use property', 'Direct and indirect ways to invest'],
  },
].map((s) => ({ ...s, interest: 'General enquiry', message: `I would like to ask about ${s.name}.`, cta: 'Send an enquiry' }))

// Every service the footer lists (DEC-057)
export const SERVICE_LINKS = [...SERVICES, ...MORE_SERVICES].map(({ slug, name }) => ({ slug, name }))

// Social media shown in the footer as icons only, with no links yet (DEC-057).
export const SOCIAL = [
  { icon: 'facebook', name: 'Facebook' },
  { icon: 'instagram', name: 'Instagram' },
  { icon: 'xsocial', name: 'X' },
  { icon: 'linkedin', name: 'LinkedIn' },
]

// About page team (DEC-043 to DEC-046, DEC-073). Bios are the company profile's
// original wording (plan/docs/TEAM.md); only three typos fixed in Mr. Mseba's bio (DEC-073).
// No job titles beyond what the profile states (DEC-046).
export const TEAM = [
  {
    slug: 'joy-massawe',
    name: 'Ms. Joy Samuel Massawe',
    role: 'Real Estate Practitioner',
    bio: [
      "Ms. Massawe is an experienced expert in real estate industry who for the past 7 years has been offering clients valuable advice and share expert knowledge that her clients used to inquire. She worked in various aspects of the real estate industry.",
      "Ms. Massawe is a Real Estate Practitioner as she has been linking sellers to buyers in respect to their properties that are on markets.",
      "Ms. Massawe's experience on real estate compelled her to join her team mates to do justice to this industry by bringing/introducing a modern way to manage it."
    ],
  },
  {
    slug: 'shabani-mseba-hassani',
    name: 'Mr. Shabani Mseba Hassani',
    role: null,
    bio: [
      "Mr. Mseba is the President/Founder for Jeneva LLP, an incorporated company with its registered office in New York, NY 10026 in the United States of America. He has been working as an energy consultant for the past 20 years. He has been involved in advising clients on how to use their energy supplies more efficiently and cut unnecessary costs by implementing updated energy systems and researching current energy trends.",
      "His experience in United States has developed a tremendous interest to develop luxurious housing and premises in Tanzania.",
      "Mr. Mseba gained this interest and therefore is eager to transmit his skills, knowledge and expertise to people of Tanzania with the aspiration to trigger the real estate industry."
    ],
  },
]
