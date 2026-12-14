<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CatalogJsonFiles
{
    public function read(Request $request, int $maxKb, int $maxProducts): array
    {
        // Keep compatibility with previously opened single-file forms.
        $legacy = !$request->hasFile('files') && $request->hasFile('file');
        $files = $legacy ? [$request->file('file')] : $request->file('files');
        validator(['files'=>$files], ['files'=>'required|array|min:1|max:20','files.*'=>'required|file|max:'.$maxKb])->validate();
        if (array_sum(array_map(fn($f)=>$f->getSize(),$files))>20*1024*1024) {
            throw ValidationException::withMessages(['files'=>'Tổng dung lượng JSON không được vượt quá 20 MB.']);
        }
        $result=[];
        foreach ($files as $i=>$file) {
            $label=$file->getClientOriginalName();
            try {
                $data=json_decode(ltrim(file_get_contents($file->getRealPath()), "\xEF\xBB\xBF"),true,64,JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                throw ValidationException::withMessages([($legacy ? 'file' : 'files.'.$i)=>$label.': JSON không hợp lệ.']);
            }
            validator(['payload'=>$data],[
                'payload'=>'required|array','payload.products'=>'required|array|min:1|max:'.$maxProducts,
                'payload.products.*.internal.source_url'=>'required|url',
            ])->validate();
            $result[]=$data;
        }
        return $result;
    }
}
