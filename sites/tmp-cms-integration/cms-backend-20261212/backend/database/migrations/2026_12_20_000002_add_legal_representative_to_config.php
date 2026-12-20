<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('sgo_config','legal_representative')) Schema::table('sgo_config', fn(Blueprint $table) => $table->string('legal_representative')->nullable());
 }
 public function down(): void { Schema::table('sgo_config', fn(Blueprint $table) => $table->dropColumn('legal_representative')); }
};
