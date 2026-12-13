<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Events\PostPublished;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Jobs\ProcessCoverImage;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Services\CacheService;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private ImageService $imageService,
        private CacheService $cache
    ) {}

    /**
     * Display a listing of the resource.
     */
    // GET /posts - list all posts
    public function index(Request $request): View
    {
        // hardcoded for now: Module 2 will use databases query
        /*$posts = [
            ['id'=>1,'title'=>'Getting started  with Laravel', 'body'=>'Laravel makes PHP enjoyable...'],
            ['id'=>2,'title'=>'Understanding MVC', 'body'=>'The Model-View-Controller pattern...'],
            ['id'=>3,'title'=>'Blade Templates', 'body'=>'Blade is Laravel\'s templating engine...']
        ];*/

        /*$posts = Post::query()

        ->with('author', 'category', 'tags') // eager load — covered in 2.6
        ->published()

        // Dynamic filters — only apply if sent in request
        ->when($request->filled('search'),   fn($q) => $q->search($request->search))
        ->when($request->filled('category'), fn($q) => $q->forCategory($request->category))
        ->when($request->filled('tag'), function ($q) use ($request) {
            $q->whereHas('tags', fn($t) => $t->where('slug', $request->tag));
        })
        ->when($request->filled('author'),   fn($q) => $q->forAuthor($request->author))
        ->when($request->boolean('featured'), fn($q) => $q->featured())

        // Sorting
        ->when($request->filled('sort'), function ($q) use ($request) {
            match ($request->sort) {
                'popular' => $q->popular(),
                'oldest'  => $q->oldest('published_at'),
                default   => $q->latest('published_at'),
            };
        }, fn($q) => $q->latest('published_at'))

        ->paginate(12)
        ->withQueryString();

        $categories = Category::withCount('publishedPosts')
                           ->having('published_posts_count', '>', 0)
                           ->ordered()
                           ->get();

        $popularTags = Tag::withCount('posts')
                      ->orderByDesc('posts_count')
                      ->take(10)
                      ->get();

        */
        // Only cache the simple index - bypass cache for filtered requests
        if ($request->hasAny(['search', 'category', 'tag', 'sort'])) {
            // Filtered request - always fresh from DB
            $posts = Post::query()
            // ✅ Eager load everything the view needs — 4 extra queries total
            // NOT N queries per post
            /*->with([
               'author.profile'   => fn($q) => $q->select('id', 'name', 'avatar'),
               'category' => fn($q) => $q->select('id', 'name', 'slug', 'color'),
               'tags'     => fn($q) => $q->select('id', 'name', 'slug', 'color'),
            ])*/
                ->with([
                    'author.profile',  // ← dot notation loads profile too
                    'category',
                    'tags',
                ])
            // ✅ Count without loading all comments
                ->withCount('comments')
            // ✅ Boolean check — does it have featured image
                ->withExists('comments as has_comments')
                ->published()
            /*->when($request->filled('search'),
               fn($q) => $q->search($request->search))*/
                ->when($request->filled('category'),
                    fn ($q) => $q->forCategory($request->category))
                ->when($request->filled('tag'), fn ($q) => $q->whereHas('tags', fn ($t) => $t->where('slug', $request->tag)))
                ->latest('published_at')
                ->paginate(12)
                ->withQueryString();
        } else {

            // No filters — use cache
            $posts = Cache::remember(
                'posts.index:page:'.$request->get('page', 1),
                300,
                // $cacheKey,
                // $ttl,
                fn () => Post::with('author.profile', 'category', 'tags')
                    ->withCount('comments')
                    ->published()
                    ->latest('published_at')
                    ->paginate(12)
            );
        }

        /*$categories = Category::query()
                    ->whereHas('publishedPosts')
                    ->withCount('publishedPosts')
                    ->ordered()
                    ->get();

        $popularTags = Tag::withCount('posts')
                          ->orderByDesc('posts_count')
                          ->take(10)
                          ->get();*/

        $categories = $this->cache->getCategories();
        $popularTags = $this->cache->getPopularTags();

        $bookmarkedIds = auth()->check()
            ? auth()->user()->bookmarkedIds($posts->getCollection()->pluck('id'))
            : null;

        // pass data to the view using compact
        return view('posts.index', compact('posts', 'categories', 'popularTags', 'bookmarkedIds'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('create', Post::class);

        $categories = Category::ordered()->get();
        $tags = Tag::orderBy('name')->get();

        return view('posts.create', compact('categories', 'tags'));
    }

    private function handleCoverImageUpload(
        Request $request,
        ?string $existingImage = null
    ): ?string {
        if (! $request->hasFile('cover_image')) {
            return $existingImage; // no new file — keep existing
        }

        if (! $request->file('cover_image')->isValid()) {
            return $existingImage; // invalid upload — keep existing
        }

        // Delete old cover if replacing
        if ($existingImage) {
            \Storage::disk('public')->delete($existingImage);
        }

        // Store the new cover
        return $request
            ->file('cover_image')
            ->store('covers', 'public');
    }

    private function resolveStatus(string $requested, ?Post $post = null): string
    {
        // Drafts , and anything an editor does, pass through untouched
        if ($requested !== 'published' || auth()->user()->is_editor) {
            return $requested;
        }

        // Already-live posts stay live when the author edits them
        // (to force re-view on every edit, just return 'pending' here)
        return $post?->status === PostStatus::Published ? 'published' : 'pending';
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        /*$this->authorize('create', Post::class);

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255', 'unique:posts,title'],
            'body'        => ['required', 'string', 'min:50'],
            'category_id' => ['required', 'exists:categories,id'],
            'excerpt'     => ['nullable', 'string', 'max:500'],
            'cover_image' => ['nullable', 'image', 'max:2048'],
            'tags'        => ['nullable', 'array'],
            'tags.*'      => ['exists:tags,id'],
            'status'      => ['required', 'in:draft,published'],
            'allow_comments' => ['boolean'],
            'meta_title'        => ['nullable', 'string', 'max:255'],
            'meta_description'  => ['nullable', 'string', 'max:500'],
        ]);*/

        // $request->validated() returns ONLY the fields that passed
        // validation — nothing extra, nothing missing
        $validated = $request->validated();
        $validated['status'] = $this->resolveStatus($validated['status']);
        // $validated['cover_image'] = $this->handleCoverImageUpload($request);

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            /*$validated['cover_image'] = $request
                ->file('cover_image')
                ->store('covers', 'public');*/
            /*$validated['cover_image'] = $this->imageService->storeCover(
                $request->file('cover_image')
            );*/

            $rawPath = $request->file('cover_image')
                ->store('covers/raw', 'public');
            $validated['cover_image'] = $rawPath; // temporary raw path
        }

        // Always set the author to the logged-in user
        // Never trust a client-provided user_id
        $validated['user_id'] = auth()->id();

        // Set published_at when publishing
        if ($validated['status'] === 'published') {
            $validated['published_at'] = now();
        }

        $post = Post::create($validated);

        // Sync tags through pivot table
        if (! empty($validated['tags'])) {
            $post->tags()->sync($validated['tags']);
        }

        $message = match ($post->status) {
            PostStatus::Pending => 'Your post was submitted for review',
            PostStatus::Published => 'Post published.',
            default => 'Draft saved.',
        };
        // Process the cover image in the background
        if (isset($rawPath)) {
            ProcessCoverImage::dispatch($post, $rawPath);
            // Job will update $post->cover_image when done
            // Until then the raw path is used (still valid URL)
        }

        // Fire the published event if publishing
        if ($post->is_published) {
            PostPublished::dispatch($post->load('author'));
        }

        return redirect()
            ->route('posts.show', $post)
            ->with('success', $message);
        // ->with('success', "Post \"{$post->title}\" created successfully.");
    }

    /**
     * Display the specified resource.
     */
    // GET /posts/{id} - show one post
    /**
     * 4. Update PostController@show to load the post with all needed relationships — author, category, tags, and approvedComments — in one query using with().
     */
    // public function show(string $id)
    public function show(Post $post): View
    {
        // we'll replace this with Post::findOrFail($id) in module 2
        /*$post = [
            'id'=>$id,
            'title'=> 'Sample Post #'.$id,
            'body'=> 'This is the full body of post number '. $id
        ];*/

        // ---------------------------------------------------
        /*
        $post = Post::with([
            'author',
            'category',
            'tags',
            'approvedComments'
        ])->findOrFail($id);

        */

        // 404 if draft and not the author or admin
        if ($post->status !== PostStatus::Published) {
            abort_unless(
                auth()->check() && (
                    auth()->id() === $post->user_id ||
                    auth()->user()->is_admin
                ),
                404
            );
        }

        // Use cached version for published posts
        if ($post->is_published) {
            $post = $this->cache->getPost($post->slug);
        }
        // -------------------------------------------------------
        // Load everything the view needs — no lazy loading
        $post->load([
            'author.profile',
            'category',
            'tags',
            'approvedComments' => fn ($q) => $q
                ->with('author.profile')
                ->withCount('replies')
                ->whereNull('parent_id') // top-level only
                ->latest(),
        ]);

        /*// Increment view count atomically
        $post->increment('views_count');*/

        // Don't cache view count increments
        // Use atomic DB increment — not affected by cache
        \DB::table('posts')
            ->where('id', $post->id)
            ->increment('views_count');

        /*// Related posts — same category, not this one
        $related = Post::with(['author.profile', 'category'])
                   ->withCount('comments')
                   ->published()
                   ->where('id', '!=', $post->id)
                   ->when($post->category_id,
                       fn($q) => $q->forCategory($post->category_id)
                   )
                   ->latest('published_at')
                   ->take(3)
                   ->get();*/

        $related = $this->cache->getRelatedPosts($post);

        $user = auth()->user();
        $likedPost = $post->isLikedBy($user);
        $likedCommentIds = $user
            ? $user->likedIds(Comment::class, $post->approvedComments->pluck('id'))
            : collect();

        $bookmarked = $user?->isBookmarked($post->id) ?? false;

        return view('posts.show', compact('post', 'related', 'likedPost', 'likedCommentIds', 'bookmarked'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        $categories = Category::ordered()->get();
        $tags = Tag::orderBy('name')->get();

        // Load tags so we know which ones are already selected
        $post->loadMissing('tags');

        return view('posts.edit', compact('post', 'categories', 'tags'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        /*$this->authorize('update', $post);

        $validated = $request->validate([
            'title'       => [
                'required', 'string', 'max:255',
                // Unique but ignore this post's own title
                \Illuminate\Validation\Rule::unique('posts', 'title')->ignore($post->id),
            ],
            'body'              => ['required', 'string', 'min:50'],
            'category_id'       => ['required', 'exists:categories,id'],
            'excerpt'           => ['nullable', 'string', 'max:500'],
            'cover_image'       => ['nullable', 'image', 'max:2048'],
            'tags'              => ['nullable', 'array'],
            'tags.*'            => ['exists:tags,id'],
            'status'            => ['required', 'in:draft,published'],
            'allow_comments'    => ['boolean'],
            'meta_title'        => ['nullable', 'string', 'max:255'],
            'meta_description'  => ['nullable', 'string', 'max:500'],
        ]);*/

        $wasPublished = $post->is_published;

        // Authorization already handled in UpdatePostRequest::authorize()
        // Validation already ran $request->validated() is clean data
        $validated = $request->validated();
        $validated['status'] = $this->resolveStatus($validated['status'], $post);
        /*$validated['cover_image'] = $this->handleCoverImageUpload(
                $request,
                $post->cover_image //pass existing so it's deleted if replaced
        );*/
        // Handle cover image — only update if a new one was uploaded
        if ($request->hasFile('cover_image')) {
            /*// Delete the old one first
            if ($post->cover_image) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($post->cover_image);
            }

            $validated['cover_image'] = $request
                ->file('cover_image')
                ->store('covers', 'public');*/

            $validated['cover_image'] = $this->imageService->storeCover(
                $request->file('cover_image'),
                $post->cover_image // old cover — gets deleted
            );
        }

        // If publishing for the first time — set published_at
        if ($validated['status'] === 'published' && is_null($post->published_at)) {
            $validated['published_at'] = now();
        }

        // If going back to draft — clear published_at
        if ($validated['status'] === 'draft') {
            $validated['published_at'] = null;
        }

        $post->update($validated);

        // Sync tags — detaches removed, attaches new ones
        $post->tags()->sync($validated['tags'] ?? []);

        // Only fires when the post is published
        /*if(! $wasPublished && $post->fresh()->is_published) {
            PostPublished::dispatch($post->fresh()->load('author'));
        }*/
        return redirect()
            ->route('posts.show', $post)
            ->with('success', 'Post updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);
        // Delete cover image from disk
        // $this->imageService->delete($post->cover_image);
        $post->delete();

        return redirect()
            ->route('posts.index')
            ->with('success', 'Post deleted.');
    }
}
