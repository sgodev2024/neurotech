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
        Schema::create('sgo_contact_channels', function (Blueprint $table) {
            $table->id();

            $table->string('name');                  // Hotline, Zalo, Messenger...
            $table->string('url', 500);              // tel:..., mailto:..., https://...
            $table->string('icon')->nullable();       // Đường dẫn ảnh icon
            $table->string('background_color', 20)
                ->nullable();                         // Màu nền icon

            $table->boolean('published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sgo_contact_channels');
    }
};
