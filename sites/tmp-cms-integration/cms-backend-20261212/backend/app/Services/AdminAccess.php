<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class AdminAccess
{
    public const MODULES = [
        'seo' => 'SEO & lập chỉ mục', 'dashboard' => 'Tổng quan & doanh thu', 'products' => 'Sản phẩm', 'categories' => 'Danh mục & thuộc tính',
        'brands' => 'Thương hiệu', 'catalog' => 'Nhập & duyệt sản phẩm', 'orders' => 'Đơn hàng & yêu cầu báo giá',
        'news' => 'Bài viết', 'pages' => 'Trang', 'promotions' => 'Chương trình ưu đãi', 'marketing' => 'Marketing',
        'contacts' => 'Liên hệ', 'settings' => 'Cấu hình chung', 'users' => 'Người dùng', 'roles' => 'Phân quyền',
    ];

    public static function isOwner(?User $user): bool
    {
        return $user && (int) $user->role_id === 1 && $user->is_active && $user->access_role_id === null;
    }

    public static function allows(?User $user, string $module, bool $write = false): bool
    {
        if (! $user || (int) $user->role_id !== 1 || ! $user->is_active) {
            return false;
        }
        if (self::isOwner($user)) {
            return true;
        }
        $permissions = $user->accessRole?->permissions ?? [];

        return in_array($module.'.manage', $permissions, true) || (! $write && in_array($module.'.view', $permissions, true));
    }

    public static function moduleFor(string $controller): ?string
    {
        return match (class_basename($controller)) {
            'SeoIndexController' => 'seo', 'DashboardController' => 'dashboard', 'ProductController','ProductPublicationController' => 'products',
            'CategoryController','AttributeController','AttributeValueController','OriginController','FuelController' => 'categories',
            'BrandController' => 'brands', 'CatalogReviewController','CatalogCategoryMappingController','CatalogCollectionController' => 'catalog',
            'OrderController','QuoteRequestController' => 'orders','NewsController' => 'news','PageController' => 'pages',
            'PromotionController','PromotionProgramController' => 'promotions','HistorySearchController','VideoController' => 'marketing',
            'ContactRequestController' => 'contacts','ContactChannelController','ConfigController','WebsiteStatusController','HomeController' => 'settings',
            'AdminUserController' => 'users','AdminRoleController' => 'roles', default => null,
        };
    }

    public static function authorizeRequest(Request $request, User $user): void
    {
        if ($request->routeIs('admin.access-home')) {
            return;
        }
        if ($request->routeIs('ckeditor.upload', 'filemanager.browse')) {
            $write = $request->routeIs('ckeditor.upload');
            foreach (['products', 'news', 'pages', 'settings', 'catalog', 'brands'] as $module) {
                if (self::allows($user, $module, $write)) {
                    return;
                }
            }
            abort(403, 'Bạn chưa được cấp quyền sử dụng thư viện ảnh.');
        }
        $controller = $request->route()->getControllerClass();
        if (class_basename($controller ?? '') === 'UserController') {
            abort_unless(! $request->route('id') || (int) $request->route('id') === $user->id, 403);

            return;
        }
        if (class_basename($controller ?? '') === 'AuthController') {
            return;
        }
        if (class_basename($controller ?? '') === 'BulkActionController') {
            if ($request->route()->getActionMethod() === 'askGemini') {
                abort_unless(self::allows($user, 'news', true), 403);

                return;
            }
            $module = match ($request->input('model')) {
                'SgoProduct' => 'products','SgoCategory','Attribute','AttributeValue','SgoOrigin','SgoFuel' => 'categories',
                'Brand' => 'brands','SgoNews' => 'news','Page' => 'pages','SgoPromotion' => 'promotions','HistorySearch' => 'marketing','configFilter' => 'settings','ContactRequest' => 'contacts',default => null,
            };
            abort_unless($module && self::allows($user, $module, true), 403, 'Không có quyền thực hiện hành động này.');

            return;
        }
        $module = self::moduleFor($controller ?? '');
        // A legacy endpoint changes payment state using GET; treat it as a write.
        $write = ! $request->isMethodSafe() || $request->route()->getActionMethod() === 'confirmPayment';
        abort_unless($module && self::allows($user,$module,$write), 403, 'Bạn chưa được cấp quyền truy cập chức năng này.');
    }
}
