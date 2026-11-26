<?php

// Company facts used in emails (B11). Source: company profile; same values as src/data/company.js.
// Mailbox routing for enquiries is in App\Models\Enquiry::MAILBOXES (DEC-036, DEC-049).
return [
    'name' => 'Masaki Green Realty',
    'legal_name' => 'Masaki Green Realty Limited',
    'phone' => '+255 657 633 698',
    'email' => 'info@masakigreenrealty.co.tz',
    'address' => '190 Kimweri Road, Masaki, Dar es Salaam, Tanzania',
    // Agent applications and listings waiting for approval (BACKEND_CHECKLIST §10)
    'admin_email' => 'admin@masakigreenrealty.co.tz',
];
