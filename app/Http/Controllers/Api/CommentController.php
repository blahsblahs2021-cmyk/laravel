<?php

// app/Http/Controllers/Api/CommentController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CommentResource;
use App\Models\Post;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommentController extends Controller
{
    // GET /api/v1/posts/{post}/comments
    public function index(Post $post): AnonymousResourceCollection
    {
        $this->authorize('view', $post);

        // topLevelComments: approved, no parent, newest first (Lesson 2.4)
        $comments = $post->topLevelComments()
            ->with('author.profile')
            ->withCount('replies')
            ->paginate(20);

        return CommentResource::collection($comments);
    }
}
