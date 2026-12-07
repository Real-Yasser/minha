<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Structured rules for the rule-based matcher. null = not stated / unknown.
        Schema::table('scholarships', function (Blueprint $table) {
            $table->json('eligible_nationalities')->nullable();
            $table->decimal('min_average_percent', 5, 2)->nullable();
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->boolean('requires_english_proof')->nullable();
            $table->boolean('accepts_moi')->nullable();
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nationality', 80)->nullable();
            $table->string('target_level', 20)->nullable();
            $table->date('birth_date')->nullable();
            $table->decimal('average_percent', 5, 2)->nullable();
            $table->boolean('has_english_test')->nullable();
            $table->boolean('has_moi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['eligible_nationalities', 'min_average_percent', 'max_age', 'requires_english_proof', 'accepts_moi']);
        });
    }
};
