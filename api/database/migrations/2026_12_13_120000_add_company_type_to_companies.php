<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soort bedrijf: softwarebedrijf of bedrijf met een IT-afdeling (zie CompanyType).
 * Leeg = nog niet ingevuld (bijv. een bedrijf dat via een claim of ingestuurde vacature is aangemaakt).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('company_type')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('company_type'));
    }
};
