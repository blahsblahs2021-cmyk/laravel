<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'user_id' => User::factory(),
            'username' => Str::slug($name).'-'.fake()->numerify('##'),
            'bio' => fake()->paragraph(),
            'website' => fake()->boolean(40) ? fake()->url() : null,
            'location' => fake()->boolean(60) ? fake()->city() : null,
            'birth_date' => fake()->boolean(50)
                                        ? fake()->dateTimeBetween('-60 years', '-18 years')
                                        : null,
            'twitter' => fake()->boolean(30) ? fake()->userName() : null,
            'github' => fake()->boolean(50) ? fake()->userName() : null,
            'linkedin' => fake()->boolean(20) ? fake()->userName() : null,
            'theme' => fake()->randomElement(['light', 'dark', 'system']),
            'email_notifications' => fake()->boolean(80),
            'is_public' => fake()->boolean(90),
            'post_count' => 0,
            'follower_count' => 0,
            'following_count' => 0,
        ];
    }
}
