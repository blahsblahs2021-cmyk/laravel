<?php

// database/migrations/xxxx_create_follows_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->foreignId('follower_id')
                ->constrained('users')   // table name needed: column isn't "user_id"
                ->cascadeOnDelete();

            $table->foreignId('following_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            // Composite PK: the same pair can never appear twice
            $table->primary(['follower_id', 'following_id']);

            // The PK covers "who does X follow?". This index covers "who follows X?"
            $table->index('following_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
