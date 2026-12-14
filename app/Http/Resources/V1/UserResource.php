<?php

// app/Http/Resources/V1/UserResource.php

namespace App\Http\Resources\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar' => $this->avatar_url,

            // Profile fields appear only if the controller loaded 'profile'.
            // The closure runs only when it IS loaded.
            'username' => $this->whenLoaded('profile', fn () => $this->profile?->username),
            'bio' => $this->whenLoaded('profile', fn () => $this->profile?->bio),
            'followers_count' => $this->whenLoaded('profile', fn () => $this->profile?->follower_count),
            'following_count' => $this->whenLoaded('profile', fn () => $this->profile?->following_count),

            // No email, no role: this shape is public.
        ];
    }
}
