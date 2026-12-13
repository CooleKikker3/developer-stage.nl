<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optionele sollicitatiedeadline: solliciteren kan tot en met deze dag.
 * Daarna haalt vacancies:close-expired de vacature van de kaart.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->date('apply_deadline')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', fn (Blueprint $table) => $table->dropColumn('apply_deadline'));
    }
};
