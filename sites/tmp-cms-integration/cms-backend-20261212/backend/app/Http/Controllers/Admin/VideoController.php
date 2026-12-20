<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class VideoController extends Controller {
 private function findVideo(string $id){$video=DB::table('storefront_content')->where('type','video')->where('id',$id)->first();abort_unless($video,404);return $video;}
 public function index(){return view('backend.videos.index',['videos'=>DB::table('storefront_content')->where('type','video')->orderByDesc('updated_at')->paginate(15)]);}
 public function create(){return view('backend.videos.form',['video'=>null]);}
 public function edit(string $id){return view('backend.videos.form',['video'=>$this->findVideo($id)]);}
 public function save(Request $r,?string $id=null){
  $old=$id?$this->findVideo($id):null;
  $v=$r->validate(['title'=>'required|string|max:200','video_url'=>'required|url|max:255','summary'=>'nullable|string|max:2000','image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:2048','status'=>'required|in:draft,published']);
  $url=parse_url($v['video_url']);$host=strtolower($url['host']??'');$path=$url['path']??'';parse_str($url['query']??'', $query);
  $key=$host==='youtu.be'?trim($path,'/'): (in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true)?($query['v']??preg_replace('~^/(?:embed|shorts)/~','',$path)):'');
  if(!preg_match('/^[a-zA-Z0-9_-]{11}$/D',$key))throw \Illuminate\Validation\ValidationException::withMessages(['video_url'=>'Vui lòng nhập liên kết video YouTube hợp lệ.']);
  $data=['type'=>'video','title'=>$v['title'],'slug'=>$old?->slug??('video-'.Str::uuid()),'video_url'=>'https://www.youtube.com/embed/'.$key,'body'=>'','summary'=>$v['summary']??'','status'=>$v['status'],'updated_at'=>now()];
  $data['image']=$r->hasFile('image')?showImage(saveImage($r,'image','marketing_videos')):($old?->image?:'https://i.ytimg.com/vi/'.$key.'/hqdefault.jpg');
  if($id)DB::table('storefront_content')->where('type','video')->where('id',$id)->update($data);else DB::table('storefront_content')->insert($data+['id'=>(string)Str::uuid(),'created_at'=>now()]);
  return redirect()->route('admin.marketing.videos.index')->with('success','Đã lưu video.');
 }
 public function destroy(string $id){DB::table('storefront_content')->where('type','video')->where('id',$id)->delete();return back()->with('success','Đã xóa video.');}
}
