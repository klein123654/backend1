<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    /**
     * Determine whether the user may read and reply to the inquiry conversation.
     * Only the two parties may: administrators moderate listings and accounts
     * but never read private conversations.
     */
    public function view(User $user, Inquiry $inquiry): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }

        $property = $inquiry->property;

        return match ($user->role) {
            'buyer' => (int) $inquiry->buyer_id === (int) $user->id,
            'owner' => (int) $property?->owner_id === (int) $user->id,
            'broker' => (int) $inquiry->assigned_broker_id === (int) $user->id
                || (int) $property?->broker_id === (int) $user->id,
            default => false,
        };
    }

    /**
     * Determine whether the user may change the inquiry status.
     */
    public function update(User $user, Inquiry $inquiry): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }

        return match ($user->role) {
            'owner' => (int) $inquiry->property()->value('owner_id') === (int) $user->id,
            'broker' => (int) $inquiry->assigned_broker_id === (int) $user->id,
            default => false,
        };
    }
}
