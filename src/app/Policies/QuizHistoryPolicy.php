<?php

namespace App\Policies;

use App\Models\User;
use App\Models\QuizHistory;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuizHistoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_quiz::history');
    }

    public function view(User $user, QuizHistory $quizHistory): bool
    {
        return $user->can('view_quiz::history');
    }

    public function create(User $user): bool
    {
        return $user->can('create_quiz::history');
    }

    public function update(User $user, QuizHistory $quizHistory): bool
    {
        return $user->can('update_quiz::history');
    }

    public function delete(User $user, QuizHistory $quizHistory): bool
    {
        return $user->can('delete_quiz::history');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_quiz::history');
    }

    public function forceDelete(User $user, QuizHistory $quizHistory): bool
    {
        return $user->can('{{ ForceDelete }}');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('{{ ForceDeleteAny }}');
    }

    public function restore(User $user, QuizHistory $quizHistory): bool
    {
        return $user->can('{{ Restore }}');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('{{ RestoreAny }}');
    }

    public function replicate(User $user, QuizHistory $quizHistory): bool
    {
        return $user->can('{{ Replicate }}');
    }

    public function reorder(User $user): bool
    {
        return $user->can('{{ Reorder }}');
    }
}
