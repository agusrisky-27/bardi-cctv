<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** R13/R24: first time staff stood at the table (src/rcis/analytics.py), for the daily service score. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dateTime('greeted_at')->nullable()->after('clean_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('table_sessions', fn (Blueprint $table) => $table->dropColumn('greeted_at'));
    }
};
