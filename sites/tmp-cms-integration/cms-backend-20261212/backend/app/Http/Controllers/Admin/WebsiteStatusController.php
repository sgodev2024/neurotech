<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\SgoConfig;
use Illuminate\Http\Request;
class WebsiteStatusController extends Controller {
    public function __construct() {
        $this->middleware(function($request,$next){abort_unless((int)auth('admin')->user()?->role_id===1 && auth('admin')->user()?->is_active,403);return $next($request);});
    }
    public function edit() { return view('backend.config.website-status',['config'=>SgoConfig::first()]); }
    public function update(Request $request) {
        $values=$request->validate(['maintenance_mode'=>'required|boolean','search_indexing_enabled'=>'required|boolean']);
        $row=SgoConfig::firstOrCreate([],['company_name'=>'An Vinh']);
        $row->update($values);
        return back()->with('success','Đã lưu trạng thái website và quyền lập chỉ mục.');
    }
}
