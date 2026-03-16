<?php

namespace App\Policies;

use App\Models\Court;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CourtPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Everyone can view courts
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Court $court): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('courts.manage');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Court $court): bool
    {
        return $user->can('courts.manage');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Court $court): bool
    {
        return $user->can('courts.manage');
    }
}
