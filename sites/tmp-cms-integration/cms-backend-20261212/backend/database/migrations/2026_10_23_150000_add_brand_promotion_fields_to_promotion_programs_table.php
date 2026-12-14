<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        $sqlite = $connection->getDriverName() === 'sqlite';

        Schema::table('promotion_programs', function (Blueprint $table) use ($sqlite) {
            if (!Schema::hasColumn('promotion_programs', 'is_brand_promotion')) {
                $table->boolean('is_brand_promotion')->default(false)->index();
            }

            if (!$sqlite && !Schema::hasColumn('promotion_programs', 'brand_id')) {
                $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            }

            if (!Schema::hasColumn('promotion_programs', 'show_in_menu')) {
                $table->boolean('show_in_menu')->default(false);
            }
        });

        // Laravel 10's SQLite grammar ignores foreign() on ALTER TABLE.
        // An inline nullable reference preserves the same database constraint.
        if ($sqlite && !Schema::hasColumn('promotion_programs', 'brand_id')) {
            $grammar = $connection->getQueryGrammar();
            $connection->statement(sprintf(
                'ALTER TABLE %s ADD COLUMN %s INTEGER REFERENCES %s (%s) ON DELETE SET NULL',
                $grammar->wrapTable('promotion_programs'),
                $grammar->wrap('brand_id'),
                $grammar->wrapTable('brands'),
                $grammar->wrap('id')
            ));
        }
    }

    public function down(): void
    {
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::table('promotion_programs', function (Blueprint $table) use ($sqlite) {
            if ($sqlite) {
                $table->dropColumn('brand_id');
            } else {
                $table->dropConstrainedForeignId('brand_id');
            }
            $table->dropIndex(['is_brand_promotion']);
            $table->dropColumn(['is_brand_promotion', 'show_in_menu']);
        });
    }
};
