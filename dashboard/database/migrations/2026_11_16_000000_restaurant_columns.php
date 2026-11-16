<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restaurant case: area + party size per table session, door name per line crossing,
 * table counters in the live status. The office laptop table is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->string('area', 50)->nullable();
            $table->integer('party_size')->nullable();
        });
        Schema::table('line_crossings', function (Blueprint $table) {
            $table->string('door', 100)->nullable();
        });
        Schema::table('live_status', function (Blueprint $table) {
            $table->dropColumn('laptop_now');
        });
        Schema::table('live_status', function (Blueprint $table) {
            $table->integer('tables_occupied')->default(0);
            $table->integer('tables_waiting_food')->default(0);
        });
        Schema::dropIfExists('activity_events');
    }

    public function down(): void
    {
        Schema::create('activity_events', function (Blueprint $table) {
            $table->id();
            $table->integer('track_id');
            $table->string('activity', 30);
            $table->dateTime('start_at')->index();
            $table->dateTime('end_at');
            $table->double('seconds');
        });
        Schema::table('live_status', function (Blueprint $table) {
            $table->dropColumn(['tables_occupied', 'tables_waiting_food']);
        });
        Schema::table('live_status', function (Blueprint $table) {
            $table->integer('laptop_now')->default(0);
        });
        Schema::table('line_crossings', function (Blueprint $table) {
            $table->dropColumn('door');
        });
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dropColumn(['area', 'party_size']);
        });
    }
};
