<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $user_id
 * @property string $username
 * @property string|null $avatar
 * @property bool $is_public
 * @property bool $email_notifications
 * @property int $post_count
 * @property int $follower_count
 * @property int $following_count
 * @property-read string $avatar_url
 * @property-read User $user
 */
class Profile extends Model
{
    use HasFactory;

    // ── Configuration ──────────────────────────────────────────

    protected $fillable = [
        'user_id',
        'avatar',
        'username',
        'bio',
        'website',
        'location',
        'birth_date',
        'twitter',
        'github',
        'linkedin',
        'theme',
        'email_notifications',
        'is_public',
        'post_count',
        'follower_count',
        'following_count',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_notifications' => 'boolean',
            'is_public' => 'boolean',
            'birth_date' => 'date',
            'post_count' => 'integer',
            'follower_count' => 'integer',
            'following_count' => 'integer',
        ];
    }

    protected $appends = [
        'avatar_url',
    ];

    // ── Accessors ──────────────────────────────────────────────
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->avatar
                ? Storage::disk('public')->url($this->avatar)
                : 'https://ui-avatars.com/api/?name='.
                  urlencode($this->user->name).
                  '&background=random&color=fff&size=128',
        );
    }

    // Website URL — ensure it has https://
    protected function websiteUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->website
                ? (str_starts_with($this->website, 'http')
                    ? $this->website
                    : 'https://'.$this->website)
                : null,
        );
    }

    // ── Relationship ───────────────────────────────────────────

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Business Logic ─────────────────────────────────────────

    public function incrementPostCount(): void
    {
        $this->increment('post_count');
    }

    public function decrementPostCount(): void
    {
        $this->decrement('post_count');
    }
}
