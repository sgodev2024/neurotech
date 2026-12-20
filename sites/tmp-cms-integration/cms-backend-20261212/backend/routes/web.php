<?php

use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\AttributeValueController;
use App\Http\Controllers\Admin\BulkActionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\CatalogReviewController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\Auth\AuthController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ConfigController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FuelController;
use App\Http\Controllers\Admin\HistorySearchController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\OriginController;
use App\Http\Controllers\Admin\PromotionController;
use App\Models\SgoFuel;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ContactChannelController;
use App\Http\Controllers\Admin\ContactRequestController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PromotionProgramController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/






Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('maintenance-access', function (\App\Services\WebsiteAvailability $site) {
        $user=auth('admin')->user();
        return response()->json(['data'=>$site->status()+['adminAccess'=>(bool)($user && (int)$user->role_id===1 && $user->is_active)]])->header('Cache-Control','private, no-store')->header('Vary','Cookie');
    });
    Route::get('detail/{id}', [UserController::class, 'getUserInfor'])->name('getUserInfor')->middleware('admin.auth');
    Route::post('update/{id}', [UserController::class, 'updateUserInfor'])->name('updateUserInfor')->middleware('admin.auth');
    Route::post('change-password', [UserController::class, 'changePassword'])->name('changePassword')->middleware('admin.auth');
    route::middleware('admin.guest')->group(function () {
        route::get('login', [AuthController::class, 'login'])->name('login');
        route::post('login', [AuthController::class, 'authenticate']);
    });

    route::middleware('admin.auth')->group(function () {
        Route::get('workspace', function(\Illuminate\Http\Request $request){
            foreach(['dashboard'=>'admin.dashboard','products'=>'admin.product.index','catalog'=>'admin.catalog-review.index','orders'=>'admin.order.index','news'=>'admin.news.index','pages'=>'admin.page.index','brands'=>'admin.brands.index','categories'=>'admin.category.index','promotions'=>'admin.promotion.index','marketing'=>'admin.marketing.history-search','contacts'=>'admin.contact.index','settings'=>'admin.config.index','users'=>'admin.access-users.index','roles'=>'admin.access-roles.index'] as $module=>$route){
                if(\App\Services\AdminAccess::allows($request->user('admin'),$module))return redirect()->route($route);
            }
            return response()->view('backend.access.no-access');
        })->name('access-home');
        Route::resource('config/users', \App\Http\Controllers\Admin\AdminUserController::class)->parameters(['users'=>'user'])->names('access-users')->except('show');
        Route::resource('config/roles', \App\Http\Controllers\Admin\AdminRoleController::class)->parameters(['roles'=>'role'])->names('access-roles')->except('show');


        Route::prefix('quote-requests')->name('quote-requests.')->controller(\App\Http\Controllers\Admin\QuoteRequestController::class)->group(function(){
            Route::get('','index')->name('index');
            Route::get('{quoteRequest}','show')->whereUuid('quoteRequest')->name('show');
            Route::put('{quoteRequest}','update')->whereUuid('quoteRequest')->name('update');
            Route::get('{quoteRequest}/pdf','pdf')->whereUuid('quoteRequest')->name('pdf');
        });
        Route::prefix('catalog-category-mappings')->name('catalog-category-mappings.')->controller(\App\Http\Controllers\Admin\CatalogCategoryMappingController::class)->group(function(){
            Route::get('','index')->name('index');Route::post('','save')->name('save');Route::post('apply','apply')->name('apply');
        });
        Route::prefix('catalog-review')->name('catalog-review.')->controller(CatalogReviewController::class)->group(function () {
            Route::get('', 'index')->name('index');
            Route::post('', 'store')->name('store');
            Route::post('bulk', 'bulk')->name('bulk');
            Route::post('receive-url', 'receiveUrl')->middleware('throttle:6,1')->name('receive-url');
            Route::get('batches/{batch}/export', 'export')->name('export');
            Route::get('{draft}', 'edit')->name('edit');
            Route::post('{draft}', 'update')->name('update');
            Route::post('{draft}/approve', 'approve')->name('approve');
            Route::get('{draft}/preview', 'preview')->name('preview');
            Route::get('{draft}/image', 'image')->name('image');
            Route::post('{draft}/source-image', 'sourceImage')->middleware('throttle:10,1')->name('source-image');
        });
        Route::prefix('catalog-collections')->name('catalog-collections.')->controller(\App\Http\Controllers\Admin\CatalogCollectionController::class)->group(function(){
            Route::get('','index')->name('index');Route::post('','store')->name('store');Route::get('{run}','show')->name('show');Route::post('{run}/retry','retry')->name('retry');Route::post('{run}/bulk','bulk')->name('bulk');
        });

        // Route::get('/', function () {
        //     $title = ' Dashboard';
        //     return view('backend.dashboard', compact('title'));
        // })->name('dashboard');
        Route::prefix('seo/indexing')->name('seo.indexing.')->controller(\App\Http\Controllers\Admin\SeoIndexController::class)->group(function(){
            Route::get('', 'index')->name('index');
            Route::post('sync', 'sync')->name('sync');
            Route::post('check', 'check')->middleware('throttle:10,1')->name('check');
        });
        route::get('/', [DashboardController::class, 'getRevenueChart'])->name('dashboard');

        route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::prefix('category')->name('category.')->group(function () {
            Route::get('', [CategoryController::class, 'index'])->name('index');
            Route::get('create', [CategoryController::class, 'create'])->name('create');
            Route::post('create', [CategoryController::class, 'store'])->name('store');
            Route::get('edit/{id}', [CategoryController::class, 'edit'])->name('edit');
            Route::post('edit/{id}', [CategoryController::class, 'update'])->name('update');
            Route::post('delete/{id}', [CategoryController::class, 'delete'])->name('delete');
        });

        Route::prefix('product')->name('product.')->group(function () {
            Route::post('bulk-publication', [\App\Http\Controllers\Admin\ProductPublicationController::class, 'bulk'])->name('bulk-publication');
            Route::post('{product}/featured', [\App\Http\Controllers\Admin\ProductPublicationController::class, 'featured'])->name('featured');
            Route::post('{product}/publication', [\App\Http\Controllers\Admin\ProductPublicationController::class, 'update'])->name('publication');
            Route::get('{product}/preview', [\App\Http\Controllers\Admin\ProductPublicationController::class, 'preview'])->name('preview');
            Route::get('categories', [ProductController::class, 'getCategories'])->name('categories.index');
            Route::get('attributes', [ProductController::class, 'getAttributes'])->name('attributes.index');
            Route::get('attributes/{id}/values', [ProductController::class, 'getValues'])->name('attributes.values');
            Route::get('', [ProductController::class, 'index'])->name('index');
            Route::get('add', [ProductController::class, 'add'])->name('add');
            Route::post('store', [ProductController::class, 'store'])->name('store');
            Route::get('detail/{id}', [ProductController::class, 'edit'])->name('detail');
            Route::post('update/{id}', [ProductController::class, 'update'])->name('update');
            Route::delete('delete/{id}', [ProductController::class, 'delete'])->name('delete');
            route::post('change-select', [ProductController::class, 'changeSelect'])->name('changeSelect');
            route::post('update-price/{id}', [ProductController::class, 'handleChangePrice'])->name('handle-change-price');
            route::post('import-data', [ProductController::class, 'importData'])->name('import-data');
            route::post('modify-product', [ProductController::class, 'modifyProduct'])->name('modify-product');
            Route::post('{id}/sort-images', [ProductController::class, 'sortImages'])->name('sort-images');
            Route::delete('delete-image/{id}', [ProductController::class, 'deleteImageAjax'])->name('delete-image');
        });

        Route::prefix('marketing/videos')->name('marketing.videos.')->controller(\App\Http\Controllers\Admin\VideoController::class)->group(function(){Route::get('', 'index')->name('index');Route::get('create','create')->name('create');Route::get('{id}/edit','edit')->name('edit');Route::post('','save')->name('store');Route::post('{id}','save')->name('update');Route::delete('{id}','destroy')->name('destroy');});
        route::prefix('marketing')->name('marketing.')->controller(HistorySearchController::class)->group(function () {
            route::get('history-search', 'index')->name('history-search');
        });

        // Route::prefix('order')->name('order.')->group(function () {
        //     Route::get('', [OrderController::class, 'index'])->name('index');
        //     Route::get('detail/{id}', [OrderController::class, 'detail'])->name('detail');
        //     Route::post('updateStatus', [OrderController::class, 'updateOrderStatus'])->name('updateOrderStatus');
        //     Route::post('export-pdf', [OrderController::class, 'exportPDF'])->name('exportPDF');
        //     route::post('change-status', )
        // });

        Route::prefix('order')->name('order.')->controller(OrderController::class)->group(function () {
            Route::get('',  'index')->name('index');
            Route::get('detail/{id}',  'detail')->name('detail');
            Route::delete('{id}', 'destroy')->name('destroy');
            Route::post('{id}/shipping-fee','confirmShipping')->name('shipping-fee');
            Route::post('updateStatus',  'updateOrderStatus')->name('updateOrderStatus');
            Route::post('export-pdf',  'exportPDF')->name('exportPDF');
            route::post('change-status', 'changeOrderStatus')->name('change-order-status');
            route::post('cancel-order/{id}', 'cancelOrder')->name('cancel-order');
            route::get('confirm-payment/{id}', 'confirmPayment')->name('confirm-payment');
            route::get('ransfer-history', 'transferHistory')->name('transfer-history');
        });
    });
    Route::middleware('admin.auth')->group(function () {
        // Attribute Route
        route::resource('attributes', AttributeController::class);

        // Brand Route
        route::resource('brands', BrandController::class);

        // Attribute Value Route
        route::resource('attribute-values', AttributeValueController::class);

        Route::post('/delete-items', [BulkActionController::class, 'deleteItems'])->name('delete.items');
        Route::post('/change-order', [BulkActionController::class, 'changeOrder'])->name('changeOrder');
        Route::post('/gemini/ask', [BulkActionController::class, 'askGemini'])->name('gemini.ask');


        Route::prefix('origin')->name('origin.')->group(function () {
            Route::get('', [OriginController::class, 'index'])->name('index');
            Route::get('create', [OriginController::class, 'create'])->name('create');
            Route::post('store', [OriginController::class, 'store'])->name('store');
            Route::get('edit/{id}', [OriginController::class, 'edit'])->name('edit');
            Route::PUT('edit/{id}', [OriginController::class, 'update'])->name('update');
            Route::delete('delete/{id}', [OriginController::class, 'delete'])->name('delete');
        });

        Route::prefix('promotion')->name('promotion.')->group(function () {
            Route::get('', [PromotionController::class, 'index'])->name('index');
            Route::get('create', [PromotionController::class, 'create'])->name('create');
            Route::post('store', [PromotionController::class, 'store'])->name('store');
            Route::get('edit/{id}', [PromotionController::class, 'edit'])->name('edit');
            Route::post('edit/{id}', [PromotionController::class, 'update'])->name('update');
            Route::post('delete/{id}', [PromotionController::class, 'delete'])->name('delete');
        });

        Route::get('monthly-sales', [PromotionProgramController::class, 'monthlyIndex'])->name('monthly-sales.index');

        Route::prefix('promotion-programs')->name('promotion-programs.')->controller(PromotionProgramController::class)->group(function () {
            Route::get('', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('store', 'store')->name('store');
            Route::get('edit/{id}', 'edit')->name('edit');
            Route::post('update/{id}', 'update')->name('update');
            Route::post('delete/{id}', 'destroy')->name('destroy');
            Route::patch('toggle-status/{id}', 'toggleStatus')->name('toggle-status');
            Route::get('{id}/products', 'products')->name('products');
            Route::post('{id}/products/add', 'addProducts')->name('products.add');
            Route::post('{id}/products/discount/{productId}', 'updateProductDiscount')->name('products.update-discount');
            Route::post('{id}/products/remove/{productId}', 'removeProduct')->name('products.remove');
        });

        Route::prefix('brand-promotions')->name('brand-promotions.')->controller(PromotionProgramController::class)->group(function () {
            Route::get('', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('store', 'store')->name('store');
            Route::get('edit/{id}', 'edit')->name('edit');
            Route::post('update/{id}', 'update')->name('update');
            Route::post('delete/{id}', 'destroy')->name('destroy');
            Route::patch('toggle-status/{id}', 'toggleStatus')->name('toggle-status');
            Route::get('{id}/products', 'products')->name('products');
            Route::post('{id}/products/add', 'addProducts')->name('products.add');
            Route::post('{id}/products/discount/{productId}', 'updateProductDiscount')->name('products.update-discount');
            Route::post('{id}/products/remove/{productId}', 'removeProduct')->name('products.remove');
        });

        Route::prefix('news')->name('news.')->group(function () {
            Route::get('', [NewsController::class, 'index'])->name('index');
            Route::get('create', [NewsController::class, 'create'])->name('create');
            Route::post('store', [NewsController::class, 'store'])->name('store');
            Route::get('edit/{id}', [NewsController::class, 'edit'])->name('edit');
            Route::post('edit/{id}', [NewsController::class, 'update'])->name('update');
            Route::post('delete/{id}', [NewsController::class, 'delete'])->name('delete');
        });
        Route::prefix('home')->name('home.')->group(function () {
            Route::get('', [HomeController::class, 'index'])->name('index');
            Route::get('create', [HomeController::class, 'create'])->name('create');
            Route::post('store', [HomeController::class, 'store'])->name('store');
            Route::get('edit/{id}', [HomeController::class, 'edit'])->name('edit');
            Route::post('edit/{id}', [HomeController::class, 'update'])->name('update');
            Route::post('delete/{id}', [HomeController::class, 'delete'])->name('delete');
        });

        Route::prefix('config')->name('config.')->group(function () {
            Route::post('initialize-payments',[ConfigController::class,'initializePayments'])->name('initialize-payments');
            Route::get('website-status', [\App\Http\Controllers\Admin\WebsiteStatusController::class,'edit'])->name('website-status');
            Route::post('website-status', [\App\Http\Controllers\Admin\WebsiteStatusController::class,'update'])->name('website-status.update');
            Route::get('config-support', [ConfigController::class, 'configSupport'])->name('config-support');
            Route::get('', [ConfigController::class, 'index'])->name('index');
            Route::post('update', [ConfigController::class, 'update'])->name('update');
            Route::post('update-support', [ConfigController::class, 'updateSupport'])->name('update-support');
            Route::get('footer', [ConfigController::class, 'configFooter'])->name('footer');
            Route::post('footer', [ConfigController::class, 'updateFooter'])->name('update-footer');
            route::get('config-payment/{id?}', [ConfigController::class, 'configPayment'])->name('config-payment');
            route::post('config-payment', [ConfigController::class, 'configPaymentPost']);
            route::put('config-payment', [ConfigController::class, 'handleChangePublishPayment'])->name('handle-change-publish-payment');
            Route::post('partner-banners', [ConfigController::class, 'saveHealthBanner'])->name('partner-banners.save');
            Route::delete('partner-banners/{id}', [ConfigController::class, 'deleteHealthBanner'])->name('partner-banners.delete');
            Route::post('health-banners',[ConfigController::class,'saveHealthBanner'])->name('health-banners.save');
            Route::delete('health-banners/{id}',[ConfigController::class,'deleteHealthBanner'])->name('health-banners.delete');
            route::get('config-slider', [ConfigController::class, 'configSlider'])->name('config-slider');
            route::post('config-slider', [ConfigController::class, 'handleSubmitSlider'])->name('handle-submit-slider');
            route::get('config-filter', [ConfigController::class, 'configFilter'])->name('config-filter');
            route::post('config-filter', [ConfigController::class, 'handleSubmitFilter']);
            route::post('config-filter-update/{id}', [ConfigController::class, 'handleSubmitChangeFilter'])->name('config-filter-update');
            route::post('config-transfer-payment', [ConfigController::class, 'configTransferPayment'])->name('config-transfer-payment');
            Route::get('smtp', [ConfigController::class, 'configSmtp'])->name('smtp');
            Route::post('smtp', [ConfigController::class, 'updateSmtp'])->name('update-smtp');
            Route::post('smtp/test', [ConfigController::class, 'testSmtp'])->middleware('throttle:3,1')->name('test-smtp');
        });

        Route::prefix('fuel')->name('fuel.')->group(function () {
            Route::get('', [FuelController::class, 'index'])->name('index');
            Route::get('create', [FuelController::class, 'create'])->name('create');
            Route::post('store', [FuelController::class, 'store'])->name('store');
            Route::get('edit/{id}', [FuelController::class, 'edit'])->name('edit');
            Route::PUT('edit/{id}', [FuelController::class, 'update'])->name('update');
            Route::delete('delete/{id}', [FuelController::class, 'delete'])->name('delete');
        });

        Route::prefix('contact-channels')
            ->name('contact-channels.')
            ->group(function () {
                Route::get('/', [ContactChannelController::class, 'index'])->name('index');

                Route::post('/', [ContactChannelController::class, 'store'])->name('store');

                Route::put('/{contactChannel}', [
                    ContactChannelController::class,
                    'update'
                ])->name('update');

                Route::delete('/{contactChannel}', [
                    ContactChannelController::class,
                    'destroy'
                ])->name('destroy');

                Route::post('/update-visibility', [
                    ContactChannelController::class,
                    'updateVisibility'
                ])->name('update-visibility');
            });

        Route::prefix('contacts')
            ->name('contact.')
            ->group(function () {

                Route::get('/', [ContactRequestController::class, 'index'])
                    ->name('index');

                Route::get('/{contact}', [ContactRequestController::class, 'show'])
                    ->name('show');

                Route::delete('/{contact}', [ContactRequestController::class, 'destroy'])
                    ->name('destroy');
            });
        Route::prefix('pages')
            ->name('page.')
            ->group(function () {

                Route::get('/', [PageController::class, 'index'])->name('index');

                Route::get('/create', [PageController::class, 'create'])->name('create');

                Route::post('/', [PageController::class, 'store'])->name('store');

                Route::get('/{page}/edit', [PageController::class, 'edit'])->name('edit');

                Route::put('/{page}', [PageController::class, 'update'])->name('update');

                Route::delete('/{page}', [PageController::class, 'destroy'])->name('destroy');

                Route::patch('/{page}/toggle-status', [PageController::class, 'toggleStatus'])
                    ->name('toggle-status');
            });
    });
});




Route::post('upload', function (Request $request) {
    if ($request->hasFile('upload')) {
        $image = $request->file('upload');
        $filename = time() . uniqid() . '.' . $image->getClientOriginalExtension();
        Storage::disk('public')->put('images' . '/' . $filename, file_get_contents($image->getPathName()));
        $path = 'images' . '/' . $filename;
        $url = Storage::url($path);
        $CKEditorFuncNum = $request->input('CKEditorFuncNum');
        $msg = 'Image uploaded successfully';

        return "<script>window.parent.CKEDITOR.tools.callFunction($CKEditorFuncNum, '$url', '$msg');</script>";
    }
})->middleware('admin.auth')->name('ckeditor.upload');



route::get('filemanager-browse', function () {

    $paths = glob(public_path('storage/images/*'));

    $fileName = [];

    foreach ($paths as $path) {
        $fileName[] = basename($path);
    }
    return view('browser-server', compact('fileName'));
})->middleware('admin.auth')->name('filemanager.browse');

Route::get('/seo-sitemap.xml', fn(\App\Services\SeoUrlInventory $inventory)=>$inventory->sitemap());
