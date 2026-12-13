<?php

// app/Http/Resources/V1/PostDetailResource.php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;

class PostDetailResource extends PostResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'body' => $this->body,
            'allow_comments' => $this->allow_comments,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'links' => [
                'comments' => route('api.v1.posts.comments', $this->slug),
            ],
        ]);
    }
}
