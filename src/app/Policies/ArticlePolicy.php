<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Article;
use Illuminate\Auth\Access\HandlesAuthorization;

class ArticlePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_article');
    }

    public function view(User $user, Article $article): bool
    {
        return $user->can('view_article');
    }

    public function create(User $user): bool
    {
        return $user->can('create_article');
    }

    public function update(User $user, Article $article): bool
    {
        return $user->can('update_article');
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->can('delete_article');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_article');
    }

    public function forceDelete(User $user, Article $article): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, Article $article): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, Article $article): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
