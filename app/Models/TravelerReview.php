<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelerReview extends Model
{
    protected $fillable = ['rating', 'body'];

    protected function casts(): array
    {
        return ['image_paths' => 'array', 'rating' => 'integer'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(ReviewDestination::class, 'review_destination_id');
    }
}
