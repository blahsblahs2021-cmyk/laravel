<?php

// app/Models/Like.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Like extends Model
{
    // likeable_type / likeable_id are set by the morphMany relation itself,
    // so user_id is the only column we ever mass-assign
    protected $fillable = ['user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // The thing that was liked: a Post or a Comment
    public function likeable(): MorphTo
    {
        return $this->morphTo();
    }
}
