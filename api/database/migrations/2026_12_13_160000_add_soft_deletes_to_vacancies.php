<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verwijderde vacatures bewaren: ze blijven bij het bedrijf staan als "eerdere vacatures".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('vacancies', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
