<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PostPolicy
{
    // ── before() — runs before every method ───────────────────
    // Returning true = grant immediately, skip the method
    // Returning null = continue to the method below
    // Never return false here — it would block even admins
    public function before(User $user, string $ability): ?bool
    {
        if ($user->is_admin) {
            return true; // admins can do everything
        }

        return null; // continue to specific method
    }

    // ── viewAny — GET /posts ───────────────────────────────────
    // The ? makes $user optional — works for guests too
    public function viewAny(?User $user): bool
    {
        return true; // public — anyone can browse posts
    }

    /**
     * Determine whether the user can view the model.
     */
    // ── view — GET /posts/{post} ───────────────────────────────
    public function view(?User $user, Post $post): bool
    {
        // Published posts are public
        if ($post->status === PostStatus::Published) {
            return true;
        }

        // Drafts — only the author can view
        return $user?->id === $post->user_id;
    }

    // ── create — can the user write a post? ────
    public function create(User $user): bool
    {
        // return $user->is_active && ($user->is_editor || $user->is_admin);
        return $user->is_active;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Post $post): bool
    {
        // Editors can edit any post
        if ($user->is_editor) {
            return true;
        }

        // Authors can only edit their own posts
        return $user->id === $post->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Post $post): bool
    {
        // Authors can only delete their own posts
        return $user->id === $post->user_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    // ── restore — restore soft-deleted post ───────────────────
    public function restore(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Post $post): bool
    {
        return false;
    }

    // ── Custom: publish ───────────────────────────────────────
    public function publish(User $user, Post $post): bool
    {
        return $user->is_editor || $user->id === $post->user_id;
    }

    // ── Custom: approve — with a message on denial ────────────
    public function approve(User $user, Post $post): Response
    {
        return $user->is_editor
            ? Response::allow()
            : Response::deny('Only editors and admins can approve posts.');
    }
}
