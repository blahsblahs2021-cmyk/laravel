<?php

namespace Tests\Unit;

use App\Enums\PostStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EnumsTest extends TestCase
{
    public static function postStatuses(): array
    {
        // One row per case, labaled with the case name
        return array_combine(
            array_map(fn (PostStatus $s) => $s->name, PostStatus::cases()),
            array_map(fn (PostStatus $s) => [$s], PostStatus::cases()),
        );
    }

    #[DataProvider('postStatuses')]
    public function test_every_post_status_has_a_label_and_a_color(PostStatus $status): void
    {
        // assertNotSame('', $status->label()) => means that the label !== '' (empty)
        $this->assertNotSame('', $status->label());
        // assertNotSame('', $status->color()) => means that the color !== '' (empty)
        $this->assertNotSame('', $status->color());
    }

    public function test_only_editors_and_admins_can_moderate(): void
    {
        $this->assertFalse(UserRole::User->canModerate());
        $this->assertTrue(UserRole::Editor->canModerate());
        $this->assertTrue(UserRole::Admin->canModerate());
    }
}
