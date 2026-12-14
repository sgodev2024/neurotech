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
        if (!Schema::hasColumn('sgo_config', 'service_sections')) {
            Schema::table('sgo_config', function (Blueprint $table) {
                $table->json('service_sections')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sgo_config', 'service_sections')) {
            Schema::table('sgo_config', function (Blueprint $table) {
                $table->dropColumn('service_sections');
            });
        }
    }
};
