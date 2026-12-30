<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Guide;
use Illuminate\Auth\Access\HandlesAuthorization;

class GuidePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_guide');
    }

    public function view(User $user, Guide $guide): bool
    {
        return $user->can('view_guide');
    }

    public function create(User $user): bool
    {
        return $user->can('create_guide');
    }

    public function update(User $user, Guide $guide): bool
    {
        return $user->can('update_guide');
    }

    public function delete(User $user, Guide $guide): bool
    {
        return $user->can('delete_guide');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_guide');
    }

    public function forceDelete(User $user, Guide $guide): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, Guide $guide): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, Guide $guide): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
