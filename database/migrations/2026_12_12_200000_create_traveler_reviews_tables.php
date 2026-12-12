<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('external_key', 100)->unique();
            $table->string('name');
            $table->string('country')->nullable();
            $table->string('country_code', 3)->nullable()->index();
            $table->string('kind', 40);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });
        Schema::create('traveler_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->json('image_paths')->nullable();
            $table->timestamps();
            $table->index(['review_destination_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traveler_reviews');
        Schema::dropIfExists('review_destinations');
    }
};
