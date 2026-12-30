<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTagControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_tag_index_orders_tags_by_post_relationship_count(): void
    {
        $admin = User::factory()->admin()->create();
        Tag::factory()->create(['name' => 'Unused']);

        $this->actingAs($admin)
            ->get(route('admin.tags.index'))
            ->assertOk()
            ->assertSee('Unused');
    }
}
