<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Multi-country programmes (e.g. Erasmus Mundus) have no single study country.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->string('country', 80)->nullable()->change();
        });
    }

    public function down(): void
    {
        // rows with an unknown country cannot satisfy NOT NULL: use an empty string so rollback does not fail
        \Illuminate\Support\Facades\DB::table('scholarships')->whereNull('country')->update(['country' => '']);
        Schema::table('scholarships', function (Blueprint $table) {
            $table->string('country', 80)->nullable(false)->change();
        });
    }
};
