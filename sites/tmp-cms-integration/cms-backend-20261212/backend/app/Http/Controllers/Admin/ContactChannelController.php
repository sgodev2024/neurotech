<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SgoContactChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContactChannelController extends Controller
{
    public function index()
    {
        $page = 'Quản lý liên hệ';
        $title = 'Quản lý liên hệ';
        $channelDefinitions = SgoContactChannel::fixedChannels();
        $contacts = $this->ensureFixedChannels();
        $contactSettings = $this->getSettings();

        return view(
            'backend.contact-channels.index',
            compact('contacts', 'contactSettings', 'channelDefinitions', 'page', 'title')
        );
    }

    public function store(Request $request)
    {
        $fixedKeys = SgoContactChannel::fixedKeys();

        $credentials = $request->validate([
            'channels' => 'nullable|array',
            'channels.*' => 'nullable|string|max:500',
            'active_contact_tab' => 'nullable|in:buttons,settings',
            'visible_channels_present' => 'nullable|boolean',
            'visible_channels' => 'nullable|array|max:' . SgoContactChannel::MAX_VISIBLE_CHANNELS,
            'visible_channels.*' => ['string', Rule::in($fixedKeys)],
            'settings.size_scale' => 'nullable|numeric|min:0.6|max:1.6',
            'settings.location' => 'nullable|in:left,right',
            'settings.bottom_offset' => 'nullable|numeric|min:0|max:80',
            'settings.effects_enabled' => 'nullable|boolean',
            'settings.show_desktop' => 'nullable|boolean',
            'settings.show_mobile' => 'nullable|boolean',
            'settings.hotline_bar_enabled' => 'nullable|boolean',
        ], [
            'visible_channels.max' => 'Chỉ được chọn tối đa ' . SgoContactChannel::MAX_VISIBLE_CHANNELS . ' thông tin liên hệ nhanh.',
            'visible_channels.*.in' => 'Kênh liên hệ được chọn không hợp lệ.',
        ]);

        DB::transaction(function () use ($credentials, $request, $fixedKeys) {
            $contacts = $this->ensureFixedChannels();
            $visibleKeys = collect(data_get($credentials, 'visible_channels', []))
                ->filter(fn ($key) => in_array($key, $fixedKeys, true))
                ->unique()
                ->values()
                ->all();

            foreach (SgoContactChannel::fixedChannels() as $definition) {
                $key = $definition['key'];
                $rawValue = trim((string) data_get($credentials, "channels.$key", ''));
                $contact = $contacts[$key] ?? null;
                $isVisible = $rawValue !== '' && in_array($key, $visibleKeys, true);

                if (!$contact) {
                    continue;
                }

                $contact->update([
                    'name' => $definition['label'],
                    'url' => $this->normalizeUrl($rawValue, $definition['type']),
                    'icon' => $key,
                    'background_color' => $definition['background_color'],
                    'published' => $isVisible,
                    'sort_order' => $definition['sort_order'],
                ]);
            }

            $currentSettings = $this->getSettings();
            $settingsInput = (array) data_get($credentials, 'settings', []);
            $rawLocation = data_get($settingsInput, 'location');

            $settings = array_merge(SgoContactChannel::DEFAULT_SETTINGS, [
                'size_scale' => $this->normalizeNumberSetting(
                    data_get($settingsInput, 'size_scale'),
                    $currentSettings['size_scale'],
                    0.6,
                    1.6
                ),
                'location' => in_array($rawLocation, ['left', 'right'], true)
                    ? $rawLocation
                    : $currentSettings['location'],
                'bottom_offset' => $this->normalizeNumberSetting(
                    data_get($settingsInput, 'bottom_offset'),
                    $currentSettings['bottom_offset'],
                    0,
                    80
                ),
                'effects_enabled' => $this->requestBooleanSetting($request, 'effects_enabled'),
                'show_desktop' => $this->requestBooleanSetting($request, 'show_desktop'),
                'show_mobile' => $this->requestBooleanSetting($request, 'show_mobile'),
                'hotline_bar_enabled' => $this->requestBooleanSetting($request, 'hotline_bar_enabled'),
            ]);

            $this->settingsRow()->update([
                'url' => json_encode($settings, JSON_UNESCAPED_UNICODE),
                'published' => false,
            ]);
        });

        return back()
            ->with('success', 'Lưu cấu hình liên hệ thành công.')
            ->with('active_contact_tab', $request->input('active_contact_tab', 'buttons'));
    }

    public function update(Request $request, SgoContactChannel $contactChannel)
    {
        return $this->store($request);
    }

    public function destroy(SgoContactChannel $contactChannel)
    {
        return back()->with('success', 'Danh sách liên hệ đang dùng cấu hình cố định, không cần xóa thủ công.');
    }

    public function updateVisibility(Request $request)
    {
        return $this->store($request);
    }

    private function ensureFixedChannels()
    {
        $contacts = collect();

        foreach (SgoContactChannel::fixedChannels() as $definition) {
            $contact = SgoContactChannel::query()
                ->where('icon', $definition['key'])
                ->orWhere('name', $definition['label'])
                ->orderByRaw("icon = ? desc", [$definition['key']])
                ->first();

            if (!$contact) {
                $contact = SgoContactChannel::create([
                    'name' => $definition['label'],
                    'url' => '',
                    'icon' => $definition['key'],
                    'background_color' => $definition['background_color'],
                    'published' => false,
                    'sort_order' => $definition['sort_order'],
                ]);
            } else {
                $contact->fill([
                    'name' => $definition['label'],
                    'icon' => $definition['key'],
                    'background_color' => $definition['background_color'],
                    'sort_order' => $definition['sort_order'],
                ])->save();
            }

            $contacts->put($definition['key'], $contact);
        }

        $this->settingsRow();

        return $contacts;
    }

    private function settingsRow(): SgoContactChannel
    {
        return SgoContactChannel::firstOrCreate(
            ['name' => SgoContactChannel::SETTINGS_ROW_NAME],
            [
                'url' => json_encode(SgoContactChannel::DEFAULT_SETTINGS),
                'icon' => 'settings',
                'background_color' => '#040A2C',
                'published' => false,
                'sort_order' => 9999,
            ]
        );
    }

    private function getSettings(): array
    {
        $settings = json_decode((string) $this->settingsRow()->url, true);

        if (!is_array($settings)) {
            $settings = [];
        }

        return array_merge(SgoContactChannel::DEFAULT_SETTINGS, $settings);
    }

    private function normalizeNumberSetting(mixed $value, mixed $fallback, float $min, float $max): float
    {
        if ($value === null || $value === '') {
            $value = $fallback;
        }

        return max($min, min($max, (float) $value));
    }

    private function requestBooleanSetting(Request $request, string $key): bool
    {
        return $request->boolean("settings.$key");
    }

    private function normalizeUrl(string $value, string $type): string
    {
        if ($value === '') {
            return '';
        }

        return match ($type) {
            'phone' => 'tel:' . $this->digitsOnly($value),
            'zalo' => 'https://zalo.me/' . $this->digitsOnly($value),
            'whatsapp' => 'https://wa.me/' . $this->digitsOnly($value),
            'viber' => 'viber://chat?number=' . rawurlencode($this->phoneWithPlus($value)),
            'telegram' => $this->normalizeTelegram($value),
            'path' => $this->normalizePath($value),
            default => $this->normalizeHttpUrl($value),
        };
    }

    private function digitsOnly(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }

    private function phoneWithPlus(string $value): string
    {
        $value = trim($value);

        if (str_starts_with($value, '+')) {
            return '+' . $this->digitsOnly($value);
        }

        return $this->digitsOnly($value);
    }

    private function normalizeTelegram(string $value): string
    {
        if (preg_match('/^https?:\/\//i', $value)) {
            return $value;
        }

        return 'https://t.me/' . ltrim($value, '@/');
    }

    private function normalizePath(string $value): string
    {
        if (preg_match('/^(https?:\/\/|tel:|mailto:)/i', $value)) {
            return $value;
        }

        return '/' . ltrim($value, '/');
    }

    private function normalizeHttpUrl(string $value): string
    {
        if (preg_match('/^(https?:\/\/|tel:|mailto:)/i', $value)) {
            return $value;
        }

        return 'https://' . ltrim($value, '/');
    }
}
