<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AppRelease;
use Illuminate\Auth\Access\HandlesAuthorization;

class AppReleasePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_app::release');
    }

    public function view(User $user, AppRelease $appRelease): bool
    {
        return $user->can('view_app::release');
    }

    public function create(User $user): bool
    {
        return $user->can('create_app::release');
    }

    public function update(User $user, AppRelease $appRelease): bool
    {
        return $user->can('update_app::release');
    }

    public function delete(User $user, AppRelease $appRelease): bool
    {
        return $user->can('delete_app::release');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_app::release');
    }

    public function forceDelete(User $user, AppRelease $appRelease): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, AppRelease $appRelease): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, AppRelease $appRelease): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
