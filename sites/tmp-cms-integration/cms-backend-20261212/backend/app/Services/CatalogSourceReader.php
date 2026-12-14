<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogSourceReader
{
    public function read(string $url): array
    {
        return $this->parse($this->fetchHtml($url), $url);
    }

    public function fetchHtml(string $url): string
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (!in_array($host, config('catalog_review.source_hosts'), true) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            $this->fail('Chỉ nhận HTTPS từ website nguồn đã cấu hình. Không dùng địa chỉ nội bộ hoặc cổng tùy ý.');
        }
        $records = dns_get_record($host, DNS_A);
        $ips = array_column($records ?: [], 'ip');
        if (!$ips) $this->fail('Không phân giải được website nguồn.');
        foreach ($ips as $ip) if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) $this->fail('Địa chỉ nguồn không được phép truy cập.');
        $body = ''; $tooLarge = false;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 25,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RESOLVE => [$host.':443:'.$ips[0]], CURLOPT_PROXY => '',
            CURLOPT_USERAGENT => 'AnVinh-CatalogReview/1.0',
            CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$body, &$tooLarge) {
                if (strlen($body) + strlen($chunk) > 3 * 1024 * 1024) { $tooLarge = true; return 0; }
                $body .= $chunk; return strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $type = curl_getinfo($curl, CURLINFO_CONTENT_TYPE) ?: '';
        curl_close($curl);
        if ($tooLarge) $this->fail('Trang nguồn vượt quá giới hạn 3 MB.');
        if ($ok === false || $status !== 200 || !str_contains(strtolower($type), 'text/html')) $this->fail('Không đọc được trang HTML (HTTP '.$status.'). Nếu URL chuyển hướng, nhập URL cuối cùng của sản phẩm.');
        return $body;
    }

    public function parse(string $html, string $url): array
    {
        $dom = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($old);
        $xpath = new \DOMXPath($dom); $products = []; $breadcrumbs = [];
        $walk = function ($data) use (&$walk, &$products, &$breadcrumbs) {
            if (!is_array($data)) return;
            $types = (array) ($data['@type'] ?? []);
            if (in_array('BreadcrumbList', $types, true)) $breadcrumbs = $data['itemListElement'] ?? [];
            if (in_array('Product', $types, true)) $products[] = $data;
            foreach ($data as $value) if (is_array($value)) $walk($value);
        };
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) $walk(json_decode($script->textContent, true));
        if (count($products) !== 1) $this->fail('URL phải là trang chi tiết có một Product rõ ràng. Trang danh mục hoặc định dạng chưa hỗ trợ cần dùng hồ sơ JSON.');
        $source = $products[0];
        $clean = fn ($s) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $name = $clean($xpath->query('//h1')->item(0)?->textContent ?: ($source['name'] ?? ''));
        if (!$name) $this->fail('Không tìm thấy tên sản phẩm.');
        $offer = $source['offers'] ?? []; if (array_is_list($offer)) $offer = $offer[0] ?? [];
        $rawPrice = $offer['price'] ?? null;
        $price = is_numeric($rawPrice) && (float) $rawPrice > 0 && (float) $rawPrice === floor((float) $rawPrice) && ($offer['priceCurrency'] ?? '') === 'VND' ? (int) $rawPrice : null;
        $visiblePrice = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," product-single-price ")]//*[contains(concat(" ",normalize-space(@class)," ")," gia ")]')->item(0);
        $audit = ['Bản tải URL chưa được biên tập. Cần kiểm tra và biên tập bằng giọng An Vinh. Mô tả ngắn chỉ cảnh báo bổ sung, không chặn duyệt.', 'Không chuyển đánh giá, tồn kho, SKU nguồn hoặc bảo hành nguồn thành cam kết An Vinh.', 'Kiểm tra giá/VAT, quyền dùng ảnh và thông số trước khi nhập.'];
        if ($visiblePrice) {
            $number = (int) preg_replace('/\D/', '', $visiblePrice->textContent);
            if ($number > 0 && ($price === null || $number === $price)) $price = $number;
            elseif ($number > 0 && $price !== $number) { $price = null; $audit[] = 'Giá hiển thị và schema mâu thuẫn: chưa chọn giá, cần đối chiếu.'; }
        }
        if ($price !== null && $price > 99999999) $this->fail('Giá vượt giới hạn bảng sản phẩm hiện tại; cần kiểm tra trước khi nhập.');
        $specs = []; $rawSpecs = '';
        $parameter = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," product-parameter ")]')->item(0);
        if ($parameter) {
            foreach ($xpath->query('.//br', $parameter) as $br) $br->parentNode->replaceChild($dom->createTextNode("\n"), $br);
            $rawSpecs = trim($parameter->textContent);
            foreach (preg_split('/\R/u', $rawSpecs) as $line) if (preg_match('/^\s*-?\s*([^:]+):\s*(.+)$/u', trim($line), $m)) {
                if (preg_match('/bảo hành/iu', $m[1])) continue;
                $specs[] = [$clean($m[1]), $clean($m[2])];
            }
        }
        foreach (($source['additionalProperty'] ?? []) as $property) if (is_array($property) && !empty($property['name']) && isset($property['value'])) $specs[] = [$clean($property['name']), $clean($property['value'])];
        $model = $clean(is_array($source['model'] ?? null) ? ($source['model']['name'] ?? '') : ($source['model'] ?? ''));
        foreach ($specs as [$key,$value]) if (preg_match('/^model$/i', $key)) $model = $value;
        $model = $model ?: 'REVIEW-'.strtoupper(substr(hash('sha256', $url), 0, 8));
        if (!$specs) $specs = [['Model cần xác minh', $model]];
        $description = $clean($source['description'] ?? '');
        if (!$description) $description = 'Cần biên tập mô tả sản phẩm trước khi duyệt.';
        $image = $source['image'] ?? null;
        if (is_array($image)) $image = $image['url'] ?? ($image[0] ?? null);
        return ['batch_id' => 'URL · '.mb_substr($name, 0, 100), 'products' => [[
            'name' => mb_substr($name, 0, 255), 'model' => mb_substr($model, 0, 100), 'price' => $price,
            'summary' => mb_substr($description, 0, 4000),
            'sections' => [['heading' => 'Nội dung chờ biên tập', 'text' => mb_substr($description, 0, 30000)]],
            'specifications' => array_slice($specs, 0, 60),
            'seo' => ['title' => mb_substr($name.' | An Vinh', 0, 255), 'description' => mb_substr($description, 0, 1000), 'path' => '/chua-phan-loai/'.Str::slug($name)],
            'internal' => ['source_categories' => array_values(array_map(fn($b)=>['name'=>$b['name'] ?? '', 'url'=>is_array($b['item']) ? ($b['item']['@id'] ?? '') : $b['item']], array_filter($breadcrumbs, fn($b)=>is_string($b['item'] ?? null) && trim(parse_url($b['item'], PHP_URL_PATH) ?? '', '/') !== '' && !str_ends_with(parse_url($b['item'], PHP_URL_PATH) ?? '', '.html')))), 'source_url' => $url, 'source_sku' => $source['sku'] ?? null, 'source_specs_raw' => $rawSpecs, 'audit' => $audit, 'image_reference' => is_string($image) ? $image : null, 'source_hash' => hash('sha256', $html)],
        ]]];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['source_url' => $message]);
    }
}
