<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('read_revisions', function (Blueprint $table) {
            $table->string('scope', 160)->primary();
            $table->uuid('revision');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('read_revisions');
    }
};
