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
        // "Direct solliciteren": de student solliciteert via onze site, het bedrijf krijgt een e-mail
        Schema::table('vacancies', function (Blueprint $table) {
            $table->boolean('direct_apply')->default(false)->after('url');
            $table->string('apply_email')->nullable()->after('direct_apply'); // waar de sollicitaties heen gaan
            $table->json('apply_fields')->nullable()->after('apply_email'); // bijv. {"cv": "required", "motivation": "optional"}
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn(['direct_apply', 'apply_email', 'apply_fields']);
        });
    }
};
