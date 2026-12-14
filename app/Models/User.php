<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property bool $is_active
 * @property-read bool $is_admin
 * @property-read bool $is_editor
 * @property-read string $avatar_url
 * @property-read Profile|null $profile
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens; // ← add this first

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable; // enables $user->notify(new SomeNotification)

    // Configuation -----------------------------
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        // 'username',
        // 'avatar',
        // 'bio',
        // 'website',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',  // Laravel 10+ — auto-hashes on set
            'is_active' => 'boolean',
            'role' => UserRole::class,
        ];
    }

    protected $appends = [
        'avatar_url',
        'is_admin',
        'is_editor',
    ];

    // LifeCycle hooks--------------------
    protected static function booted(): void
    {
        // Auto-generate username from name if not provided
        /*static::creating(function (User $user) {
            if (empty($user->username)) {
                $base     = \Str::slug($user->name);
                $username = $base;
                $counter  = 1;

                // Keep trying until unique
                while (static::where('username', $username)->exists()) {
                    $username = $base . $counter++;
                }

                $user->username = $username;
            }
        });*/

        // When a user is deleted, clean up their avatar
        /*static::deleting(function (User $user) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
        });*/

        // this guarantees every user always has a profile
        static::created(function (User $user) {
            $user->profile()->create([
                'username' => \Str::slug($user->name).'-'.$user->id,
                // e.g. 'john-doe-42' — always unique
            ]);
        });

        // Profile deleted via cascadeOnDelete on the FK
        // so no extra cleanup needed here
    }

    // Accessors --------------------------------
    // Avatar URL — real image or generated placeholder
    /*protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->avatar
                ? Storage::disk('public')->url($this->avatar)
                : "https://ui-avatars.com/api/?name={$this->name}&background=random",
        );
    }*/

    // Delegate avatar_url to profile
    // User always has a profile (created in booted())
    // so profile is never null
    /*protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->profile?->avatar_url
                ?? "https://ui-avatars.com/api/?name=" .
                   urlencode($this->name) .
                   "&background=random&color=fff&size=128",
        );
    }*/

    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                // Only use profile if it's already loaded in memory
                // Never trigger a lazy load from inside an accessor
                if ($this->relationLoaded('profile') && $this->profile?->avatar) {
                    return \Storage::disk('public')->url($this->profile->avatar);
                }

                // Fallback — generated avatar using the user's name
                return 'https://ui-avatars.com/api/?name='.
                    urlencode($this->name).
                    '&background=random&color=fff&size=128';
            }
        );
    }

    // Convenience booleans — avoids checking role everywhere
    protected function isAdmin(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->role === UserRole::Admin,
        );
    }

    protected function isEditor(): Attribute
    {
        return Attribute::make(
            get: fn () => in_array($this->role, [UserRole::Admin, UserRole::Editor]),
        );
    }

    public function isTrustedCommenter(): bool
    {
        return $this->is_editor
            || $this->comments()->where('is_approved', true)->count() >= 3;
    }

    // Mutator — always lowercase and trim email
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    // Relationships ---------------------------

    // the user's profile - hasOne because profiles.user_id points here
    /** @return HasOne<Profile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    // Posts authored by this user
    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    // Only published posts
    /** @return HasMany<Post, $this> */
    public function publishedPosts(): HasMany
    {
        return $this->hasMany(Post::class)
            ->where('status', 'published');
    }

    // Comments made by this user
    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // Notifications for this user
    /** @return HasMany<Notification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // Unread notifications only
    /** @return HasMany<Notification, $this> */
    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(Notification::class)
            ->whereNull('read_at');
    }

    // Users THE user follows
    // Related pivot my key other key
    /** @return BelongsToMany<User, $this> */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')
            ->withTimestamps();
    }

    // Users who follow THIS user: same pivot, keys swapped
    /** @return BelongsToMany<User, $this> */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')
            ->withTimestamps();
    }

    // Posts this user saved
    /** @return BelongsToMany<Post, $this> */
    public function bookmarkedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'bookmarks')
            ->withPivot('note') // without this, $post->pivot->note doesn't exists
            ->withTimestamps();
    }

    // local scopes-----------------------------
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin);
    }

    public function scopeEditors(Builder $query): Builder
    {
        return $query->whereIn('role', [UserRole::Admin, UserRole::Editor]);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%");
        });
    }

    // business logic -------------------------------
    // Promote user to editor
    public function promoteToEditor(): bool
    {
        return $this->update(['role' => UserRole::Editor]);
    }

    // Promote user to admin
    public function promoteToAdmin(): bool
    {
        return $this->update(['role' => UserRole::Admin]);
    }

    // Deactivate account
    public function deactivate(): bool
    {
        return $this->update(['is_active' => false]);
    }

    // Reactivate account
    public function activate(): bool
    {
        return $this->update(['is_active' => true]);
    }

    // Check if user can moderate content
    public function canModerate(): bool
    {
        return $this->is_editor;
    }

    // Check if user owns a model
    public function owns(Model $model, string $foreignKey = 'user_id'): bool
    {
        return $this->id === $model->{$foreignKey};
    }

    // Helpers----------------------
    public function isFollowing(int $userId): bool
    {
        // Runs an EXISTS query. Never loads the whole following list
        return $this->following()->wherePivot('following_id', $userId)->exists();
    }

    // Returns true if the user is now following, false if they just unfollowed
    public function toggleFollow(int $targetId): bool
    {
        return DB::transaction(function () use ($targetId) {
            $result = $this->following()->toggle($targetId);
            $attached = count($result['attached']) > 0;

            $this->syncFollowCounts($targetId);

            return $attached;
        });
    }

    private function syncFollowCounts(int $targetId): void
    {
        // Update through the Profile query builder, not $this->profile.
        // That avoids triggering a lazy load.
        Profile::where('user_id', $targetId)->update([
            'follower_count' => DB::table('follows')
                ->where('following_id', $targetId)->count(),
        ]);

        Profile::where('user_id', $this->id)->update([
            'following_count' => DB::table('follows')
                ->where('follower_id', $this->id)->count(),
        ]);
    }

    // Helpers for like
    /** @return HasMany<Like, $this> */
    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    // Which of these IDs has this user liked? ONE query for a whole list.
    public function likedIds(string $modelClass, iterable $ids): Collection
    {
        return $this->likes()
            ->where('likeable_type', (new $modelClass)->getMorphClass())  // 'post' / 'comment'
            ->whereIn('likeable_id', collect($ids)->all())
            ->pluck('likeable_id');
    }

    // helpers for bookmarks
    // One EXISTS query. Use for a single post (the show page).
    public function isBookmarked(int $postId): bool
    {
        return $this->bookmarkedPosts()->wherePivot('post_id', $postId)->exists();
    }

    // Which of these post IDs has this user saved? ONE query for a whole list.
    public function bookmarkedIds(iterable $postIds): Collection
    {
        return DB::table('bookmarks')
            ->where('user_id', $this->id)
            ->whereIn('post_id', collect($postIds)->all())
            ->pluck('post_id');
    }

    // true = now bookmarked, false = bookmark removed
    public function toggleBookmark(int $postId): bool
    {
        // detach($id) returns how many rows it deleted
        if ($this->bookmarkedPosts()->detach($postId) > 0) {
            return false;
        }

        // insertOrIgnore, not attach(): if two clicks race, the second one hits the
        // composite PK and is silently skipped instead of throwing a 500
        DB::table('bookmarks')->insertOrIgnore([
            'user_id' => $this->id,
            'post_id' => $postId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return true;
    }
}
