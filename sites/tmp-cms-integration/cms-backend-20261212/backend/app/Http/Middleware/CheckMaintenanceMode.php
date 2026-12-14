<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $maintenanceMode = DB::table('sgo_config')
            ->value('maintenance_mode');

        if ($maintenanceMode && !$request->is('admin','admin/*','backend/*','auth/*','build/*','storage/*','api/v1/site-status','sanctum/*','api/v1/payments/payos/webhook')) {
            return app(\Illuminate\Pipeline\Pipeline::class)->send($request)->through([
                \App\Http\Middleware\EncryptCookies::class,
                \Illuminate\Session\Middleware\StartSession::class,
            ])->then(function($request)use($next){
                $user=auth('admin')->user();
                if($user && (int)$user->role_id===1 && $user->is_active) return $next($request)->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow');
            if ($request->is('api/*')) return response()->json(['error'=>['code'=>'MAINTENANCE','message'=>'Website đang bảo trì, vui lòng quay lại sau.']],503)->header('Retry-After','300')->header('Cache-Control','no-store');
            return response()->view('maintenance',[],503)->header('Retry-After','300')->header('Cache-Control','no-store')->header('X-Robots-Tag','noindex, nofollow');
            });
        }

        return $next($request);
    }
}
