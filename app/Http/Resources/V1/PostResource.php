<?php

// app/Http/Resources/V1/PostResource.php

namespace App\Http\Resources\V1;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt_or_body,
            'cover_image' => $this->cover_image_url,
            'status' => $this->status->value,
            'is_featured' => $this->is_featured,
            'reading_time' => $this->reading_time,          // minutes, as an integer
            'views_count' => $this->views_count,
            'likes_count' => $this->likes_count,           // real column (Lesson 6.2)
            'published_at' => $this->published_at?->toIso8601String(),

            // Present only when the controller used withCount('comments')
            'comments_count' => $this->whenCounted('comments'),

            // $this->slug, NOT $this: inside a resource, $this is the RESOURCE.
            // Properties are proxied to the model, but passing $this to a
            // function that expects the model would pass the wrong object.
            'url' => route('posts.show', $this->slug),

            // Relations: present only if eager loaded
            'author' => new UserResource($this->whenLoaded('author')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
