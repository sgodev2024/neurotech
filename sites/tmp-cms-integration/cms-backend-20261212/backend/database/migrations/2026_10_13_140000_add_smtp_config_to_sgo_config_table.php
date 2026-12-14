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
        Schema::table('sgo_config', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_config', 'smtp_config')) {
                $table->longText('smtp_config')->nullable()->after('service_sections');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sgo_config', function (Blueprint $table) {
            if (Schema::hasColumn('sgo_config', 'smtp_config')) {
                $table->dropColumn('smtp_config');
            }
        });
    }
};
