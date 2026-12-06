<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Transition for existing accounts; never grant administrative privileges automatically.
        DB::table('users')->where('role', 'personnel')->update(['role' => 'voyageur']);
    }

    public function down(): void
    {
        // Converted travelers cannot be distinguished from existing ones; preserve their permissions.
    }
};
