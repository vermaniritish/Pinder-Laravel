<?php

namespace App\Services\Chatbot;

use App\Models\Admin\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Public uniform information, limited to what the website already shows.
 */
class UniformService
{
    const PER_PAGE = 5;

    public function searchSchools($text)
    {
        $words = array_slice(array_filter(preg_split('/\s+/', trim($text))), 0, 6);
        $query = $this->schools();
        foreach ($words as $word) {
            $query->where('name', 'LIKE', '%' . addcslashes($word, '%_\\') . '%');
        }

        return $query->orderBy('name')->limit(8)->get()->map(function ($school) {
            return ['id' => $school->id, 'name' => $school->name];
        });
    }

    public function uniforms($schoolId, $page)
    {
        $school = $this->schools()->where('id', $schoolId)->first();
        if (!$school) {
            return null;
        }

        $products = DB::table('products')
            ->select(['id', 'title', 'slug', 'price', 'gender'])
            ->where('school_id', $school->id)
            ->where('status', 1)->where('website_visible', 1)->whereNull('deleted_at')
            ->orderBy('sort_order')->orderBy('id', 'desc')
            ->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE + 1)->get();
        $shown = $products->take(self::PER_PAGE);

        $sizes = DB::table('product_sizes')->select(['product_id', 'size_title'])
            ->whereIn('product_id', $shown->pluck('id'))->where('status', 1)
            ->orderBy('id')->get()->groupBy('product_id');

        return [
            'school' => $school->name,
            'url' => route('school.uniforms', ['slug' => Str::slug($school->name) . '-' . $school->id]),
            'more' => $products->count() > self::PER_PAGE,
            'uniforms' => $shown->map(function ($product) use ($sizes) {
                return [
                    'title' => $product->title,
                    'gender' => $product->gender,
                    'price' => _currency($product->price),
                    'sizes' => $sizes->get($product->id, collect())->pluck('size_title')->filter()->unique()->values(),
                    'url' => url('/' . rawurlencode($product->slug)),
                ];
            })->values(),
        ];
    }

    private function schools()
    {
        return School::select(['id', 'name'])->where('status', 1)->where('website_visible', 1);
    }
}
