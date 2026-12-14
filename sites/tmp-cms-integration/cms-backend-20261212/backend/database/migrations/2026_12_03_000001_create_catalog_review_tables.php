<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('fingerprint', 64)->unique();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('catalog_import_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('catalog_import_batches')->restrictOnDelete();
            $table->string('source_key', 64)->unique();
            $table->text('source_url');
            $table->json('source_data');
            $table->json('draft');
            $table->string('image_path')->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->unsignedInteger('revision')->default(1);
            $table->string('mode', 12)->default('create');
            $table->unsignedBigInteger('target_product_id')->nullable();
            $table->json('target_snapshot')->nullable();
            $table->json('selected_fields')->nullable();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
        Schema::create('catalog_import_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('catalog_import_drafts')->restrictOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 32);
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_import_events');
        Schema::dropIfExists('catalog_import_drafts');
        Schema::dropIfExists('catalog_import_batches');
    }
};
