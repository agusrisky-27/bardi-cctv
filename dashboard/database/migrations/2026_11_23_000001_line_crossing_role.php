<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Door crossings of staff (known only after a while, src/rcis/analytics.py) are not counted as guests. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('line_crossings', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('direction');
        });
    }

    public function down(): void
    {
        Schema::table('line_crossings', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
