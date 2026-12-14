<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SeoUrlCheck
{
    public function inspect(string $path): array
    {
        if (! preg_match('~^/(?!/)[^?#\s]*$~u', $path)) {
            throw new \InvalidArgumentException('Invalid local path');
        }
        $base = rtrim(config('app.url'), '/');
        $issues = [];
        $status = app(WebsiteAvailability::class)->status();
        if (! $status['indexable']) {
            $issues[] = 'Cấu hình website đang tắt lập chỉ mục.';
        }if ($status['maintenance']) {
            $issues[] = 'Website đang bảo trì.';
        }
        try {
            $r = Http::timeout(6)->withOptions(['allow_redirects' => false])->withHeaders(['User-Agent' => 'AnVinh-SEO-Check/1.0'])->get($base.$path);
            $http = $r->status();
            if ($http !== 200) {
                $issues[] = 'HTTP '.$http.($http >= 300 && $http < 400 ? ' - URL chuyển hướng.' : '');
            }
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$r->body());
            $xp = new \DOMXPath($dom);
            $directives = strtolower($r->header('X-Robots-Tag'));
            foreach ($dom->getElementsByTagName('meta') as $m) {
                if (in_array(strtolower($m->getAttribute('name')), ['robots', 'googlebot'])) {
                    $directives .= ' '.strtolower($m->getAttribute('content'));
                }
            }
            if (preg_match('/\b(noindex|none)\b/', $directives)) {
                $issues[] = 'Trang có chỉ thị noindex.';
            }
            $canonical = '';
            foreach ($dom->getElementsByTagName('link') as $l) {
                if (strtolower($l->getAttribute('rel')) === 'canonical') {
                    $canonical = $l->getAttribute('href');
                }
            }
            if (! $canonical) {
                $issues[] = 'Thiếu canonical.';
            } elseif (rtrim($canonical, '/') !== rtrim($base.$path, '/')) {
                $issues[] = 'Canonical không trỏ về URL này.';
            }
            $robots = Http::timeout(3)->withOptions(['allow_redirects' => false])->get($base.'/robots.txt');
            if ($robots->status() !== 200) {
                $issues[] = 'Không đọc được robots.txt (HTTP '.$robots->status().').';
            } else {
                $rules = [];
                $agents = [];
                $hasRules = false;
                foreach (preg_split('/\r?\n/', $robots->body()) as $line) {
                    $line = trim(explode('#', $line, 2)[0]);
                    if (! str_contains($line, ':')) {
                        continue;
                    }[$key,$val] = array_map('trim', explode(':', $line, 2));
                    $key = strtolower($key);
                    if ($key === 'user-agent') {
                        if ($hasRules) {
                            $agents = [];
                            $hasRules = false;
                        }$agents[] = strtolower($val);
                    } elseif (in_array($key, ['allow', 'disallow'])) {
                        $hasRules = true;
                        foreach ($agents as $agent) {
                            $rules[$agent][] = [$key, $val];
                        }
                    }
                }
                $selected = $rules['googlebot'] ?? $rules['*'] ?? [];
                $best = -1;
                $allow = true;
                foreach ($selected as [$key,$rule]) {
                    if ($rule === '') {
                        continue;
                    }$pattern = '~^'.str_replace(['\\*', '\\$'], ['.*', '$'], preg_quote($rule, '~')).'~';
                    if (preg_match($pattern, $path) && strlen($rule) >= $best) {
                        if (strlen($rule) > $best || $key === 'allow') {
                            $allow = $key === 'allow';
                        }$best = strlen($rule);
                    }
                }if (! $allow) {
                    $issues[] = 'robots.txt chặn Googlebot cho URL này.';
                }
            }

            return ['check_status' => $issues ? 'issues' : 'eligible', 'http_status' => $http, 'details' => json_encode($issues, JSON_UNESCAPED_UNICODE), 'checked_at' => now()];
        } catch (\Throwable $e) {
            return ['check_status' => 'error', 'http_status' => null, 'details' => json_encode(['Không hoàn tất kiểm tra kết nối. Hãy thử lại.'], JSON_UNESCAPED_UNICODE), 'checked_at' => now()];
        }
    }
}
