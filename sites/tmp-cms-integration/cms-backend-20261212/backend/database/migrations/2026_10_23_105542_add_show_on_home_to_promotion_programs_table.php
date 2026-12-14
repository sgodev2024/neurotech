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
        Schema::table('promotion_programs', function (Blueprint $table) {
            if (!Schema::hasColumn('promotion_programs', 'show_on_home')) {
                $table->boolean('show_on_home')->default(true)->after('is_monthly_sale')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promotion_programs', function (Blueprint $table) {
            if (Schema::hasColumn('promotion_programs', 'show_on_home')) {
                $table->dropColumn('show_on_home');
            }
        });
    }
};
