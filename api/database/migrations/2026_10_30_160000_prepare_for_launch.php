<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Klaarmaken voor livegang:
 * - claims: geen KvK-controle meer, maar het e-maildomein van de aanvrager tegen de website van het bedrijf
 * - betalingen: vastleggen dat de student afstand deed van het herroepingsrecht (digitale dienst)
 * - gebruikers: tweestapsverificatie met een authenticator-app (beheerders)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_claims', function (Blueprint $table) {
            $table->dropColumn(['kvk_number', 'kvk_found', 'kvk_name']);
        });
        Schema::table('company_claims', function (Blueprint $table) {
            $table->string('website')->nullable()->after('company_name'); // alleen bij een nieuw bedrijf
            $table->boolean('email_domain_matches')->default(false)->after('website');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('withdrawal_waived_at')->nullable()->after('paid_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('withdrawal_waived_at'));
        Schema::table('company_claims', function (Blueprint $table) {
            $table->dropColumn(['website', 'email_domain_matches']);
            $table->string('kvk_number', 8)->nullable();
            $table->boolean('kvk_found')->nullable();
            $table->string('kvk_name')->nullable();
        });
    }
};
