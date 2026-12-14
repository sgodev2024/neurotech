<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sgo_product_image', function (Blueprint $table) {
            $table->string('media_type', 20)->default('image')->after('image');
            $table->string('mime_type', 100)->nullable()->after('media_type');
            $table->string('thumbnail_path')->nullable()->after('mime_type');
            $table->unsignedInteger('sort_order')->nullable()->after('thumbnail_path');
            $table->unsignedBigInteger('file_size')->nullable()->after('sort_order');

            $table->index(
                ['product_id', 'sort_order'],
                'sgo_product_image_product_sort_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('sgo_product_image', function (Blueprint $table) {
            $table->dropIndex('sgo_product_image_product_sort_index');
            $table->dropColumn([
                'media_type',
                'mime_type',
                'thumbnail_path',
                'sort_order',
                'file_size',
            ]);
        });
    }
};
