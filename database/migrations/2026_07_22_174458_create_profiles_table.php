<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();

            // One profile per user — FK with cascade
            $table->foreignId('user_id')
                ->unique()          // enforces hasOne — one user, one profile
                ->constrained()
                ->cascadeOnDelete(); // user deleted → profile deleted

            // ── Identity ──────────────────────────────────────
            $table->string('avatar')->nullable();
            $table->string('username')->unique()->nullable();

            // ── About ─────────────────────────────────────────
            $table->text('bio')->nullable();
            $table->string('website')->nullable();
            $table->string('location')->nullable();
            $table->date('birth_date')->nullable();

            // ── Social links ──────────────────────────────────
            $table->string('twitter')->nullable();
            $table->string('github')->nullable();
            $table->string('linkedin')->nullable();

            // ── Preferences ───────────────────────────────────
            $table->string('theme')->default('light');
            // 'light' | 'dark' | 'system'

            $table->boolean('email_notifications')->default(true);
            $table->boolean('is_public')->default(true);
            // Public profiles can be viewed by anyone

            // ── Stats (denormalized for performance) ──────────
            $table->unsignedInteger('post_count')->default(0);
            $table->unsignedInteger('follower_count')->default(0);
            $table->unsignedInteger('following_count')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
