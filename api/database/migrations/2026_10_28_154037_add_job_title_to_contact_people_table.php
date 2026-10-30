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
        // Functie van de contactpersoon, bijv. "Stagebegeleider" of "Recruiter"
        Schema::table('contact_people', function (Blueprint $table) {
            $table->string('job_title')->nullable()->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contact_people', function (Blueprint $table) {
            $table->dropColumn('job_title');
        });
    }
};
