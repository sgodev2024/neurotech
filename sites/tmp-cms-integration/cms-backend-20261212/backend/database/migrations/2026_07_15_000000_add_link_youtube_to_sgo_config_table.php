<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sgo_config', 'link_youtube')) {
            Schema::table('sgo_config', function (Blueprint $table) {
                $table->string('link_youtube')->nullable()->after('link_ig');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sgo_config', 'link_youtube')) {
            Schema::table('sgo_config', function (Blueprint $table) {
                $table->dropColumn('link_youtube');
            });
        }
    }
};
