<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // call() runs seeders in sequence — one after another
        // ORDER MATTERS — foreign keys must exist before they're referenced
        $this->call([
            UserSeeder::class,          // ← must be first, everything references users
            CategorySeeder::class,      // ← posts need categories
            TagSeeder::class,           // ← posts need tags
            PostSeeder::class,          // ← needs users + categories to exist
            FollowSeeder::class,
            CommentSeeder::class,       // ← needs posts + users to exist
            LikeSeeder::class,          // <- needs like
            BookmarkSeeder::class,      // for bookmarks
            NotificationSeeder::class,  // ← needs users to exist
        ]);
    }
}
