<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

/** Record-level rules for leads (B10, DEC-017, DEC-104). */
class EnquiryPolicy
{
    public function view(User $user, Enquiry $enquiry): bool
    {
        return $user->isActive() && $enquiry->isVisibleTo($user);
    }

    /** Status and notes: anyone who can see the lead. */
    public function update(User $user, Enquiry $enquiry): bool
    {
        return $this->view($user, $enquiry);
    }

    /** Visitor phone and email: admins only (DEC-104). */
    public function viewContact(User $user, Enquiry $enquiry): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    /** Reassign: admins only. */
    public function reassign(User $user, Enquiry $enquiry): bool
    {
        return $user->isActive() && $user->isAdmin();
    }
}
