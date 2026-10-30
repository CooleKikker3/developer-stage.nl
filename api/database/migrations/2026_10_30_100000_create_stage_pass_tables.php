<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De Stagepas: eenmalig kopen via Mollie. Plus wat de pas mogelijk maakt:
 * brief/CV-checks (max. 1 per dag) en mail-alerts voor nieuwe stages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('pass_purchased_at')->nullable()->after('is_admin');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mollie_id')->nullable()->unique(); // tr_...; leeg in de demo-modus zonder Mollie-sleutel
            $table->string('status'); // open, paid, failed, canceled, expired
            $table->unsignedInteger('amount_cents');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vacancy_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('with_letter')->default(false);
            $table->boolean('with_cv')->default(false);
            // Alleen de feedback bewaren, niet de brief of het CV zelf (AVG)
            $table->text('feedback');
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->timestamps();
        });

        Schema::create('vacancy_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('query')->nullable(); // zoekterm, bijv. een plaats
            $table->json('filters'); // zelfde vorm als de filters op de kaart
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacancy_alerts');
        Schema::dropIfExists('letter_checks');
        Schema::dropIfExists('payments');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('pass_purchased_at'));
    }
};
