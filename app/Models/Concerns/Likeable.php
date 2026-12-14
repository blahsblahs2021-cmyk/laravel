<?php

// app/Models/Concerns/Likeable.php

namespace App\Models\Concerns;

use App\Models\Like;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

trait Likeable
{
    // Laravel calls boot{TraitName}() automatically
    protected static function bootLikeable(): void
    {
        static::deleted(function ($model) {
            // Soft-deleted models keep their likes so restore() brings them back
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            // No DB-level cascade on a polymorphic column, so we clean up here
            $model->likes()->delete();
        });
    }

    /** @return MorphMany<Like, $this> */
    public function likes(): MorphMany
    {
        //                          related  morph name (likeable_type / likeable_id)
        return $this->morphMany(Like::class, 'likeable');
    }

    // One EXISTS query. Use for a single model (the show page).
    public function isLikedBy(?User $user): bool
    {
        return $user !== null
            && $this->likes()->where('user_id', $user->id)->exists();
    }

    // Returns true if the item is now liked, false if the like was removed
    public function toggleLike(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            $removed = $this->likes()->where('user_id', $user->id)->delete();

            if (! $removed) {
                // firstOrCreate: a double-click race can't create a duplicate row
                $this->likes()->firstOrCreate(['user_id' => $user->id]);
            }

            $this->syncLikesCount();

            return ! $removed;
        });
    }

    protected function syncLikesCount(): void
    {
        $count = $this->likes()->count();

        // Raw update on purpose: a like is not an edit. This skips model events
        // (so PostObserver doesn't fire) and leaves updated_at alone.
        DB::table($this->getTable())
            ->where($this->getKeyName(), $this->getKey())
            ->update(['likes_count' => $count]);

        $this->likes_count = $count;
        $this->syncOriginalAttribute('likes_count');
    }
}
