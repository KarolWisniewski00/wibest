<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('employee_awards');
    }

    public function down(): void
    {
        // Awards and their data were permanently removed; rollback must not restore the feature.
    }
};
