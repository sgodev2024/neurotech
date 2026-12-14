<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AddressController extends Controller
{
    public function provinces(): JsonResponse
    {
        try {
            $items = Cache::remember('addresskit.provinces', now()->addHours(24), function () {
                $payload = $this->fetchAddressKit('provinces');

                return $this->normalizeItems($payload, 'provinces');
            });

            return response()->json(['data' => $items]);
        } catch (\Throwable $e) {
            Log::warning('AddressKit provinces failed', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => 'Khong tai duoc du lieu dia chi.',
            ], 502);
        }
    }

    public function communes(string $provinceCode): JsonResponse
    {
        try {
            $provinceCode = trim($provinceCode);
            $items = Cache::remember("addresskit.communes.{$provinceCode}", now()->addHours(24), function () use ($provinceCode) {
                $payload = $this->fetchAddressKit("provinces/{$provinceCode}/communes");

                return $this->normalizeItems($payload, 'communes');
            });

            return response()->json(['data' => $items]);
        } catch (\Throwable $e) {
            Log::warning('AddressKit communes failed', [
                'province_code' => $provinceCode,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Khong tai duoc du lieu dia chi.',
            ], 502);
        }
    }

    private function fetchAddressKit(string $path): array
    {
        $baseUrl = rtrim((string) config('services.addresskit.base_url'), '/');
        $effectiveDate = trim((string) config('services.addresskit.effective_date', 'latest'), '/');
        $url = "{$baseUrl}/{$effectiveDate}/" . ltrim($path, '/');

        return Http::withOptions([
            'verify' => (bool) config('services.addresskit.verify_ssl', true),
        ])
            ->timeout(10)
            ->retry(2, 200)
            ->acceptJson()
            ->get($url)
            ->throw()
            ->json();
    }

    private function normalizeItems(array $payload, string $preferredKey): array
    {
        $items = $payload[$preferredKey] ?? $payload['data'] ?? $payload;

        if (!is_array($items)) {
            return [];
        }

        return collect($items)
            ->filter(fn($item) => is_array($item) && isset($item['code'], $item['name']))
            ->map(fn($item) => [
                'code' => (string) $item['code'],
                'name' => Str::of((string) $item['name'])->replaceMatches('/\s+/u', ' ')->trim()->toString(),
            ])
            ->values()
            ->all();
    }
}
