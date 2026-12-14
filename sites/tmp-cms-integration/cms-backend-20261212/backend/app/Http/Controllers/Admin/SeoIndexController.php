<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SeoUrlCheck;
use App\Services\SeoUrlInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeoIndexController extends Controller
{
    public function index(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:200', 'type' => 'nullable|in:product,category,brand,page,article,video,policy,landing', 'state' => 'nullable|in:unchecked,eligible,issues,error,inactive']);
        $query = DB::table('seo_index_urls');
        if (! empty($v['q'])) {
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$v['q'].'%')->orWhere('path', 'like', '%'.$v['q'].'%'));
        }if (! empty($v['type'])) {
            $query->where('type', $v['type']);
        }if (($v['state'] ?? '') === 'inactive') {
            $query->where('active', false);
        } else {
            $query->where('active', true);
            if (! empty($v['state'])) {
                $query->where('check_status', $v['state']);
            }
        }

        return view('backend.seo.index', ['rows' => $query->orderBy('id')->paginate(30)->withQueryString(), 'logs' => DB::table('seo_index_logs')->orderByDesc('id')->limit(20)->get(), 'counts' => DB::table('seo_index_urls')->where('active', true)->selectRaw('check_status,COUNT(*) count')->groupBy('check_status')->pluck('count', 'check_status'), 'site' => app(\App\Services\WebsiteAvailability::class)->status()]);
    }

    public function sync(SeoUrlInventory $inventory)
    {
        $count = $inventory->sync();
        $this->log('sync', null, 'Đồng bộ '.$count.' URL đang xuất bản.');

        return back()->with('success', 'Đã đồng bộ '.$count.' URL. Sitemap luôn lấy trực tiếp dữ liệu xuất bản mới nhất.');
    }

    public function check(Request $r, SeoUrlCheck $checker)
    {
        $v = $r->validate(['ids' => 'required|array|min:1|max:5', 'ids.*' => 'integer|distinct|exists:seo_index_urls,id']);
        $rows = DB::table('seo_index_urls')->whereIn('id', $v['ids'])->where('active', true)->get();
        foreach ($rows as $row) {
            $result = $checker->inspect($row->path);
            DB::table('seo_index_urls')->where('id', $row->id)->update($result + ['updated_at' => now()]);
            $this->log('check', $row->path, $result['check_status'].' - '.$result['details']);
        }

return back()->with('success', 'Đã kiểm tra '.count($rows).' URL. Đây là kiểm tra kỹ thuật, không phải xác nhận Google đã lập chỉ mục.');
    }

    private function log($action, $path, $message)
    {
        DB::table('seo_index_logs')->insert(['user_id' => auth('admin')->id(), 'action' => $action, 'path' => $path, 'message' => $message, 'created_at' => now(), 'updated_at' => now()]);
    }
}
