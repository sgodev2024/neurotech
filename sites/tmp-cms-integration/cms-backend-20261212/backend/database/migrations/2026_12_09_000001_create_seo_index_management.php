<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_index_urls', function (Blueprint $t) {
            $t->id();
            $t->string('path', 500)->unique();
            $t->string('type', 30);
            $t->string('title', 500);
            $t->boolean('active')->default(true);
            $t->timestamp('content_updated_at')->nullable();
            $t->string('check_status', 30)->default('unchecked');
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->text('details')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('seo_index_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action', 50);
            $t->string('path', 500)->nullable();
            $t->text('message');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_index_logs');
        Schema::dropIfExists('seo_index_urls');
    }
};
