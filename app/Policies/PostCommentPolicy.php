<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PostComment;
use App\Models\User;

class PostCommentPolicy
{
    public function update(User $user, PostComment $comment): bool
    {
        return in_array($user->role, [UserRole::Voyageur, UserRole::Administrateur], true)
            && ($user->role === UserRole::Administrateur || (int) $comment->author_id === (int) $user->id);
    }

    public function delete(User $user, PostComment $comment): bool
    {
        return $this->update($user, $comment);
    }
}
