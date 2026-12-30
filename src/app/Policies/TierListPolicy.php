<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TierList;
use Illuminate\Auth\Access\HandlesAuthorization;

class TierListPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_tier::list');
    }

    public function view(User $user, TierList $tierList): bool
    {
        return $user->can('view_tier::list');
    }

    public function create(User $user): bool
    {
        return $user->can('create_tier::list');
    }

    public function update(User $user, TierList $tierList): bool
    {
        return $user->can('update_tier::list');
    }

    public function delete(User $user, TierList $tierList): bool
    {
        return $user->can('delete_tier::list');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_tier::list');
    }

    public function forceDelete(User $user, TierList $tierList): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, TierList $tierList): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, TierList $tierList): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
