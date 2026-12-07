<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Funding components become tri-state: true = covered, false = stated as not covered, null = unknown.
        Schema::table('scholarships', function (Blueprint $table) {
            foreach (['covers_tuition', 'covers_stipend', 'covers_housing', 'covers_flights'] as $col) {
                $table->boolean($col)->nullable()->default(null)->change();
            }
        });

        Schema::create('scholarship_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            // application_opens, application, offer_required, documents, scholarship_form, results, other
            $table->string('type', 30)->index();
            $table->string('label_en');
            $table->string('label_ar')->nullable();
            $table->date('due_on')->nullable();           // null = date unknown
            $table->time('due_time')->nullable();         // null = time unknown
            $table->string('timezone', 64)->nullable();   // IANA name, null = unknown
            $table->boolean('is_estimated')->default(false);
            $table->foreignId('depends_on_id')->nullable()->constrained('scholarship_deadlines')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_deadlines');
    }
};
