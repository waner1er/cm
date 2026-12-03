<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;

/**
 * Un parent ne gère que ses propres enfants.
 */
class ChildPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Child $child): bool
    {
        return $child->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Child $child): bool
    {
        return $child->user_id === $user->id;
    }

    public function delete(User $user, Child $child): bool
    {
        return $child->user_id === $user->id;
    }
}
