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
        if (!Schema::hasColumn('config_payments', 'qr_code')) {
            Schema::table('config_payments', function (Blueprint $table) {
                $table->string('qr_code')->nullable()->after('account_details');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('config_payments', 'qr_code')) {
            Schema::table('config_payments', function (Blueprint $table) {
                $table->dropColumn('qr_code');
            });
        }
    }
};
