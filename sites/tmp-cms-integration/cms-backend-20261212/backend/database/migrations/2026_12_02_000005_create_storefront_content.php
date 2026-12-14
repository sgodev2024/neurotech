<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefront_content', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('type');
            $t->string('slug');
            $t->string('title');
            $t->text('body');
            $t->text('summary')->nullable();
            $t->string('image')->nullable();
            $t->string('video_url')->nullable();
            $t->string('topic')->nullable();
            $t->integer('category_index')->nullable();
            $t->string('status')->default('draft');
            $t->boolean('verified')->default(false);
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->timestamps();
            $t->unique(['type', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_content');
    }
};
