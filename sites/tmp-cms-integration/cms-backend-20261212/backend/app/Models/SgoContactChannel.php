<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SgoContactChannel extends Model
{
    public const SETTINGS_ROW_NAME = '__floating_contact_settings';
    public const MAX_VISIBLE_CHANNELS = 5;

    public const DEFAULT_SETTINGS = [
        'size_scale' => 1,
        'location' => 'right',
        'bottom_offset' => 0,
        'effects_enabled' => true,
        'show_desktop' => true,
        'show_mobile' => true,
        'hotline_bar_enabled' => false,
    ];

    public const FIXED_CHANNELS = [
        [
            'key' => 'hotline',
            'label' => 'Hotline',
            'placeholder' => '0981185620',
            'type' => 'phone',
            'background_color' => '#e53935',
            'sort_order' => 10,
        ],
        [
            'key' => 'hotline_2',
            'label' => 'Hotline 2',
            'placeholder' => '0123 456 789',
            'type' => 'phone',
            'background_color' => '#ef5350',
            'sort_order' => 20,
        ],
        [
            'key' => 'hotline_3',
            'label' => 'Hotline 3',
            'placeholder' => '0123 456 789',
            'type' => 'phone',
            'background_color' => '#f06292',
            'sort_order' => 30,
        ],
        [
            'key' => 'zalo',
            'label' => 'Zalo',
            'placeholder' => '0981185620',
            'type' => 'zalo',
            'background_color' => '#ffffff',
            'sort_order' => 40,
        ],
        [
            'key' => 'telegram',
            'label' => 'Telegram',
            'placeholder' => 'Link telegram hoặc username',
            'type' => 'telegram',
            'background_color' => '#ffffff',
            'sort_order' => 50,
        ],
        [
            'key' => 'instagram',
            'label' => 'Instagram',
            'placeholder' => 'Link instagram',
            'type' => 'url',
            'background_color' => '#e1306c',
            'sort_order' => 60,
        ],
        [
            'key' => 'youtube',
            'label' => 'Youtube',
            'placeholder' => 'Link youtube',
            'type' => 'url',
            'background_color' => '#ff0000',
            'sort_order' => 70,
        ],
        [
            'key' => 'tiktok',
            'label' => 'Tiktok',
            'placeholder' => 'Link tiktok',
            'type' => 'url',
            'background_color' => '#111111',
            'sort_order' => 80,
        ],
        [
            'key' => 'fanpage',
            'label' => 'Link fanpage',
            'placeholder' => 'https://www.facebook.com/...',
            'type' => 'url',
            'background_color' => '#1877f2',
            'sort_order' => 90,
        ],
        [
            'key' => 'messenger',
            'label' => 'Link messenger',
            'placeholder' => 'https://www.messenger.com/t/...',
            'type' => 'url',
            'background_color' => '#8a3ffc',
            'sort_order' => 100,
        ],
        [
            'key' => 'whatsapp',
            'label' => 'Whatsapp',
            'placeholder' => '0914379989',
            'type' => 'whatsapp',
            'background_color' => '#25d366',
            'sort_order' => 110,
        ],
        [
            'key' => 'viber',
            'label' => 'Viber',
            'placeholder' => '0123 456 789',
            'type' => 'viber',
            'background_color' => '#7360f2',
            'sort_order' => 120,
        ],
        [
            'key' => 'map',
            'label' => 'Link map',
            'placeholder' => 'Link google map',
            'type' => 'url',
            'background_color' => '#34a853',
            'sort_order' => 130,
        ],
        [
            'key' => 'contact',
            'label' => 'Contact link',
            'placeholder' => '/lien-he/',
            'type' => 'path',
            'background_color' => '#040A2C',
            'sort_order' => 140,
        ],
    ];

    protected $fillable = [
        'name',
        'url',
        'icon',
        'background_color',
        'published',
        'sort_order',
    ];

    protected $casts = [
        'published' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    public static function fixedChannels(): array
    {
        return self::FIXED_CHANNELS;
    }

    public static function fixedKeys(): array
    {
        return array_column(self::FIXED_CHANNELS, 'key');
    }

    public static function fixedLabels(): array
    {
        return array_column(self::FIXED_CHANNELS, 'label');
    }

    public static function channelByKey(string $key): ?array
    {
        foreach (self::FIXED_CHANNELS as $channel) {
            if ($channel['key'] === $key) {
                return $channel;
            }
        }

        return null;
    }
}
