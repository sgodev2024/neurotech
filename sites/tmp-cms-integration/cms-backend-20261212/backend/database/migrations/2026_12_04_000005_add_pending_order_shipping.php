<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sgo_orders', function (Blueprint $t) {
            $t->boolean('shipping_fee_pending')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('sgo_orders', function (Blueprint $t) {
            $t->dropColumn('shipping_fee_pending');
        });
    }
};
