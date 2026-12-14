<?php

namespace App\Services;

use App\Models\{CatalogImportDraft, SgoProduct};
use Illuminate\Support\Str;

class CatalogCandidateFinder
{
    public function find(CatalogImportDraft $draft, string $search = '')
    {
        $values = $draft->draft;
        $model = collect($values['specifications'])->first(fn ($pair) => mb_strtolower($pair[0]) === 'model')[1] ?? $values['code'];
        $term = trim($search ?: $model);
        $tokens = array_slice(array_filter(explode('-', Str::slug($term))), 0, 8);
        $query = SgoProduct::with(['brand', 'attributeValues.attribute'])->where(function ($q) use ($values, $term, $tokens) {
            $q->where('code', $values['code'])->orWhere('slug', $values['slug']);
            if (ctype_digit($term)) $q->orWhere('id', (int) $term);
            if ($tokens) $q->orWhere(function ($n) use ($tokens) { foreach ($tokens as $token) $n->where('slug', 'like', '%'.$token.'%'); });
            if ($term !== '') $q->orWhere('code', 'like', '%'.addcslashes($term, '%_\\').'%')->orWhere('module', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereHas('attributeValues', fn ($a) => $a->where('value', $term));
        });
        return $query->orderByRaw('CASE WHEN code = ? THEN 0 WHEN slug = ? THEN 1 ELSE 2 END', [$values['code'], $values['slug']])->orderBy('id')->limit(20)->get()->map(function ($p) use ($values) {
            $p->match_reason = $p->code === $values['code'] ? 'Trùng SKU' : ($p->slug === $values['slug'] ? 'Trùng slug' : 'Gần giống model / tên hoặc kết quả tìm kiếm');
            $model = $p->attributeValues->first(fn ($v) => mb_strtolower($v->attribute?->name ?? '') === 'model');
            $p->matched_model = $model?->value ?: ($p->module ?: 'Chưa khai báo');
            return $p;
        });
    }
}
