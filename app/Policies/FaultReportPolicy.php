<?php

namespace App\Policies;

use App\Models\User;

class FaultReportPolicy
{
    /** Rollen die het storingenoverzicht mogen bekijken (US04). */
    private const VIEW_ROLES = ['Maintenance', 'Planner'];

    /** Rollen die een storingsaanvraag mogen aanmaken (US05). */
    private const CREATE_ROLES = ['Sales'];

    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, self::VIEW_ROLES, true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role?->name, self::CREATE_ROLES, true);
    }
}
