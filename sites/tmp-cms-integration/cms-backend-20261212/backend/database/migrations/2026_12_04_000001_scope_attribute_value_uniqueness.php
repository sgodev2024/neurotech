<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::table('attribute_values',function(Blueprint $table){
   $table->unique(['attribute_id','value'],'attribute_values_attribute_value_unique');
   $table->dropUnique('attribute_values_value_unique');
  });
 }
 public function down():void {
  if(DB::table('attribute_values')->select('value')->groupBy('value')->havingRaw('COUNT(*) > 1')->exists())throw new RuntimeException('Cannot restore global value uniqueness: values exist under multiple attributes.');
  Schema::table('attribute_values',function(Blueprint $table){$table->unique('value');$table->dropUnique('attribute_values_attribute_value_unique');});
 }
};
