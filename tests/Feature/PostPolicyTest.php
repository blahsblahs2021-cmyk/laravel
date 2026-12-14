<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostPolicyTest extends TestCase
{
    use RefreshDatabase;

    // The policy, as a table. Read it like the rulebook it is.
    public static function matrix(): array
    {
        $actors = ['guest', 'stranger', 'owner', 'editor', 'admin'];

        //  post state    ability         guest  stranger owner  editor admin
        $rules = [
            ['published', 'view',        [true,  true,    true,  true,  true]],
            ['draft',     'view',        [false, false,   true,  false, true]],
            ['published', 'update',      [false, false,   true,  true,  true]],
            ['published', 'delete',      [false, false,   true,  false, true]],
            ['published', 'publish',     [false, false,   true,  true,  true]],
            ['published', 'approve',     [false, false,   false, true,  true]],
            ['published', 'forceDelete', [false, false,   false, false, true]],
        ];

        $cases = [];

        foreach ($rules as [$state, $ability, $expected]) {
            foreach ($actors as $i => $actor) {
                $cases["{$actor} / {$ability} / {$state}"] = [$state, $ability, $actor, $expected[$i]];
            }
        }

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_post_policy(string $state, string $ability, string $actor, bool $expected): void
    {
        $post = Post::factory()->{$state}()->create();     // ->published() or ->draft()
        $user = $this->makeActor($actor, $post);

        // forUser(null) means "a guest"
        $allowed = Gate::forUser($user)->allows($ability, $post);

        $this->assertSame(
            $expected,
            $allowed,
            "Expected {$actor} ".($expected ? 'to be allowed to' : 'to be denied')." {$ability} a {$state} post."
        );
    }

    public function test_only_active_users_can_create_posts(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->create())->allows('create', Post::class));
        $this->assertFalse(Gate::forUser(User::factory()->create(['is_active' => false]))->allows('create', Post::class));
        $this->assertFalse(Gate::forUser(null)->allows('create', Post::class));
    }

    public function test_a_denied_approval_explains_itself(): void
    {
        $post = Post::factory()->published()->create();
        $response = Gate::forUser(User::factory()->create())->inspect('approve', $post);

        $this->assertTrue($response->denied());
        $this->assertNotEmpty($response->message()); // the Response::deny('...')
    }

    public function test_only_admins_pass_the_access_admin_gate(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('access-admin'));
        $this->assertFalse(Gate::forUser(User::factory()->editor()->create())->allows('access-admin'));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('access-admin'));
        $this->assertFalse(Gate::forUser(null)->allows('access-admin'));
    }

    /**
     * @param  'guest'|'stranger'|'owner'|'editor'|'admin'  $actor
     */
    private function makeActor(string $actor, Post $post): ?User
    {
        return match ($actor) {
            'guest' => null,
            'stranger' => User::factory()->create(),               // a regular user who does not own the post
            'owner' => User::findOrFail($post->user_id),
            'editor' => User::factory()->editor()->create(),
            'admin' => User::factory()->admin()->create(),
        };
    }
}
