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
        // Een bedrijfsaccount hoort bij precies één bedrijf
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('is_admin')->constrained()->nullOnDelete();
        });

        // Geclaimd door het bedrijf zelf (na goedkeuring door een beheerder)
        Schema::table('companies', function (Blueprint $table) {
            $table->string('kvk_number', 8)->nullable()->after('description');
            $table->timestamp('claimed_at')->nullable()->after('kvk_number');
        });

        // Het bedrijf mag één keer reageren op een review
        Schema::table('reviews', function (Blueprint $table) {
            $table->text('company_response')->nullable()->after('body');
            $table->timestamp('responded_at')->nullable()->after('company_response');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['company_response', 'responded_at']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['kvk_number', 'claimed_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
        });
    }
};
