<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('app_notifications', function (Blueprint $t) {
            $t->index(['user_id', 'read_at'], 'app_notifications_user_unread_idx');
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', function (Blueprint $t) {
            $t->dropIndex('app_notifications_user_unread_idx');
        });
    }
};
