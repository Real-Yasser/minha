<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('title_en');
            $table->string('title_ar');
            $table->string('provider_en')->nullable();
            $table->string('provider_ar')->nullable();
            $table->string('country', 80)->index();
            $table->string('level', 20)->index(); // bachelor, master, phd, other
            $table->string('field')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            // what the award covers
            $table->boolean('covers_tuition')->default(false);
            $table->boolean('covers_stipend')->default(false);
            $table->boolean('covers_housing')->default(false);
            $table->boolean('covers_flights')->default(false);
            $table->date('deadline')->nullable()->index();
            $table->text('nationality_rules')->nullable();
            $table->text('language_rules')->nullable();
            $table->string('source_url');
            $table->date('last_verified_at')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarships');
    }
};
