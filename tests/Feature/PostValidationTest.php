<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostValidationTest extends TestCase
{
    use RefreshDatabase;

    // --The baseline must pass, or every negative test below proves nothing-----
    public function test_the_baseline_payload_is_valid(): void
    {
        $this->signIn();
        $this->post('/posts', $this->validPost())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('posts', 1);
    }

    public static function invalidPosts(): array
    {
        return [
            'no title' => [['title' => ''],                                   'title'],
            'title too long' => [['title' => str_repeat('a', 256)],                 'title'],
            'body too short' => [['body' => 'Far too short.'],                      'body'],
            'spam in the body' => [['body' => str_repeat('best casino chips today ', 15)], 'body'],   // NoSpam rule, 4.2
            'no category' => [['category_id' => ''],                             'category_id'],
            'unknown category' => [['category_id' => 999999],                         'category_id'],
            'invalid status' => [['status' => 'archived'],                          'status'],
            'too many tags' => [['tags' => [1, 2, 3, 4, 5, 6]],                            'tags'],
        ];
    }

    #[DataProvider('invalidPosts')]
    public function test_invalid_posts_are_rejected(array $override, string $field): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/posts', $this->validPost($override))
            ->assertSessionHasErrors($field);
        $this->assertDatabaseCount('posts', 0); // and nothing was saved
    }

    public function test_a_duplicate_title_is_rejected(): void
    {
        // Set the slug too, so this passes whichever uniqueness rule your request uses
        Post::factory()->create(['title' => 'Taken title', 'slug' => 'taken-title']);
        $this->signIn();
        $this->post('/posts', $this->validPost(['title' => 'Taken title']))
            ->assertSessionHasErrors('title');
    }

    public function test_keeping_your_own_title_on__update_is_allowed(): void
    {
        // Rule::unique(..)->ignore($post->id): rule must not fight itself
        $author = $this->signIn();
        $post = Post::factory()->draft()->for($author, 'author')->create();

        $this->patch("/posts/{$post->slug}", [
            'title' => $post->title,
            'body' => $post->body,
            'category_id' => $post->category_id,
            'status' => 'draft',
        ])->assertSessionHasNoErrors();
    }

    // File uploads-------------------
    public static function badCovers(): array
    {
        // Closures, because the file is built when the test runs, not when the provider runs
        return [
            'a PDF' => [fn () => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
            'a GIF' => [fn () => UploadedFile::fake()->image('cover.gif', 800, 400)],
            'over the 2 MB limit' => [fn () => UploadedFile::fake()->image('cover.jpg', 800, 400)->size(3000)],
            'too small' => [fn () => UploadedFile::fake()->image('cover.jpg', 100, 100)],
        ];
    }

    #[DataProvider('badCovers')]
    public function test_bad_cover_images_are_rejected(\Closure $makeFile): void
    {
        Storage::fake('public');           // never touch the real storage/app/public
        $this->signIn();

        $this->post('/posts', $this->validPost(['cover_image' => $makeFile()]))
            ->assertSessionHasErrors('cover_image');

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_a_valid_cover_image_is_stored(): void
    {
        Storage::fake('public');
        $this->signIn();

        $this->post('/posts', $this->validPost([
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 1200, 630),
        ]))->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $this->assertNotNull($post->cover_image);
        Storage::disk('public')->assertExists($post->cover_image);
    }

    // Helpers--------------------
    private function validPost(array $override = []): array
    {
        return array_merge([
            'title' => 'A perfectly valid post title',
            'body' => str_repeat('testing is work the effort ', 15), // 75 words
            'category_id' => Category::factory()->create()->id,
            'status' => 'draft',
        ], $override);
    }
}
