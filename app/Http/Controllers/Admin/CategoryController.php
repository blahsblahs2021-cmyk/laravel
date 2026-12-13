<?php

// app/Http/Controllers/Admin/CategoryController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private CacheService $cache) {}

    public function index(): View
    {
        $categories = Category::withCount('posts')
            ->ordered()
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated['slug'] = \Str::slug($validated['name']);
        $validated['sort_order'] = $validated['sort_order'] ?? Category::max('sort_order') + 1;

        Category::create($validated);

        $this->cache->bustCategoryCaches();

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255',
                Rule::unique('categories')->ignore($category->id)],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['boolean'],
        ]);

        $category->update($validated);
        $this->cache->bustCategoryCaches();

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->posts()->count() > 0) {
            return back()->with('error',
                'Cannot delete a category that has posts. Reassign the posts first.');
        }

        $category->delete();
        $this->cache->bustCategoryCaches();

        return back()->with('success', 'Category deleted.');
    }
}
