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
        // Wie solliciteerde wanneer via "direct solliciteren". Bewust zonder CV, brief of motivatie:
        // die gaan alleen als e-mail naar het bedrijf en worden hier niet bewaard (AVG).
        Schema::create('direct_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sent_to'); // e-mailadres van het bedrijf op dat moment
            $table->timestamps();

            $table->unique(['vacancy_id', 'user_id']); // één keer per vacature
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('direct_applications');
    }
};
