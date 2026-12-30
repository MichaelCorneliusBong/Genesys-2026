<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Deck;
use Illuminate\Auth\Access\HandlesAuthorization;

class DeckPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_deck');
    }

    public function view(User $user, Deck $deck): bool
    {
        return $user->can('view_deck');
    }

    public function create(User $user): bool
    {
        return $user->can('create_deck');
    }

    public function update(User $user, Deck $deck): bool
    {
        return $user->can('update_deck');
    }

    public function delete(User $user, Deck $deck): bool
    {
        return $user->can('delete_deck');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_deck');
    }

    public function forceDelete(User $user, Deck $deck): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, Deck $deck): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, Deck $deck): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
