<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sgo_products', function (Blueprint $t) {
            $t->string('sell_mode')->default('PUBLIC_PRICE');
            $t->string('stock_status')->nullable();
            $t->string('unit')->default('Máy');
            $t->boolean('published')->default(true);
            $t->unsignedBigInteger('shipping_fee')->nullable();
        });
        Schema::table('contact_requests', function (Blueprint $t) {
            $t->string('phone', 10)->nullable();
            $t->boolean('consent')->default(false);
        });
        Schema::create('anvinh_rfqs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('contact');
            $t->json('items');
            $t->text('notes')->nullable();
            $t->string('status')->default('NEW');
            $t->unsignedInteger('version')->default(1);
            $t->string('access_hash', 64);
            $t->boolean('consent');
            $t->timestamps();
        });
        Schema::create('api_idempotency', function (Blueprint $t) {
            $t->id();
            $t->string('scope', 64);
            $t->string('key', 128);
            $t->string('payload_hash', 64);
            $t->json('response')->nullable();
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->timestamps();
            $t->unique(['scope', 'key']);
        });
        Schema::create('payment_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('order_id');
            $t->string('provider_code')->unique();
            $t->unsignedBigInteger('amount');
            $t->string('reference')->nullable()->unique();
            $t->string('status')->default('pending');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
        Schema::dropIfExists('api_idempotency');
        Schema::dropIfExists('anvinh_rfqs');
        Schema::table('contact_requests', fn (Blueprint $t) => $t->dropColumn(['phone', 'consent']));
        Schema::table('sgo_products', function (Blueprint $t) {
            $t->dropColumn(['sell_mode', 'stock_status', 'unit', 'published', 'shipping_fee']);
        });
    }
};
