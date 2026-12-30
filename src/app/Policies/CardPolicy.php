<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Card;
use Illuminate\Auth\Access\HandlesAuthorization;

class CardPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_card');
    }

    public function view(User $user, Card $card): bool
    {
        return $user->can('view_card');
    }

    public function create(User $user): bool
    {
        return $user->can('create_card');
    }

    public function update(User $user, Card $card): bool
    {
        return $user->can('update_card');
    }

    public function delete(User $user, Card $card): bool
    {
        return $user->can('delete_card');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_card');
    }

    public function forceDelete(User $user, Card $card): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, Card $card): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, Card $card): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
