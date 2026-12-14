<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\CatalogCollectionProcessor;
class WorkCatalogCollection extends Command {
 protected $signature='catalog:work {--once}';protected $description='Xử lý nền danh mục và hồ sơ sản phẩm theo đợt';
 public function handle(CatalogCollectionProcessor $processor):int{do{$worked=$processor->tick();if(!$worked)$worked=app(\App\Services\CatalogSourceImage::class)->tick();if(!$this->option('once'))sleep($worked?1:4);}while(!$this->option('once'));return 0;}
}
