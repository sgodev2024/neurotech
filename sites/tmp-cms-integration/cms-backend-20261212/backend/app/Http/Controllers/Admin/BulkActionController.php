<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use League\CommonMark\CommonMarkConverter;

class BulkActionController extends Controller
{

    protected $apiKey;
    protected $url;

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY');
        $this->url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash-latest:generateContent?key={$this->apiKey}";
    }

    public function deleteItems(Request $request)
    {
        $validatedData = $request->validate([
            'model' => 'required|string',
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'required',
            'column' => 'sometimes|in:id,keywords',
        ]);

        $modelClass = 'App\\Models\\' . $validatedData['model'];

        // Kiểm tra xem class có tồn tại hay không
        if (!class_exists($modelClass)) {
            return response()->json(['message' => 'Model không hợp lệ.'], 400);
        }

        try {
            // Thực hiện xóa các bản ghi dựa trên ID
            \Illuminate\Support\Facades\DB::transaction(function () use ($modelClass, $request, $validatedData) {
                $items = $modelClass::whereIn($request->input('column', 'id'), $validatedData['ids'])->lockForUpdate()->get();
                foreach ($items as $item) $item->delete();
            });

            return response()->json(['message' => 'Xóa thành công!'], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['message' => 'Không thể xóa dữ liệu đang được sử dụng. Vui lòng kiểm tra liên kết trước khi xóa.'], 500);
        }
    }

    public function changeOrder(Request $request)
    {
        $order = $request->input('order');
        $model = 'App\\Models\\' . $request->input('model'); // Tạo namespace model

        if (!class_exists($model)) {
            return response()->json(['error' => 'Model không tồn tại'], 400);
        }

        foreach ($order as $index => $id) {
            $model::where('id', $id)->update(['location' => $index + 1]);
        }

        Cache::forget('home_data');
        Cache::forget('categories');

        return response()->json(['status' => 'success']);
    }

    public function generatePrompt($prompt)
    {
        if (!$prompt) {
            return response()->json(["error" => "Prompt không được để trống!"], 400);
        }

        $response = Http::post($this->url, [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ]
        ]);

        if ($response->failed()) {
            return response()->json(["error" => "Lỗi khi gọi API Gemini!", "details" => $response->body()], $response->status());
        }

        $data = $response->json();

        // Kiểm tra dữ liệu trả về
        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            return response()->json(["error" => "Không có kết quả từ API!"], 200);
        }

        // Lấy nội dung Markdown từ Gemini
        $markdownText = $data['candidates'][0]['content']['parts'][0]['text'];

        // Chuyển Markdown thành HTML
        $converter = new CommonMarkConverter();
        $htmlContent = $converter->convert($markdownText)->getContent(); // Fix lỗi trả về object

        if (request()->ajax()) {
            return response()->json([
                "html" => $htmlContent // Trả về HTML đúng
            ]);
        }

        return $htmlContent;
    }

    public function askGemini(Request $request)
    {
        return $this->generatePrompt($request->prompt);
    }
}
