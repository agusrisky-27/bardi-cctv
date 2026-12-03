<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kitchen CCTV: people in the kitchen per minute (Laporan D1 staff per hour, D2 minutes empty). */
    public function up(): void
    {
        Schema::create('kitchen_staff', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('camera_id')->default(1)->index();
            $table->dateTime('minute_at')->index();      // start of the minute
            $table->float('people_avg');
            $table->unsignedSmallInteger('people_max');  // 0 = nobody seen the whole minute
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_staff');
    }
};
