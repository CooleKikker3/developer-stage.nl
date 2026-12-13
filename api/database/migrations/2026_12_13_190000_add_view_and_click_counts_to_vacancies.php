<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hoe vaak een vacature is bekeken (opengeklapt op de kaart) en hoe vaak iemand doorklikte
 * om te solliciteren (link naar de vacature of direct solliciteren). Zonder cookies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('click_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', fn (Blueprint $table) => $table->dropColumn(['view_count', 'click_count']));
    }
};
