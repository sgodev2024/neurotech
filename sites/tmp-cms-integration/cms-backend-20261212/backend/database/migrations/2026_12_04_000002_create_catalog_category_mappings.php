<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::create('catalog_category_mappings',function(Blueprint $t){$t->id();$t->string('source_key',64)->unique();$t->string('source_host');$t->string('source_slug');$t->string('source_name');$t->foreignId('category_id')->constrained('sgo_category')->cascadeOnDelete();$t->timestamps();});}
 public function down():void{Schema::dropIfExists('catalog_category_mappings');}
};
