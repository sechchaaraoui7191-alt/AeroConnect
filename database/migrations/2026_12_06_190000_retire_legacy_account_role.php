<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
                                                                                                 
        DB::table('users')->where('role', 'personnel')->update(['role' => 'voyageur']);
    }

    public function down(): void
    {
                                                                                                      
    }
};
