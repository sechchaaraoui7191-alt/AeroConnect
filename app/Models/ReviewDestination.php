<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReviewDestination extends Model
{
    protected $fillable = ['external_key', 'name', 'country', 'country_code', 'kind', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(TravelerReview::class);
    }
}
