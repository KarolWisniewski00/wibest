<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->date('saturday_holiday_date')->nullable();
            $table->index(['company_id', 'user_id', 'type'], 'leave_company_user_type_idx');
        });

        Schema::create('saturday_holiday_reminders', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('stage', 12);
            $table->primary(['user_id', 'holiday_date', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saturday_holiday_reminders');

        Schema::table('leaves', function (Blueprint $table) {
            $table->dropIndex('leave_company_user_type_idx');
            $table->dropColumn('saturday_holiday_date');
        });
    }
};
