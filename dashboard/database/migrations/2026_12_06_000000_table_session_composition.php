<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Issue #10: gender / age counts per table session (guests at the fullest moment), JSON like {"male":1,"dewasa":2}. */
    public function up(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->text('composition')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dropColumn('composition');
        });
    }
};
