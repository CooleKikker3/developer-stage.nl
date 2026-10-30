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
        // Verzoek van een bedrijfsaccount: "dit bedrijf is van ons" (of: "voeg ons bedrijf toe")
        Schema::create('company_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete(); // null = nieuw bedrijf
            $table->string('company_name'); // bij een nieuw bedrijf de naam die ze opgeven
            $table->string('kvk_number', 8);
            $table->string('job_title')->nullable(); // functie van de aanvrager
            $table->text('message')->nullable();

            // Uitkomst van de automatische KvK-check (null = niet gecontroleerd, bijv. geen API-sleutel)
            $table->boolean('kvk_found')->nullable();
            $table->string('kvk_name')->nullable();

            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_claims');
    }
};
