<?php

namespace App\Services;

use App\Models\SgoProduct;
use App\Models\SgoProductImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProductMediaService
{
    public const IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
    ];

    public const VIDEO_MIME_EXTENSIONS = [
        'video/mp4' => ['mp4'],
        'video/webm' => ['webm'],
    ];

    public const MAX_IMAGE_KILOBYTES = 10240;
    public const MAX_VIDEO_KILOBYTES = 61440;
    public const MAX_IMAGE_BYTES = 10485760; // 10 * 1024 * 1024
    public const MAX_VIDEO_BYTES = 62914560; // 60 * 1024 * 1024

    public function storeMedia(SgoProduct $product, array $files, array $tokens = []): Collection
    {
        $createdMedia = collect();
        $newPaths = [];
        $nextSortOrder = ((int) ($product->images()->max('sort_order') ?? 0)) + 1;
        $tokenList = array_values($tokens);

        try {
            foreach (array_values($files) as $index => $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $mediaType = self::mediaType($file);
                $extension = self::verifiedExtension($file);

                if ($mediaType === null || $extension === null) {
                    throw new RuntimeException('Unsupported product media file.');
                }

                $directory = $mediaType === 'video' ? 'products_videos' : 'products_images';
                $filename = $mediaType === 'image' ? ProductImageName::make($product->name, $extension, 'anh-'.($nextSortOrder)) : Str::uuid()->toString() . '.' . $extension;
                $path = $directory . '/' . $filename;
                $newPaths[] = $path;
                $storedPath = Storage::disk('public')->putFileAs($directory, $file, $filename);

                if (! $storedPath || ! Storage::disk('public')->exists($path)) {
                    throw new RuntimeException('Product media could not be stored.');
                }

                $media = SgoProductImages::create([
                    'product_id' => $product->id,
                    'image' => $path,
                    'media_type' => $mediaType,
                    'mime_type' => $file->getMimeType(),
                    'thumbnail_path' => null,
                    'sort_order' => $nextSortOrder++,
                    'file_size' => $file->getSize(),
                ]);

                if (isset($tokenList[$index]) && is_string($tokenList[$index])) {
                    $media->client_token = $tokenList[$index];
                }

                $createdMedia->push($media);
            }
        } catch (Throwable $exception) {
            $this->cleanupPaths($newPaths);

            throw $exception;
        }

        return $createdMedia;
    }

    public function syncMediaOrder(
        SgoProduct $product,
        array $mediaOrder,
        ?Collection $createdMedia = null
    ): void {
        $currentMedia = $product->images()->get()->keyBy('id');
        if ($currentMedia->isEmpty()) {
            return;
        }

        $newMediaByToken = collect();
        if ($createdMedia) {
            foreach ($createdMedia as $media) {
                if (!empty($media->client_token)) {
                    $newMediaByToken->put($media->client_token, $media);
                }
            }
        }

        $orderedMediaIds = [];

        // 1. Process explicit media_order
        foreach ($mediaOrder as $item) {
            if (!is_string($item)) {
                continue;
            }

            if (str_starts_with($item, 'existing:')) {
                $id = (int) substr($item, strlen('existing:'));
                if ($currentMedia->has($id) && !in_array($id, $orderedMediaIds, true)) {
                    $orderedMediaIds[] = $id;
                }
            } elseif (str_starts_with($item, 'new:')) {
                $token = substr($item, strlen('new:'));
                if ($newMediaByToken->has($token)) {
                    $media = $newMediaByToken->get($token);
                    if (!in_array($media->id, $orderedMediaIds, true)) {
                        $orderedMediaIds[] = $media->id;
                    }
                }
            }
        }

        // 2. Append any media belonging to this product that was not explicitly listed in media_order
        foreach ($currentMedia as $id => $media) {
            if (!in_array($id, $orderedMediaIds, true)) {
                $orderedMediaIds[] = $id;
            }
        }

        // 3. Normalize sort_order sequentially 1..N
        $sortOrder = 1;
        foreach ($orderedMediaIds as $id) {
            $media = $currentMedia->get($id);
            if ($media && (int) $media->sort_order !== $sortOrder) {
                $media->update(['sort_order' => $sortOrder]);
            }
            $sortOrder++;
        }
    }

    public function removeUnretainedMedia(
        SgoProduct $product,
        array $retainedMediaIds,
        bool $mediaManagementPresent
    ): Collection {
        if (! $mediaManagementPresent) {
            return collect();
        }

        $retainedIds = collect($retainedMediaIds)
            ->filter(fn($id) => is_numeric($id))
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $ownedIds = $product->images()->pluck('id');
        if ($retainedIds->diff($ownedIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'retained_media_ids' => 'Media được giữ lại không thuộc sản phẩm này.',
            ]);
        }

        $removedMedia = $product->images()
            ->when($retainedIds->isNotEmpty(), fn($query) => $query->whereNotIn('id', $retainedIds))
            ->when($retainedIds->isEmpty(), fn($query) => $query)
            ->get();

        foreach ($removedMedia as $media) {
            $media->delete();
        }

        return $removedMedia;
    }

    public function cleanupCreatedMedia(iterable $mediaItems): void
    {
        $this->cleanupMediaFiles($mediaItems, false);
    }

    public function cleanupMediaFiles(iterable $mediaItems, bool $warnWhenMissing = true): void
    {
        $paths = [];

        foreach ($mediaItems as $media) {
            if ($media instanceof SgoProductImages) {
                $paths[] = $media->image;
                $paths[] = $media->thumbnail_path;
            }
        }

        $this->cleanupPaths($paths, $warnWhenMissing);
    }

    public function cleanupPaths(iterable $paths, bool $warnWhenMissing = false): void
    {
        foreach (collect($paths)->filter()->unique() as $path) {
            try {
                if (! Storage::disk('public')->exists($path)) {
                    if ($warnWhenMissing) {
                        Log::warning('Product media file was already missing.', ['path' => $path]);
                    }

                    continue;
                }

                if (! Storage::disk('public')->delete($path)) {
                    Log::error('Product media file could not be deleted.', ['path' => $path]);
                }
            } catch (Throwable $exception) {
                Log::error('Product media cleanup failed.', [
                    'path' => $path,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }

    public static function mediaType(UploadedFile $file): ?string
    {
        $mimeType = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, self::IMAGE_MIME_EXTENSIONS[$mimeType] ?? [], true)) {
            return 'image';
        }

        if (in_array($extension, self::VIDEO_MIME_EXTENSIONS[$mimeType] ?? [], true)) {
            return 'video';
        }

        return null;
    }

    public static function verifiedExtension(UploadedFile $file): ?string
    {
        return self::mediaType($file) === null
            ? null
            : strtolower($file->getClientOriginalExtension());
    }
}
