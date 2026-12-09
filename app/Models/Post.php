<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    protected $fillable = ['title', 'body', 'kind', 'location', 'occurred_on', 'status'];

    protected function casts(): array
    {
        return ['occurred_on' => 'date', 'image_paths' => 'array'];
    }

    public function photoPaths(): array
    {
        if (is_array($this->image_paths) && count($this->image_paths) > 0) {
            return array_values($this->image_paths);
        }

        return $this->image_path ? [$this->image_path] : [];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(PostLike::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class);
    }
}
