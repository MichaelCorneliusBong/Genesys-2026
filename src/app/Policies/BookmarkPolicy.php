<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Bookmark;
use Illuminate\Auth\Access\HandlesAuthorization;

class BookmarkPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_bookmark');
    }

    public function view(User $user, Bookmark $bookmark): bool
    {
        return $user->can('view_bookmark');
    }

    public function create(User $user): bool
    {
        return $user->can('create_bookmark');
    }

    public function update(User $user, Bookmark $bookmark): bool
    {
        return $user->can('update_bookmark');
    }

    public function delete(User $user, Bookmark $bookmark): bool
    {
        return $user->can('delete_bookmark');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_bookmark');
    }

    public function forceDelete(User $user, Bookmark $bookmark): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, Bookmark $bookmark): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, Bookmark $bookmark): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
