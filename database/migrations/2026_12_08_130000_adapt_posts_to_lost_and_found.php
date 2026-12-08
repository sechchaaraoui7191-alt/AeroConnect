<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('kind', 10)->nullable();
            $table->string('location', 180)->nullable();
            $table->date('occurred_on')->nullable();
            $table->string('status', 15)->default('open');
            $table->index(['kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['kind', 'status']);
            $table->dropColumn(['kind', 'location', 'occurred_on', 'status']);
        });
    }
};
