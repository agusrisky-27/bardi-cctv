<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per CCTV: where it hangs and which features the owner ticked (rancangan_ide/PILIH_FITUR_CCTV.md).
 * id = CCTV number = live_status.id written by that camera's engine.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cameras', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('location', 20);
            $table->text('features'); // JSON list of feature codes, e.g. ["R4","R6"]
            $table->dateTime('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cameras');
    }
};
