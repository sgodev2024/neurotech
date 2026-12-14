<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sgo_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_orders', 'province_code')) {
                $table->string('province_code', 20)->nullable()->index()->after('address');
            }
            if (!Schema::hasColumn('sgo_orders', 'province_name')) {
                $table->string('province_name')->nullable()->after('province_code');
            }
            if (!Schema::hasColumn('sgo_orders', 'district_code')) {
                $table->string('district_code', 20)->nullable()->after('province_name');
            }
            if (!Schema::hasColumn('sgo_orders', 'district_name')) {
                $table->string('district_name')->nullable()->after('district_code');
            }
            if (!Schema::hasColumn('sgo_orders', 'commune_code')) {
                $table->string('commune_code', 20)->nullable()->index()->after('district_name');
            }
            if (!Schema::hasColumn('sgo_orders', 'commune_name')) {
                $table->string('commune_name')->nullable()->after('commune_code');
            }
            if (!Schema::hasColumn('sgo_orders', 'address_line')) {
                $table->text('address_line')->nullable()->after('commune_name');
            }
            if (!Schema::hasColumn('sgo_orders', 'address_schema')) {
                $table->string('address_schema', 30)->nullable()->default('old_3_level')->after('address_line');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'province_code')) {
                $table->string('province_code', 20)->nullable()->index()->after('address');
            }
            if (!Schema::hasColumn('users', 'province_name')) {
                $table->string('province_name')->nullable()->after('province_code');
            }
            if (!Schema::hasColumn('users', 'commune_code')) {
                $table->string('commune_code', 20)->nullable()->index()->after('province_name');
            }
            if (!Schema::hasColumn('users', 'commune_name')) {
                $table->string('commune_name')->nullable()->after('commune_code');
            }
            if (!Schema::hasColumn('users', 'address_line')) {
                $table->text('address_line')->nullable()->after('commune_name');
            }
            if (!Schema::hasColumn('users', 'address_schema')) {
                $table->string('address_schema', 30)->nullable()->default('old_text')->after('address_line');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sgo_orders', function (Blueprint $table) {
            foreach (['province_code', 'province_name', 'district_code', 'district_name', 'commune_code', 'commune_name', 'address_line', 'address_schema'] as $column) {
                if (Schema::hasColumn('sgo_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['province_code', 'province_name', 'commune_code', 'commune_name', 'address_line', 'address_schema'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
