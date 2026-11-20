<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Parking CCTV: vehicles seen now per type, JSON like {"motor": 2, "mobil": 1} (src/rcis/camera.py). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_status', function (Blueprint $table) {
            $table->text('counts_json')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('live_status', function (Blueprint $table) {
            $table->dropColumn('counts_json');
        });
    }
};
