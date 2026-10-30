<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type'); // graduation (afstudeerstage), work_placement (meewerkstage)
            $table->string('url')->nullable(); // de vacature op de website van het bedrijf

            // Alleen actieve vacatures staan op de kaart
            $table->boolean('is_active')->default(true);

            // Keurmerk: wanneer en door wie handmatig gecontroleerd of de vacature nog bestaat
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedSmallInteger('places')->default(1);
            $table->string('work_mode')->default('on_site'); // on_site, hybrid, remote
            $table->unsignedSmallInteger('allowance')->nullable(); // stagevergoeding in euro per maand
            $table->json('levels')->nullable(); // ['mbo-2', 'mbo-3', 'mbo-4', 'hbo']
            $table->json('start_periods')->nullable(); // ['september', 'februari']

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vacancies');
    }
};
