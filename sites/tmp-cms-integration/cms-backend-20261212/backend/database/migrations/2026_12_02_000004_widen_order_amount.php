<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite does not enforce decimal precision; MySQL's original 10,2 total overflows above 99,999,999 VND.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sgo_orders MODIFY total_price DECIMAL(18,2) NOT NULL');
        }
    }

    public function down(): void
    {
        // Intentionally do not narrow monetary precision: existing orders may exceed the former limit.
    }
};
