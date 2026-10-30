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
        // Vacatures die gebruikers (studenten, docenten) insturen. Een beheerder keurt ze goed.
        Schema::create('vacancy_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Wat de gebruiker invulde
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete(); // als het bedrijf al bestaat
            $table->string('company_name');
            $table->string('title');
            $table->string('city');
            $table->string('type')->nullable(); // graduation, work_placement
            $table->string('url')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path')->nullable(); // upload (PDF/afbeelding) op de privé-schijf
            $table->string('file_name')->nullable(); // oorspronkelijke bestandsnaam

            // Afhandeling
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->foreignId('vacancy_id')->nullable()->constrained()->nullOnDelete(); // de vacature die ervan is gemaakt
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
        Schema::dropIfExists('vacancy_submissions');
    }
};
