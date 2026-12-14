<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class WebsiteAvailability {
    public function status(): array {
        $row=DB::table('sgo_config')->select('maintenance_mode','search_indexing_enabled')->first();
        return ['maintenance'=>(bool)($row->maintenance_mode ?? false),'indexable'=>(bool)($row->search_indexing_enabled ?? false)];
    }
}
