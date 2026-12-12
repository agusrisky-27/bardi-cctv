<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** P10 street funnel (parking CCTV): one row per passer-by over the street line in front of the restaurant. */
    public function up(): void
    {
        Schema::create('passersby', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('camera_id')->default(1)->index();
            $table->string('kind', 16);                              // motor, mobil, truk, bus, orang
            $table->dateTime('passed_at')->index();
            $table->boolean('glanced')->default(false);              // faced the restaurant (pose)
            $table->boolean('slowed')->default(false);               // slowed down / stopped in front
            $table->boolean('glance_known')->default(false);         // rider / pedestrian visible (car driver: no)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passersby');
    }
};
