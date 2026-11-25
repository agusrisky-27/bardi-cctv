<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Several CCTVs in one database: every data row says which CCTV wrote it (old rows = CCTV 1).
 * cameras = the one list of CCTVs (name, on/off, cleaning schedule); the RTSP password stays in .env.
 * cleaning_events = one table seen wiped inside a cleaning window (src/rcis/cleaning.py).
 */
return new class extends Migration
{
    private const DATA = ['visits', 'zone_events', 'table_sessions', 'alerts', 'line_crossings', 'kitchen_plates', 'vehicle_crossings'];

    public function up(): void
    {
        foreach (self::DATA as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedTinyInteger('camera_id')->default(1)->after('id')->index();
            });
        }
        Schema::table('cameras', function (Blueprint $table) {
            $table->string('name', 60)->nullable();          // e.g. "Ruang makan depan"; empty = "CCTV N"
            $table->boolean('enabled')->default(true);       // off = no tab, scripts/run_all.sh skips it
            $table->json('cleaning')->nullable();            // [{"name","start":"06:00","end":"08:00","min_ratio":0.8}]
        });
        Schema::create('cleaning_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('camera_id')->default(1);
            $table->string('schedule', 60);
            $table->string('table_zone', 64);
            $table->dateTime('started_at')->index();
            $table->dateTime('ended_at');
            $table->string('snapshot_path', 255)->nullable();  // blurred proof photo
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaning_events');
        Schema::table('cameras', fn (Blueprint $table) => $table->dropColumn(['name', 'enabled', 'cleaning']));
        foreach (self::DATA as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('camera_id'));
        }
    }
};
