<?php

namespace App\Http\Requests\Product;

use App\Models\SgoProductImages;
use App\Services\ProductMediaService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

abstract class ProductMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'media' => ['sometimes', 'nullable', 'array', 'max:15'],
            'media.*' => ['bail', 'file', $this->validProductMediaFile()],
            'media_management_present' => ['sometimes', 'boolean'],
            'retained_media_ids' => ['sometimes', 'array'],
            'retained_media_ids.*' => ['nullable', 'integer', 'distinct'],
            'media_order' => ['sometimes', 'array'],
            'media_order.*' => ['nullable', 'string', 'max:100'],
            'media_tokens' => ['sometimes', 'array'],
            'media_tokens.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $productId = $this->productId();
            $retainedIds = collect($this->input('retained_media_ids', []))
                ->filter(fn($id) => is_numeric($id))
                ->map(fn($id) => (int) $id)
                ->unique()
                ->values();

            $existingMedia = collect();

            if ($productId !== null) {
                $ownedMedia = SgoProductImages::query()
                    ->where('product_id', $productId)
                    ->get(['id', 'media_type']);

                if ($this->boolean('media_management_present')) {
                    if ($retainedIds->diff($ownedMedia->pluck('id'))->isNotEmpty()) {
                        $validator->errors()->add(
                            'retained_media_ids',
                            'Media được giữ lại không thuộc sản phẩm này.'
                        );
                    }

                    $existingMedia = $ownedMedia->whereIn('id', $retainedIds);
                } else {
                    $existingMedia = $ownedMedia;
                }

                $orderExistingIds = collect($this->input('media_order', []))
                    ->filter(fn($item) => is_string($item) && str_starts_with($item, 'existing:'))
                    ->map(fn($item) => (int) substr($item, strlen('existing:')))
                    ->unique()
                    ->values();

                if ($orderExistingIds->diff($ownedMedia->pluck('id'))->isNotEmpty()) {
                    $validator->errors()->add(
                        'media_order',
                        'Thứ tự media chứa ID không thuộc sản phẩm này.'
                    );
                }
            } elseif ($retainedIds->isNotEmpty()) {
                $validator->errors()->add(
                    'retained_media_ids',
                    'Không thể giữ media cũ khi tạo sản phẩm mới.'
                );
            }

            if ($productId === null) {
                $orderExistingIds = collect($this->input('media_order', []))
                    ->filter(fn($item) => is_string($item) && str_starts_with($item, 'existing:'))
                    ->values();

                if ($orderExistingIds->isNotEmpty()) {
                    $validator->errors()->add(
                        'media_order',
                        'Không thể gán media cũ khi tạo sản phẩm mới.'
                    );
                }
            }

            $newFiles = $this->mediaFiles();
            $newVideoCount = collect($newFiles)
                ->filter(fn($file) => $file instanceof UploadedFile
                    && ProductMediaService::mediaType($file) === 'video')
                ->count();

            if ($existingMedia->count() + count($newFiles) > 15) {
                $validator->errors()->add('media', 'Album chỉ được chứa tối đa 15 media.');
            }

            $existingVideoCount = $existingMedia
                ->where('media_type', 'video')
                ->count();

            if ($existingVideoCount + $newVideoCount > 5) {
                $validator->errors()->add('media', 'Album chỉ được chứa tối đa 5 video.');
            }
        });
    }

    public function mediaFiles(): array
    {
        $files = $this->file('media', []);

        if ($files === null) {
            return [];
        }

        return is_array($files) ? array_values($files) : [$files];
    }

    public function mediaOrder(): array
    {
        return array_values(array_filter(
            $this->input('media_order', []),
            fn($item) => is_string($item) && trim($item) !== ''
        ));
    }

    public function mediaTokens(): array
    {
        return array_values(array_filter(
            $this->input('media_tokens', []),
            fn($token) => is_string($token) && trim($token) !== ''
        ));
    }

    abstract protected function productId(): ?int;

    private function validProductMediaFile(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile || ! $value->isValid()) {
                $fail('File media tải lên không hợp lệ.');

                return;
            }

            $mediaType = ProductMediaService::mediaType($value);

            if ($mediaType === null) {
                $fail('Media phải là JPG, JPEG, PNG, WEBP, GIF, MP4 hoặc WEBM đúng MIME thực tế.');

                return;
            }

            $maximumBytes = $mediaType === 'video'
                ? ProductMediaService::MAX_VIDEO_BYTES
                : ProductMediaService::MAX_IMAGE_BYTES;

            if (($value->getSize() ?: 0) > $maximumBytes) {
                $fail($mediaType === 'video'
                    ? 'Video không được vượt quá 60 MB.'
                    : 'Ảnh không được vượt quá 10 MB.');
            }
        };
    }
}
