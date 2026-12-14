<?php

namespace App\Providers;

use App\Models\SgoCategory;
use App\Models\SgoConfig;
use App\Models\SgoOrder;
use App\Models\SgoProduct;
use App\Models\TransactionHistory;
use App\Models\ContactRequest;
use App\Models\PromotionProgram;
use App\Services\BrandPromotionService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use App\Models\SgoContactChannel;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\CatalogPricingContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(function ($user, $token) {
            return rtrim(config('app.frontend_url'), '/').'/tai-khoan?mode=reset&'.http_build_query(['token'=>$token,'email'=>$user->email]);
        });
        if (app()->environment(['local', 'production']) && config('app.url')) {
            \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
            if (str_starts_with(config('app.url'), 'https://')) \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            $settings = Cache::remember('site_settings', now()->addMinutes(30), function () {
                return SgoConfig::query()->firstOrCreate([], [
                    'company_name' => config('app.name', 'Huong Chat VN'),
                    'address' => 'Viet Nam',
                    'phone' => '0900000000',
                    'email' => 'admin@example.com',
                    'title_seo' => config('app.name', 'Huong Chat VN'),
                    'description_seo' => 'Website Huong Chat VN',
                    'keywords_seo' => 'huong chat vn',
                    'link_youtube' => null,
                    'maintenance_mode' => false,
                ]);
            });

            $view->with('settings', $settings);
        });



        View::composer('backend.layouts.partials.navbar', function ($view) {
            $groupedOrders  = SgoOrder::query()
                ->with('user')
                ->latest()
                ->limit(20)
                ->get()
                ->groupBy(function ($order) {
                    $createdDate = Carbon::parse($order->created_at);
                    $now = Carbon::now();

                    if ($createdDate->isToday()) {
                        return 'Hôm nay';
                    } elseif ($createdDate->isYesterday()) {
                        return '1 ngày trước';
                    } elseif ($createdDate->diffInDays($now) <= 7) {
                        return $createdDate->diffInDays($now) . ' ngày trước';
                    } elseif ($createdDate->diffInWeeks($now) <= 4) {
                        return $createdDate->diffInWeeks($now) . ' tuần trước';
                    } elseif ($createdDate->diffInYears($now) < 1) {
                        return $createdDate->diffInMonths($now) . ' tháng trước';
                    } else {
                        return $createdDate->diffInYears($now) . ' năm trước';
                    }
                });

            $todayOrdersCount = $groupedOrders->get('Hôm nay') ? $groupedOrders->get('Hôm nay')->count() : 0;

            $ransferHistory = TransactionHistory::query()->latest()->limit(20)->get();

            $contactRequests = ContactRequest::where('is_read', 0)
                ->latest()
                ->take(5)
                ->get();

            $view->with([
                'groupedOrders' => $groupedOrders,
                'todayOrdersCount' => $todayOrdersCount,
                'ransferHistory' => $ransferHistory,
                'contactRequests' => $contactRequests
            ]);
        });
    }
}
