<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Features that were "Segera": age group per visit (R28), table cleaned after the guests left (R14),
 * kitchen pass plates (D3/D4, src/rcis/kitchen.py),
 * vehicles over the parking gate line (P1, src/rcis/parking.py).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->string('age_est', 16)->nullable();   // anak / dewasa / lansia, null = unknown
            $table->float('age_conf')->nullable();
        });
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dateTime('cleaned_at')->nullable();  // leftover plates gone after the guests left
            $table->float('clean_seconds')->nullable();  // null = nothing was left on the table
        });
        Schema::create('kitchen_plates', function (Blueprint $table) {
            $table->id();
            $table->dateTime('ready_at')->index();       // plate seen on the pass
            $table->dateTime('picked_at');               // taken by a waiter
            $table->float('wait_seconds');
        });
        Schema::create('vehicle_crossings', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle', 16);               // motor / mobil / bus / truk
            $table->string('direction', 8);              // in / out
            $table->string('gate', 64)->nullable();
            $table->dateTime('crossed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_crossings');
        Schema::dropIfExists('kitchen_plates');
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['age_est', 'age_conf']);
        });
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dropColumn(['cleaned_at', 'clean_seconds']);
        });
    }
};
