<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_sessions', function (Blueprint $table) {
            $table->timestamp('auto_stopped_at')->nullable();
            $table->boolean('auto_stop_mail_pending')->default(false);
            $table->index(['auto_stop_mail_pending', 'id'], 'work_sessions_pending_auto_stop_mail');
        });
    }

    public function down(): void
    {
        Schema::table('work_sessions', function (Blueprint $table) {
            $table->dropIndex('work_sessions_pending_auto_stop_mail');
            $table->dropColumn(['auto_stopped_at', 'auto_stop_mail_pending']);
        });
    }
};
