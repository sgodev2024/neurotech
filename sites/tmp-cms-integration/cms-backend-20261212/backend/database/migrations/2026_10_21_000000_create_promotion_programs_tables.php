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
        if (!Schema::hasTable('promotion_programs')) {
            Schema::create('promotion_programs', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('promotion_program_products')) {
            Schema::create('promotion_program_products', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('promotion_program_id');
                $table->unsignedBigInteger('product_id');
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['promotion_program_id', 'product_id'], 'prom_prog_prod_unique');
                $table->foreign('promotion_program_id')
                    ->references('id')
                    ->on('promotion_programs')
                    ->onDelete('cascade');
                $table->foreign('product_id')
                    ->references('id')
                    ->on('sgo_products')
                    ->onDelete('cascade');

                $table->index('promotion_program_id');
                $table->index('product_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotion_program_products');
        Schema::dropIfExists('promotion_programs');
    }
};
