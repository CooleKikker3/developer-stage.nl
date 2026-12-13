<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ingestuurde websites van bedrijven. De server haalt op de achtergrond zoveel mogelijk gegevens op
 * (zie WebsiteScraper), daarna controleert het beheer ze en zet het bedrijf online.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_leads', function (Blueprint $table) {
            $table->id();
            $table->string('url');
            $table->string('host')->index(); // zonder www., om dubbele te herkennen
            $table->string('status')->default('pending')->index(); // pending, ready, failed, approved, rejected
            $table->json('data')->nullable(); // wat er op de website gevonden is
            $table->string('error')->nullable();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_leads');
    }
};
