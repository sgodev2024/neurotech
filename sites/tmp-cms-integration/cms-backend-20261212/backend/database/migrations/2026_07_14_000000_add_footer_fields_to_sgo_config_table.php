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
            $table->text('footer_description')->nullable();
            $table->string('footer_address')->nullable();
            $table->string('footer_phone')->nullable();
            $table->string('footer_email')->nullable();
            $table->string('footer_facebook')->nullable();
            $table->string('footer_instagram')->nullable();
            $table->string('footer_youtube')->nullable();
            $table->string('footer_zalo')->nullable();
            $table->string('footer_copyright')->nullable();
            $table->string('footer_column_1_title')->nullable();
            $table->string('footer_column_2_title')->nullable();
            $table->json('footer_column_1_links')->nullable();
            $table->json('footer_column_2_links')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sgo_config', function (Blueprint $table) {
            $table->dropColumn([
                'footer_description',
                'footer_address',
                'footer_phone',
                'footer_email',
                'footer_facebook',
                'footer_instagram',
                'footer_youtube',
                'footer_zalo',
                'footer_copyright',
                'footer_column_1_title',
                'footer_column_2_title',
                'footer_column_1_links',
                'footer_column_2_links',
            ]);
        });
    }
};
