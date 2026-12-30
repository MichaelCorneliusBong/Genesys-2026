<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Archetype;
use Illuminate\Auth\Access\HandlesAuthorization;

class ArchetypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_archetype');
    }

    public function view(User $user, Archetype $archetype): bool
    {
        return $user->can('view_archetype');
    }

    public function create(User $user): bool
    {
        return $user->can('create_archetype');
    }

    public function update(User $user, Archetype $archetype): bool
    {
        return $user->can('update_archetype');
    }

    public function delete(User $user, Archetype $archetype): bool
    {
        return $user->can('delete_archetype');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_archetype');
    }

    public function forceDelete(User $user, Archetype $archetype): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, Archetype $archetype): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, Archetype $archetype): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
