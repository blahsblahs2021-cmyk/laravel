<?php

// app/Http/Controllers/Admin/TagController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagController extends Controller
{
    public function __construct(private CacheService $cache) {}

    public function index(): View
    {
        $tags = Tag::withCount('posts')
            ->orderByDesc('posts_count')
            ->get();

        return view('admin.tags.index', compact('tags'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:tags'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $validated['slug'] = \Str::slug($validated['name']);

        Tag::create($validated);
        $this->cache->bustTagCaches();

        return back()->with('success', 'Tag created.');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100',
                Rule::unique('tags')->ignore($tag->id)],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $tag->update($validated);
        $this->cache->bustTagCaches();

        return back()->with('success', 'Tag updated.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        if ($tag->posts()->count() > 0) {
            // Detach from all posts first
            $tag->posts()->detach();
        }

        $tag->delete();
        $this->cache->bustTagCaches();

        return back()->with('success', 'Tag deleted.');
    }
}
