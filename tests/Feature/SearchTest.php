<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_finds_published_posts_by_title_excerpt_and_body(): void
    {
        $this->withoutVite();
        Post::factory()->published()->create(['title' => 'Mastering Eloquent relationships']);
        Post::factory()->published()->create(['title' => 'Other one', 'excerpt' => 'A gentle intro to Eloquent']);
        Post::factory()->published()->create(['title' => 'Third one', 'body' => str_repeat('plain words ', 20).'Eloquent']);
        Post::factory()->published()->create(['title' => 'Unrelated post']);

        $this->get('/search?q=Eloquent')
            ->assertOk()
            ->assertSee('Mastering Eloquent relationships')
            ->assertSee('Other one')
            ->assertSee('Third one')
            ->assertDontSee('Unrelated post');
    }

    // Not decoration: this is the only proof that your engine honours where('status', ...)
    public function test_drafts_never_appear_in_results(): void
    {
        $this->withoutVite();
        Post::factory()->draft()->create(['title' => 'Secret draft about Eloquent']);
        $this->get('/search?q=Eloquent')->assertDontSee('Secret draft about Eloquent');
    }

    public function test_soft_deleted_posts_do_no_appear(): void
    {
        $this->withoutVite();
        $post = Post::factory()->published()->create(['title' => 'Deleted Eloquent post']);
        $post->delete();
        $this->get('/search?q=Eloquent')->assertDontSee('Deleted Eloquent post');
    }

    public function test_category_filter_narrows_results(): void
    {
        $this->withoutVite();
        $a = Category::factory()->create();
        $b = Category::factory()->create();

        Post::factory()->published()->create(['title' => 'Eloquent in A', 'category_id' => $a->id]);
        Post::factory()->published()->create(['title' => 'Eloquent in B', 'category_id' => $b->id]);

        $this->get("/search?q=Eloquent&category={$a->id}")
            ->assertSee('Eloquent in A')
            ->assertDontSee('Eloquent in B');
    }

    public function test_short_query_does_not_search(): void
    {
        $this->withoutVite();
        Post::factory()->published()->create(['title' => 'Anything']);
        $this->get('/search?q=a')
            ->assertOk()
            ->assertSee('at least 2 characters')
            ->assertViewHas('posts', null);
    }

    public function test_results_are_paginated(): void
    {
        $this->withoutVite();
        Post::factory(15)->published()
            ->sequence(fn ($s) => ['title' => 'Scaling topic number {$s->index}'])
            ->create();

        $this->get('/search?q=Scaling')
            ->assertViewHas('posts', fn ($p) => $p->total() === 15 && $p->count() === 12);

        $this->get('/search?q=Scaling&page=2')
            ->assertViewHas('posts', fn ($p) => $p->count() === 3);

    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->withoutVite();
        $this->get('/search?q='.str_repeat('x', 101))->assertSessionHasErrors('q');
        $this->get('/search?q=test&category=999999')->assertSessionHasErrors('category');
    }

    // Guards against the $appends gotcha
    public function test_searchable_array_only_contains_real_columns(): void
    {
        foreach (array_keys((new Post)->toSearchableArray()) as $column) {
            $this->assertTrue(
                Schema::hasColumn('posts', $column),
                "'{$column}' is not a real column on posts"
            );
        }
    }
}
