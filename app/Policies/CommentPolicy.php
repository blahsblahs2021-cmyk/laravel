<?php

// app/Policies/CommentPolicy.php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    // Admins can do everything
    public function before(User $user, string $ability): ?bool
    {
        if ($user->is_admin) {
            return true;
        }

        return null;
    }

    // Anyone can view approved comments — handled in query
    public function viewAny(?User $user): bool
    {
        return true;
    }

    // Create a comment — any authenticated user
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    // Update — only the author
    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id;
    }

    // Delete — author or editor
    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id || $user->is_editor;
    }

    // Approve — editors only
    public function approve(User $user, Comment $comment): bool
    {
        return $user->is_editor;
    }
}
