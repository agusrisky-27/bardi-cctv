<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live status per table for the dashboard floor plan: JSON list written by the Python engine
 * ([{name, area, status, box, guests, seated_seconds}, ...]).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_status', function (Blueprint $table) {
            $table->text('tables_json')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('live_status', function (Blueprint $table) {
            $table->dropColumn('tables_json');
        });
    }
};
