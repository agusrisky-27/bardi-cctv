<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Removed features leave no storage behind (user 2026-12-06): kitchen pass plates D3/D4/D5, greeted time of R13/R24. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('kitchen_plates');
        if (Schema::hasColumn('table_sessions', 'greeted_at')) {
            Schema::table('table_sessions', fn (Blueprint $table) => $table->dropColumn('greeted_at'));
        }
    }

    public function down(): void
    {
        Schema::create('kitchen_plates', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('camera_id')->default(1)->index();
            $table->dateTime('ready_at')->index();
            $table->dateTime('picked_at');
            $table->float('wait_seconds');
        });
        Schema::table('table_sessions', fn (Blueprint $table) => $table->dateTime('greeted_at')->nullable()->after('clean_seconds'));
    }
};
