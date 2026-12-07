<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_notifications', function (Blueprint $table) {
            $table->string('key', 80)->nullable()->after('user_id');
            $table->unique(['user_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', function (Blueprint $table) {
            $table->index('user_id'); // the foreign key needs an index once the unique one goes (MySQL)
            $table->dropUnique(['user_id', 'key']);
            $table->dropColumn('key');
        });
    }
};
