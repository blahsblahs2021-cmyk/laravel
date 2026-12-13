<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_post_index_runs_the_same_queries_however_many_posts_it_shows(): void
    {
        $tags = Tag::factory(3)->create();

        $this->makePosts(3, $tags);
        $few = $this->countQueries(fn () => $this->get('/posts')->assertOk());

        $this->makePosts(8, $tags);      // 11 posts , still on page
        $many = $this->countQueries(fn () => $this->get('/posts')->assertOk());

        $this->assertSame($few, $many, "Queries grew from {$few} to {$many}: an N+1 is hiding on /posts");
    }

    public function test_the_bookmarks_page_runs_a_constant_number_of_queries(): void
    {
        $tags = Tag::factory(3)->create();
        $user = $this->signIn();

        $this->makePosts(3, $tags)->each(fn (Post $p) => $user->toggleBookmark($p->id));
        $few = $this->countQueries(fn () => $this->get('/bookmarks')->assertOk());

        $this->makePosts(8, $tags)->each(fn (Post $p) => $user->toggleBookmark($p->id));
        $many = $this->countQueries(fn () => $this->get('/bookmarks')->assertOk());

        $this->assertSame($few, $many, "Queries grew from {$few} to {$many}: an N+1 is hiding on /posts");
    }

    public function test_the_profile_page_runs_a_constant_number_of_queries(): void
    {
        $tags = Tag::factory(3)->create();
        $author = User::factory()->create();
        $user = "/users/{$author->profile->username}";

        $this->makePosts(2, $tags, $author);
        $few = $this->countQueries(fn () => $this->get($url)->assertOk());

        $this->makePosts(7, $tags, $author);
        $many = $this->countQueries(fn () => $this->get($url)->assertOk());

        $this->assertSame($few, $many, "Queries grew from {$few} to {$many}: an N+1 is hiding on the profile page");
    }

    private function makePosts(int $count, Collection $tags, ?User $author = null): Collection
    {
        $factory = Post::factory($count)->published();
        if ($author) {
            $factory = $factory->for($author, 'author');
        }

        return $factory->create()->each(function (Post $post) use ($tags) {
            $post->tags()->attach($tags->random(2));
            Comment::factory(2)->for($post)->create();
        });
    }
}
