<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiIdempotency
{
    public function handle(Request $request, Closure $next)
    {
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && preg_match('/^[a-zA-Z0-9._:-]{8,128}$/D', $key), 422, 'Idempotency-Key là bắt buộc (8–128 ký tự).');
        if (! $request->session()->has('api_client_id')) {
            $request->session()->put('api_client_id', bin2hex(random_bytes(32)));
        }
        $scope = hash('sha256', ($request->user()?->id ?? $request->session()->get('api_client_id')).'|'.$request->path());
        // A renewed preview token is transport validation, not a different order.
        $payload=$request->is('api/v1/orders') ? $request->except('preview_token') : $request->all();
        $hash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));

        return DB::transaction(function () use ($scope, $key, $hash, $request, $next) {
            DB::table('api_idempotency')->insertOrIgnore(['scope' => $scope, 'key' => $key, 'payload_hash' => $hash, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('api_idempotency')->where(compact('scope', 'key'))->lockForUpdate()->first();
            abort_unless(hash_equals($row->payload_hash, $hash), 409, 'Khóa gửi trùng đã được dùng cho nội dung khác.');
            if ($row->response !== null) {
                return response()->json(json_decode($row->response, true), $row->http_status);
            }
            $response = $next($request);
            if ($response->isSuccessful()) {
                DB::table('api_idempotency')->where('id', $row->id)->update(['response' => $response->getContent(), 'http_status' => $response->getStatusCode(), 'updated_at' => now()]);
            }

            return $response;
        });
    }
}
