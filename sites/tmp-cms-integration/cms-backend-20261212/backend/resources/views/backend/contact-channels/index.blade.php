@extends('backend.layouts.master')

@section('title', 'Quản lý liên hệ')

@php
    $displayValue = function (?App\Models\SgoContactChannel $contact, array $definition): string {
        $url = trim((string) ($contact?->url ?? ''));

        if ($url === '') {
            return '';
        }

        return match ($definition['type']) {
            'phone' => preg_replace('/\D+/', '', preg_replace('/^tel:/i', '', $url)) ?: '',
            'zalo' => preg_replace('/\D+/', '', preg_replace('/^https?:\/\/zalo\.me\//i', '', $url)) ?: '',
            'whatsapp' => preg_replace('/\D+/', '', preg_replace('/^https?:\/\/wa\.me\//i', '', $url)) ?: '',
            'viber' => preg_replace('/\D+/', '', rawurldecode(parse_url($url, PHP_URL_QUERY) ?: $url)) ?: '',
            'telegram' => preg_replace('/^https?:\/\/t\.me\//i', '', $url),
            default => $url,
        };
    };

    $buttonIconMap = [
        'zalo' => 'icon/logo-zalo-vector-thumbnail_cropped-fotor-20260710173035.png',
        'telegram' => 'icon/telegram_cropped.png',
        'instagram' => 'icon/instagram-logo-instagram-icon-transparent-free-png_cropped.png',
        'youtube' => 'icon/youtube_cropped.png',
        'tiktok' => 'icon/tiktok-icon-free-png.png',
        'fanpage' => 'icon/Facebook.png',
        'messenger' => 'icon/messenger.png',
        'whatsapp' => 'icon/whatsapp.png',
        'map' => 'icon/googlemap-fotor-20260710173457.png',
    ];
    $maxVisibleChannels = App\Models\SgoContactChannel::MAX_VISIBLE_CHANNELS;
    $fixedKeys = array_column($channelDefinitions, 'key');
    $contactSettings = array_merge(
        App\Models\SgoContactChannel::DEFAULT_SETTINGS,
        is_array($contactSettings ?? null) ? $contactSettings : [],
    );
    $hasContactFormErrors = isset($errors) && $errors->any();
    $settingValue = fn(string $key) => old("settings.$key", $contactSettings[$key]);
    $settingChecked = fn(string $key): bool => (bool) $settingValue($key);
    $visibleChannels = $hasContactFormErrors ? old('visible_channels') : null;
    $visibleChannelsWasSubmitted = $hasContactFormErrors && old('visible_channels_present') !== null;

    if ($visibleChannelsWasSubmitted) {
        $visibleChannels = is_array($visibleChannels) ? $visibleChannels : [];
    } elseif (!is_array($visibleChannels)) {
        $visibleChannels = $contacts->filter(fn($contact) => (bool) $contact?->published)->keys()->all();
    }

    $visibleChannels = array_slice(
        array_values(array_intersect(array_unique($visibleChannels), $fixedKeys)),
        0,
        $maxVisibleChannels,
    );

    $activeContactTab = $hasContactFormErrors
        ? old('active_contact_tab', session('active_contact_tab', 'buttons'))
        : session('active_contact_tab', 'buttons');
    $activeContactTab = in_array($activeContactTab, ['buttons', 'settings'], true) ? $activeContactTab : 'buttons';
@endphp

@section('content')
    @include('backend.config.partials.tabs')

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.contact-channels.store') }}">
        @csrf
        <input type="hidden" name="active_contact_tab" value="{{ $activeContactTab }}" data-contact-active-tab>
        <input type="hidden" name="visible_channels_present" value="1">

        <div class="card contact-admin-card">
            <div class="card-body">
                <ul class="nav nav-tabs contact-admin-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link {{ $activeContactTab === 'buttons' ? 'active' : '' }}"
                            id="contact-buttons-tab" data-bs-toggle="tab" data-bs-target="#contact-buttons-pane"
                            data-contact-tab-value="buttons" type="button" role="tab">
                            Button contact
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link {{ $activeContactTab === 'settings' ? 'active' : '' }}"
                            id="contact-settings-tab" data-bs-toggle="tab" data-bs-target="#contact-settings-pane"
                            data-contact-tab-value="settings" type="button" role="tab">
                            Setting
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade {{ $activeContactTab === 'buttons' ? 'show active' : '' }}"
                        id="contact-buttons-pane" role="tabpanel" aria-labelledby="contact-buttons-tab">
                        <div class="contact-admin-limit" data-contact-visible-limit="{{ $maxVisibleChannels }}">
                            <strong>Chọn tối đa {{ $maxVisibleChannels }} liên hệ nhanh</strong>
                            <span>
                                Đang chọn <b
                                    data-contact-visible-count>{{ count($visibleChannels) }}</b>/{{ $maxVisibleChannels }}
                            </span>
                            <em class="contact-admin-limit__warning" data-contact-visible-warning>
                                Đã chọn đủ {{ $maxVisibleChannels }} liên hệ.
                            </em>
                        </div>

                        <div class="contact-admin-grid">
                            @foreach ($channelDefinitions as $definition)
                                @php
                                    $key = $definition['key'];
                                    $contact = $contacts[$key] ?? null;
                                    $value = old("channels.$key", $displayValue($contact, $definition));
                                    $buttonIcon = $buttonIconMap[$key] ?? null;
                                @endphp

                                <div class="contact-admin-row">
                                    <label for="contact_channel_{{ $key }}">{{ $definition['label'] }}</label>
                                    <div class="contact-admin-control">
                                        <span
                                            class="contact-admin-icon contact-admin-icon--{{ $key }} {{ $buttonIcon ? 'contact-admin-icon--has-image' : '' }}"
                                            style="--contact-admin-bg: {{ $definition['background_color'] }};">
                                            @if ($buttonIcon)
                                                <img src="{{ asset($buttonIcon) }}" alt="{{ $definition['label'] }}">
                                            @else
                                                @switch($key)
                                                    @case('hotline')
                                                    @case('hotline_2')

                                                    @case('hotline_3')
                                                        <i class="fa fa-phone"></i>
                                                    @break

                                                    @case('whatsapp')
                                                        <i class="fa fa-whatsapp"></i>
                                                    @break

                                                    @case('viber')
                                                        <i class="fa fa-phone-square"></i>
                                                    @break

                                                    @case('map')
                                                        <i class="fa fa-map-marker"></i>
                                                    @break

                                                    @default
                                                        <i class="fa fa-link"></i>
                                                @endswitch
                                            @endif
                                        </span>

                                        <input type="text" id="contact_channel_{{ $key }}"
                                            name="channels[{{ $key }}]" class="form-control"
                                            value="{{ $value }}" placeholder="{{ $definition['placeholder'] }}">

                                        <label class="contact-admin-visible">
                                            <input type="checkbox" name="visible_channels[]" value="{{ $key }}"
                                                data-contact-visible-input @checked(in_array($key, $visibleChannels, true))>
                                            <span>Hiển thị</span>
                                        </label>
                                    </div>
                                </div>

                                @if ($key === 'hotline_3')
                                    <div class="contact-admin-row contact-admin-row--checkbox">
                                        <label>Hotline bar (show/hide)</label>
                                        <label class="contact-admin-check">
                                            <input type="hidden" name="settings[hotline_bar_enabled]" value="0">
                                            <input type="checkbox" name="settings[hotline_bar_enabled]" value="1"
                                                @checked($settingChecked('hotline_bar_enabled'))>
                                            <span>Hiển thị hotline bar</span>
                                        </label>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="tab-pane fade {{ $activeContactTab === 'settings' ? 'show active' : '' }}"
                        id="contact-settings-pane" role="tabpanel" aria-labelledby="contact-settings-tab">
                        <div class="contact-admin-grid contact-admin-grid--settings">
                            <div class="contact-admin-row">
                                <label for="contact_size_scale">Size scale</label>
                                <div class="contact-admin-setting">
                                    <input type="number" step="0.1" min="0.6" max="1.6"
                                        id="contact_size_scale" name="settings[size_scale]" class="form-control"
                                        value="{{ $settingValue('size_scale') }}">
                                    <em>Default 1. Ví dụ: 0.8 - 0.9 - 1.1 - 1.2</em>
                                </div>
                            </div>

                            <div class="contact-admin-row">
                                <label for="contact_location">Location</label>
                                <div class="contact-admin-setting">
                                    <select id="contact_location" name="settings[location]" class="form-select">
                                        <option value="right" @selected($settingValue('location') === 'right')>Right</option>
                                        <option value="left" @selected($settingValue('location') === 'left')>Left</option>
                                    </select>
                                </div>
                            </div>

                            <div class="contact-admin-row">
                                <label for="contact_bottom_offset">Bottom</label>
                                <div class="contact-admin-setting contact-admin-setting--inline">
                                    <input type="number" min="0" max="80" step="1"
                                        id="contact_bottom_offset" name="settings[bottom_offset]" class="form-control"
                                        value="{{ $settingValue('bottom_offset') }}">
                                    <span>unit %</span>
                                </div>
                            </div>

                            <div class="contact-admin-row contact-admin-row--checkbox">
                                <label>Turn off effects</label>
                                <label class="contact-admin-check">
                                    <input type="hidden" name="settings[effects_enabled]" value="1">
                                    <input type="checkbox" name="settings[effects_enabled]" value="0"
                                        @checked(!$settingChecked('effects_enabled'))>
                                    <span>Tắt hiệu ứng rung/pulse</span>
                                </label>
                            </div>

                            <div class="contact-admin-row contact-admin-row--checkbox">
                                <label>Hiển thị trên</label>
                                <div class="contact-admin-check-list">
                                    <label class="contact-admin-check">
                                        <input type="hidden" name="settings[show_desktop]" value="0">
                                        <input type="checkbox" name="settings[show_desktop]" value="1"
                                            @checked($settingChecked('show_desktop'))>
                                        <span>Desktop</span>
                                    </label>
                                    <label class="contact-admin-check">
                                        <input type="hidden" name="settings[show_mobile]" value="0">
                                        <input type="checkbox" name="settings[show_mobile]" value="1"
                                            @checked($settingChecked('show_mobile'))>
                                        <span>Mobile</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-4">Lưu thay đổi</button>
            </div>
        </div>
    </form>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/assets/css/contact-channels.css') }}?v=6">
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var limitBox = document.querySelector('[data-contact-visible-limit]');
            var activeTabInput = document.querySelector('[data-contact-active-tab]');

            Array.prototype.slice.call(document.querySelectorAll('[data-contact-tab-value]')).forEach(function(
                tab) {
                tab.addEventListener('click', function() {
                    if (activeTabInput) {
                        activeTabInput.value = tab.dataset.contactTabValue || 'buttons';
                    }
                });
            });

            if (!limitBox) {
                return;
            }

            var maxVisible = Number(limitBox.dataset.contactVisibleLimit || 5);
            var inputs = Array.prototype.slice.call(document.querySelectorAll('[data-contact-visible-input]'));
            var counter = document.querySelector('[data-contact-visible-count]');
            var warning = document.querySelector('[data-contact-visible-warning]');

            function syncVisibleLimit(changedInput) {
                var checkedInputs = inputs.filter(function(input) {
                    return input.checked;
                });

                if (changedInput && checkedInputs.length > maxVisible) {
                    changedInput.checked = false;
                    checkedInputs = inputs.filter(function(input) {
                        return input.checked;
                    });
                }

                var checkedCount = checkedInputs.length;

                if (counter) {
                    counter.textContent = checkedCount;
                }

                inputs.forEach(function(input) {
                    input.disabled = !input.checked && checkedCount >= maxVisible;
                });

                if (warning) {
                    warning.classList.toggle('is-visible', checkedCount >= maxVisible);
                }
            }

            inputs.forEach(function(input) {
                input.addEventListener('change', function() {
                    syncVisibleLimit(input);
                });
            });

            syncVisibleLimit();
        });
    </script>
@endpush
