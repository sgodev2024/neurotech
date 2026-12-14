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
            if (!Schema::hasColumn('promotion_programs', 'is_monthly_sale')) {
                $table->boolean('is_monthly_sale')->default(false)->after('is_active')->index();
            }
            if (!Schema::hasColumn('promotion_programs', 'month')) {
                $table->unsignedTinyInteger('month')->nullable()->after('is_monthly_sale')->index();
            }
            if (!Schema::hasColumn('promotion_programs', 'year')) {
                $table->unsignedSmallInteger('year')->nullable()->after('month')->index();
            }
            if (!Schema::hasColumn('promotion_programs', 'start_date')) {
                $table->dateTime('start_date')->nullable()->after('year')->index();
            }
            if (!Schema::hasColumn('promotion_programs', 'end_date')) {
                $table->dateTime('end_date')->nullable()->after('start_date')->index();
            }
            if (!Schema::hasColumn('promotion_programs', 'banner')) {
                $table->string('banner')->nullable()->after('end_date');
            }
            if (!Schema::hasColumn('promotion_programs', 'banner_url')) {
                $table->string('banner_url')->nullable()->after('banner');
            }
            if (!Schema::hasColumn('promotion_programs', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->nullable()->after('banner_url');
            }
        });

        Schema::table('promotion_program_products', function (Blueprint $table) {
            if (!Schema::hasColumn('promotion_program_products', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->nullable()->after('sort_order');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promotion_program_products', function (Blueprint $table) {
            if (Schema::hasColumn('promotion_program_products', 'discount_percent')) {
                $table->dropColumn('discount_percent');
            }
        });

        Schema::table('promotion_programs', function (Blueprint $table) {
            $columns = [
                'is_monthly_sale',
                'month',
                'year',
                'start_date',
                'end_date',
                'banner',
                'banner_url',
                'discount_percent',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('promotion_programs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
