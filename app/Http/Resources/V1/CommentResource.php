<?php

// app/Http/Resources/V1/CommentResource.php

namespace App\Http\Resources\V1;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Comment */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'likes_count' => $this->likes_count,
            'replies_count' => $this->whenCounted('replies'),
            'created_at' => $this->created_at->toIso8601String(),
            'author' => new UserResource($this->whenLoaded('author')),
        ];
    }
}
