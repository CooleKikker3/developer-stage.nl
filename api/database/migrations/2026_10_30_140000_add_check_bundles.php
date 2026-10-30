<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra brief- en CV-checks bijkopen bovenop de Stagepas.
 * Een betaling is voortaan voor de pas of voor een bundel checks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('product')->default('pass')->after('user_id'); // pass of checks
            $table->unsignedInteger('checks')->nullable()->after('product'); // aantal checks in de bundel
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('extra_checks')->default(0)->after('pass_purchased_at');
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['product', 'checks']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('extra_checks'));
    }
};
