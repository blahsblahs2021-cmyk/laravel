<?php

namespace App\Rules;

use App\Models\Post;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class UniqueSlug implements ValidationRule
{
    public function __construct(
        // Pass the post ID when updating so we can ignore it
        private ?int $ignoreId = null
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Generate the slug from the title value
        $slug = Str::slug($value);

        $exists = Post::where('slug', $slug)
            ->when($this->ignoreId,
                fn ($q) => $q->where('id', '!=', $this->ignoreId)
            )
            ->exists();

        if ($exists) {
            $fail("A post with the slug \"{$slug}\" already exists. Please choose a different title.");
        }
    }
}
