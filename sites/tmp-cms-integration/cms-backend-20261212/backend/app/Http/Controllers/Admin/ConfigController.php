<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfigRequest;
use App\Models\Attribute;
use App\Models\configFilter;
use App\Models\ConfigPayment;
use App\Models\SgoConfig;
use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Listeners\SendNewOrderAdminEmailNotification;

class ConfigController extends Controller
{
    public function configSupport()
    {
        $config = SgoConfig::first();
        return view('backend.config.support', compact('config'));
    }

    public function configFooter()
    {
        $config = SgoConfig::firstOrCreate([], $this->defaultConfigValues());
        $config->service_sections = $this->mergeServiceSectionDefaults($config->service_sections ?? []);

        return view('backend.config.footer', compact('config'));
    }

    public function index()
    {
        $page = 'Cấu hình';
        $title = "Cấu hình";
        $config = SgoConfig::first();
        return view('backend.config.index', compact('config', 'page', 'title'));
    }

    public function update(ConfigRequest $request)
    {
        try {
            
            $credentials = $request->validated();

            if ($request->hasFile('path')) {
                $credentials['path'] = saveImage($request, 'path', 'logo');
            }

            if ($request->hasFile('icon')) {
                $credentials['icon'] = saveImage($request, 'icon', 'icon');
            }

            if ($request->has('maintenance_mode')) $credentials['maintenance_mode'] = $request->boolean('maintenance_mode');

            $config = SgoConfig::firstOrCreate([], $this->defaultConfigValues());
            $config->update($credentials);

            return redirect()->back()->with('success', 'Cấu hình đã được xử lý thành công');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    public function updateSupport(Request $request)
    {
        $credentials = $request->validate(
            [
                'introduct_title' => 'nullable',
                'introduction' => 'nullable',
                'support' => 'nullable|array',
            ],
            __('request.messages')
        );

        $config = SgoConfig::first();

        $config->update($credentials);

        toastr()->success('Thay đổi thành công.');

        return redirect()->back();
    }

    public function updateFooter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'footer_column_1_title' => 'nullable|string|max:255',
            'footer_column_2_title' => 'nullable|string|max:255',
            'footer_column_1_links' => 'nullable|array',
            'footer_column_1_links.*.label' => 'nullable|string|max:255',
            'footer_column_1_links.*.url' => 'nullable|string|max:2048',
            'footer_column_2_links' => 'nullable|array',
            'footer_column_2_links.*.label' => 'nullable|string|max:255',
            'footer_column_2_links.*.url' => 'nullable|string|max:2048',
            'service_sections' => 'required|array|size:6',
            'service_sections.*.name' => 'nullable|string|max:100',
            'service_sections.*.background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'service_sections.*.text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'service_sections.*.link' => 'nullable|string|max:500',
            'service_sections.*.image_url' => 'nullable|url|max:1000',
            'service_sections.*.image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'service_sections.*.old_image' => 'nullable|string|max:1000',
            'service_sections.*.remove_image' => 'nullable|boolean',
        ], __('request.messages'));

        $validator->after(function ($validator) use ($request) {
            foreach (['footer_column_1_links', 'footer_column_2_links'] as $field) {
                foreach ((array) $request->input($field, []) as $index => $link) {
                    $label = trim((string) data_get($link, 'label', ''));
                    $url = trim((string) data_get($link, 'url', ''));

                    if (($label === '' && $url !== '') || ($label !== '' && $url === '')) {
                        $validator->errors()->add(
                            "{$field}.{$index}.url",
                            'Vui lòng nhập đầy đủ tên liên kết và đường dẫn.'
                        );
                    }

                    if ($label !== '' && $url !== '' && !$this->isSafeFooterLinkUrl($url)) {
                        $validator->errors()->add(
                            "{$field}.{$index}.url",
                            'Đường dẫn liên kết phải bắt đầu bằng /, #, http:// hoặc https://.'
                        );
                    }
                }
            }

            foreach ((array) $request->input('service_sections', []) as $index => $service) {
                $link = trim((string) data_get($service, 'link', ''));
                $imageUrl = trim((string) data_get($service, 'image_url', ''));

                if ($link !== '' && !$this->isSafeConfigLinkUrl($link)) {
                    $validator->errors()->add(
                        "service_sections.{$index}.link",
                        'Đường dẫn dịch vụ phải bắt đầu bằng /, #, http:// hoặc https://.'
                    );
                }

                if ($imageUrl !== '' && !$this->isHttpUrl($imageUrl)) {
                    $validator->errors()->add(
                        "service_sections.{$index}.image_url",
                        'Đường dẫn ảnh phải bắt đầu bằng http:// hoặc https://.'
                    );
                }
            }
        });

        $credentials = $validator->validate();
        $uploadedServiceImages = [];
        $pendingDeleteImages = [];

        try {
            DB::transaction(function () use ($request, $credentials, &$uploadedServiceImages, &$pendingDeleteImages) {
                $updateData = $credentials;

                if ($request->has('footer_column_1_links')) {
                    $updateData['footer_column_1_links'] = $this->normalizeFooterLinks($credentials['footer_column_1_links'] ?? []);
                } else {
                    unset($updateData['footer_column_1_links']);
                }

                if ($request->has('footer_column_2_links')) {
                    $updateData['footer_column_2_links'] = $this->normalizeFooterLinks($credentials['footer_column_2_links'] ?? []);
                } else {
                    unset($updateData['footer_column_2_links']);
                }

                $config = SgoConfig::firstOrCreate([], $this->defaultConfigValues());

                if ($request->has('service_sections')) {
                    $updateData['service_sections'] = $this->normalizeServiceSections(
                        $request,
                        $config->service_sections ?? [],
                        $uploadedServiceImages,
                        $pendingDeleteImages
                    );
                } else {
                    unset($updateData['service_sections']);
                }

                $config->update($updateData);
            });

            foreach (array_unique($pendingDeleteImages) as $imagePath) {
                $this->deleteLocalImage($imagePath);
            }

            return redirect()
                ->route('admin.config.footer')
                ->with('success', 'Lưu cấu hình footer thành công.');
        } catch (\Exception $e) {
            foreach (array_unique($uploadedServiceImages) as $imagePath) {
                $this->deleteLocalImage($imagePath);
            }

            Log::error('Lưu cấu hình footer thất bại', ['message' => $e->getMessage()]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Có lỗi xảy ra khi lưu cấu hình footer. Vui lòng thử lại.');
        }
    }

    public function initializePayments()
    {
        foreach(['cod'=>'Thanh toán khi nhận hàng (COD)','bacs'=>'Chuyển khoản ngân hàng'] as $type=>$name){
            ConfigPayment::firstOrCreate(['type'=>$type],['name'=>$name,'description'=>'','published'=>false]);
        }
        return redirect()->route('admin.config.config-payment')->with('success','Đã khởi tạo phương thức thanh toán. Chọn Chuyển khoản ngân hàng để nhập tài khoản và QR, sau đó bật phương thức.');
    }

    public function configPayment($id = null)
    {
        if ($id) {
            $config = ConfigPayment::query()->whereKey($id)->where('type','bacs')->firstOrFail();
            $banks = \App\Services\BankDirectory::names();

            return view('backend.config.transfer_payment', compact('banks', 'config'));
        }
        $configPayments = ConfigPayment::query()->get();
        return view('backend.config.payment', compact('configPayments'));
    }

    public function configPaymentPost(Request $request, string $id = null)
    {
        $credentials = $request->validate(
            [
                'name' => 'required|unique:config_payments,name,' . $request->id,
                'description' => 'nullable',
                'id' => 'required|exists:config_payments,id',
                'payment_percentage' => 'nullable|numeric',
                'bank_code' => 'nullable|numeric',
                'account_number' => 'nullable|numeric',
            ],
            __('request.messages')
        );
        try {
            $configPayment = ConfigPayment::query()->findOrFail($request->id);

            $credentials['published'] = $request->published ?  true : false;

            $configPayment->update($credentials);

            return response()->json([
                'status' => true,
            ]);
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return response()->json([
                'status' => false,
            ], 500);
        }
    }

    public function configTransferPayment(Request $request)
    {
        $credentials = $request->validate([
            'id' => 'nullable|exists:config_payments,id',
            'name' => 'required|max:100',
            'description' => 'nullable',
            'qr_code' => 'nullable|file|image|mimes:png,jpg,jpeg,webp|max:2048',
            'delete_qr_code' => 'nullable|in:0,1',
            'account_details.account_name' => 'required|array',
            'account_details.account_name.*' => 'required|string|max:255',
            'account_details.account_number' => 'required|array',
            'account_details.account_number.*' => 'required|numeric|digits_between:6,20',
            'account_details.bank_code' => 'required|array',
            'account_details.bank_code.*' => 'required|string|distinct',
        ], [
            'qr_code.file' => 'Tệp tải lên không hợp lệ.',
            'qr_code.image' => 'Tệp tải lên phải là hình ảnh.',
            'qr_code.mimes' => 'Ảnh QR Code phải có định dạng: PNG, JPG, JPEG hoặc WEBP.',
            'qr_code.max' => 'Dung lượng ảnh QR Code không được vượt quá 2MB.',
        ] + __('request.messages'));

        try {
            $configId = $request->input('id', 2);
            $config = ConfigPayment::query()->where('id', $configId)->first()
                ?? ConfigPayment::query()->where('type', 'bacs')->firstOrFail();

            // Xử lý tải lên hoặc xóa QR Code
            if ($request->hasFile('qr_code')) {
                $oldQr = $config->qr_code ?? ($config->account_details['qr_code'] ?? null);
                if ($oldQr) {
                    deleteImage($oldQr);
                }
                $qrPath = saveImage($request, 'qr_code', 'payments');
                $credentials['qr_code'] = $qrPath;
                $credentials['account_details']['qr_code'] = $qrPath;
            } elseif ($request->input('delete_qr_code') == '1') {
                $oldQr = $config->qr_code ?? ($config->account_details['qr_code'] ?? null);
                if ($oldQr) {
                    deleteImage($oldQr);
                }
                $credentials['qr_code'] = null;
                unset($credentials['account_details']['qr_code']);
            } else {
                $existingQr = $config->qr_code ?? ($config->account_details['qr_code'] ?? null);
                if ($existingQr) {
                    $credentials['qr_code'] = $existingQr;
                    $credentials['account_details']['qr_code'] = $existingQr;
                }
            }
            unset($credentials['delete_qr_code']);

            // Đồng bộ account_number và bank_code cột chính theo tài khoản đầu tiên
            if (!empty($credentials['account_details']['account_number'][0])) {
                $credentials['account_number'] = $credentials['account_details']['account_number'][0];
                $credentials['bank_code'] = $credentials['account_details']['bank_code'][0];
            }

            // Đồng bộ description với danh sách tài khoản ngân hàng mới
            $bankList = \App\Services\BankDirectory::names();
            $descLines = [];
            foreach ($credentials['account_details']['account_name'] as $idx => $accName) {
                $accNum = $credentials['account_details']['account_number'][$idx] ?? '';
                $bCode = $credentials['account_details']['bank_code'][$idx] ?? '';
                $bName = $bankList[$bCode] ?? '';
                $descLines[] = trim("{$accName} <br>{$accNum}" . ($bName ? " ({$bName})" : ""));
            }

            // Tự động đồng bộ mô tả nếu mô tả trống hoặc người dùng không nhập mô tả tùy biến khác
            if (empty($credentials['description']) || $credentials['description'] === $config->description) {
                $credentials['description'] = implode('<br><br>', $descLines);
            }

            $config->update($credentials);

            toastr()->success('Lưu thay đổi thành công.');

            return redirect()->route('admin.config.config-payment');
        } catch (\Exception $e) {
            Log::error('Lỗi cập nhật tài khoản thanh toán: ' . $e->getMessage());
            toastr()->error('Cập nhật tài khoản thanh toán thất bại: ' . $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function handleChangePublishPayment(Request $request)
    {

        try {
            $configPayment = ConfigPayment::find($request->id);

            $configPayment->published = !$configPayment->published;

            $configPayment->save();

            return response()->json(['status' => true, 'published' => $configPayment->published]);
        } catch (\Exception $e) {
            Log::error('Đã có lỗi xảy ra', ['message' => $e->getMessage()]);
            return response()->json(['status' => false, 'message' => 'Đã có lỗi xảy ra. Vui lòng thử lại sau!'], 500);
        }
    }

    public function saveHealthBanner(Request $request)
    {
        $topic = $request->routeIs('admin.config.partner-banners.save') ? 'partner' : 'health';
        $v=$request->validate(['id'=>'nullable|string','title'=>'required|string|max:150','link'=>'required|string|max:255','position'=>'required|integer|min:0|max:999','status'=>'required|in:draft,published','image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $link = trim($v['link']);
        $validPath = str_starts_with($link, '/') && !str_starts_with($link, '//');
        $parts = parse_url($link);
        $validUrl = filter_var($link, FILTER_VALIDATE_URL)
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !isset($parts['user']) && !isset($parts['pass']);
        if ((!$validPath && !$validUrl) || preg_match('/[\x00-\x20\x7f]/', $link) || str_contains($link, chr(92))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'link' => 'Nhập đường dẫn bắt đầu bằng / hoặc URL đầy đủ http://, https://.',
            ]);
        }
        if ($validUrl) {
            $siteHost = parse_url(config('app.frontend_url'), PHP_URL_HOST);
            if (strtolower($parts['host']) === strtolower((string) $siteHost)) {
                $link = ($parts['path'] ?? '/')
                    . (isset($parts['query']) ? '?'.$parts['query'] : '')
                    . (isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
            }
        }
        $v['link'] = $link;
        $q=\Illuminate\Support\Facades\DB::table('storefront_content')->where('type','banner')->where('topic',$topic);
        $old=!empty($v['id'])?(clone $q)->where('id',$v['id'])->first():null;
        abort_if(!empty($v['id'])&&!$old,404);
        if(!$old&&!$request->hasFile('image'))throw \Illuminate\Validation\ValidationException::withMessages(['image'=>'Vui lòng chọn ảnh banner.']);
        $data=['title'=>$v['title'],'body'=>$v['link'],'category_index'=>$v['position'],'status'=>$v['status'],'updated_at'=>now()];
        if($request->hasFile('image'))$data['image']=showImage(saveImage($request,'image','health_banners'));
        if($old)$q->where('id',$old->id)->update($data);else $q->insert($data+['id'=>(string)\Illuminate\Support\Str::uuid(),'slug'=>$topic.'-'.\Illuminate\Support\Str::uuid(),'type'=>'banner','topic'=>$topic,'created_at'=>now()]);
        return back()->with('success','Đã lưu cấu hình.');
    }
    public function deleteHealthBanner(string $id)
    {
        $topic = request()->routeIs('admin.config.partner-banners.delete') ? 'partner' : 'health';
        \Illuminate\Support\Facades\DB::table('storefront_content')
            ->where('type','banner')->where('topic',$topic)->where('id',$id)->delete();
        return back()->with('success','Đã xóa mục hiển thị.');
    }

    public function configSlider()
    {
        $images = Slider::query()->latest()->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'src' => showImage($item->url)
            ];
        });

        return view('backend.config.slider', ['images'=>$images,'healthBanners'=>\Illuminate\Support\Facades\DB::table('storefront_content')->where('type','banner')->whereIn('topic',['health','partner'])->orderBy('category_index')->orderBy('id')->get()->groupBy('topic')]);
    }

    public function handleSubmitSlider(Request $request)
    {
        // Validate request
        $validatedData = $request->validate([
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:png,jpg,webp,jpeg|max:2048',
        ]);

        // Xóa các slider không nằm trong danh sách `old`
        if ($request->has('old')) {
            Slider::whereNotIn('id', (array)$request->old)->each(function ($slider) {
                deleteImage($slider->url); // Xóa file hình ảnh
                $slider->delete(); // Xóa bản ghi trong DB
            });
        } else {
            Slider::truncate();
        }

        // Xử lý lưu các hình ảnh mới
        if ($request->hasFile('images')) {
            $uploadedUrls = saveOriginalImages($request, 'images', 'sliders', true);
            $slidersData = collect($uploadedUrls)->map(fn($url) => ['url' => $url])->toArray();

            Slider::insert($slidersData); // Thêm tất cả các slider mới vào DB trong một truy vấn
        }

        // Gửi thông báo thành công
        toastr()->success('Lưu thay đổi thành công.');

        return back();
    }

    public function configFilter()
    {
        if (request()->ajax()) {
            DB::reconnect();
            return datatables()->of(configFilter::query()->select(['id', 'filter_type', 'title', 'attribute_id', 'option_price'])->orderBy('location', 'ASC')
                ->get())
                ->addColumn('title', function ($row) {
                    // $urlDestroy = route('admin.brands.destroy', $row);
                    return "
                    <strong class='text-primary'>$row->title</strong>
                    " . view('components.action', compact('row')) . "
                    ";
                })
                ->addColumn('attribute_id', function ($row) {
                    if (!empty($row->attribute->name)) {
                        return $row->attribute->name;
                    } elseif (!empty($row->option_price)) {
                        return $row->option_price;
                    } else {
                        return '---';
                    }
                })
                ->addColumn('checkbox', function ($row) {
                    return '<input type="checkbox" class="row-checkbox" value="' . $row->id . '" />';
                })
                ->addIndexColumn()
                ->rawColumns(['title', 'checkbox'])
                ->make(true);
        }
        $attributes = Attribute::query()->pluck('name', 'id')->toArray();
        return view('backend.config.filter', compact('attributes'));
    }

    public function handleSubmitFilter(Request $request)
    {
        $credentials = $request->validate([
            'filter_type' => 'required|in:attribute,brand,price',
            'title' => 'required|unique:config_filters',
            'attribute_id' => 'nullable|exists:attributes,id',
            'option_price' => 'nullable|string'
        ]);

        configFilter::create($credentials);

        return response()->json([
            'success' => true,
            'message' => 'Thêm bộ lọc thành công'
        ]);
    }

    public function handleSubmitChangeFilter(Request $request, string $id)
    {
        $credentials = $request->validate([
            'filter_type' => 'required|in:attribute,brand,price',
            'title' => 'required|unique:config_filters,title,' . $id,
            'attribute_id' => 'nullable|exists:attributes,id',
            'option_price' => 'nullable|string'
        ]);

        if (!$data  = configFilter::query()->find($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy bản ghi trên hệ thống!'
            ], 401);
        }

        $data->update($credentials);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật bộ lọc thành công!'
        ]);
    }

    private function normalizeFooterLinks(array $links): array
    {
        return collect($links)
            ->map(function ($link) {
                return [
                    'label' => trim((string) data_get($link, 'label', '')),
                    'url' => trim((string) data_get($link, 'url', '')),
                ];
            })
            ->filter(fn ($link) => $link['label'] !== '' && $link['url'] !== '')
            ->values()
            ->all();
    }

    private function normalizeServiceSections(
        Request $request,
        array $existingSections,
        array &$uploadedServiceImages,
        array &$pendingDeleteImages
    ): array {
        $inputSections = (array) $request->input('service_sections', []);
        $defaultSections = $this->defaultServiceSections();
        $existingSections = $this->mergeServiceSectionDefaults($existingSections);
        $sections = [];

        foreach (range(0, 5) as $index) {
            $input = (array) ($inputSections[$index] ?? []);
            $current = is_array($existingSections[$index] ?? null) ? $existingSections[$index] : [];
            $default = $defaultSections[$index];

            $currentImage = data_get($current, 'image');
            $image = $currentImage ?: null;
            $imageUrl = trim((string) ($input['image_url'] ?? ''));
            $removeImage = filter_var($input['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $fileInput = "service_sections.$index.image_file";

            if ($request->hasFile($fileInput)) {
                $newImage = saveImage($request, $fileInput, 'services');

                if ($newImage) {
                    $uploadedServiceImages[] = $newImage;

                    if ($this->isLocalImagePath($currentImage)) {
                        $pendingDeleteImages[] = $currentImage;
                    }

                    $image = $newImage;
                    $imageUrl = null;
                }
            } elseif ($imageUrl !== '') {
                if ($this->isLocalImagePath($currentImage)) {
                    $pendingDeleteImages[] = $currentImage;
                }

                $image = null;
            } elseif ($removeImage) {
                if ($this->isLocalImagePath($currentImage)) {
                    $pendingDeleteImages[] = $currentImage;
                }

                $image = null;
                $imageUrl = null;
            } else {
                $imageUrl = null;
            }

            $name = trim((string) (array_key_exists('name', $input) ? $input['name'] : data_get($current, 'name', $default['name'])));
            $backgroundColor = trim((string) ($input['background_color'] ?? data_get($current, 'background_color', $default['background_color'])));
            $textColor = trim((string) ($input['text_color'] ?? data_get($current, 'text_color', $default['text_color'])));
            $link = trim((string) ($input['link'] ?? data_get($current, 'link', '')));

            $sections[] = [
                'name' => $name,
                'background_color' => $backgroundColor !== '' ? $backgroundColor : $default['background_color'],
                'text_color' => $textColor !== '' ? $textColor : $default['text_color'],
                'image' => $image ?: null,
                'image_url' => $imageUrl ?: null,
                'link' => $link !== '' ? $link : null,
            ];
        }

        return $sections;
    }

    private function isSafeFooterLinkUrl(string $url): bool
    {
        return $this->isSafeConfigLinkUrl($url);
    }

    private function isSafeConfigLinkUrl(string $url): bool
    {
        if (str_starts_with($url, '#')) {
            return true;
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }

        return $this->isHttpUrl($url);
    }

    private function isHttpUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    private function isLocalImagePath(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        return str_starts_with($path, 'services/')
            && !preg_match('/^https?:\/\//i', $path)
            && !str_starts_with($path, '//');
    }

    private function deleteLocalImage(?string $path): void
    {
        if ($this->isLocalImagePath($path)) {
            deleteImage($path);
        }
    }

    private function defaultServiceSections(): array
    {
        return [
            [
                'name' => 'Olala Home',
                'background_color' => '#f3d3d7',
                'text_color' => '#3a2a2c',
                'image' => null,
                'image_url' => null,
                'link' => null,
            ],
            [
                'name' => 'Sassi',
                'background_color' => '#cf969c',
                'text_color' => '#ffffff',
                'image' => null,
                'image_url' => null,
                'link' => null,
            ],
            [
                'name' => 'DIYOU',
                'background_color' => '#f7e3e5',
                'text_color' => '#2a2a2a',
                'image' => null,
                'image_url' => null,
                'link' => null,
            ],
            [
                'name' => 'Dịch vụ 4',
                'background_color' => '#eeeeee',
                'text_color' => '#222222',
                'image' => null,
                'image_url' => null,
                'link' => null,
            ],
            [
                'name' => 'Dịch vụ 5',
                'background_color' => '#eeeeee',
                'text_color' => '#222222',
                'image' => null,
                'image_url' => null,
                'link' => null,
            ],
            [
                'name' => 'Dịch vụ 6',
                'background_color' => '#eeeeee',
                'text_color' => '#222222',
                'image' => null,
                'image_url' => null,
                'link' => null,
            ],
        ];
    }

    private function mergeServiceSectionDefaults(array $sections): array
    {
        $currentSections = collect($sections)
            ->filter(fn ($service) => is_array($service))
            ->values();

        return collect($this->defaultServiceSections())
            ->map(function (array $default, int $index) use ($currentSections) {
                return array_merge($default, $currentSections[$index] ?? []);
            })
            ->values()
            ->all();
    }

    public function configSmtp()
    {
        $config = SgoConfig::firstOrCreate([], $this->defaultConfigValues());
        $smtp = array_merge([
            'notify_new_order' => 1,
            'admin_email' => $config->email ?? 'banmaigroupvn@gmail.com',
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => '587',
            'mail_encryption' => 'tls',
            'mail_username' => '',
            'mail_password' => '',
            'mail_from_address' => '',
            'mail_from_name' => $config->company_name ?? 'Hương Chất VN',
        ], $config->smtp_config ?? []);

        return view('backend.config.smtp', compact('config', 'smtp'));
    }

    public function testSmtp(Request $request)
    {
        $v=$request->validate(['test_email'=>'required|email|max:255']);
        $smtp=SgoConfig::first()?->smtp_config ?? [];
        if(empty($smtp['mail_host']) || empty($smtp['mail_username']) || empty($smtp['mail_password'])) {
            return back()->withErrors(['smtp_test'=>'Vui lòng lưu đầy đủ Host, tài khoản và mật khẩu SMTP trước khi gửi thử.']);
        }
        try {
            \App\Listeners\SendNewOrderAdminEmailNotification::applySmtpConfig($smtp);
            \Illuminate\Support\Facades\Mail::to($v['test_email'])->send(new \App\Mail\SmtpTestMail());
            return back()->with('smtp_test_success','Máy chủ SMTP đã chấp nhận email thử gửi tới '.$v['test_email'].'. Vui lòng kiểm tra Hộp thư đến và Spam.');
        } catch (\Throwable $e) {
            $message=strtolower($e->getMessage());
            $reason=str_contains($message,'auth') || str_contains($message,'535') ? 'Không xác thực được tài khoản SMTP. Kiểm tra tài khoản và mật khẩu ứng dụng.' : (str_contains($message,'timed out') || str_contains($message,'connection') || str_contains($message,'connect') ? 'Không kết nối được máy chủ SMTP. Kiểm tra Host, cổng và mã hóa.' : 'Máy chủ SMTP từ chối gửi email. Kiểm tra địa chỉ người gửi và cấu hình TLS/SSL.');
            Log::warning('SMTP test failed', ['error_type'=>get_class($e),'admin_id'=>auth('admin')->id()]);
            return back()->withErrors(['smtp_test'=>$reason]);
        }
    }

    public function updateSmtp(Request $request)
    {
        $credentials = $request->validate([
            'notify_new_order' => 'nullable|in:0,1',
            'admin_email' => 'nullable|string|max:500',
            'mail_mailer' => 'required|in:smtp',
            'mail_host' => 'required|string|max:255',
            'mail_port' => 'required|numeric|between:1,65535',
            'mail_encryption' => 'nullable|string|in:tls,ssl,none',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
        ], [
            'mail_host.required' => 'Vui lòng nhập máy chủ SMTP.',
            'mail_port.required' => 'Vui lòng nhập cổng SMTP.',
            'mail_port.numeric' => 'Cổng SMTP phải là số.',
            'mail_from_address.email' => 'Địa chỉ email người gửi không hợp lệ.',
        ]);

        if (!empty($credentials['admin_email'])) {
            $rawEmails = array_filter(array_map('trim', explode(',', $credentials['admin_email'])));
            foreach ($rawEmails as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    toastr()->error("Địa chỉ email '{$email}' không đúng định dạng.");
                    return redirect()->back()->withInput()->withErrors([
                        'admin_email' => "Địa chỉ email '{$email}' không đúng định dạng.",
                    ]);
                }
            }
        }

        try {
            $config = SgoConfig::firstOrCreate([], $this->defaultConfigValues());
            $currentSmtp = $config->smtp_config ?? [];

            // Nếu không nhập mật khẩu mới, giữ lại mật khẩu cũ đã lưu
            if (empty($credentials['mail_password']) && !empty($currentSmtp['mail_password'])) {
                $credentials['mail_password'] = $currentSmtp['mail_password'];
            }

            $credentials['notify_new_order'] = (int) ($request->input('notify_new_order', 0));

            $config->smtp_config = $credentials;
            $config->save();

            toastr()->success('Lưu cấu hình SMTP thành công.');
            return redirect()->route('admin.config.smtp')->with('success', 'Lưu cấu hình SMTP thành công.');
        } catch (\Throwable $e) {
            Log::error('Lỗi lưu cấu hình SMTP: ' . $e->getMessage());
            toastr()->error('Lưu cấu hình thất bại: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Lưu cấu hình thất bại. Vui lòng thử lại.');
        }
    }

    private function defaultConfigValues(): array
    {
        return [
            'company_name' => config('app.name', 'Huong Chat VN'),
            'address' => 'Viet Nam',
            'phone' => '0900000000',
            'email' => 'admin@example.com',
            'title_seo' => config('app.name', 'Huong Chat VN'),
            'description_seo' => 'Website Huong Chat VN',
            'keywords_seo' => 'huong chat vn',
            'link_youtube' => null,
            'maintenance_mode' => false,
        ];
    }
}
