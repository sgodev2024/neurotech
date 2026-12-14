<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('promotion_programs', function (Blueprint $table) {
            if (!Schema::hasColumn('promotion_programs', 'show_on_homepage')) {
                $table->boolean('show_on_homepage')->default(false)->after('show_on_home')->index();
            }
        });

        // Đồng bộ dữ liệu hiện tại từ cột show_on_home sang show_on_homepage
        if (Schema::hasColumn('promotion_programs', 'show_on_home') && Schema::hasColumn('promotion_programs', 'show_on_homepage')) {
            DB::statement('UPDATE promotion_programs SET show_on_homepage = show_on_home');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promotion_programs', function (Blueprint $table) {
            if (Schema::hasColumn('promotion_programs', 'show_on_homepage')) {
                $table->dropColumn('show_on_homepage');
            }
        });
    }
};
