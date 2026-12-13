<?php

// database/migrations/xxxx_create_bookmarks_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();

            // The pivot data: this is what makes it more than a bare link table
            $table->string('note', 500)->nullable();

            $table->timestamps();   // created_at = "when did I save it" (the sort key)

            // Same pair can never appear twice
            $table->primary(['user_id', 'post_id']);

            // The PK serves "what did user X save?". This serves "who saved post Y?"
            $table->index('post_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
