<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('sgo_config', fn (Blueprint $t) => $t->boolean('search_indexing_enabled')->default(false)); }
    public function down(): void { Schema::table('sgo_config', fn (Blueprint $t) => $t->dropColumn('search_indexing_enabled')); }
};
