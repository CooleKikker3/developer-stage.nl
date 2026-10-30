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
        // Resultaat van de automatische (nachtelijke) controle van de vacature-link
        Schema::table('vacancies', function (Blueprint $table) {
            $table->timestamp('link_checked_at')->nullable()->after('verified_by');
            $table->string('link_status')->nullable()->after('link_checked_at'); // ok, broken, redirected, unknown
            $table->string('link_detail')->nullable()->after('link_status'); // bijv. "HTTP 404" of de nieuwe URL
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn(['link_checked_at', 'link_status', 'link_detail']);
        });
    }
};
