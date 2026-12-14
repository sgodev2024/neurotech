<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('catalog_collection_runs',function(Blueprint $t){$t->id();$t->text('source_url')->nullable();$t->unsignedBigInteger('category_id');$t->unsignedBigInteger('actor_id');$t->unsignedInteger('limit_count')->default(2000);$t->string('duplicate_mode')->default('review');$t->timestamps();});
  Schema::create('catalog_collection_tasks',function(Blueprint $t){$t->id();$t->foreignId('run_id')->constrained('catalog_collection_runs');$t->string('kind');$t->text('url')->nullable();$t->string('url_hash',64);$t->json('payload')->nullable();$t->string('status')->default('pending')->index();$t->unsignedInteger('attempts')->default(0);$t->unsignedBigInteger('draft_id')->nullable();$t->text('error')->nullable();$t->timestamp('started_at')->nullable();$t->timestamps();$t->unique(['run_id','kind','url_hash']);});
 }
 public function down():void{Schema::dropIfExists('catalog_collection_tasks');Schema::dropIfExists('catalog_collection_runs');}
};
